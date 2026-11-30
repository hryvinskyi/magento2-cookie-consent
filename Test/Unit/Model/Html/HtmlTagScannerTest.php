<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Html;

use Hryvinskyi\CookieConsent\Model\Html\AttributeQuote;
use Hryvinskyi\CookieConsent\Model\Html\HtmlTagInterface;
use Hryvinskyi\CookieConsent\Model\Html\HtmlTagScanner;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\HtmlTagFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The scanner reports the script and frame start tags a browser reads as tags, with exact byte ranges, and nothing
 * a browser reads as text or a comment
 */
class HtmlTagScannerTest extends TestCase
{
    public function testItReportsScriptsAndFramesInDocumentOrderWithTheirExactRanges(): void
    {
        $html = '<p>a</p><script src="/a.js"></script><div><IFRAME SRC=\'https://v.example/e\'></iframe></div>'
            . '<script>run();</script>';

        $tags = $this->scan($html);

        self::assertSame(['script', 'iframe', 'script'], $this->names($tags));
        self::assertSame('<script src="/a.js">', $this->bytes($html, $tags[0]));
        self::assertSame("<IFRAME SRC='https://v.example/e'>", $this->bytes($html, $tags[1]));
        self::assertSame('<script>', $this->bytes($html, $tags[2]));
        self::assertSame('run();', $this->text($html, $tags[2]));
        self::assertSame('', $this->text($html, $tags[0]));
        self::assertSame(strpos($html, '<script') + 7, $tags[0]->getNameEnd());
    }

    public function testByteRangesStayExactAfterMultiByteText(): void
    {
        $html = '<p>Ціна — 10 €, 東京 🍣</p><script src="x.js"></script><iframe src="y"></iframe>';

        $tags = $this->scan($html);

        self::assertSame(strpos($html, '<script'), $tags[0]->getStart());
        self::assertSame(strpos($html, '<iframe'), $tags[1]->getStart());
        self::assertSame('<iframe src="y">', $this->bytes($html, $tags[1]));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function commentedMarkup(): array
    {
        return [
            'a comment' => ['<!-- <script src="a.js"></script> -->'],
            'a comment holding an opening script tag only' => ['<!--<script src="a.js">-->'],
            'a conditional comment' => ['<!--[if lt IE 9]><script src="html5shiv.js"></script><![endif]-->'],
            'a comment ended by --!>' => ['<!-- x --!><!-- <iframe src="e"> -->'],
            'an empty comment <!-->' => ['<!--><!-- <script> -->'],
            'an empty comment <!--->' => ['<!---><!-- <script> -->'],
            'dashes inside a comment' => ['<!-- a -- b --- <script src=x> -- -->'],
            'a processing instruction' => ['<?xml version="1.0"?>'],
            'a doctype' => ['<!DOCTYPE html>'],
        ];
    }

    #[DataProvider('commentedMarkup')]
    public function testCommentsAndDeclarationsAreSkipped(string $markup): void
    {
        $html = $markup . '<script src="after.js"></script>';

        $tags = $this->scan($html);

        self::assertSame(['script'], $this->names($tags));
        self::assertSame('<script src="after.js">', $this->bytes($html, $tags[0]));
    }

    public function testAScriptRevealedToEveryBrowserBetweenConditionalMarkersIsReported(): void
    {
        $html = '<![if !IE]><script src="modern.js"></script><![endif]>';

        self::assertSame('<script src="modern.js">', $this->bytes($html, $this->scan($html)[0]));
    }

    public function testAScriptsTextRunsToTheFirstClosingTagInAnyLetterCase(): void
    {
        $html = '<script>var t = "<script src=\'inner.js\'><iframe src=x>";</SCRIPT >'
            . '<script>a = "</scripts>" + "</script"</script' . "\t" . '><iframe src="after"></iframe>';

        $tags = $this->scan($html);

        self::assertSame(['script', 'script', 'iframe'], $this->names($tags));
        self::assertSame('var t = "<script src=\'inner.js\'><iframe src=x>";', $this->text($html, $tags[0]));
        self::assertSame('a = "</scripts>" + "</script"', $this->text($html, $tags[1]));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function textElements(): array
    {
        return [
            'style' => ['<style>/* <script src="a.js"></script> */ a{b:c}</style>'],
            'textarea' => ['<textarea><script src="a.js"></script><iframe src="b"></textarea>'],
            'title' => ['<TITLE>Shop <script src="a.js"></script></Title>'],
            'xmp' => ['<xmp><script src="a.js"></script></xmp>'],
            'noembed' => ['<noembed><iframe src="b"></noembed>'],
            'noframes' => ['<noframes><iframe src="b"></noframes>'],
        ];
    }

    #[DataProvider('textElements')]
    public function testTheContentOfTextElementsIsSkipped(string $markup): void
    {
        $html = $markup . '<script src="after.js"></script>';

        self::assertSame(['script'], $this->names($this->scan($html)));
    }

    public function testAFramesContentIsTextToo(): void
    {
        $html = '<iframe src="a"><script src="inside.js"></script></iframe><script src="b.js"></script>';

        $tags = $this->scan($html);

        self::assertSame(['iframe', 'script'], $this->names($tags));
        self::assertSame('<script src="inside.js"></script>', $this->text($html, $tags[0]));
    }

    public function testAttributesInEveryQuotingAndLetterCase(): void
    {
        $html = '<script SRC="a.js" Async data-x=\'1 > 2\' defer crossorigin=anonymous nonce = "n0nce"'
            . ' integrity="sha384-abc" empty="" data-e=></script>';

        $attributes = $this->scan($html)[0]->getAttributes();

        self::assertSame(
            [
                ['src', 'a.js', AttributeQuote::Double],
                ['async', '', AttributeQuote::Absent],
                ['data-x', '1 > 2', AttributeQuote::Single],
                ['defer', '', AttributeQuote::Absent],
                ['crossorigin', 'anonymous', AttributeQuote::Unquoted],
                ['nonce', 'n0nce', AttributeQuote::Double],
                ['integrity', 'sha384-abc', AttributeQuote::Double],
                ['empty', '', AttributeQuote::Double],
                ['data-e', '', AttributeQuote::Unquoted],
            ],
            array_map(
                static fn (array $attribute): array => [$attribute['name'], $attribute['value'], $attribute['quote']],
                $attributes
            )
        );
        self::assertSame('SRC="a.js"', $this->range($html, $attributes[0]['start'], $attributes[0]['end']));
        self::assertSame('SRC', $this->range($html, $attributes[0]['start'], $attributes[0]['nameEnd']));
        self::assertSame('nonce = "n0nce"', $this->range($html, $attributes[5]['start'], $attributes[5]['end']));
        self::assertSame('crossorigin=anonymous', $this->range($html, $attributes[4]['start'], $attributes[4]['end']));
        self::assertSame('Async', $this->range($html, $attributes[1]['start'], $attributes[1]['end']));
        self::assertSame('data-e=', $this->range($html, $attributes[8]['start'], $attributes[8]['end']));
    }

    public function testASlashBeforeTheEndAndBetweenAttributes(): void
    {
        $html = '<iframe src="a"/></iframe><script/src="b.js" / async /></script><script src=c.js/></script>';

        $tags = $this->scan($html);

        self::assertSame('<iframe src="a"/>', $this->bytes($html, $tags[0]));
        self::assertSame('b.js', $tags[1]->attribute('src'));
        self::assertTrue($tags[1]->has('async'));
        self::assertSame('c.js/', $tags[2]->attribute('src'), 'An unquoted value takes the slash.');
    }

    public function testTheFirstOfTwoAttributesOfOneNameIsTheOneRead(): void
    {
        $tag = $this->scan('<iframe src="first" SRC="second"></iframe>')[0];

        self::assertSame('first', $tag->attribute('src'));
        self::assertCount(2, $tag->getAttributes());
        self::assertNull($tag->attribute('data-consent-category'));
        self::assertFalse($tag->has('data-consent-category'));
    }

    public function testAnEndTagWithAQuotedGreaterThanSignEndsAfterIt(): void
    {
        $html = '<div></div title=">"><script src="a.js"></script>';

        self::assertSame(['script'], $this->names($this->scan($html)));
    }

    public function testALessThanSignThatOpensNothingIsText(): void
    {
        $html = 'a < b <3 <> </> </ 1> <=<script src="a.js"></script>';

        $tags = $this->scan($html);

        self::assertSame('<script src="a.js">', $this->bytes($html, $tags[0]));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unterminated(): array
    {
        return [
            'a start tag' => ['<div class="x"'],
            'a quoted value' => ['<div title=\'<script src="a.js"></script><iframe src="b"></iframe>'],
            'a comment' => ['<!-- <script src="a.js"></script><iframe src="b"></iframe>'],
            'a bogus comment' => ['<!DOCTYPE html <script src="a.js"></script'],
            'an end tag' => ['</div title="<script src=a.js></script>'],
            'a style' => ['<style>a{}<script src="a.js"></script><iframe src="b"></iframe>'],
            'plaintext' => ['<plaintext><script src="a.js"></script><iframe src="b"></iframe>'],
        ];
    }

    #[DataProvider('unterminated')]
    public function testMarkupThatNeverEndsEndsTheScan(string $markup): void
    {
        $html = '<script src="before.js"></script>' . $markup;

        $tags = $this->scan($html);

        self::assertSame(['script'], $this->names($tags), 'Nothing after the malformed markup is reported.');
        self::assertSame('<script src="before.js">', $this->bytes($html, $tags[0]));
    }

    public function testAScriptWithoutAnEndTagIsReportedWithItsTextToTheEndAndEndsTheScan(): void
    {
        $html = '<p>x</p><script src="last.js">tail <iframe src="never">';

        $tags = $this->scan($html);

        self::assertSame(['script'], $this->names($tags));
        self::assertSame('tail <iframe src="never">', $this->text($html, $tags[0]));
    }

    public function testRealWorldFragments(): void
    {
        $loader = '<script>!function(w,d){var s=d.createElement("script");s.async=true;'
            . 's.src="https://tracker.example/t.js";d.head.appendChild(s);'
            . 'd.write(\'<script src="https://tracker.example/w.js"><\/script>\');}(window,document);</script>';
        $jsonLd = '<script type="application/ld+json">{"@type":"Product","name":"<b>"}</script>';
        $template = '<script type="text/x-magento-template" id="tpl"><iframe src="<%- url %>"></iframe></script>';
        $init = '<script type="text/x-magento-init">{"*":{"Magento_Ui/js/core/app":{}}}</script>';
        $noscript = '<noscript><img src="https://pixel.example/p.gif" alt=""/>'
            . '<iframe src="https://tags.example/ns.html" height="0"></iframe></noscript>';
        $html = '<html><head>' . $loader . $jsonLd . '</head><body>' . $template . $init . $noscript . '</body></html>';

        $tags = $this->scan($html);

        self::assertSame(['script', 'script', 'script', 'script', 'iframe'], $this->names($tags));
        self::assertStringEndsWith('}(window,document);', $this->text($html, $tags[0]));
        self::assertSame('application/ld+json', $tags[1]->attribute('type'));
        self::assertSame('<iframe src="<%- url %>"></iframe>', $this->text($html, $tags[2]));
        self::assertSame('https://tags.example/ns.html', $tags[4]->attribute('src'));
    }

    public function testAnEmptyDocumentAndOneWithoutMarkupReportNothing(): void
    {
        self::assertSame([], $this->scan(''));
        self::assertSame([], $this->scan('plain text, no markup at all'));
        self::assertSame([], $this->scan('<'));
        self::assertSame([], $this->scan('<script'));
    }

    /**
     * @param string $html
     * @return list<HtmlTagInterface>
     */
    private function scan(string $html): array
    {
        return (new HtmlTagScanner(new HtmlTagFactoryFake()))->scan($html);
    }

    /**
     * @param list<HtmlTagInterface> $tags
     * @return list<string>
     */
    private function names(array $tags): array
    {
        return array_map(static fn (HtmlTagInterface $tag): string => $tag->getName(), $tags);
    }

    private function bytes(string $html, HtmlTagInterface $tag): string
    {
        return $this->range($html, $tag->getStart(), $tag->getEnd());
    }

    private function text(string $html, HtmlTagInterface $tag): string
    {
        $start = $tag->getTextStart();
        $end = $tag->getTextEnd();
        self::assertNotNull($start);
        self::assertNotNull($end);

        return $this->range($html, $start, $end);
    }

    private function range(string $html, int $start, int $end): string
    {
        return substr($html, $start, $end - $start);
    }
}
