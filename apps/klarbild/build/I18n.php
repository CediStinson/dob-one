<?php
/**
 * Build tooling (not shipped in the plugin ZIP): extracts translatable strings into a POT file,
 * reads PO files and compiles them to MO. Written in plain PHP because the session has no gettext
 * tools and no WP-CLI. Only covers what Klarbild uses.
 *
 * @package Klarbild
 */

namespace Klarbild\Build;

final class I18n
{
    public const DOMAIN = 'klarbild';

    /**
     * Function name => argument roles (s = singular, p = plural, c = context, d = domain, n = number).
     */
    private const FUNCTIONS = [
        '__' => 'sd',
        '_e' => 'sd',
        'esc_html__' => 'sd',
        'esc_html_e' => 'sd',
        'esc_attr__' => 'sd',
        'esc_attr_e' => 'sd',
        '_x' => 'scd',
        '_ex' => 'scd',
        'esc_html_x' => 'scd',
        'esc_attr_x' => 'scd',
        '_n' => 'spnd',
        '_nx' => 'spncd',
        '_n_noop' => 'spd',
        '_nx_noop' => 'spcd',
    ];

    /** Plugin header fields that WordPress translates. */
    private const HEADER_FIELDS = ['Plugin Name', 'Description'];

    /**
     * Extracts all gettext calls from PHP source.
     *
     * @return array{entries: array<string, array{ctxt: ?string, id: string, plural: ?string, refs: string[], comments: string[]}>, errors: string[]}
     */
    public static function extract(string $code, string $file, array &$entries = [], array &$errors = []): array
    {
        $tokens = token_get_all($code);
        $count = count($tokens);
        $lastComment = null;
        $lastCommentLine = 0;
        for ($i = 0; $i < $count; $i++) {
            $t = $tokens[$i];
            if (is_array($t) && ($t[0] === T_COMMENT || $t[0] === T_DOC_COMMENT)) {
                if (stripos($t[1], 'translators:') !== false) {
                    $lastComment = self::cleanComment($t[1]);
                    $lastCommentLine = $t[2] + substr_count($t[1], "\n");
                }
                continue;
            }
            if (!is_array($t) || $t[0] !== T_STRING || !isset(self::FUNCTIONS[$t[1]])) {
                continue;
            }
            $prev = self::prevSignificant($tokens, $i);
            if ($prev !== null && is_array($prev) && in_array($prev[0], [T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW], true)) {
                continue;
            }
            $next = self::nextSignificant($tokens, $i);
            if ($next === null || $tokens[$next] !== '(') {
                continue;
            }
            $line = $t[2];
            [$args, $end] = self::readArgs($tokens, $next);
            // A translators comment counts if it sits inside the call or within two lines above it.
            $comment = null;
            foreach ($args as $arg) {
                if ($arg['comment'] !== null) {
                    $comment = $arg['comment'];
                }
            }
            if ($comment === null && $lastComment !== null && $line - $lastCommentLine <= 2 && $line >= $lastCommentLine) {
                $comment = $lastComment;
            }
            $lastComment = null;
            $i = $end;

            $roles = self::FUNCTIONS[$t[1]];
            $where = $file . ':' . $line;
            $values = [];
            $ok = true;
            for ($r = 0, $len = strlen($roles); $r < $len; $r++) {
                $role = $roles[$r];
                if ($role === 'n') {
                    continue;
                }
                $value = $args[$r]['literal'] ?? null;
                if ($value === null) {
                    $errors[] = "$where: {$t[1]}() needs a string literal as argument " . ($r + 1);
                    $ok = false;
                    break;
                }
                $values[$role] = $value;
            }
            if (!$ok) {
                continue;
            }
            if ($values['d'] !== self::DOMAIN) {
                $errors[] = "$where: wrong text domain '{$values['d']}'";
                continue;
            }
            if ($values['s'] === '') {
                $errors[] = "$where: empty string";
                continue;
            }
            if (preg_match_all('/%(?:\d+\$)?[sdf]/', $values['s']) > 0 && $comment === null) {
                $errors[] = "$where: string with placeholder needs a /* translators: */ comment";
            }
            self::add($entries, $values['c'] ?? null, $values['s'], $values['p'] ?? null, $where, $comment);
        }
        return ['entries' => $entries, 'errors' => $errors];
    }

    /**
     * Extracts from the plugin main file header and all PHP files below $dir (relative paths in references).
     *
     * @param string[] $paths relative to $root
     * @return array{entries: array, errors: string[]}
     */
    public static function extractFiles(string $root, array $paths): array
    {
        $entries = [];
        $errors = [];
        foreach ($paths as $path) {
            $code = (string) file_get_contents($root . '/' . $path);
            if ($path === 'klarbild.php') {
                foreach (self::HEADER_FIELDS as $field) {
                    if (preg_match('/^\s*\*\s*' . preg_quote($field, '/') . ':\s*(.+)$/mi', $code, $m) === 1) {
                        self::add($entries, null, trim($m[1]), null, $path, $field . ' of the plugin');
                    }
                }
            }
            self::extract($code, $path, $entries, $errors);
        }
        return ['entries' => $entries, 'errors' => $errors];
    }

    /**
     * Lists the PHP files that ship with the plugin (main file + src/), sorted.
     *
     * @return string[]
     */
    public static function sourceFiles(string $root): array
    {
        $files = ['klarbild.php', 'uninstall.php'];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/src', \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile() && substr($f->getFilename(), -4) === '.php') {
                $files[] = 'src/' . str_replace('\\', '/', substr($f->getPathname(), strlen($root . '/src/')));
            }
        }
        sort($files);
        return $files;
    }

    public static function toPot(array $entries, string $version): string
    {
        $out = "# Copyright (C) dobsonstudio\n"
            . "# This file is distributed under the GPL-2.0-or-later.\n"
            . "msgid \"\"\n"
            . "msgstr \"\"\n"
            . self::quoteLine("Project-Id-Version: Klarbild $version\\n")
            . self::quoteLine('Report-Msgid-Bugs-To: info@dobsonstudio.com\\n')
            . self::quoteLine('MIME-Version: 1.0\\n')
            . self::quoteLine('Content-Type: text/plain; charset=UTF-8\\n')
            . self::quoteLine('Content-Transfer-Encoding: 8bit\\n')
            . self::quoteLine('X-Domain: klarbild\\n');
        foreach ($entries as $e) {
            $out .= "\n";
            foreach ($e['comments'] as $c) {
                $out .= '#. ' . $c . "\n";
            }
            $out .= '#: ' . implode(' ', $e['refs']) . "\n";
            if (preg_match('/%(?:\d+\$)?[sdf]/', $e['id']) === 1) {
                $out .= "#, php-format\n";
            }
            if ($e['ctxt'] !== null) {
                $out .= 'msgctxt ' . self::quote($e['ctxt']) . "\n";
            }
            $out .= 'msgid ' . self::quote($e['id']) . "\n";
            if ($e['plural'] !== null) {
                $out .= 'msgid_plural ' . self::quote($e['plural']) . "\n";
                $out .= "msgstr[0] \"\"\nmsgstr[1] \"\"\n";
            } else {
                $out .= "msgstr \"\"\n";
            }
        }
        return $out;
    }

    /**
     * Parses a PO/POT file. Key: context + "\x04" + msgid (or msgid alone).
     *
     * @return array<string, array{ctxt: ?string, id: string, plural: ?string, str: string[], fuzzy: bool}>
     */
    public static function parsePo(string $po): array
    {
        $result = [];
        $blocks = preg_split('/\R\s*\R/', trim(str_replace("\r\n", "\n", $po)));
        foreach ($blocks as $block) {
            $entry = ['ctxt' => null, 'id' => null, 'plural' => null, 'str' => [], 'fuzzy' => false];
            $current = null;
            foreach (explode("\n", $block) as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                if ($line[0] === '#') {
                    if (strncmp($line, '#,', 2) === 0 && strpos($line, 'fuzzy') !== false) {
                        $entry['fuzzy'] = true;
                    }
                    continue;
                }
                if (preg_match('/^(msgctxt|msgid_plural|msgid|msgstr(?:\[(\d+)\])?)\s+(".*")$/', $line, $m) === 1) {
                    $current = $m[1] === 'msgctxt' ? 'ctxt' : ($m[1] === 'msgid' ? 'id' : ($m[1] === 'msgid_plural' ? 'plural' : 'str' . ($m[2] !== '' ? $m[2] : '0')));
                    $value = self::unquote($m[3]);
                } elseif ($line[0] === '"' && $current !== null) {
                    $value = self::unquote($line);
                    if (strncmp($current, 'str', 3) === 0) {
                        $entry['str'][(int) substr($current, 3)] .= $value;
                    } else {
                        $entry[$current] .= $value;
                    }
                    continue;
                } else {
                    throw new \RuntimeException('PO syntax error: ' . $line);
                }
                if (strncmp($current, 'str', 3) === 0) {
                    $entry['str'][(int) substr($current, 3)] = $value;
                } else {
                    $entry[$current] = $value;
                }
            }
            if ($entry['id'] === null) {
                continue;
            }
            ksort($entry['str']);
            $result[self::key($entry['ctxt'], $entry['id'])] = $entry;
        }
        return $result;
    }

    /**
     * Compiles parsed PO entries into a GNU MO file. Fuzzy and untranslated entries are skipped,
     * the header entry (msgid "") is kept.
     */
    public static function compileMo(array $entries): string
    {
        $pairs = [];
        foreach ($entries as $e) {
            $str = $e['str'];
            if ($e['fuzzy'] || $str === [] || implode('', $str) === '') {
                continue;
            }
            $orig = ($e['ctxt'] !== null ? $e['ctxt'] . "\x04" : '') . $e['id'] . ($e['plural'] !== null ? "\0" . $e['plural'] : '');
            $pairs[$orig] = implode("\0", $str);
        }
        ksort($pairs, SORT_STRING);
        $n = count($pairs);
        $headerSize = 28;
        $origTable = $headerSize;
        $transTable = $origTable + $n * 8;
        $offset = $transTable + $n * 8;
        $origData = '';
        $transData = '';
        $origIndex = '';
        $transIndex = '';
        foreach ($pairs as $o => $t) {
            $o = (string) $o;
            $origIndex .= pack('VV', strlen($o), $offset + strlen($origData));
            $origData .= $o . "\0";
        }
        $offset += strlen($origData);
        foreach ($pairs as $t) {
            $transIndex .= pack('VV', strlen($t), $offset + strlen($transData));
            $transData .= $t . "\0";
        }
        // magic, revision, count, offset originals, offset translations, hash size, hash offset
        return pack('VVVVVVV', 0x950412de, 0, $n, $origTable, $transTable, 0, $offset)
            . $origIndex . $transIndex . $origData . $transData;
    }

    /**
     * Reads an MO file back (for tests): original => translation, both with \0 and \x04 as in the file.
     *
     * @return array<string, string>
     */
    public static function readMo(string $mo): array
    {
        $h = unpack('Vmagic/Vrev/Vn/Vorig/Vtrans', substr($mo, 0, 20));
        if ($h['magic'] !== 0x950412de) {
            throw new \RuntimeException('Not a little-endian MO file');
        }
        $out = [];
        for ($i = 0; $i < $h['n']; $i++) {
            $o = unpack('Vlen/Voff', substr($mo, $h['orig'] + $i * 8, 8));
            $t = unpack('Vlen/Voff', substr($mo, $h['trans'] + $i * 8, 8));
            $out[substr($mo, $o['off'], $o['len'])] = substr($mo, $t['off'], $t['len']);
        }
        return $out;
    }

    /**
     * Placeholders (%s, %d, %1$d ...) of a string, sorted, for comparing source and translation.
     *
     * @return string[]
     */
    public static function placeholders(string $s): array
    {
        preg_match_all('/%(?:\d+\$)?[sdf]/', $s, $m);
        $list = $m[0];
        sort($list);
        return $list;
    }

    public static function key(?string $ctxt, string $id): string
    {
        return ($ctxt !== null ? $ctxt . "\x04" : '') . $id;
    }

    private static function add(array &$entries, ?string $ctxt, string $id, ?string $plural, string $ref, ?string $comment): void
    {
        $key = self::key($ctxt, $id);
        if (!isset($entries[$key])) {
            $entries[$key] = ['ctxt' => $ctxt, 'id' => $id, 'plural' => $plural, 'refs' => [], 'comments' => []];
        }
        $entries[$key]['refs'][] = $ref;
        if ($comment !== null && !in_array($comment, $entries[$key]['comments'], true)) {
            $entries[$key]['comments'][] = $comment;
        }
    }

    /**
     * Reads the arguments of a call starting at the opening parenthesis.
     *
     * @return array{0: array<int, array{literal: ?string, comment: ?string}>, 1: int}
     */
    private static function readArgs(array $tokens, int $open): array
    {
        $args = [];
        $depth = 0;
        $current = ['parts' => [], 'comment' => null];
        $count = count($tokens);
        for ($i = $open; $i < $count; $i++) {
            $t = $tokens[$i];
            $text = is_array($t) ? $t[1] : $t;
            if (in_array($text, ['(', '[', '{'], true) || (is_array($t) && in_array($t[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) {
                $depth++;
                if ($depth === 1) {
                    continue;
                }
            } elseif (in_array($text, [')', ']', '}'], true)) {
                $depth--;
                if ($depth === 0) {
                    $args[] = self::finishArg($current);
                    return [$args, $i];
                }
            } elseif ($text === ',' && $depth === 1) {
                $args[] = self::finishArg($current);
                $current = ['parts' => [], 'comment' => null];
                continue;
            }
            if (is_array($t) && in_array($t[0], [T_WHITESPACE], true)) {
                continue;
            }
            if (is_array($t) && ($t[0] === T_COMMENT || $t[0] === T_DOC_COMMENT)) {
                if (stripos($t[1], 'translators:') !== false) {
                    $current['comment'] = self::cleanComment($t[1]);
                }
                continue;
            }
            $current['parts'][] = $t;
        }
        return [$args, $count - 1];
    }

    private static function finishArg(array $arg): array
    {
        $literal = null;
        if (count($arg['parts']) === 1 && is_array($arg['parts'][0]) && $arg['parts'][0][0] === T_CONSTANT_ENCAPSED_STRING) {
            $literal = self::phpString($arg['parts'][0][1]);
        }
        return ['literal' => $literal, 'comment' => $arg['comment']];
    }

    private static function phpString(string $token): string
    {
        $body = substr($token, 1, -1);
        if ($token[0] === "'") {
            return str_replace(['\\\\', "\\'"], ['\\', "'"], $body);
        }
        return stripcslashes($body);
    }

    private static function cleanComment(string $c): string
    {
        $c = preg_replace('#^/\*+|\*+/$|^//#', '', trim($c));
        $c = preg_replace('/\s*\R\s*\*?\s*/', ' ', (string) $c);
        return trim((string) $c);
    }

    private static function prevSignificant(array $tokens, int $i)
    {
        for ($j = $i - 1; $j >= 0; $j--) {
            if (is_array($tokens[$j]) && in_array($tokens[$j][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            return $tokens[$j];
        }
        return null;
    }

    private static function nextSignificant(array $tokens, int $i): ?int
    {
        for ($j = $i + 1, $c = count($tokens); $j < $c; $j++) {
            if (is_array($tokens[$j]) && in_array($tokens[$j][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            return $j;
        }
        return null;
    }

    private static function quote(string $s): string
    {
        return '"' . addcslashes($s, "\"\\\n\t") . '"';
    }

    private static function quoteLine(string $raw): string
    {
        return '"' . $raw . "\"\n";
    }

    private static function unquote(string $q): string
    {
        return stripcslashes(substr($q, 1, -1));
    }
}
