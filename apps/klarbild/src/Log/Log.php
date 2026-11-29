<?php
/**
 * Local labeling log (own table). Records every status change and every IPTC write, so a site
 * owner can show later what was marked, when, by whom and how. Stays after uninstall on purpose.
 *
 * @package Klarbild
 */

namespace Klarbild\Log;

if (!defined('ABSPATH')) {
    exit;
}

final class Log
{
    public const DB_VERSION = '1';

    public const DB_OPTION = 'klarbild_db_version';

    public const EVENTS = ['status', 'iptc'];

    public const PER_PAGE = 50;

    /** Rows per database round trip during CSV export. */
    private const BATCH = 500;

    public static function register(): void
    {
        add_action('init', [self::class, 'maybeInstall']);
        add_action('klarbild_status_recorded', [self::class, 'onStatusRecorded'], 10, 4);
        add_action('klarbild_iptc_written', [self::class, 'onIptcWritten'], 10, 3);
    }

    public static function table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'klarbild_log';
    }

    /** dbDelta format: two spaces after PRIMARY KEY, one column per line. */
    public static function schema(): string
    {
        global $wpdb;
        $collate = method_exists($wpdb, 'get_charset_collate') ? $wpdb->get_charset_collate() : '';
        return 'CREATE TABLE ' . self::table() . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created_at datetime NOT NULL,
  attachment_id bigint(20) unsigned NOT NULL DEFAULT 0,
  file_name varchar(255) NOT NULL DEFAULT '',
  event varchar(20) NOT NULL DEFAULT '',
  old_status varchar(20) NOT NULL DEFAULT '',
  new_status varchar(20) NOT NULL DEFAULT '',
  source varchar(20) NOT NULL DEFAULT '',
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  user_name varchar(100) NOT NULL DEFAULT '',
  detail varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY attachment_id (attachment_id),
  KEY created_at (created_at)
) " . $collate . ';';
    }

    /** Activation hook. */
    public static function install(): void
    {
        if (!function_exists('dbDelta')) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        }
        dbDelta(self::schema());
        update_option(self::DB_OPTION, self::DB_VERSION);
    }

    /** Activation does not run on plugin updates; this catches those (one autoloaded option read). */
    public static function maybeInstall(): void
    {
        if ((string) get_option(self::DB_OPTION, '') !== self::DB_VERSION) {
            self::install();
        }
    }

    /**
     * @param mixed $id
     * @param mixed $old
     * @param mixed $new
     * @param mixed $source
     */
    public static function onStatusRecorded($id, $old = '', $new = '', $source = ''): void
    {
        self::add((int) $id, 'status', (string) $old, (string) $new, (string) $source, '');
    }

    /**
     * @param mixed $id
     * @param mixed $written
     * @param mixed $skipped
     */
    public static function onIptcWritten($id, $written = 0, $skipped = 0): void
    {
        $status = (string) get_post_meta((int) $id, '_klarbild_status', true);
        $detail = sprintf('files=%d;skipped=%d', (int) $written, (int) $skipped);
        self::add((int) $id, 'iptc', '', $status, '', $detail);
    }

    public static function add(int $id, string $event, string $old, string $new, string $source, string $detail): bool
    {
        global $wpdb;
        if ($id <= 0 || !in_array($event, self::EVENTS, true)) {
            return false;
        }
        $file = get_attached_file($id);
        $user = function_exists('wp_get_current_user') ? wp_get_current_user() : null;
        $userId = is_object($user) && isset($user->ID) ? (int) $user->ID : 0;
        $userName = $userId > 0 && isset($user->user_login) ? (string) $user->user_login : '';
        $result = $wpdb->insert(
            self::table(),
            [
                'created_at' => gmdate('Y-m-d H:i:s'),
                'attachment_id' => $id,
                'file_name' => self::cut(is_string($file) && $file !== '' ? wp_basename($file) : '', 255),
                'event' => $event,
                'old_status' => self::cut($old, 20),
                'new_status' => self::cut($new, 20),
                'source' => self::cut($source, 20),
                'user_id' => $userId,
                'user_name' => self::cut($userName, 100),
                'detail' => self::cut($detail, 255),
            ],
            ['%s', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s']
        );
        return $result !== false;
    }

    /**
     * Cleans a filter from the request. Only known statuses and events pass.
     *
     * @param array<string, mixed> $input
     * @return array{status: string, event: string}
     */
    public static function filter(array $input): array
    {
        $status = isset($input['status']) && is_string($input['status']) ? $input['status'] : '';
        $event = isset($input['event']) && is_string($input['event']) ? $input['event'] : '';
        return [
            'status' => in_array($status, ['ai', 'ai_partial', 'unclear', 'none'], true) ? $status : '',
            'event' => in_array($event, self::EVENTS, true) ? $event : '',
        ];
    }

    /**
     * @param array{status: string, event: string} $filter
     */
    public static function count(array $filter): int
    {
        global $wpdb;
        [$where, $args] = self::where($filter);
        $sql = 'SELECT COUNT(*) FROM ' . self::table() . $where;
        return (int) $wpdb->get_var($args === [] ? $sql : $wpdb->prepare($sql, ...$args));
    }

    /**
     * Newest first.
     *
     * @param array{status: string, event: string} $filter
     * @return array<int, array<string, mixed>>
     */
    public static function rows(array $filter, int $limit, int $offset): array
    {
        global $wpdb;
        [$where, $args] = self::where($filter);
        $sql = 'SELECT * FROM ' . self::table() . $where . ' ORDER BY id DESC LIMIT %d OFFSET %d';
        $args[] = max(1, $limit);
        $args[] = max(0, $offset);
        $rows = $wpdb->get_results($wpdb->prepare($sql, ...$args), ARRAY_A);
        return is_array($rows) ? $rows : [];
    }

    /** CSV columns (stable, English, for spreadsheets and the later Pro import). */
    public const CSV_COLUMNS = ['date_utc', 'attachment_id', 'file_name', 'event', 'old_status', 'new_status', 'source', 'user', 'detail'];

    /**
     * Writes the whole (filtered) log as CSV, oldest first. UTF-8 with BOM so Excel shows umlauts.
     *
     * @param resource $handle
     * @param array{status: string, event: string} $filter
     */
    public static function writeCsv($handle, array $filter, string $delimiter = ';'): int
    {
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::CSV_COLUMNS, $delimiter, '"', '');
        global $wpdb;
        [$where, $args] = self::where($filter);
        $where .= ($where === '' ? ' WHERE ' : ' AND ') . 'id > %d';
        $sql = 'SELECT * FROM ' . self::table() . $where . ' ORDER BY id ASC LIMIT %d';
        $written = 0;
        $lastId = 0;
        do {
            // Keyset paging: stable even if new rows arrive during the export.
            $rows = $wpdb->get_results($wpdb->prepare($sql, ...array_merge($args, [$lastId, self::BATCH])), ARRAY_A);
            $rows = is_array($rows) ? $rows : [];
            foreach ($rows as $row) {
                fputcsv($handle, array_map([self::class, 'csvCell'], self::csvRow($row)), $delimiter, '"', '');
                $lastId = (int) $row['id'];
                $written++;
            }
        } while (count($rows) === self::BATCH);
        return $written;
    }

    /**
     * @param array<string, mixed> $row
     * @return string[]
     */
    public static function csvRow(array $row): array
    {
        return [
            (string) ($row['created_at'] ?? ''),
            (string) ($row['attachment_id'] ?? ''),
            (string) ($row['file_name'] ?? ''),
            (string) ($row['event'] ?? ''),
            (string) ($row['old_status'] ?? ''),
            (string) ($row['new_status'] ?? ''),
            (string) ($row['source'] ?? ''),
            (string) ($row['user_name'] ?? ''),
            (string) ($row['detail'] ?? ''),
        ];
    }

    /** Blocks spreadsheet formulas from file names (CSV injection). */
    public static function csvCell(string $value): string
    {
        if ($value !== '' && strpos("=+-@\t\r", $value[0]) !== false) {
            return "'" . $value;
        }
        return $value;
    }

    /**
     * @param array{status: string, event: string} $filter
     * @return array{0: string, 1: array<int, string>}
     */
    private static function where(array $filter): array
    {
        $parts = [];
        $args = [];
        if ($filter['status'] !== '') {
            $parts[] = 'new_status = %s';
            $args[] = $filter['status'];
        }
        if ($filter['event'] !== '') {
            $parts[] = 'event = %s';
            $args[] = $filter['event'];
        }
        return [$parts === [] ? '' : ' WHERE ' . implode(' AND ', $parts), $args];
    }

    private static function cut(string $text, int $max): string
    {
        return function_exists('mb_substr') ? mb_substr($text, 0, $max, 'UTF-8') : substr($text, 0, $max);
    }
}
