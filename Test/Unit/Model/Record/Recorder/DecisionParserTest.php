<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;
use Hryvinskyi\CookieConsent\Model\Record\ConsentDecision;
use Hryvinskyi\CookieConsent\Model\Record\DecisionParser;
use Hryvinskyi\CookieConsent\Model\Record\PagePath;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\DecisionField;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\InvalidDecisionFieldException;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\ParsedDecisionFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Parsing a decision body: each field's refusals, by name and never by value, in the body's key order
 *
 * @phpstan-type Fields array{
 *     consentId?: string,
 *     replacesId?: string|null,
 *     method?: string,
 *     codes?: array<string>,
 *     revision?: int,
 *     decidedAt?: int,
 *     policyHash?: string,
 *     source?: string,
 *     page?: string
 * }
 */
class DecisionParserTest extends TestCase
{
    private const ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';
    private const OTHER_ID = '7c9e6679-7425-40de-944b-e07fc1f90ae7';
    private const HASH = 'a3f1c2d4e5b6978812ab34cd56ef7890a1b2c3d4e5f60718293a4b5c6d7e8f90';

    public function testAValidBodyComesBackAsItsCheckedValues(): void
    {
        $parsed = $this->parser()->parse(
            $this->decision(['replacesId' => self::OTHER_ID, 'source' => 'preferences', 'page' => '/women.html'])
        );

        self::assertSame(self::ID, $parsed->getConsentId());
        self::assertSame(self::OTHER_ID, $parsed->getReplacesId());
        self::assertSame(DecisionMethod::Custom, $parsed->getMethod());
        self::assertSame(['necessary', 'statistics'], $parsed->getCodes());
        self::assertSame(7, $parsed->getRevision());
        self::assertSame(1794528000, $parsed->getDecidedAt());
        self::assertSame(self::HASH, $parsed->getPolicyHash());
        self::assertSame(DecisionSource::Preferences, $parsed->getSource());
        self::assertSame('/women.html', $parsed->getPage());
    }

    public function testABodyThatReplacesNoConsentHasNone(): void
    {
        self::assertNull($this->parser()->parse($this->decision())->getReplacesId());
    }

    public function testEveryMethodIsTaken(): void
    {
        foreach (DecisionMethod::cases() as $method) {
            $parsed = $this->parser()->parse($this->decision(['method' => $method->value]));

            self::assertSame($method, $parsed->getMethod());
        }
    }

    public function testThirtyTwoDistinctCodesAreTaken(): void
    {
        $codes = array_map(static fn (int $i): string => 'code_' . $i, range(1, 32));

        self::assertSame($codes, $this->parser()->parse($this->decision(['codes' => $codes]))->getCodes());
    }

    public function testTheBoundsOfTheRevisionAndTheDecidedTimeAreTaken(): void
    {
        $low = $this->parser()->parse($this->decision(['revision' => 1, 'decidedAt' => 1000000000]));
        $high = $this->parser()->parse($this->decision(['revision' => 999999999, 'decidedAt' => 9999999999]));

        self::assertSame([1, 1000000000], [$low->getRevision(), $low->getDecidedAt()]);
        self::assertSame([999999999, 9999999999], [$high->getRevision(), $high->getDecidedAt()]);
    }

    /**
     * @param Fields $fields
     * @param DecisionField $field
     * @param string $value the refused value as text, which no message may contain; empty when there is none
     */
    #[DataProvider('refusals')]
    public function testAWrongFieldIsRefusedByItsNameWithoutItsValue(
        array $fields,
        DecisionField $field,
        string $value
    ): void {
        try {
            $this->parser()->parse($this->decision($fields));
            self::fail('The body was taken.');
        } catch (InvalidDecisionFieldException $e) {
            self::assertSame($field, $e->getField());
            self::assertStringContainsString($field->value, $e->getMessage());
            if ($value !== '') {
                self::assertStringNotContainsString($value, $e->getMessage());
            }
        }
    }

    /**
     * @return array<string, array{Fields, DecisionField, string}>
     */
    public static function refusals(): array
    {
        $uuidV1 = '3f2b8a5e-9c1d-1e7a-b1f0-2d6c8e4a7b90';
        $tooMany = array_map(static fn (int $i): string => 'code_' . $i, range(1, 33));
        $upperId = strtoupper(self::ID);
        $upperOther = strtoupper(self::OTHER_ID);
        $upperHash = strtoupper(self::HASH);
        $shortHash = substr(self::HASH, 1);
        $longHash = self::HASH . 'a';
        $notHex = str_repeat('g', 64);
        $consentId = DecisionField::ConsentId;
        $replacesId = DecisionField::ReplacesId;
        $method = DecisionField::Method;
        $codes = DecisionField::Codes;
        $revision = DecisionField::Revision;
        $decidedAt = DecisionField::DecidedAt;
        $hash = DecisionField::PolicyHash;

        return [
            'an empty consent id' => [['consentId' => ''], $consentId, ''],
            'a consent id that is no UUID' => [['consentId' => 'visitor-42'], $consentId, 'visitor-42'],
            'an upper-case consent id' => [['consentId' => $upperId], $consentId, $upperId],
            'a consent id of another UUID version' => [['consentId' => $uuidV1], $consentId, $uuidV1],
            'a consent id with a line break after it' => [['consentId' => self::ID . "\n"], $consentId, self::ID],
            'an empty replaced consent' => [['replacesId' => ''], $replacesId, ''],
            'a replaced consent that is no UUID' => [['replacesId' => 'earlier'], $replacesId, 'earlier'],
            'a consent that replaces itself' => [['replacesId' => self::ID], $replacesId, self::ID],
            'an upper-case replaced consent' => [['replacesId' => $upperOther], $replacesId, $upperOther],
            'an empty method' => [['method' => ''], $method, ''],
            'an unknown method' => [['method' => 'accept_everything'], $method, 'accept_everything'],
            'a method in capitals' => [['method' => 'ACCEPT_ALL'], $method, 'ACCEPT_ALL'],
            'no codes' => [['codes' => []], $codes, ''],
            'thirty-three codes' => [['codes' => $tooMany], $codes, 'code_33'],
            'a code twice' => [['codes' => ['necessary', 'necessary']], $codes, 'necessary'],
            'a code outside the grammar' => [['codes' => ['necessary', 'Ad Tracking']], $codes, 'Ad Tracking'],
            'a code with a line break after it' => [['codes' => ["necessary\n"]], $codes, 'necessary'],
            'codes keyed by name' => [['codes' => ['first' => 'necessary']], $codes, 'first'],
            'revision zero' => [['revision' => 0], $revision, ''],
            'a negative revision' => [['revision' => -4], $revision, '-4'],
            'a revision past the largest' => [['revision' => 1000000000], $revision, '1000000000'],
            'a decided time of zero' => [['decidedAt' => 0], $decidedAt, ''],
            'a decided time of nine digits' => [['decidedAt' => 999999999], $decidedAt, '999999999'],
            'a decided time of eleven digits' => [['decidedAt' => 10000000000], $decidedAt, '10000000000'],
            'decided in milliseconds' => [['decidedAt' => 1794528000123], $decidedAt, '1794528000123'],
            'an empty hash' => [['policyHash' => ''], $hash, ''],
            'an upper-case hash' => [['policyHash' => $upperHash], $hash, $upperHash],
            'a hash one character short' => [['policyHash' => $shortHash], $hash, $shortHash],
            'a hash one character long' => [['policyHash' => $longHash], $hash, $longHash],
            'a hash that is not hexadecimal' => [['policyHash' => $notHex], $hash, $notHex],
        ];
    }

    public function testEverySourceTheStorefrontSendsIsKept(): void
    {
        foreach (DecisionSource::cases() as $source) {
            $parsed = $this->parser()->parse($this->decision(['source' => $source->value]));

            self::assertSame($source, $parsed->getSource());
        }
    }

    /**
     * @param string $source
     */
    #[DataProvider('unknownSources')]
    public function testASourceTheServerDoesNotKnowIsKeptAsUnknownNotRefused(string $source): void
    {
        $parsed = $this->parser()->parse($this->decision(['source' => $source]));

        self::assertSame(DecisionSource::Unknown, $parsed->getSource());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unknownSources(): array
    {
        return [
            'none sent' => [''],
            'a word the server does not know' => ['footer'],
            'a known word in capitals' => ['BANNER'],
            'a known word with a space after it' => ['banner '],
        ];
    }

    public function testADecisionSentWithoutSourceOrPageHasAnUnknownSourceAndNoPage(): void
    {
        $parsed = $this->parser()->parse($this->decision());

        self::assertSame(DecisionSource::Unknown, $parsed->getSource());
        self::assertSame('', $parsed->getPage());
    }

    /**
     * @param string $page
     */
    #[DataProvider('paths')]
    public function testAPathIsKept(string $page): void
    {
        self::assertSame($page, $this->parser()->parse($this->decision(['page' => $page]))->getPage());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function paths(): array
    {
        return [
            'the home page' => ['/'],
            'a category page' => ['/women/tops.html'],
            'a path with letters beyond ASCII' => ['/über-uns/café'],
            'a path of exactly 255 bytes' => ['/' . str_repeat('a', 254)],
        ];
    }

    /**
     * @param string $page
     */
    #[DataProvider('notPaths')]
    public function testAPageThatIsNotABarePathIsDroppedNotRefused(string $page): void
    {
        self::assertSame('', $this->parser()->parse($this->decision(['page' => $page]))->getPage());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function notPaths(): array
    {
        return [
            'a query string' => ['/checkout?email=jane@example.com'],
            'a fragment' => ['/account#token=abc'],
            'a line break' => ["/cart\nSet-Cookie: x"],
            'a tab' => ["/cart\tpage"],
            'a delete character' => ["/cart\x7f"],
            'a control character past ASCII' => ["/cart\u{0085}"],
            'two hundred and fifty-six bytes' => ['/' . str_repeat('a', 255)],
            'invalid UTF-8' => ["/caf\xe9"],
            'no leading slash' => ['women/tops.html'],
            'a whole address' => ['https://shop.example/women.html'],
        ];
    }

    public function testASourceOrPageNeverStopsAnOtherwiseValidDecision(): void
    {
        $parsed = $this->parser()->parse($this->decision(['source' => "\0", 'page' => "?\0"]));

        self::assertSame(self::ID, $parsed->getConsentId());
    }

    public function testTheFirstWrongFieldInTheBodysOrderIsTheOneRefused(): void
    {
        try {
            $this->parser()->parse($this->decision(['method' => 'nothing', 'consentId' => 'x', 'policyHash' => '']));
            self::fail('The body was taken.');
        } catch (InvalidDecisionFieldException $e) {
            self::assertSame(DecisionField::ConsentId, $e->getField());
        }
    }

    /**
     * A decision body: a valid one with some fields replaced
     *
     * @param Fields $fields
     * @return ConsentDecision
     */
    private function decision(array $fields = []): ConsentDecision
    {
        return new ConsentDecision(
            $fields['consentId'] ?? self::ID,
            array_key_exists('replacesId', $fields) ? $fields['replacesId'] : null,
            $fields['method'] ?? 'custom',
            $fields['codes'] ?? ['necessary', 'statistics'],
            $fields['revision'] ?? 7,
            $fields['decidedAt'] ?? 1794528000,
            $fields['policyHash'] ?? self::HASH,
            $fields['source'] ?? '',
            $fields['page'] ?? ''
        );
    }

    private function parser(): DecisionParser
    {
        return new DecisionParser(
            new ConsentIdGrammar(),
            new CategoryCodeGrammar(),
            new SnapshotHash(),
            new ParsedDecisionFactoryFake(),
            new PagePath()
        );
    }
}
