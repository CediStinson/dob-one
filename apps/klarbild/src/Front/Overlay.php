<?php
/**
 * Visible "KI" label on AI images as HTML (no change to the image file), plus the optional
 * alt text note. Works on images in post content (wp_content_img_tag), on images rendered with
 * wp_get_attachment_image (featured images, galleries, most themes) and on the cover block.
 *
 * Label style follows docs/04-label-spec.md (variant "Kurz": square badge, text "KI").
 *
 * @package Klarbild
 */

namespace Klarbild\Front;

use Klarbild\Media\Status;
use Klarbild\Settings;

if (!defined('ABSPATH')) {
    exit;
}

final class Overlay
{
    public const HANDLE = 'klarbild';

    /** Images smaller than this (width or height attribute, px) get no label: icons, avatars. */
    public const MIN_SIZE = 96;

    /** Statuses that get a label. "unclear" is only a hint and needs a person to decide. */
    private const LABELED = ['ai', 'ai_partial'];

    public static function register(): void
    {
        add_action('wp_enqueue_scripts', [self::class, 'enqueue']);
        add_filter('wp_get_attachment_image_attributes', [self::class, 'filterAttributes'], 20, 3);
        add_filter('wp_get_attachment_image', [self::class, 'filterAttachmentImage'], 20, 5);
        add_filter('wp_content_img_tag', [self::class, 'filterContentImg'], 20, 3);
        add_filter('render_block_core/cover', [self::class, 'filterCover'], 20, 2);
    }

    public static function enqueue(): void
    {
        if (!Settings::get()['overlay']) {
            return;
        }
        wp_enqueue_style(self::HANDLE, plugins_url('assets/klarbild.css', KLARBILD_FILE), [], KLARBILD_VERSION);
    }

    /**
     * Status that needs a label, or null.
     */
    public static function statusFor(int $id): ?string
    {
        if ($id <= 0) {
            return null;
        }
        $status = Status::get($id)['status'];
        return in_array($status, self::LABELED, true) ? $status : null;
    }

    /**
     * Alt text for images from wp_get_attachment_image (before WordPress escapes it).
     *
     * @param mixed $attr
     * @param mixed $attachment
     * @param mixed $size
     * @return mixed
     */
    public static function filterAttributes($attr, $attachment = null, $size = null)
    {
        if (!is_array($attr) || is_admin() || !is_object($attachment) || !isset($attachment->ID)) {
            return $attr;
        }
        $status = self::statusFor((int) $attachment->ID);
        $settings = Settings::get();
        if ($status === null || !$settings['alt_suffix'] || !isset($attr['alt']) || !is_string($attr['alt'])) {
            return $attr;
        }
        $attr['alt'] = self::appendNote($attr['alt'], self::note($status, $settings));
        return $attr;
    }

    /**
     * Label around images from wp_get_attachment_image (featured images, galleries, themes).
     *
     * @param mixed $html
     * @param mixed $id
     * @param mixed $size
     * @param mixed $icon
     * @param mixed $attr
     * @return mixed
     */
    public static function filterAttachmentImage($html, $id = 0, $size = '', $icon = false, $attr = [])
    {
        if (!is_string($html) || $html === '' || $icon || !self::overlayActive()) {
            return $html;
        }
        $status = self::statusFor((int) $id);
        if ($status === null || !self::wanted((int) $id, 'attachment')) {
            return $html;
        }
        return self::wrap($html, $status, Settings::get());
    }

    /**
     * Images in post content (classic editor, image and gallery blocks). WordPress passes the
     * attachment ID it found in the "wp-image-123" class.
     *
     * @param mixed $tag
     * @param mixed $context
     * @param mixed $id
     * @return mixed
     */
    public static function filterContentImg($tag, $context = '', $id = 0)
    {
        if (!is_string($tag) || $tag === '' || is_admin()) {
            return $tag;
        }
        $status = self::statusFor((int) $id);
        if ($status === null) {
            return $tag;
        }
        $settings = Settings::get();
        if ($settings['alt_suffix']) {
            $tag = self::appendNoteToTag($tag, self::note($status, $settings));
        }
        if (self::overlayActive() && self::wanted((int) $id, 'content')) {
            $tag = self::wrap($tag, $status, $settings);
        }
        return $tag;
    }

    /**
     * Cover block: the image is a background, so the label goes into the block itself.
     *
     * @param mixed $content
     * @param mixed $block
     * @return mixed
     */
    public static function filterCover($content, $block = [])
    {
        if (!is_string($content) || $content === '' || !is_array($block) || !self::overlayActive()) {
            return $content;
        }
        if (strpos($content, 'klarbild__label') !== false) {
            return $content;
        }
        $attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : [];
        $id = isset($attrs['id']) ? (int) $attrs['id'] : 0;
        if (!empty($attrs['useFeaturedImage']) && function_exists('get_post_thumbnail_id')) {
            $id = (int) get_post_thumbnail_id();
        }
        $status = self::statusFor($id);
        if ($status === null || !self::wanted($id, 'cover')) {
            return $content;
        }
        $label = self::label($status, Settings::get(), 'klarbild__label--cover');
        $result = preg_replace_callback(
            '/^(\s*<div\b[^>]*>)/',
            static function (array $m) use ($label): string {
                return $m[1] . $label;
            },
            $content,
            1
        );
        return is_string($result) ? $result : $content;
    }

    /**
     * Wraps one <img> tag with the label. Returns the input unchanged if it is not a single
     * image, is already labeled, is a cover background or is too small.
     *
     * @param array{overlay_position: string, overlay_color: string} $settings
     */
    public static function wrap(string $html, string $status, array $settings): string
    {
        if (!preg_match('/^\s*<img\b[^>]*>\s*$/i', $html)) {
            return $html;
        }
        if (stripos($html, 'data-klarbild') !== false || strpos($html, 'wp-block-cover__image-background') !== false) {
            return $html;
        }
        foreach (['width', 'height'] as $dimension) {
            $value = self::attribute($html, $dimension);
            if ($value !== null && ctype_digit($value) && (int) $value < self::MIN_SIZE) {
                return $html;
            }
        }
        $img = (string) preg_replace('/^(\s*<img)\b/i', '$1 data-klarbild="1"', $html, 1);
        $classes = 'klarbild';
        $style = self::attribute($html, 'style');
        if ($style !== null && preg_match('/(^|;)\s*width\s*:\s*100%/i', $style)) {
            // Image is meant to fill its container (e.g. image block with aspect ratio).
            $classes .= ' klarbild--block';
        }
        return '<span class="' . esc_attr($classes) . '">' . $img . self::label($status, $settings) . '</span>';
    }

    /**
     * @param array{overlay_position: string, overlay_color: string} $settings
     */
    public static function label(string $status, array $settings, string $extraClass = ''): string
    {
        $text = (string) apply_filters('klarbild_label_text', 'KI', $status);
        $title = $status === 'ai_partial'
            ? __('Image edited with AI', 'klarbild')
            : __('AI-generated image', 'klarbild');
        $classes = 'klarbild__label klarbild__label--' . $settings['overlay_position']
            . ' klarbild__label--' . $settings['overlay_color']
            . ($extraClass !== '' ? ' ' . $extraClass : '');
        return '<span class="' . esc_attr($classes) . '" role="img" aria-label="' . esc_attr($title) . '"'
            . ' title="' . esc_attr($title) . '">' . esc_html($text) . '</span>';
    }

    /**
     * @param array{alt_suffix_text: string, alt_suffix_text_partial: string} $settings
     */
    public static function note(string $status, array $settings): string
    {
        return $status === 'ai_partial' ? $settings['alt_suffix_text_partial'] : $settings['alt_suffix_text'];
    }

    /**
     * Appends the note to a non-empty alt text. An empty alt marks a decorative image and stays
     * empty; the visible label carries its own aria-label. No double note.
     */
    public static function appendNote(string $alt, string $note): string
    {
        $trimmed = trim($alt);
        if ($trimmed === '' || $note === '') {
            return $alt;
        }
        $has = function_exists('mb_stripos') ? mb_stripos($trimmed, $note, 0, 'UTF-8') : stripos($trimmed, $note);
        if ($has !== false) {
            return $alt;
        }
        return $trimmed . ' (' . $note . ')';
    }

    /** Same as appendNote, on the escaped alt attribute of an <img> tag. */
    public static function appendNoteToTag(string $tag, string $note): string
    {
        $result = preg_replace_callback(
            '/(\salt\s*=\s*)(?:"([^"]*)"|\'([^\']*)\')/i',
            static function (array $m) use ($note): string {
                $raw = isset($m[3]) && $m[3] !== '' ? $m[3] : $m[2];
                $alt = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                return $m[1] . '"' . esc_attr(self::appendNote($alt, $note)) . '"';
            },
            $tag,
            1
        );
        return is_string($result) ? $result : $tag;
    }

    private static function overlayActive(): bool
    {
        if (is_admin() || (function_exists('is_feed') && is_feed())) {
            // No stylesheet in feeds and the admin; the alt note still applies to feeds.
            return false;
        }
        return Settings::get()['overlay'];
    }

    /** Themes can switch the label off for single images or places. */
    private static function wanted(int $id, string $context): bool
    {
        return (bool) apply_filters('klarbild_show_label', true, $id, $context);
    }

    private static function attribute(string $tag, string $name): ?string
    {
        if (preg_match('/\s' . preg_quote($name, '/') . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $tag, $m)) {
            if (isset($m[3]) && $m[3] !== '') {
                return $m[3];
            }
            if (isset($m[2]) && $m[2] !== '') {
                return $m[2];
            }
            return $m[1];
        }
        return null;
    }
}
