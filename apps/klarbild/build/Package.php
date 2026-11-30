<?php
/**
 * Build tooling (not shipped): checks versions, compiles translations and writes the plugin ZIP
 * for wordpress.org. Own ZIP writer (stored, no compression) so the output is byte-for-byte
 * reproducible and does not depend on the zip extension.
 *
 * @package Klarbild
 */

namespace Klarbild\Build;

require_once __DIR__ . '/I18n.php';

final class Package
{
    /** Top-level entries that go into the ZIP. Everything else (tests, build, phpunit.xml.dist, dist) stays out. */
    public const INCLUDE = ['klarbild.php', 'uninstall.php', 'readme.txt', 'src', 'assets', 'languages'];

    /** Fixed timestamp for all entries (2026-01-01 00:00), keeps the ZIP reproducible. */
    private const DOS_TIME = 0;
    private const DOS_DATE = ((2026 - 1980) << 9) | (1 << 5) | 1;

    /**
     * Version from the plugin header, the KLARBILD_VERSION constant and the readme stable tag.
     *
     * @return array{header: ?string, constant: ?string, stable: ?string}
     */
    public static function versions(string $root): array
    {
        $main = (string) file_get_contents($root . '/klarbild.php');
        $readme = (string) file_get_contents($root . '/readme.txt');
        return [
            'header' => preg_match('/^\s*\*\s*Version:\s*(\S+)/m', $main, $m) === 1 ? $m[1] : null,
            'constant' => preg_match("/define\('KLARBILD_VERSION',\s*'([^']+)'\)/", $main, $m) === 1 ? $m[1] : null,
            'stable' => preg_match('/^Stable tag:\s*(\S+)/mi', $readme, $m) === 1 ? $m[1] : null,
        ];
    }

    /**
     * Collects the files of the ZIP: path inside the ZIP => content. MO files are compiled from the PO files.
     *
     * @return array<string, string>
     */
    public static function files(string $root): array
    {
        $files = [];
        foreach (self::INCLUDE as $entry) {
            $path = $root . '/' . $entry;
            if (is_file($path)) {
                $files[$entry] = (string) file_get_contents($path);
                continue;
            }
            if (!is_dir($path)) {
                continue;
            }
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                $name = $f->getFilename();
                if (!$f->isFile() || $name[0] === '.' || substr($name, -3) === '.mo') {
                    continue;
                }
                $rel = $entry . '/' . str_replace('\\', '/', substr($f->getPathname(), strlen($path) + 1));
                $files[$rel] = (string) file_get_contents($f->getPathname());
                if (substr($name, -3) === '.po') {
                    $files[substr($rel, 0, -3) . '.mo'] = I18n::compileMo(I18n::parsePo($files[$rel]));
                }
            }
        }
        ksort($files, SORT_STRING);
        return $files;
    }

    /**
     * Builds the ZIP with all files below the folder "klarbild/" (what WordPress expects).
     *
     * @param array<string, string> $files
     */
    public static function zip(array $files, string $folder = 'klarbild'): string
    {
        $data = '';
        $central = '';
        $count = 0;
        $dirs = [];
        foreach ($files as $name => $content) {
            // Directory entries first, so every unzip tool creates them.
            $parts = explode('/', $folder . '/' . $name);
            array_pop($parts);
            $dir = '';
            foreach ($parts as $p) {
                $dir .= $p . '/';
                if (!isset($dirs[$dir])) {
                    $dirs[$dir] = true;
                    self::entry($dir, '', $data, $central, $count);
                }
            }
            self::entry($folder . '/' . $name, $content, $data, $central, $count);
        }
        return $data . $central . pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($central), strlen($data), 0);
    }

    /**
     * Lists names and contents of a ZIP written by zip() (stored entries only). For tests.
     *
     * @return array<string, string>
     */
    public static function readZip(string $zip): array
    {
        $eocd = strrpos($zip, pack('V', 0x06054b50));
        if ($eocd === false) {
            throw new \RuntimeException('No end of central directory');
        }
        $e = unpack('Vsig/vdisk/vcd/vn1/vn/Vsize/Voffset', substr($zip, $eocd, 20));
        $pos = $e['offset'];
        $out = [];
        for ($i = 0; $i < $e['n']; $i++) {
            $c = unpack('Vsig/vmade/vneed/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vsize/vnlen/vxlen/vclen/vdisk/vint/Vext/Voffset', substr($zip, $pos, 46));
            $name = substr($zip, $pos + 46, $c['nlen']);
            $l = unpack('Vsig/vneed/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vsize/vnlen/vxlen', substr($zip, $c['offset'], 30));
            $content = substr($zip, $c['offset'] + 30 + $l['nlen'] + $l['xlen'], $c['csize']);
            if ($c['method'] !== 0 || crc32($content) !== $c['crc'] || strlen($content) !== $c['size']) {
                throw new \RuntimeException('Bad entry ' . $name);
            }
            $out[$name] = $content;
            $pos += 46 + $c['nlen'] + $c['xlen'] + $c['clen'];
        }
        return $out;
    }

    private static function entry(string $name, string $content, string &$data, string &$central, int &$count): void
    {
        $crc = crc32($content);
        $size = strlen($content);
        $offset = strlen($data);
        $isDir = substr($name, -1) === '/';
        // Flag 0x0800: names are UTF-8.
        $data .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, self::DOS_TIME, self::DOS_DATE, $crc, $size, $size, strlen($name), 0)
            . $name . $content;
        // Made by Unix (3), external attributes: 0755 dirs, 0644 files.
        $mode = $isDir ? (040755 << 16) | 0x10 : (0100644 << 16);
        $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 0x0314, 20, 0x0800, 0, self::DOS_TIME, self::DOS_DATE, $crc, $size, $size, strlen($name), 0, 0, 0, 0, $mode, $offset)
            . $name;
        $count++;
    }
}
