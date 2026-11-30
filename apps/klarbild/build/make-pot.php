<?php
/**
 * Writes languages/klarbild.pot from the plugin source. Fails on gettext mistakes
 * (wrong text domain, non-literal strings, placeholder without translators comment).
 *
 * Usage: php apps/klarbild/build/make-pot.php
 *
 * @package Klarbild
 */

require __DIR__ . '/Package.php';

use Klarbild\Build\I18n;
use Klarbild\Build\Package;

$root = dirname(__DIR__);
$result = I18n::extractFiles($root, I18n::sourceFiles($root));
if ($result['errors'] !== []) {
    fwrite(STDERR, implode("\n", $result['errors']) . "\n");
    exit(1);
}
$version = (string) Package::versions($root)['header'];
file_put_contents($root . '/languages/klarbild.pot', I18n::toPot($result['entries'], $version));
echo 'languages/klarbild.pot: ' . count($result['entries']) . " strings\n";
