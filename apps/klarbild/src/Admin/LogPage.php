<?php
/**
 * Media > Klarbild log: table with filter, paging and CSV export. Administrators only.
 *
 * @package Klarbild
 */

namespace Klarbild\Admin;

use Klarbild\Log\Log;
use Klarbild\Media\Status;

if (!defined('ABSPATH')) {
    exit;
}

final class LogPage
{
    public const SLUG = 'klarbild-log';

    public const EXPORT_ACTION = 'klarbild_export_csv';

    public const CAPABILITY = 'manage_options';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'addPage']);
        add_action('admin_post_' . self::EXPORT_ACTION, [$this, 'export']);
    }

    public function addPage(): void
    {
        add_media_page(
            __('Klarbild log', 'klarbild'),
            __('Klarbild log', 'klarbild'),
            self::CAPABILITY,
            self::SLUG,
            [$this, 'render']
        );
    }

    public function render(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            return;
        }
        $filter = Log::filter(self::request());
        $total = Log::count($filter);
        $pages = max(1, (int) ceil($total / Log::PER_PAGE));
        $page = min($pages, max(1, absint(self::request()['paged'] ?? 1)));
        $rows = Log::rows($filter, Log::PER_PAGE, ($page - 1) * Log::PER_PAGE);

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Klarbild log', 'klarbild') . '</h1>';
        echo '<p>' . esc_html__('Every change of the AI status and every written IPTC note, with date and user. The log stays when the plugin is deleted.', 'klarbild') . '</p>';

        $this->renderFilter($filter);
        $this->renderExport($filter);

        /* translators: %d: number of entries */
        echo '<p>' . esc_html(sprintf(_n('%d entry', '%d entries', $total, 'klarbild'), $total)) . '</p>';
        echo '<table class="widefat striped"><thead><tr>';
        foreach ([__('Date', 'klarbild'), __('File', 'klarbild'), __('Event', 'klarbild'), __('Status', 'klarbild'), __('Source', 'klarbild'), __('User', 'klarbild')] as $head) {
            echo '<th scope="col">' . esc_html($head) . '</th>';
        }
        echo '</tr></thead><tbody>';
        if ($rows === []) {
            echo '<tr><td colspan="6">' . esc_html__('No entries yet.', 'klarbild') . '</td></tr>';
        }
        foreach ($rows as $row) {
            $this->renderRow($row);
        }
        echo '</tbody></table>';
        $this->renderPaging($filter, $page, $pages);
        echo '</div>';
    }

    /**
     * admin-post.php handler. Sends the CSV and ends the request.
     */
    public function export(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            wp_die(esc_html__('Sorry, you are not allowed to export the log.', 'klarbild'), '', ['response' => 403]);
        }
        check_admin_referer(self::EXPORT_ACTION);
        $filter = Log::filter(self::request());
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . self::fileName() . '"');
        header('X-Content-Type-Options: nosniff');
        $out = fopen('php://output', 'w');
        if ($out !== false) {
            Log::writeCsv($out, $filter, (string) apply_filters('klarbild_csv_delimiter', ';'));
            fclose($out);
        }
        exit;
    }

    public static function fileName(): string
    {
        $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
        $host = (string) preg_replace('/[^a-z0-9.-]/', '', strtolower($host));
        return 'klarbild-log' . ($host !== '' ? '-' . $host : '') . '-' . gmdate('Y-m-d') . '.csv';
    }

    /**
     * @param array<string, mixed> $row
     */
    public function renderRow(array $row): void
    {
        $id = (int) ($row['attachment_id'] ?? 0);
        $file = (string) ($row['file_name'] ?? '');
        $edit = $id > 0 && get_post_mime_type($id) !== false ? get_edit_post_link($id, 'raw') : '';
        $time = strtotime((string) ($row['created_at'] ?? '') . ' UTC');
        $date = $time !== false ? wp_date((string) get_option('date_format') . ' ' . (string) get_option('time_format'), $time) : '';

        echo '<tr>';
        echo '<td>' . esc_html((string) $date) . '</td>';
        echo '<td>';
        if (is_string($edit) && $edit !== '') {
            echo '<a href="' . esc_url($edit) . '">' . esc_html($file !== '' ? $file : '#' . $id) . '</a>';
        } else {
            echo esc_html($file !== '' ? $file : '#' . $id);
        }
        echo '</td>';
        echo '<td>' . esc_html(self::eventLabel($row)) . '</td>';
        echo '<td>' . esc_html(self::statusText($row)) . '</td>';
        echo '<td>' . esc_html(self::sourceLabel((string) ($row['source'] ?? ''))) . '</td>';
        echo '<td>' . esc_html((string) ($row['user_name'] ?? '')) . '</td>';
        echo '</tr>';
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function eventLabel(array $row): string
    {
        if (($row['event'] ?? '') !== 'iptc') {
            return __('Status changed', 'klarbild');
        }
        $files = preg_match('/files=(\d+)/', (string) ($row['detail'] ?? ''), $m) ? (int) $m[1] : 0;
        /* translators: %d: number of image files */
        return sprintf(_n('IPTC note in %d file', 'IPTC note in %d files', $files, 'klarbild'), $files);
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function statusText(array $row): string
    {
        $source = (string) ($row['source'] ?? '');
        $new = Status::label(self::status($row['new_status'] ?? ''), $source !== '' ? $source : null);
        if (($row['event'] ?? '') !== 'status') {
            return $new;
        }
        $old = Status::label(self::status($row['old_status'] ?? ''));
        return $old . ' → ' . $new;
    }

    public static function sourceLabel(string $source): string
    {
        if ($source === 'manual') {
            return __('By hand', 'klarbild');
        }
        if ($source === 'detected') {
            return __('Detected', 'klarbild');
        }
        return '';
    }

    /**
     * @param mixed $value
     */
    private static function status($value): ?string
    {
        return in_array($value, Status::STATUSES, true) ? (string) $value : null;
    }

    /**
     * @param array{status: string, event: string} $filter
     */
    private function renderFilter(array $filter): void
    {
        echo '<form method="get" action="' . esc_url(admin_url('upload.php')) . '">';
        echo '<input type="hidden" name="page" value="' . esc_attr(self::SLUG) . '">';
        echo '<label for="klarbild-log-status" class="screen-reader-text">' . esc_html__('Status', 'klarbild') . '</label>';
        echo '<select id="klarbild-log-status" name="status">';
        echo '<option value="">' . esc_html__('All statuses', 'klarbild') . '</option>';
        foreach (Status::STATUSES as $status) {
            echo '<option value="' . esc_attr($status) . '"' . selected($filter['status'], $status, false) . '>' . esc_html(Status::label($status)) . '</option>';
        }
        echo '</select> ';
        echo '<label for="klarbild-log-event" class="screen-reader-text">' . esc_html__('Event', 'klarbild') . '</label>';
        echo '<select id="klarbild-log-event" name="event">';
        echo '<option value="">' . esc_html__('All events', 'klarbild') . '</option>';
        echo '<option value="status"' . selected($filter['event'], 'status', false) . '>' . esc_html__('Status changes', 'klarbild') . '</option>';
        echo '<option value="iptc"' . selected($filter['event'], 'iptc', false) . '>' . esc_html__('IPTC notes', 'klarbild') . '</option>';
        echo '</select> ';
        echo '<button type="submit" class="button">' . esc_html__('Filter', 'klarbild') . '</button>';
        echo '</form>';
    }

    /**
     * @param array{status: string, event: string} $filter
     */
    private function renderExport(array $filter): void
    {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin-top:8px">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::EXPORT_ACTION) . '">';
        echo '<input type="hidden" name="status" value="' . esc_attr($filter['status']) . '">';
        echo '<input type="hidden" name="event" value="' . esc_attr($filter['event']) . '">';
        wp_nonce_field(self::EXPORT_ACTION);
        echo '<button type="submit" class="button button-primary">' . esc_html__('Export CSV', 'klarbild') . '</button>';
        echo '</form>';
    }

    /**
     * @param array{status: string, event: string} $filter
     */
    private function renderPaging(array $filter, int $page, int $pages): void
    {
        if ($pages <= 1) {
            return;
        }
        $base = admin_url('upload.php?page=' . self::SLUG);
        foreach ($filter as $key => $value) {
            if ($value !== '') {
                $base = add_query_arg($key, $value, $base);
            }
        }
        echo '<p class="tablenav-pages">';
        if ($page > 1) {
            echo '<a class="button" href="' . esc_url(add_query_arg('paged', $page - 1, $base)) . '">' . esc_html__('Newer', 'klarbild') . '</a> ';
        }
        /* translators: 1: current page, 2: number of pages */
        echo esc_html(sprintf(__('Page %1$d of %2$d', 'klarbild'), $page, $pages)) . ' ';
        if ($page < $pages) {
            echo '<a class="button" href="' . esc_url(add_query_arg('paged', $page + 1, $base)) . '">' . esc_html__('Older', 'klarbild') . '</a>';
        }
        echo '</p>';
    }

    /**
     * @return array<string, mixed>
     */
    private static function request(): array
    {
        // Read-only filter values, whitelisted in Log::filter(); the export checks its nonce.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $input = array_merge($_GET, $_POST);
        $out = [];
        foreach (['status', 'event', 'paged'] as $key) {
            if (isset($input[$key]) && is_string($input[$key])) {
                $out[$key] = sanitize_key(wp_unslash($input[$key]));
            }
        }
        return $out;
    }
}
