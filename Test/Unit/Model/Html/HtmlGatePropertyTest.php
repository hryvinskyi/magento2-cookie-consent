<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Html;

use Hryvinskyi\CookieConsent\Model\Html\AttributeText;
use Hryvinskyi\CookieConsent\Model\Html\EmbedTagGate;
use Hryvinskyi\CookieConsent\Model\Html\HtmlGate;
use Hryvinskyi\CookieConsent\Model\Html\HtmlTagInterface;
use Hryvinskyi\CookieConsent\Model\Html\HtmlTagScanner;
use Hryvinskyi\CookieConsent\Model\Html\ScriptTagGate;
use Hryvinskyi\CookieConsent\Model\Html\StartTagWriter;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\HtmlTagFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\RuleSetFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Properties that hold for any document, generated from markup fragments and hostile shapes: with no rule matching
 * the output is the input byte for byte; with every candidate matching, only reported start tags change and every
 * byte between them is kept; ranges are ordered and inside the document; a large hostile document is read in time
 * proportional to its length
 */
class HtmlGatePropertyTest extends TestCase
{
    /** Markup pieces the generated documents are made of: well formed, broken and plain text */
    private const FRAGMENTS = [
        '<script>', '</script>', '<script src="https://a.example/x.js">', '<SCRIPT SRC=//b.example/y.js async>',
        '<script type="module">', '<script type="application/json">', '<script type=text/plain>', '<script/',
        '<iframe src="https://v.example/e">', '<iframe src=\'x\' src=y>', '</iframe>', '<iframe', '<noscript>',
        '<!--', '-->', '--!>', '<!-->', '<!', '<?', '</', '</>', '<', '>', '/>', '/', '=', '"', "'", ' ', "\t", "\n",
        'src=', 'type=', 'data-consent-category="necessary"', 'nonce=abc', '<style>', '</style>', '<textarea>',
        '</textarea>', '<title>', '</TITLE>', '<plaintext>', '<div class="a>b">', '</div title=">">', '&amp;',
        '&#46;', 'é', '東', '🍣', "\0", "\xff", 'text', 'run();', '</script', '<![CDATA[', ']]>', '<svg>',
    ];

    /**
     * The state of the documents' generator: one seed gives the same documents on every run
     *
     * @var int
     */
    private int $state = 1;

    public function testWithNoRuleMatchingEveryGeneratedDocumentIsReturnedByteForByte(): void
    {
        $this->state = 20261113;
        for ($run = 0; $run < 1500; ++$run) {
            $html = $this->generated();

            self::assertSame($html, $this->gate()->gate($html, new RuleSetFake()), 'Document: ' . bin2hex($html));
        }
    }

    public function testReportedRangesAreOrderedDisjointAndInsideTheDocument(): void
    {
        $this->state = 4021;
        for ($run = 0; $run < 1500; ++$run) {
            $html = $this->generated();
            $cursor = 0;
            foreach ($this->scanner()->scan($html) as $tag) {
                self::assertGreaterThanOrEqual($cursor, $tag->getStart());
                self::assertLessThan($tag->getEnd(), $tag->getNameEnd());
                self::assertLessThanOrEqual(strlen($html), $tag->getEnd());
                self::assertSame('<', $html[$tag->getStart()]);
                self::assertSame('>', $html[$tag->getEnd() - 1]);
                self::assertSame($tag->getName(), strtolower(substr($html, $tag->getStart() + 1, $tag->getNameEnd()
                    - $tag->getStart() - 1)));
                $cursor = $tag->getTextEnd() ?? $tag->getEnd();
                self::assertLessThanOrEqual(strlen($html), $cursor);
            }
        }
    }

    public function testWithEveryCandidateMatchingOnlyStartTagsChangeAndNothingElseIsDroppedOrDuplicated(): void
    {
        $this->state = 77;
        for ($run = 0; $run < 1500; ++$run) {
            $html = $this->generated();
            $gated = $this->gate()->gate($html, new RuleSetFake('marketing', 'Label "x"'));
            $before = $this->scanner()->scan($html);
            $after = $this->scanner()->scan($gated);

            self::assertCount(count($before), $after, 'Document: ' . bin2hex($html));
            self::assertSame($this->between($html, $before), $this->between($gated, $after));
            foreach ($after as $index => $tag) {
                $original = substr($html, $before[$index]->getStart(), $before[$index]->getEnd()
                    - $before[$index]->getStart());
                $written = substr($gated, $tag->getStart(), $tag->getEnd() - $tag->getStart());
                self::assertTrue(
                    $written === $original || $tag->attribute('data-consent-category') === 'marketing',
                    'A changed tag carries the category: ' . $written
                );
            }
        }
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function hostileDocuments(): array
    {
        $size = 300000;

        return [
            'less-than signs' => [str_repeat('<', $size)],
            'open tags' => [str_repeat('<a ', intdiv($size, 3))],
            'comment openers' => [str_repeat('<!--', intdiv($size, 4))],
            'dashes in one comment' => ['<!--' . str_repeat('-', $size)],
            'end tag openers' => [str_repeat('</', intdiv($size, 2))],
            'an unterminated quote' => ['<script src="' . str_repeat('x', $size)],
            'an unterminated script' => ['<script>' . str_repeat('</scrip', intdiv($size, 7))],
            'nested elements' => [str_repeat('<div>', intdiv($size, 5))],
            'scripts' => [str_repeat('<script src="https://a.example/x.js"></script>', intdiv($size, 47))],
            'attributes' => ['<script ' . str_repeat('a=b ', intdiv($size, 4)) . '>'],
            'bogus comments' => [str_repeat('<!x', intdiv($size, 3))],
        ];
    }

    #[DataProvider('hostileDocuments')]
    public function testAHostileDocumentIsReadQuicklyAndKeptAsItIs(string $html): void
    {
        $started = hrtime(true);
        $gated = $this->gate()->gate($html, new RuleSetFake());
        $elapsed = (hrtime(true) - $started) / 1e9;

        self::assertSame($html, $gated);
        self::assertLessThan(2.0, $elapsed, 'A 300 KB document is read in well under two seconds.');
    }

    /**
     * A document of up to 60 random fragments
     *
     * @return string
     */
    private function generated(): string
    {
        $html = '';
        $count = $this->next(60);
        for ($i = 0; $i < $count; ++$i) {
            $html .= self::FRAGMENTS[$this->next(count(self::FRAGMENTS) - 1)];
        }

        return $html;
    }

    /**
     * The next number from 0 to the given one, from a 32-bit xorshift generator
     *
     * @param int $max
     * @return int
     */
    private function next(int $max): int
    {
        $x = $this->state;
        $x ^= ($x << 13) & 0xFFFFFFFF;
        $x ^= $x >> 17;
        $x ^= ($x << 5) & 0xFFFFFFFF;
        $this->state = $x & 0xFFFFFFFF;

        return $this->state % ($max + 1);
    }

    /**
     * The bytes outside the reported start tags, piece by piece
     *
     * @param string $html
     * @param list<HtmlTagInterface> $tags
     * @return list<string>
     */
    private function between(string $html, array $tags): array
    {
        $pieces = [];
        $cursor = 0;
        foreach ($tags as $tag) {
            $pieces[] = substr($html, $cursor, $tag->getStart() - $cursor);
            $cursor = $tag->getEnd();
        }
        $pieces[] = substr($html, $cursor);

        return $pieces;
    }

    private function scanner(): HtmlTagScanner
    {
        return new HtmlTagScanner(new HtmlTagFactoryFake());
    }

    private function gate(): HtmlGate
    {
        $text = new AttributeText();
        $writer = new StartTagWriter($text);

        return new HtmlGate($this->scanner(), [
            'script' => new ScriptTagGate($text, $writer),
            'iframe' => new EmbedTagGate($text, $writer),
        ]);
    }
}
