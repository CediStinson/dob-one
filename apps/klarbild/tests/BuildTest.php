<?php
/**
 * Build tooling: POT up to date, German translations complete, MO format, readme rules, plugin ZIP.
 */

require_once dirname(__DIR__) . '/build/Package.php';

use Klarbild\Build\I18n;
use Klarbild\Build\Package;
use PHPUnit\Framework\TestCase;

final class BuildTest extends TestCase
{
    private function root(): string
    {
        return dirname(__DIR__);
    }

    public function testPotIsUpToDate(): void
    {
        $root = $this->root();
        $result = I18n::extractFiles($root, I18n::sourceFiles($root));
        $this->assertSame([], $result['errors']);
        $pot = (string) file_get_contents($root . '/languages/klarbild.pot');
        $this->assertSame(I18n::toPot($result['entries'], (string) Package::versions($root)['header']), $pot, 'run: php apps/klarbild/build/make-pot.php');
        $this->assertArrayHasKey('Settings', $result['entries']);
        $this->assertArrayHasKey('%d entry', $result['entries']);
        $this->assertSame('%d entries', $result['entries']['%d entry']['plural']);
        $this->assertSame(['translators: %d: number of entries'], $result['entries']['%d entry']['comments']);
    }

    public function testExtractorFindsMistakes(): void
    {
        $code = <<<'PHP'
<?php
__('Plain', 'klarbild');
esc_html__('It\'s "quoted"', 'klarbild');
_x('Post', 'noun', 'klarbild');
__('Wrong domain', 'default');
__($variable, 'klarbild');
sprintf(__('No comment %s', 'klarbild'), $x);
sprintf(
    /* translators: %s: name */
    __('Hello %s', 'klarbild'),
    $name
);
$obj->__('method', 'klarbild');
Foo::__('static', 'klarbild');
PHP;
        $entries = [];
        $errors = [];
        I18n::extract($code, 'x.php', $entries, $errors);
        $this->assertSame(['Plain', 'It\'s "quoted"', "noun\x04Post", 'No comment %s', 'Hello %s'], array_keys($entries));
        $this->assertSame('noun', $entries["noun\x04Post"]['ctxt']);
        $this->assertSame(['translators: %s: name'], $entries['Hello %s']['comments']);
        $this->assertCount(3, $errors);
        $this->assertStringContainsString("x.php:5: wrong text domain 'default'", $errors[0]);
        $this->assertStringContainsString('x.php:6: __() needs a string literal', $errors[1]);
        $this->assertStringContainsString('x.php:7: string with placeholder needs', $errors[2]);
    }

    public function testPoRoundtripWithEscapesAndContinuationLines(): void
    {
        $entries = [];
        $errors = [];
        I18n::extract("<?php\n_x('Say \"hi\"\\\\', 'ctx', 'klarbild');\n", 'y.php', $entries, $errors);
        $pot = I18n::toPot($entries, '9');
        $po = I18n::parsePo($pot . "\nmsgid \"\"\n\"Long \"\n\"line\"\nmsgstr \"Lange \"\n\"Zeile\"\n");
        $this->assertSame('Say "hi"\\', $po["ctx\x04Say \"hi\"\\"]['id']);
        $this->assertSame(['Lange Zeile'], $po['Long line']['str']);
    }

    public function testGermanTranslationsAreComplete(): void
    {
        $root = $this->root();
        $pot = I18n::parsePo((string) file_get_contents($root . '/languages/klarbild.pot'));
        foreach (['de_DE', 'de_DE_formal'] as $locale) {
            $po = I18n::parsePo((string) file_get_contents($root . "/languages/klarbild-$locale.po"));
            $this->assertSame(array_keys($pot), array_keys($po), "$locale: same strings as the POT, same order");
            $this->assertStringContainsString('Plural-Forms: nplurals=2; plural=(n != 1);', $po['']['str'][0]);
            $this->assertStringContainsString("Language: $locale\n", $po['']['str'][0]);
            foreach ($po as $key => $e) {
                if ($key === '') {
                    continue;
                }
                $this->assertFalse($e['fuzzy'], "$locale fuzzy: $key");
                $this->assertCount($e['plural'] !== null ? 2 : 1, $e['str'], "$locale forms: $key");
                foreach ($e['str'] as $i => $str) {
                    $this->assertTrue($str !== '', "$locale empty: $key");
                    $source = ($e['plural'] !== null && $i > 0) ? $e['plural'] : $e['id'];
                    $this->assertSame(I18n::placeholders($source), I18n::placeholders($str), "$locale placeholders: $key");
                    // Customer copy: no dashes as punctuation.
                    $this->assertTrue(preg_match('/[\x{2013}\x{2014}]| - /u', $str) === 0, "$locale dash: $key");
                }
            }
        }
        $informal = I18n::parsePo((string) file_get_contents($root . '/languages/klarbild-de_DE.po'));
        $formal = I18n::parsePo((string) file_get_contents($root . '/languages/klarbild-de_DE_formal.po'));
        foreach ($informal as $e) {
            $this->assertTrue(preg_match('/\b(Sie|Ihnen|Ihrem|Ihr|Ihre)\b/u', $e['str'][0]) === 0, 'de_DE uses du: ' . $e['id']);
        }
        foreach ($formal as $e) {
            $this->assertTrue(preg_match('/\b(du|dir|dein|deinem|Du)\b/u', $e['str'][0]) === 0, 'de_DE_formal uses Sie: ' . $e['id']);
        }
    }

    public function testMoFileHasGnuLayout(): void
    {
        $po = I18n::parsePo((string) file_get_contents($this->root() . '/languages/klarbild-de_DE.po'));
        $mo = I18n::compileMo($po);
        $this->assertSame("\xde\x12\x04\x95", substr($mo, 0, 4));
        $read = I18n::readMo($mo);
        $this->assertSame('', (string) array_keys($read)[0], 'header entry sorts first');
        $this->assertStringContainsString('Plural-Forms', $read['']);
        $this->assertSame('Einstellungen', $read['Settings']);
        $this->assertSame("%d Eintrag\0%d Einträge", $read["%d entry\0%d entries"]);
        $this->assertCount(count($po), $read);
        $keys = array_map('strval', array_keys($read));
        $sorted = $keys;
        sort($sorted, SORT_STRING);
        $this->assertSame($sorted, $keys, 'originals sorted (binary search in readers)');

        $skipped = I18n::compileMo(['a' => ['ctxt' => 'c', 'id' => 'a', 'plural' => null, 'str' => ['x'], 'fuzzy' => false], 'b' => ['ctxt' => null, 'id' => 'b', 'plural' => null, 'str' => [''], 'fuzzy' => false], 'f' => ['ctxt' => null, 'id' => 'f', 'plural' => null, 'str' => ['y'], 'fuzzy' => true]]);
        $this->assertSame(["c\x04a" => 'x'], I18n::readMo($skipped));
    }

    public function testReadmeFollowsDirectoryRules(): void
    {
        $root = $this->root();
        $v = Package::versions($root);
        $this->assertTrue($v['header'] !== null);
        $this->assertSame($v['header'], $v['constant']);
        $this->assertSame($v['header'], $v['stable']);

        $readme = (string) file_get_contents($root . '/readme.txt');
        $this->assertSame(1, preg_match('/^=== Klarbild ===$/m', $readme));
        preg_match('/^Tags:\s*(.+)$/m', $readme, $m);
        $this->assertTrue(count(array_map('trim', explode(',', $m[1]))) <= 5, 'max. 5 tags');
        foreach (['Contributors', 'Requires at least', 'Tested up to', 'Requires PHP', 'License', 'License URI'] as $field) {
            $this->assertSame(1, preg_match('/^' . $field . ':\s*\S/m', $readme), $field);
        }
        // Short description: first non-empty line after the header block, max. 150 characters.
        $parts = preg_split('/\R\R/', $readme);
        $short = trim($parts[1]);
        $this->assertTrue($short !== '' && strpos($short, '==') === false);
        $this->assertTrue(strlen($short) <= 150, 'short description ' . strlen($short));
        foreach (['Description', 'Installation', 'Frequently Asked Questions', 'Privacy', 'Changelog', 'Upgrade Notice'] as $section) {
            $this->assertStringContainsString("== $section ==", $readme);
        }
        $this->assertStringContainsString('= ' . $v['header'] . ' =', $readme);
        $this->assertStringContainsString('login name', $readme);
        $this->assertStringContainsString('not legal advice', $readme);
        $this->assertSame(0, preg_match('/[\x{2013}\x{2014}]/u', $readme), 'no dashes');
        $this->assertSame(0, preg_match('/Dobson Studio/i', $readme));
    }

    public function testZipContainsOnlyThePlugin(): void
    {
        $root = $this->root();
        $files = Package::files($root);
        foreach (['klarbild.php', 'uninstall.php', 'readme.txt', 'assets/klarbild.css', 'src/Plugin.php', 'languages/klarbild.pot', 'languages/klarbild-de_DE.mo', 'languages/klarbild-de_DE_formal.mo'] as $must) {
            $this->assertArrayHasKey($must, $files);
        }
        foreach (array_keys($files) as $name) {
            $this->assertSame(0, preg_match('#^(tests|build|dist|node_modules)/|^phpunit|(^|/)\.#', $name), "not shipped: $name");
        }
        $this->assertSame(
            I18n::compileMo(I18n::parsePo((string) file_get_contents($root . '/languages/klarbild-de_DE.po'))),
            $files['languages/klarbild-de_DE.mo']
        );

        $zip = Package::zip($files);
        $this->assertSame($zip, Package::zip(Package::files($root)), 'reproducible');
        $read = Package::readZip($zip);
        foreach (array_keys($read) as $name) {
            $this->assertSame(0, strpos($name, 'klarbild/'), $name);
        }
        $this->assertSame('', $read['klarbild/'], 'top folder entry');
        $this->assertSame('', $read['klarbild/src/Admin/'], 'directory entry');
        $this->assertSame($files['klarbild.php'], $read['klarbild/klarbild.php']);
        $this->assertSame($files['languages/klarbild-de_DE.mo'], $read['klarbild/languages/klarbild-de_DE.mo']);
        $this->assertCount(count($files), array_filter(array_keys($read), static function ($n) {
            return substr($n, -1) !== '/';
        }));

        if (class_exists('ZipArchive')) {
            $tmp = tempnam(sys_get_temp_dir(), 'kbz');
            file_put_contents($tmp, $zip);
            $za = new \ZipArchive();
            $this->assertTrue($za->open($tmp, \ZipArchive::CHECKCONS) === true, 'ZipArchive accepts the file');
            $this->assertSame($files['readme.txt'], $za->getFromName('klarbild/readme.txt'));
            $this->assertSame(count($read), $za->numFiles);
            $za->close();
            unlink($tmp);
        }
    }
}
