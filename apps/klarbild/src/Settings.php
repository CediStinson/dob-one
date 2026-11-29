<?php
/**
 * Plugin options: defaults, sanitizing, reading. Pure logic, no output.
 *
 * @package Klarbild
 */

namespace Klarbild;

if (!defined('ABSPATH')) {
    exit;
}

final class Settings
{
    public const OPTION = 'klarbild_settings';

    public const POSITIONS = ['top-left', 'top-right', 'bottom-left', 'bottom-right'];

    /** Label colours from docs/04-label-spec.md. */
    public const COLORS = ['black', 'white', 'black-50', 'white-50'];

    public const MAX_ALT_SUFFIX = 60;

    /**
     * @return array{overlay: bool, overlay_position: string, overlay_color: string, alt_suffix: bool, alt_suffix_text: string, alt_suffix_text_partial: string, write_iptc: bool}
     */
    public static function defaults(): array
    {
        return [
            // Visible "KI" label as HTML overlay (T23).
            'overlay' => true,
            'overlay_position' => 'bottom-right',
            'overlay_color' => 'black',
            // Append a note to the alt text (T23), off by default.
            'alt_suffix' => false,
            'alt_suffix_text' => 'KI-generiert',
            'alt_suffix_text_partial' => 'Mit KI bearbeitet',
            // Write IPTC DigitalSourceType into every image size (T22).
            'write_iptc' => true,
        ];
    }

    /**
     * Cleans raw form input. Unknown keys are dropped, invalid values fall back to the default.
     * Checkboxes that are missing in the form count as "off".
     *
     * @param mixed $input
     * @return array{overlay: bool, overlay_position: string, overlay_color: string, alt_suffix: bool, alt_suffix_text: string, alt_suffix_text_partial: string, write_iptc: bool}
     */
    public static function sanitize($input): array
    {
        $defaults = self::defaults();
        if (!is_array($input)) {
            return $defaults;
        }

        $position = isset($input['overlay_position']) && is_string($input['overlay_position'])
            ? $input['overlay_position']
            : '';
        if (!in_array($position, self::POSITIONS, true)) {
            $position = $defaults['overlay_position'];
        }

        $color = isset($input['overlay_color']) && is_string($input['overlay_color'])
            ? $input['overlay_color']
            : '';
        if (!in_array($color, self::COLORS, true)) {
            $color = $defaults['overlay_color'];
        }

        return [
            'overlay' => self::flag($input, 'overlay'),
            'overlay_position' => $position,
            'overlay_color' => $color,
            'alt_suffix' => self::flag($input, 'alt_suffix'),
            'alt_suffix_text' => self::text($input, 'alt_suffix_text', $defaults['alt_suffix_text']),
            'alt_suffix_text_partial' => self::text($input, 'alt_suffix_text_partial', $defaults['alt_suffix_text_partial']),
            'write_iptc' => self::flag($input, 'write_iptc'),
        ];
    }

    /**
     * Stored options merged over the defaults.
     *
     * @return array{overlay: bool, overlay_position: string, overlay_color: string, alt_suffix: bool, alt_suffix_text: string, alt_suffix_text_partial: string, write_iptc: bool}
     */
    public static function get(): array
    {
        $stored = get_option(self::OPTION, null);
        if (!is_array($stored)) {
            return self::defaults();
        }
        // Stored values were sanitized on save; sanitize again so old or broken rows stay safe.
        return self::sanitize(array_merge(self::defaults(), $stored));
    }

    /**
     * @param array<mixed> $input
     */
    private static function flag(array $input, string $key): bool
    {
        if (!isset($input[$key])) {
            return false;
        }
        $value = $input[$key];
        return $value === true || $value === 1 || $value === '1' || $value === 'on';
    }

    /**
     * @param array<mixed> $input
     */
    private static function text(array $input, string $key, string $default): string
    {
        $text = isset($input[$key]) && is_string($input[$key]) ? self::cleanText($input[$key]) : '';
        return $text === '' ? $default : $text;
    }

    private static function cleanText(string $text): string
    {
        // No tags, no control characters, collapsed whitespace, limited length.
        $text = strip_tags($text);
        $text = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text);
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        if (function_exists('mb_substr')) {
            return mb_substr($text, 0, self::MAX_ALT_SUFFIX, 'UTF-8');
        }
        return substr($text, 0, self::MAX_ALT_SUFFIX);
    }
}
