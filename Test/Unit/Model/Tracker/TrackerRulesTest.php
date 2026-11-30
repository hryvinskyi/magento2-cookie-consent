<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerRules;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every reason a save or a delete of a tracker is refused for, which reason wins when two rules are broken at
 * once, and what a required tracker may still change
 */
class TrackerRulesTest extends TestCase
{
    private const STORES = [0, 1, 2];

    #[DataProvider('validSaves')]
    public function testAValidSaveIsAllowed(TrackerFake $tracker, ?TrackerFake $stored): void
    {
        self::assertNull($this->saveReason($tracker, $stored));
    }

    /**
     * @return array<string, array{0: TrackerFake, 1: TrackerFake|null}>
     */
    public static function validSaves(): array
    {
        return [
            'a manual tracker without any text' => [self::manual(), null],
            'a wildcard pattern with three wildcards' => [self::manual('_a*_*b*c'), null],
            'a pattern of 128 characters' => [self::manual(str_repeat('p', 128)), null],
            'a tracker of an inactive category' => [self::manual()->setCategoryCode('dormant'), null],
            'a tracker in the essential category' => [self::manual()->setCategoryCode('necessary'), null],
            'a catalogue tracker with phrases, not reviewed' => [
                new TrackerFake(origin: TrackerInterface::ORIGIN_CATALOG, reviewed: false, purposePhrase: 'Counts'),
                null,
            ],
            'an advisor proposal with confidence 0' => [self::proposed(0.0), null],
            'an advisor proposal with confidence 1' => [self::proposed(1.0), null],
            'a provider of exactly 100 characters, surrounded by spaces' => [
                self::manual()->setProvider('  ' . str_repeat('n', 100) . "\t"),
                null,
            ],
            'a provider of 100 multibyte characters' => [self::manual()->setProvider(str_repeat('ü', 100)), null],
            'a provider address in https' => [
                self::manual()->setProvider('Counter', 'https://counter.example/privacy?lang=en#cookies'),
                null,
            ],
            'a provider address with an upper-case scheme' => [
                self::manual()->setProvider('Counter', 'HTTPS://counter.example/privacy'),
                null,
            ],
            'a provider address of exactly 1024 characters' => [
                self::manual()->setProvider('Counter', self::url(1024)),
                null,
            ],
            'a purpose of exactly 1000 characters with line feeds' => [
                self::manual()->setText(0, str_repeat('p', 998) . "\n.", ''),
                null,
            ],
            'a retention of exactly 100 characters' => [self::manual()->setText(1, '', str_repeat('r', 100)), null],
            'texts for the default and two stores' => [
                self::manual()->setText(0, 'Counts visits', '1 year')
                    ->setText(1, 'Zählt', '1 Jahr')
                    ->setText(2, 'x', ''),
                null,
            ],
            'an unchanged stored tracker' => [self::stored(), self::stored()],
            'a stored tracker moved to another category' => [
                self::stored()->setCategoryCode('marketing'),
                self::stored(),
            ],
            'a stored tracker with a new pattern' => [self::stored()->setPattern('_other'), self::stored()],
            'a required tracker whose provider and texts change' => [
                self::required()->setProvider('Platform', 'https://platform.example/privacy')
                    ->setText(0, 'Keeps the session', 'Session')
                    ->setText(1, 'Hält die Sitzung', 'Sitzung'),
                self::required(),
            ],
            'a new required tracker in the essential category' => [self::required(), null],
        ];
    }

    #[DataProvider('refusedSaves')]
    public function testASaveIsRefusedForItsReason(
        TrackerRuleReason $reason,
        TrackerFake $tracker,
        ?TrackerFake $stored,
        bool $patternTaken = false
    ): void {
        self::assertSame($reason, $this->saveReason($tracker, $stored, $patternTaken));
    }

    /**
     * @return array<string, array{0: TrackerRuleReason, 1: TrackerFake, 2: TrackerFake|null, 3?: bool}>
     */
    public static function refusedSaves(): array
    {
        return [
            'an empty pattern' => [TrackerRuleReason::PatternInvalid, self::manual(''), null],
            'a pattern with a semicolon' => [TrackerRuleReason::PatternInvalid, self::manual('_a;b'), null],
            'a pattern of 129 characters' => [
                TrackerRuleReason::PatternInvalid,
                self::manual(str_repeat('p', 129)),
                null,
            ],
            'a pattern with four wildcards' => [TrackerRuleReason::PatternInvalid, self::manual('a*b*c*d*'), null],
            'a changed storage kind' => [
                TrackerRuleReason::KindChanged,
                self::stored()->kindAs(StorageKind::LocalStorage),
                self::stored(),
            ],
            'a changed origin' => [
                TrackerRuleReason::OriginChanged,
                self::stored()->originAs(TrackerInterface::ORIGIN_CATALOG),
                self::stored(),
            ],
            'a changed required flag' => [
                TrackerRuleReason::RequiredChanged,
                self::stored()->requiredAs(true)->setCategoryCode('necessary'),
                self::stored()->setCategoryCode('necessary'),
            ],
            'a pattern another tracker of the kind has' => [
                TrackerRuleReason::PatternTaken,
                self::manual(),
                null,
                true,
            ],
            'a category no category has' => [
                TrackerRuleReason::CategoryUnknown,
                self::manual()->setCategoryCode('unknown'),
                null,
            ],
            'a new required tracker outside the essential category' => [
                TrackerRuleReason::RequiredLocked,
                self::required()->setCategoryCode('statistics'),
                null,
            ],
            'a required tracker moved out of the essential category' => [
                TrackerRuleReason::RequiredLocked,
                self::required()->setCategoryCode('marketing'),
                self::required(),
            ],
            'a required tracker with a new pattern' => [
                TrackerRuleReason::RequiredLocked,
                self::required()->setPattern('form_key_2'),
                self::required(),
            ],
            'an origin outside the grammar' => [
                TrackerRuleReason::OriginInvalid,
                new TrackerFake(origin: 'My Advisor', confidence: 0.5),
                null,
            ],
            'an empty origin' => [TrackerRuleReason::OriginInvalid, new TrackerFake(origin: ''), null],
            'a confidence above 1' => [TrackerRuleReason::ConfidenceInvalid, self::proposed(1.001), null],
            'a confidence below 0' => [TrackerRuleReason::ConfidenceInvalid, self::proposed(-0.001), null],
            'a confidence that is not a number' => [TrackerRuleReason::ConfidenceInvalid, self::proposed(NAN), null],
            'an advisor proposal without a confidence' => [
                TrackerRuleReason::ConfidenceInvalid,
                new TrackerFake(origin: 'advisor'),
                null,
            ],
            'a manual tracker with a confidence' => [
                TrackerRuleReason::ConfidenceInvalid,
                new TrackerFake(confidence: 0.9),
                null,
            ],
            'a catalogue tracker with a confidence' => [
                TrackerRuleReason::ConfidenceInvalid,
                new TrackerFake(origin: TrackerInterface::ORIGIN_CATALOG, confidence: 0.9),
                null,
            ],
            'a provider of 101 characters' => [
                TrackerRuleReason::ProviderInvalid,
                self::manual()->setProvider(str_repeat('n', 101)),
                null,
            ],
            'a provider with a line feed' => [
                TrackerRuleReason::ProviderInvalid,
                self::manual()->setProvider("Counter\nInc."),
                null,
            ],
            'a provider that is not UTF-8' => [
                TrackerRuleReason::ProviderInvalid,
                self::manual()->setProvider("Counter\xFF"),
                null,
            ],
            'a provider address in http' => [
                TrackerRuleReason::ProviderUrlInvalid,
                self::manual()->setProvider('Counter', 'http://counter.example/privacy'),
                null,
            ],
            'a relative provider address' => [
                TrackerRuleReason::ProviderUrlInvalid,
                self::manual()->setProvider('Counter', '/privacy'),
                null,
            ],
            'a protocol-relative provider address' => [
                TrackerRuleReason::ProviderUrlInvalid,
                self::manual()->setProvider('Counter', '//counter.example/privacy'),
                null,
            ],
            'a script address' => [
                TrackerRuleReason::ProviderUrlInvalid,
                self::manual()->setProvider('Counter', 'javascript:alert(1)'),
                null,
            ],
            'an https address without a host' => [
                TrackerRuleReason::ProviderUrlInvalid,
                self::manual()->setProvider('Counter', 'https:///privacy'),
                null,
            ],
            'an https address with a space' => [
                TrackerRuleReason::ProviderUrlInvalid,
                self::manual()->setProvider('Counter', 'https://counter.example/pri vacy'),
                null,
            ],
            'a provider address of 1025 characters' => [
                TrackerRuleReason::ProviderUrlInvalid,
                self::manual()->setProvider('Counter', self::url(1025)),
                null,
            ],
            'a text for a store that does not exist' => [
                TrackerRuleReason::TextStore,
                self::manual()->setText(7, 'Counts visits', ''),
                null,
            ],
            'a purpose of 1001 characters' => [
                TrackerRuleReason::PurposeInvalid,
                self::manual()->setText(0, str_repeat('p', 1001), ''),
                null,
            ],
            'a purpose with a carriage return' => [
                TrackerRuleReason::PurposeInvalid,
                self::manual()->setText(0, "First line.\r\nSecond line.", ''),
                null,
            ],
            'a purpose with a C1 control character' => [
                TrackerRuleReason::PurposeInvalid,
                self::manual()->setText(0, "Counts\u{0085}visits", ''),
                null,
            ],
            'a retention of 101 characters' => [
                TrackerRuleReason::RetentionInvalid,
                self::manual()->setText(0, '', str_repeat('r', 101)),
                null,
            ],
            'a retention with a line feed' => [
                TrackerRuleReason::RetentionInvalid,
                self::manual()->setText(0, '', "1\nyear"),
                null,
            ],
        ];
    }

    #[DataProvider('twoBrokenRules')]
    public function testTheEarlierRuleIsTheReasonWhenTwoAreBroken(
        TrackerRuleReason $reason,
        TrackerFake $tracker,
        ?TrackerFake $stored,
        bool $patternTaken = false
    ): void {
        self::assertSame($reason, $this->saveReason($tracker, $stored, $patternTaken));
    }

    /**
     * @return array<string, array{0: TrackerRuleReason, 1: TrackerFake, 2: TrackerFake|null, 3?: bool}>
     */
    public static function twoBrokenRules(): array
    {
        return [
            'pattern invalid before kind changed' => [
                TrackerRuleReason::PatternInvalid,
                self::stored()->setPattern('a=b')->kindAs(StorageKind::Pixel),
                self::stored(),
            ],
            'kind changed before origin changed' => [
                TrackerRuleReason::KindChanged,
                self::stored()->kindAs(StorageKind::Pixel)->originAs('advisor'),
                self::stored(),
            ],
            'origin changed before required changed' => [
                TrackerRuleReason::OriginChanged,
                self::stored()->originAs(TrackerInterface::ORIGIN_CATALOG)->requiredAs(true),
                self::stored(),
            ],
            'required changed before pattern taken' => [
                TrackerRuleReason::RequiredChanged,
                self::stored()->requiredAs(true),
                self::stored(),
                true,
            ],
            'pattern taken before category unknown' => [
                TrackerRuleReason::PatternTaken,
                self::manual()->setCategoryCode('unknown'),
                null,
                true,
            ],
            'category unknown before required locked' => [
                TrackerRuleReason::CategoryUnknown,
                self::required()->setCategoryCode('unknown'),
                null,
            ],
            'required locked before origin invalid' => [
                TrackerRuleReason::RequiredLocked,
                self::required()->setCategoryCode('marketing')->originAs('Not A Code'),
                null,
            ],
            'origin invalid before confidence invalid' => [
                TrackerRuleReason::OriginInvalid,
                new TrackerFake(origin: 'Not A Code', confidence: 2.0),
                null,
            ],
            'confidence invalid before provider invalid' => [
                TrackerRuleReason::ConfidenceInvalid,
                self::proposed(2.0)->setProvider(str_repeat('n', 101)),
                null,
            ],
            'provider invalid before provider address invalid' => [
                TrackerRuleReason::ProviderInvalid,
                self::manual()->setProvider(str_repeat('n', 101), 'http://counter.example'),
                null,
            ],
            'provider address invalid before text store' => [
                TrackerRuleReason::ProviderUrlInvalid,
                self::manual()->setProvider('Counter', 'http://counter.example')->setText(7, 'x', ''),
                null,
            ],
            'text store before purpose invalid' => [
                TrackerRuleReason::TextStore,
                self::manual()->setText(7, str_repeat('p', 1001), ''),
                null,
            ],
            'purpose invalid before retention invalid' => [
                TrackerRuleReason::PurposeInvalid,
                self::manual()->setText(0, str_repeat('p', 1001), str_repeat('r', 101)),
                null,
            ],
            'texts are judged in store-id order' => [
                TrackerRuleReason::RetentionInvalid,
                self::manual()->setText(2, str_repeat('p', 1001), '')->setText(1, '', str_repeat('r', 101)),
                null,
            ],
        ];
    }

    public function testAPatternOutsideTheGrammarKeepsThePatternsOwnReason(): void
    {
        try {
            $this->rules()->assertSavable(self::manual('a**b'), null, false, self::categories(), self::STORES);
            self::fail('A pattern with two wildcards in a row was allowed.');
        } catch (TrackerRuleException $exception) {
            self::assertSame(TrackerRuleReason::PatternInvalid, $exception->getReason());
            self::assertSame(InvalidPatternReason::Wildcards, $exception->getPatternReason());
        }
    }

    public function testAnyOtherReasonCarriesNoPatternReason(): void
    {
        try {
            $this->rules()->assertSavable(self::manual(), null, true, self::categories(), self::STORES);
            self::fail('A taken pattern was allowed.');
        } catch (TrackerRuleException $exception) {
            self::assertSame(TrackerRuleReason::PatternTaken, $exception->getReason());
            self::assertNull($exception->getPatternReason());
        }
    }

    public function testATrackerThatIsNotRequiredMayBeDeleted(): void
    {
        $this->rules()->assertDeletable(self::stored());

        self::assertNull($this->deleteReason(new TrackerFake(origin: 'advisor', confidence: 0.9, reviewed: false)));
    }

    public function testARequiredTrackerIsNeverDeleted(): void
    {
        self::assertSame(TrackerRuleReason::RequiredLocked, $this->deleteReason(self::required()));
    }

    /**
     * A tracker a person typed, with no text
     */
    private static function manual(string $pattern = '_own'): TrackerFake
    {
        return new TrackerFake($pattern);
    }

    /**
     * A stored tracker a person typed
     */
    private static function stored(): TrackerFake
    {
        return new TrackerFake('_own', id: 5);
    }

    /**
     * A stored catalogue tracker the platform cannot work without
     */
    private static function required(): TrackerFake
    {
        return new TrackerFake(
            'form_key',
            categoryCode: 'necessary',
            required: true,
            origin: TrackerInterface::ORIGIN_CATALOG,
            purposePhrase: 'Protects forms',
            id: 9
        );
    }

    /**
     * An advisor's proposal declared automatically
     */
    private static function proposed(float $confidence): TrackerFake
    {
        return new TrackerFake(origin: 'advisor', confidence: $confidence, reviewed: false);
    }

    /**
     * An https address of exactly this many characters
     */
    private static function url(int $length): string
    {
        $prefix = 'https://counter.example/';

        return $prefix . str_repeat('a', $length - strlen($prefix));
    }

    /**
     * The stored categories: the essential one, two others, and an inactive one
     *
     * @return list<CategoryInterface>
     */
    private static function categories(): array
    {
        return [
            CategoryFake::shipped('necessary', true),
            CategoryFake::shipped('statistics'),
            CategoryFake::shipped('marketing'),
            CategoryFake::shipped('dormant')->setActive(false),
        ];
    }

    private function saveReason(
        TrackerInterface $tracker,
        ?TrackerInterface $stored,
        bool $patternTaken = false
    ): ?TrackerRuleReason {
        try {
            $this->rules()->assertSavable($tracker, $stored, $patternTaken, self::categories(), self::STORES);
        } catch (TrackerRuleException $exception) {
            return $exception->getReason();
        }

        return null;
    }

    private function deleteReason(TrackerInterface $tracker): ?TrackerRuleReason
    {
        try {
            $this->rules()->assertDeletable($tracker);
        } catch (TrackerRuleException $exception) {
            return $exception->getReason();
        }

        return null;
    }

    private function rules(): TrackerRules
    {
        return new TrackerRules(new TrackerPatternFactoryFake(), new CategoryCodeGrammar());
    }
}
