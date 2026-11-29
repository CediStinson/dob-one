<?php

use Klarbild\Admin\LogPage;
use Klarbild\Admin\MediaLibrary;
use Klarbild\Log\Log;
use Klarbild\Media\Status;
use PHPUnit\Framework\TestCase;

final class LogTest extends TestCase
{
    protected function setUp(): void
    {
        klarbild_wp_reset();
        klarbild_wp_post(5, 'image/jpeg', '/uploads/2026/11/hund-am-strand.jpg');
    }

    /** @return array<int, array<string, mixed>> */
    private static function all(): array
    {
        return Log::rows(Log::filter([]), 1000, 0);
    }

    private static function csv(array $filter = []): string
    {
        $h = fopen('php://memory', 'w+');
        Log::writeCsv($h, Log::filter($filter));
        rewind($h);
        $out = (string) stream_get_contents($h);
        fclose($h);
        return $out;
    }

    public function testSchemaIsDbDeltaFormat(): void
    {
        $sql = Log::schema();
        $this->assertStringContainsString('CREATE TABLE wp_klarbild_log (', $sql);
        $this->assertStringContainsString("PRIMARY KEY  (id),\n", $sql);
        foreach (['created_at datetime', 'attachment_id bigint', 'file_name varchar(255)', 'event varchar', 'old_status', 'new_status', 'source', 'user_id', 'user_name', 'detail'] as $col) {
            $this->assertStringContainsString($col, $sql);
        }
        $this->assertStringContainsString('DEFAULT CHARACTER SET utf8mb4;', $sql);
    }

    public function testActivationAndUpdateInstallTable(): void
    {
        $this->assertSame([Log::class, 'install'], $GLOBALS['klarbild_wp']['activation']);
        $this->assertSame(Log::DB_VERSION, get_option(Log::DB_OPTION));
        $before = count($GLOBALS['klarbild_wp']['dbdelta']);
        Log::maybeInstall();
        $this->assertSame($before, count($GLOBALS['klarbild_wp']['dbdelta']), 'no dbDelta when up to date');
        $GLOBALS['klarbild_wp']['options'][Log::DB_OPTION] = '0';
        Log::maybeInstall();
        $this->assertSame($before + 1, count($GLOBALS['klarbild_wp']['dbdelta']));
    }

    public function testMissingTableDoesNotBreakUploads(): void
    {
        $GLOBALS['wpdb'] = new Klarbild_Test_Wpdb();
        $this->assertFalse(Log::add(5, 'status', '', 'ai', 'manual', ''));
        $this->assertTrue(Status::setManual(5, 'ai'));
    }

    public function testManualChangeIsLogged(): void
    {
        Status::setManual(5, 'ai');
        $rows = self::all();
        $this->assertCount(1, $rows);
        $r = $rows[0];
        $this->assertSame('status', $r['event']);
        $this->assertSame('hund-am-strand.jpg', $r['file_name']);
        $this->assertSame('', $r['old_status']);
        $this->assertSame('ai', $r['new_status']);
        $this->assertSame('manual', $r['source']);
        $this->assertSame('admin', $r['user_name']);
        $this->assertSame(1, (int) $r['user_id']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $r['created_at']);
    }

    public function testNoEntryWithoutChange(): void
    {
        Status::setManual(5, 'ai');
        Status::setManual(5, 'ai');
        $this->assertCount(1, self::all());
        Status::setManual(5, 'none');
        $rows = self::all();
        $this->assertCount(2, $rows);
        $this->assertSame('ai', $rows[0]['old_status']);
        $this->assertSame('none', $rows[0]['new_status']);
    }

    public function testDetectionAndResetAreLogged(): void
    {
        klarbild_wp_post(6, 'image/jpeg', dirname(__DIR__, 3) . '/packages/detect/fixtures/jpeg-xmp-google.jpg');
        Status::detect(6);
        $r = self::all()[0];
        $this->assertSame('detected', $r['source']);
        $this->assertSame('jpeg-xmp-google.jpg', $r['file_name']);
        Status::detect(6);
        $this->assertCount(1, self::all(), 'same verdict again: no entry');
        update_post_meta(5, Status::META_DETECTED, 'none');
        Status::setManual(5, 'ai');
        Status::resetToDetected(5);
        $r = self::all()[0];
        $this->assertSame('ai', $r['old_status']);
        $this->assertSame('none', $r['new_status']);
        $this->assertSame('detected', $r['source']);
    }

    public function testBulkActionWritesOneEntryPerImage(): void
    {
        klarbild_wp_post(7, 'image/png', '/uploads/b.png');
        klarbild_wp_post(8, 'image/png', '/uploads/c.png', false);
        (new MediaLibrary())->handleBulkAction('upload.php', 'klarbild_mark_ai', [5, 7, 8]);
        $files = array_column(self::all(), 'file_name');
        sort($files);
        $this->assertSame(['b.png', 'hund-am-strand.jpg'], $files, 'no entry without edit rights');
    }

    public function testIptcEventIsLogged(): void
    {
        update_post_meta(5, Status::META_STATUS, 'ai');
        do_action('klarbild_iptc_written', 5, 4, 1);
        $r = self::all()[0];
        $this->assertSame('iptc', $r['event']);
        $this->assertSame('ai', $r['new_status']);
        $this->assertSame('files=4;skipped=1', $r['detail']);
        $this->assertSame('IPTC note in 4 files', LogPage::eventLabel($r));
    }

    public function testUnknownEventsAndIdsAreRejected(): void
    {
        $this->assertFalse(Log::add(5, 'drop table', '', '', '', ''));
        $this->assertFalse(Log::add(0, 'status', '', 'ai', '', ''));
        $this->assertCount(0, self::all());
    }

    public function testLongValuesAreCut(): void
    {
        Log::add(5, 'status', str_repeat('x', 50), 'ai', 'manual', str_repeat('ä', 300));
        $r = self::all()[0];
        $this->assertSame(20, strlen($r['old_status']));
        $this->assertSame(255, mb_strlen($r['detail'], 'UTF-8'));
    }

    public function testFilterIsWhitelisted(): void
    {
        $this->assertSame(['status' => 'ai', 'event' => 'iptc'], Log::filter(['status' => 'ai', 'event' => 'iptc']));
        $this->assertSame(['status' => '', 'event' => ''], Log::filter(['status' => "ai' OR 1=1 --", 'event' => ['x']]));
    }

    public function testFilterAndCountAndPaging(): void
    {
        Status::setManual(5, 'ai');
        Status::setManual(5, 'none');
        Status::setManual(5, 'ai_partial');
        Log::add(5, 'iptc', '', 'ai_partial', '', 'files=2;skipped=0');
        $this->assertSame(4, Log::count(Log::filter([])));
        $this->assertSame(1, Log::count(Log::filter(['status' => 'none'])));
        $this->assertSame(2, Log::count(Log::filter(['status' => 'ai_partial'])));
        $this->assertSame(1, Log::count(Log::filter(['status' => 'ai_partial', 'event' => 'iptc'])));
        $page2 = Log::rows(Log::filter([]), 2, 2);
        $this->assertSame(['none', 'ai'], array_column($page2, 'new_status'), 'newest first');
    }

    public function testCsvExport(): void
    {
        Status::setManual(5, 'ai');
        Status::setManual(5, 'none');
        $csv = self::csv();
        $this->assertSame("\xEF\xBB\xBF", substr($csv, 0, 3), 'BOM for Excel');
        $lines = explode("\n", trim(substr($csv, 3)));
        $this->assertCount(3, $lines);
        $this->assertSame(implode(';', Log::CSV_COLUMNS), $lines[0]);
        $this->assertStringContainsString(';hund-am-strand.jpg;status;;ai;manual;admin;', $lines[1], 'oldest first');
        $this->assertStringContainsString(';ai;none;manual;', $lines[2]);
        $this->assertCount(2, explode("\n", trim(substr(self::csv(['status' => 'none']), 3))));
    }

    public function testCsvExportPagesThroughLargeLogs(): void
    {
        for ($i = 0; $i < 1203; $i++) {
            Log::add(5, 'iptc', '', 'ai', '', 'files=' . $i . ';skipped=0');
        }
        $lines = explode("\n", trim(substr(self::csv(), 3)));
        $this->assertCount(1204, $lines);
        $this->assertStringContainsString('files=0;', $lines[1]);
        $this->assertStringContainsString('files=1202;', $lines[1203]);
    }

    public function testCsvBlocksFormulas(): void
    {
        klarbild_wp_post(9, 'image/jpeg', '/uploads/=HYPERLINK("x";"y").jpg');
        Status::setManual(9, 'ai');
        $csv = self::csv();
        $this->assertStringContainsString(";\"'=HYPERLINK(\"\"x\"\";\"\"y\"\").jpg\";", $csv);
        foreach (['=1', '+1', '-1', '@a', "\tx"] as $bad) {
            $this->assertSame("'" . $bad, Log::csvCell($bad));
        }
        $this->assertSame('hund.jpg', Log::csvCell('hund.jpg'));
    }

    public function testCsvFileName(): void
    {
        $this->assertMatchesRegularExpression('/^klarbild-log-www\.beispiel-seite\.de-\d{4}-\d\d-\d\d\.csv$/', LogPage::fileName());
    }

    public function testPageIsRegisteredForAdminsOnly(): void
    {
        $page = new LogPage();
        $page->register();
        $page->addPage();
        $this->assertSame('manage_options', $GLOBALS['klarbild_wp']['pages'][LogPage::SLUG]['cap']);
        $this->assertSame('upload.php', $GLOBALS['klarbild_wp']['pages'][LogPage::SLUG]['parent']);
        $this->assertArrayHasKey('admin_post_' . LogPage::EXPORT_ACTION, $GLOBALS['klarbild_wp']['actions']);
        $GLOBALS['klarbild_wp']['can'] = false;
        ob_start();
        $page->render();
        $this->assertSame('', ob_get_clean());
    }

    public function testRenderShowsEntriesEscaped(): void
    {
        klarbild_wp_post(9, 'image/jpeg', '/uploads/<script>alert(1)<.jpg');
        Status::setManual(9, 'ai');
        Status::setManual(5, 'none');
        $_GET = ['status' => 'ai'];
        ob_start();
        (new LogPage())->render();
        $html = (string) ob_get_clean();
        $this->assertStringContainsString('1 entry', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;.jpg', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('Not checked → AI-generated', $html);
        $this->assertStringContainsString('By hand', $html);
        $this->assertStringContainsString('name="_wpnonce"', $html);
        $this->assertStringContainsString('<option value="ai" selected="selected">', $html);
    }

    public function testRenderEmptyAndPaging(): void
    {
        ob_start();
        (new LogPage())->render();
        $this->assertStringContainsString('No entries yet.', (string) ob_get_clean());
        for ($i = 0; $i < Log::PER_PAGE + 1; $i++) {
            Log::add(5, 'iptc', '', 'ai', '', 'files=1;skipped=0');
        }
        $_GET = ['paged' => '2'];
        ob_start();
        (new LogPage())->render();
        $html = (string) ob_get_clean();
        $this->assertStringContainsString('Page 2 of 2', $html);
        $this->assertSame(1, substr_count($html, 'IPTC note in 1 file<'));
    }
}
