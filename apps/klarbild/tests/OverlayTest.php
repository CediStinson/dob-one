<?php

use Klarbild\Front\Overlay;
use Klarbild\Media\Status;
use Klarbild\Settings;
use PHPUnit\Framework\TestCase;

final class OverlayTest extends TestCase
{
    private const IMG = '<img width="800" height="600" src="https://example.test/a.jpg" class="wp-image-7" alt="Team am See">';

    protected function setUp(): void
    {
        klarbild_wp_reset();
        $GLOBALS['klarbild_wp']['is_admin'] = false;
        klarbild_wp_post(7, 'image/jpeg');
        update_post_meta(7, Status::META_STATUS, 'ai');
        klarbild_wp_post(8, 'image/jpeg');
        update_post_meta(8, Status::META_STATUS, 'ai_partial');
        klarbild_wp_post(9, 'image/jpeg');
        update_post_meta(9, Status::META_STATUS, 'unclear');
        klarbild_wp_post(10, 'image/jpeg');
        update_post_meta(10, Status::META_STATUS, 'none');
    }

    private function options(array $o): void
    {
        $GLOBALS['klarbild_wp']['options'][Settings::OPTION] = Settings::sanitize($o + ['overlay' => '1']);
    }

    private static function attachment(int $id): object
    {
        return (object) ['ID' => $id];
    }

    public function testHooksAreRegistered(): void
    {
        foreach (['wp_get_attachment_image', 'wp_get_attachment_image_attributes', 'wp_content_img_tag', 'render_block_core/cover'] as $hook) {
            $this->assertArrayHasKey($hook, $GLOBALS['klarbild_wp']['filters']);
        }
        $this->assertArrayHasKey('wp_enqueue_scripts', $GLOBALS['klarbild_wp']['actions']);
    }

    public function testOnlyAiAndPartialGetALabel(): void
    {
        $this->assertSame('ai', Overlay::statusFor(7));
        $this->assertSame('ai_partial', Overlay::statusFor(8));
        $this->assertSame(null, Overlay::statusFor(9), 'unclear needs a person');
        $this->assertSame(null, Overlay::statusFor(10));
        $this->assertSame(null, Overlay::statusFor(0));
        $this->assertSame(null, Overlay::statusFor(404));
    }

    public function testContentImageIsWrappedWithLabel(): void
    {
        $html = Overlay::filterContentImg(self::IMG, 'the_content', 7);
        $this->assertStringContainsString('<span class="klarbild"><img data-klarbild="1" width="800"', $html);
        $this->assertStringContainsString('class="klarbild__label klarbild__label--bottom-right klarbild__label--black"', $html);
        $this->assertStringContainsString('role="img" aria-label="AI-generated image"', $html);
        $this->assertMatchesRegularExpression('#>KI</span></span>$#', $html);
        $this->assertStringContainsString('alt="Team am See"', $html, 'alt note is off by default');
    }

    public function testPartialHasOwnDescription(): void
    {
        $html = Overlay::filterContentImg(str_replace('wp-image-7', 'wp-image-8', self::IMG), 'the_content', 8);
        $this->assertStringContainsString('aria-label="Image edited with AI"', $html);
        $this->assertStringContainsString('>KI</span>', $html, 'label is always "KI"');
    }

    public function testNoLabelForOtherStatuses(): void
    {
        foreach ([9, 10, 0] as $id) {
            $this->assertSame(self::IMG, Overlay::filterContentImg(self::IMG, 'the_content', $id));
            $this->assertSame(self::IMG, Overlay::filterAttachmentImage(self::IMG, $id, 'large'));
        }
    }

    public function testPositionAndColorFromSettings(): void
    {
        $this->options(['overlay_position' => 'top-left', 'overlay_color' => 'white-50']);
        $html = Overlay::filterContentImg(self::IMG, 'the_content', 7);
        $this->assertStringContainsString('klarbild__label--top-left klarbild__label--white-50', $html);
    }

    public function testOverlaySwitchedOff(): void
    {
        $this->options(['overlay' => '']);
        $this->assertSame(self::IMG, Overlay::filterContentImg(self::IMG, 'the_content', 7));
        $this->assertSame(self::IMG, Overlay::filterAttachmentImage(self::IMG, 7, 'large'));
        Overlay::enqueue();
        $this->assertSame([], $GLOBALS['klarbild_wp']['styles']);
    }

    public function testStylesheetIsEnqueuedWhenOn(): void
    {
        Overlay::enqueue();
        $this->assertSame(
            'https://example.test/wp-content/plugins/klarbild/assets/klarbild.css',
            $GLOBALS['klarbild_wp']['styles'][Overlay::HANDLE]
        );
        $this->assertTrue(is_readable(dirname(__DIR__) . '/assets/klarbild.css'));
    }

    public function testNothingInAdmin(): void
    {
        $GLOBALS['klarbild_wp']['is_admin'] = true;
        $this->options(['alt_suffix' => '1']);
        $this->assertSame(self::IMG, Overlay::filterContentImg(self::IMG, 'the_content', 7));
        $this->assertSame(self::IMG, Overlay::filterAttachmentImage(self::IMG, 7, 'large'));
        $attr = ['alt' => 'Team'];
        $this->assertSame($attr, Overlay::filterAttributes($attr, self::attachment(7), 'large'));
    }

    public function testFeedsGetAltNoteButNoOverlay(): void
    {
        $GLOBALS['klarbild_wp']['is_feed'] = true;
        $this->options(['alt_suffix' => '1']);
        $html = Overlay::filterContentImg(self::IMG, 'the_content', 7);
        $this->assertStringNotContainsString('klarbild__label', $html);
        $this->assertStringContainsString('alt="Team am See (KI-generiert)"', $html);
    }

    public function testNoDoubleLabel(): void
    {
        $once = Overlay::filterAttachmentImage(self::IMG, 7, 'large');
        $img = substr($once, strlen('<span class="klarbild">'), strpos($once, '<span class="klarbild__label') - strlen('<span class="klarbild">'));
        $this->assertStringContainsString('data-klarbild', $img);
        // Same image again through the content filter (gallery shortcode case).
        $this->assertSame($img, Overlay::filterContentImg($img, 'the_content', 7));
        $this->assertSame($once, Overlay::wrap($once, 'ai', Settings::get()));
        $this->assertSame(1, substr_count($once, 'role="img"'));
    }

    public function testSmallImagesAndIconsAreSkipped(): void
    {
        $small = '<img width="64" height="64" src="a.jpg" class="wp-image-7" alt="">';
        $this->assertSame($small, Overlay::filterContentImg($small, 'the_content', 7));
        $this->assertSame(self::IMG, Overlay::filterAttachmentImage(self::IMG, 7, 'thumbnail', true));
        $noSize = '<img src="a.jpg" class="wp-image-7" alt="x">';
        $this->assertStringContainsString('klarbild__label', Overlay::filterContentImg($noSize, 'the_content', 7));
    }

    public function testCoverBackgroundIsNotWrapped(): void
    {
        $bg = '<img class="wp-block-cover__image-background wp-image-7" alt="" src="a.jpg" data-object-fit="cover">';
        $this->assertSame($bg, Overlay::filterContentImg($bg, 'the_content', 7));
    }

    public function testOnlySingleImgTagsAreWrapped(): void
    {
        $linked = '<a href="x"><img src="a.jpg" alt=""></a>';
        $this->assertSame($linked, Overlay::wrap($linked, 'ai', Settings::get()));
        $this->assertSame('', Overlay::filterContentImg('', 'the_content', 7));
        $this->assertSame(null, Overlay::filterContentImg(null, 'the_content', 7));
    }

    public function testFullWidthImageGetsBlockWrapper(): void
    {
        $img = '<img src="a.jpg" class="wp-image-7" alt="" style="aspect-ratio:16/9;object-fit:cover;width:100%">';
        $this->assertStringContainsString('<span class="klarbild klarbild--block">', Overlay::filterContentImg($img, 'the_content', 7));
        $img2 = '<img src="a.jpg" class="wp-image-7" alt="" style="max-width:100%">';
        $this->assertStringContainsString('<span class="klarbild">', Overlay::filterContentImg($img2, 'the_content', 7));
    }

    public function testCoverBlockGetsLabelInside(): void
    {
        $cover = '<div class="wp-block-cover"><span class="wp-block-cover__background"></span><img class="wp-block-cover__image-background wp-image-7" src="a.jpg" alt=""><div class="wp-block-cover__inner-container"><p>Hallo</p></div></div>';
        $html = Overlay::filterCover($cover, ['blockName' => 'core/cover', 'attrs' => ['id' => 7]]);
        $this->assertStringContainsString('<div class="wp-block-cover"><span class="klarbild__label klarbild__label--bottom-right klarbild__label--black klarbild__label--cover"', $html);
        $this->assertSame(1, substr_count(Overlay::filterCover($html, ['attrs' => ['id' => 7]]), 'klarbild__label--cover'));
        $this->assertSame($cover, Overlay::filterCover($cover, ['attrs' => ['id' => 10]]));
        $this->assertSame($cover, Overlay::filterCover($cover, ['attrs' => []]));
    }

    public function testCoverWithFeaturedImage(): void
    {
        $GLOBALS['klarbild_wp']['thumbnail'] = 8;
        $cover = '<div class="wp-block-cover"><div class="wp-block-cover__inner-container"></div></div>';
        $html = Overlay::filterCover($cover, ['attrs' => ['useFeaturedImage' => true]]);
        $this->assertStringContainsString('aria-label="Image edited with AI"', $html);
    }

    public function testThemeCanSwitchOffSingleImages(): void
    {
        $GLOBALS['klarbild_wp']['filter_values']['klarbild_show_label'] = static function ($show, $id, $context) {
            return $context !== 'attachment';
        };
        $this->assertSame(self::IMG, Overlay::filterAttachmentImage(self::IMG, 7, 'large'));
        $this->assertStringContainsString('klarbild__label', Overlay::filterContentImg(self::IMG, 'the_content', 7));
    }

    public function testLabelTextIsEscaped(): void
    {
        $GLOBALS['klarbild_wp']['filter_values']['klarbild_label_text'] = '<script>alert(1)</script>';
        $html = Overlay::filterContentImg(self::IMG, 'the_content', 7);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testAltNoteForAttachmentImages(): void
    {
        $this->options(['alt_suffix' => '1']);
        $this->assertSame('Team (KI-generiert)', Overlay::filterAttributes(['alt' => 'Team'], self::attachment(7), 'large')['alt']);
        $this->assertSame('Team (Mit KI bearbeitet)', Overlay::filterAttributes(['alt' => 'Team'], self::attachment(8), 'large')['alt']);
        $this->assertSame('Team', Overlay::filterAttributes(['alt' => 'Team'], self::attachment(9), 'large')['alt']);
        $this->assertSame('', Overlay::filterAttributes(['alt' => ''], self::attachment(7), 'large')['alt'], 'decorative stays empty');
        $this->assertSame('x', Overlay::filterAttributes('x', self::attachment(7), 'large'));
    }

    public function testAltNoteOffByDefault(): void
    {
        $this->assertSame('Team', Overlay::filterAttributes(['alt' => 'Team'], self::attachment(7), 'large')['alt']);
    }

    public function testAltNoteIsNotDoubled(): void
    {
        $this->assertSame('Bild (KI-generiert)', Overlay::appendNote('Bild (KI-generiert)', 'KI-generiert'));
        $this->assertSame('KI-Generiert: Hund', Overlay::appendNote('KI-Generiert: Hund', 'KI-generiert'));
        $this->assertSame('  ', Overlay::appendNote('  ', 'KI-generiert'));
        $this->assertSame('Hund', Overlay::appendNote('Hund', ''));
    }

    public function testAltNoteInContentTagKeepsEscaping(): void
    {
        $this->options(['alt_suffix' => '1', 'alt_suffix_text' => 'Mit "KI" & Co']);
        $tag = '<img src="a.jpg" class="wp-image-7" alt="Tom &amp; Jerry &quot;live&quot;">';
        $html = Overlay::appendNoteToTag($tag, Settings::get()['alt_suffix_text']);
        $this->assertSame('<img src="a.jpg" class="wp-image-7" alt="Tom &amp; Jerry &quot;live&quot; (Mit &quot;KI&quot; &amp; Co)">', $html);
        $single = "<img src='a.jpg' alt='Hund'>";
        $this->assertSame('<img src=\'a.jpg\' alt="Hund (X)">', Overlay::appendNoteToTag($single, 'X'));
        $none = '<img src="a.jpg">';
        $this->assertSame($none, Overlay::appendNoteToTag($none, 'X'));
        $this->assertSame('<img data-alt="x" alt="y (X)">', Overlay::appendNoteToTag('<img data-alt="x" alt="y">', 'X'));
    }

    public function testCssCoversAllSettings(): void
    {
        $css = (string) file_get_contents(dirname(__DIR__) . '/assets/klarbild.css');
        foreach (array_merge(Settings::POSITIONS, Settings::COLORS) as $variant) {
            if ($variant === 'black') {
                continue; // default style of .klarbild__label
            }
            $this->assertStringContainsString('.klarbild__label--' . $variant . ' {', $css);
        }
        $this->assertStringContainsString('pointer-events: none', $css);
        $this->assertStringNotContainsString('http', $css, 'no external resources');
    }
}
