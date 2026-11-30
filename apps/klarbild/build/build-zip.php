<?php
/**
 * Builds dist/klarbild-<version>.zip for wordpress.org: only the plugin files below "klarbild/",
 * MO files compiled from the PO files, no tests or build tooling. Stops if versions differ or
 * the POT file is out of date.
 *
 * Usage: php apps/klarbild/build/build-zip.php
 *
 * @package Klarbild
 */

require __DIR__ . '/Package.php';

use Klarbild\Build\I18n;
use Klarbild\Build\Package;

$root = dirname(__DIR__);
$v = Package::versions($root);
if ($v['header'] === null || $v['header'] !== $v['constant'] || $v['header'] !== $v['stable']) {
    fwrite(STDERR, 'Versions differ: ' . json_encode($v) . "\n");
    exit(1);
}
$result = I18n::extractFiles($root, I18n::sourceFiles($root));
if ($result['errors'] !== [] || I18n::toPot($result['entries'], $v['header']) !== (string) @file_get_contents($root . '/languages/klarbild.pot')) {
    fwrite(STDERR, "languages/klarbild.pot is out of date. Run: php apps/klarbild/build/make-pot.php\n");
    exit(1);
}
$files = Package::files($root);
if (!is_dir($root . '/dist')) {
    mkdir($root . '/dist', 0755, true);
}
$target = $root . '/dist/klarbild-' . $v['header'] . '.zip';
file_put_contents($target, Package::zip($files));
echo 'dist/klarbild-' . $v['header'] . '.zip: ' . count($files) . ' files, ' . round(filesize($target) / 1024) . " KB\n";
