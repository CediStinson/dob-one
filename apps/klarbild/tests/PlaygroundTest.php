<?php

use Klarbild\Detect\Detector;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/build/I18n.php';

/**
 * The WordPress Playground blueprint for the manual test (B8, docs/playground/klarbild.json)
 * points at files that exist, its PHP steps parse, and the demo images give the intended result.
 * Playground itself cannot run in CI or in Claude's session, so this is the safety net.
 */
final class PlaygroundTest extends TestCase
{
    private const DIR = __DIR__ . '/../../../docs/playground/';
    private const RAW = 'https://raw.githubusercontent.com/CediStinson/dob-one/main/docs/playground/';

    /** @return array<string, mixed> */
    private function blueprint(): array
    {
        $bp = json_decode((string) file_get_contents(self::DIR . 'klarbild.json'), true);
        $this->assertTrue(is_array($bp), 'klarbild.json is not valid JSON');
        return $bp;
    }

    /** @return array<int, array<string, mixed>> */
    private function steps(string $name): array
    {
        return array_values(array_filter($this->blueprint()['steps'], function ($s) use ($name) {
            return $s['step'] === $name;
        }));
    }

    public function testInstallsKlarbildFromMainBranch(): void
    {
        $install = $this->steps('installPlugin');
        $this->assertCount(1, $install);
        $data = $install[0]['pluginData'];
        $this->assertSame('git:directory', $data['resource']);
        $this->assertSame('https://github.com/CediStinson/dob-one', $data['url']);
        $this->assertSame('main', $data['ref']);
        $this->assertSame('apps/klarbild', $data['path']);
        $this->assertTrue(is_file(__DIR__ . '/../klarbild.php'), 'plugin main file missing');
        $this->assertSame('klarbild', $install[0]['options']['targetFolderName']);
        $this->assertTrue($install[0]['options']['activate']);
    }

    public function testGermanSiteAndLogin(): void
    {
        $bp = $this->blueprint();
        $this->assertTrue($bp['login']);
        $this->assertSame('de_DE', $this->steps('setSiteLanguage')[0]['language']);
        $this->assertSame('/wp-admin/upload.php?mode=list', $bp['landingPage']);
    }

    public function testDownloadedFilesExistInRepo(): void
    {
        $files = $this->steps('writeFile');
        $this->assertCount(2, $files);
        foreach ($files as $f) {
            $url = $f['data']['url'];
            $this->assertSame(0, strpos($url, self::RAW), $url);
            $name = substr($url, strlen(self::RAW));
            $this->assertTrue(is_file(self::DIR . $name), $name . ' missing');
            $this->assertSame('/tmp/' . $name, $f['path']);
        }
    }

    public function testDemoImagesGiveIntendedVerdict(): void
    {
        $ki = Detector::detectFile(self::DIR . 'ki-demo.jpg');
        $foto = Detector::detectFile(self::DIR . 'foto-demo.jpg');
        $this->assertSame('ai', $ki['verdict']);
        $this->assertSame('none', $foto['verdict']);
        // Large enough for the label (Klarbild skips images under 96 px).
        $this->assertSame([1200, 800], array_slice((array) getimagesize(self::DIR . 'ki-demo.jpg'), 0, 2));
        $this->assertSame([1200, 800], array_slice((array) getimagesize(self::DIR . 'foto-demo.jpg'), 0, 2));
    }

    public function testPhpStepsParseAndUseExistingBuildTools(): void
    {
        $php = $this->steps('runPHP');
        $this->assertCount(2, $php);
        foreach ($php as $step) {
            $this->assertSame(0, strpos($step['code'], "<?php\n"));
            $this->assertStringContainsString("require '/wordpress/wp-load.php';", $step['code']);
            $ok = true;
            try {
                token_get_all($step['code'], TOKEN_PARSE);
            } catch (\ParseError $e) {
                $ok = false;
            }
            $this->assertTrue($ok, 'runPHP step does not parse');
        }
        $this->assertStringContainsString("/klarbild/build/I18n.php", $php[0]['code']);
        $this->assertTrue(method_exists(\Klarbild\Build\I18n::class, 'compileMo'));
        $this->assertTrue(method_exists(\Klarbild\Build\I18n::class, 'parsePo'));
        foreach (['de_DE', 'de_DE_formal'] as $locale) {
            $this->assertStringContainsString("'" . $locale . "'", $php[0]['code']);
            $this->assertTrue(is_file(__DIR__ . '/../languages/klarbild-' . $locale . '.po'), $locale);
        }
        $this->assertStringContainsString("'post_name' => 'klarbild-test'", $php[1]['code']);
        $this->assertStringContainsString('media_handle_sideload', $php[1]['code']);
    }
}
