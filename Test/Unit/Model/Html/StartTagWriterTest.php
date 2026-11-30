<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Html;

use Hryvinskyi\CookieConsent\Model\Html\AttributeText;
use Hryvinskyi\CookieConsent\Model\Html\HtmlTagInterface;
use Hryvinskyi\CookieConsent\Model\Html\HtmlTagScanner;
use Hryvinskyi\CookieConsent\Model\Html\StartTagWriter;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\HtmlTagFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * A start tag is written anew from its own bytes: attributes added after the name, named ranges replaced, the rest
 * copied; attribute text is decoded the way a browser reads it and escaped for a double-quoted value
 */
class StartTagWriterTest extends TestCase
{
    public function testItAddsAfterTheNameAndReplacesOnlyTheNamedRanges(): void
    {
        $html = '<p>before</p><iframe src="a" title=\'t\'/></iframe>';
        $tag = $this->tag($html);
        $src = $tag->getAttributes()[0];

        self::assertSame(
            '<iframe one="1 &lt;&gt; &quot;&#039;&amp;" two="" data-consent-src="a" title=\'t\'/>',
            (new StartTagWriter(new AttributeText()))->write(
                $html,
                $tag,
                ['one' => '1 <> "\'&', 'two' => ''],
                [[$src['start'], $src['nameEnd'], 'data-consent-src']]
            )
        );
    }

    public function testWithNothingToChangeTheTagIsCopiedAsItIs(): void
    {
        $html = '<SCRIPT  src=x.js   async/>';

        self::assertSame($html, (new StartTagWriter(new AttributeText()))->write($html, $this->tag($html), []));
    }

    public function testEditsThatOverlapOrLeaveTheTagAreRefused(): void
    {
        $html = '<script src="a.js" async></script>';
        $tag = $this->tag($html);

        $this->expectException(\LogicException::class);

        (new StartTagWriter(new AttributeText()))->write($html, $tag, [], [[10, 12, 'x'], [11, 13, 'y']]);
    }

    public function testAnEditBeyondTheTagIsRefused(): void
    {
        $html = '<script src="a.js" async></script>';

        $this->expectException(\LogicException::class);

        (new StartTagWriter(new AttributeText()))->write($html, $this->tag($html), [], [[10, 40, 'x']]);
    }

    public function testAttributeTextIsDecodedAsReferencesAndEscapedForADoubleQuotedValue(): void
    {
        $text = new AttributeText();

        self::assertSame(
            'https://a.example/x?a=1&b=2',
            $text->decode('https&colon;&#47;/a&#x2E;example/x?a=1&amp;b=2')
        );
        self::assertSame('no references', $text->decode('no references'));
        self::assertSame('a.b/c', $text->decode('a&#46b&#X2f;c'), 'A numeric reference may lack its semicolon.');
        self::assertSame('&amp &AMP; &#; &#x; &unknown; & ;', $text->decode('&amp &AMP; &#; &#x; &unknown; & ;'));
        self::assertSame("\u{FFFD}\u{FFFD}\u{FFFD}x", $text->decode('&#0;&#xD800;&#x110000;x'));
        self::assertSame('A', $text->decode('&#0000000000065;'), 'Leading zeros do not count.');
        self::assertSame("\u{FFFD}", $text->decode('&#123456789012;'), 'Too many digits name no character.');
        self::assertSame('Video &quot;x&quot; &amp; &lt;b&gt; &#039;y&#039;', $text->escape('Video "x" & <b> \'y\''));
        self::assertTrue(mb_check_encoding($text->escape("a\xffb"), 'UTF-8'));
        self::assertSame('Ціна 🍣', $text->escape('Ціна 🍣'));
    }

    private function tag(string $html): HtmlTagInterface
    {
        $tags = (new HtmlTagScanner(new HtmlTagFactoryFake()))->scan($html);
        self::assertNotSame([], $tags);

        return $tags[0];
    }
}
