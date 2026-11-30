<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Document;

use Hryvinskyi\CookieConsent\Api\Data\AskAgain;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Api\Data\RecordCategoryStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordDetailInterface;
use Hryvinskyi\CookieConsent\Api\Data\ShownBannerInterface;
use Hryvinskyi\CookieConsent\Model\Document\DecisionWording;
use Hryvinskyi\CookieConsent\Model\Document\LabelTranslatorInterface;
use Hryvinskyi\CookieConsent\Model\Document\RecordSheet;
use Hryvinskyi\CookieConsent\Model\Document\TimeFormatterInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake\LabelsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake\RecordingWriter;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake\SheetLineFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake\StoreFactsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake\TimesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Detail\Fake\RecordDetailFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\ConsentRecordFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\Ids;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A record's sheet as a writer receives it: every block in reading order, labels worded through the translator,
 * times through the formatter, the store's and the visitor's texts as stored, and never the address or user agent
 */
class RecordSheetTest extends TestCase
{
    /** 13 November 2026, 20:41:55 UTC */
    private const DECIDED = 1794602515;
    private const RECORDED = self::DECIDED + 2;
    /** 2 November 2026, 08:00:00 UTC */
    private const RAISED = 1793606400;
    /** 15 November 2026, 10:00:00 UTC */
    private const NOW = 1794736800;
    private const YEAR = 31536000;
    private const HASH = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';
    private const MESSAGE = 'Necessary cookies make the shop work. With your permission we also use cookies.';
    private const USER_AGENT = 'Mozilla/5.0 (SheetProbe) Gecko/20100101';
    private const ADDRESS = '203.0.113.0';

    /**
     * @var RecordDetailFactoryFake
     */
    private RecordDetailFactoryFake $details;

    protected function setUp(): void
    {
        $this->details = new RecordDetailFactoryFake();
    }

    public function testAnAcceptedRecordReadsFromTopToBottom(): void
    {
        $record = $this->record(DecisionMethod::AcceptAll, ['necessary', 'preferences', 'marketing']);

        self::assertSame([
            'heading:Consent record',
            'pair:Consent ID|' . Ids::of(1),
            'pair:Store|Luma Store',
            "pair:Choice|Accept all\nChosen on 13 November 2026, 21:41:55 (UTC+1)",
            'heading:Categories',
            'pair:Necessary|Always on',
            'pair:Preferences|Allowed',
            'pair:Marketing|Allowed',
            'heading:Details',
            'pair:Made in|Banner',
            'pair:Page|/bags.html',
            'pair:Store view|English (en_GB)',
            'pair:Revision|4, in force since 2 November 2026',
            'pair:Asked again|On 13 November 2027, or when the revision is raised',
            'pair:Record deleted|On 12 November 2028',
            'heading:What the visitor was shown',
            'pair:Title|We use cookies',
            'pair:Message|' . self::MESSAGE,
            'pair:Buttons|Accept all, Reject all, Let me choose',
            'paragraph:The declaration listed 17 trackers in 4 categories.',
            'paragraph:This document was made on 15 November 2026, 11:00:00 (UTC+1).',
        ], $this->draw($this->detail($record)));
    }

    /**
     * @return array<string, array{DecisionMethod, string}>
     */
    public static function methods(): array
    {
        return [
            'accept all' => [DecisionMethod::AcceptAll, "Accept all\nChosen on 13 November 2026, 21:41:55 (UTC+1)"],
            'own choice' => [DecisionMethod::Custom, "Own choice\nChosen on 13 November 2026, 21:41:55 (UTC+1)"],
            'reject all' => [DecisionMethod::RejectAll, "Reject all\nChosen on 13 November 2026, 21:41:55 (UTC+1)"],
            'privacy signal' => [
                DecisionMethod::PrivacySignal,
                "Privacy signal\nApplied on 13 November 2026, 21:41:55 (UTC+1)",
            ],
            'withdrawn' => [DecisionMethod::Withdraw, "Withdrawn\nWithdrawn on 13 November 2026, 21:41:55 (UTC+1)"],
        ];
    }

    #[DataProvider('methods')]
    public function testEachMethodIsWordedWithItsOwnSentence(DecisionMethod $method, string $choice): void
    {
        $calls = $this->draw($this->detail($this->record($method, ['necessary'])));

        self::assertContains('pair:Choice|' . $choice, $calls);
    }

    /**
     * @return array<string, array{DecisionSource, string}>
     */
    public static function sources(): array
    {
        return [
            'banner' => [DecisionSource::Banner, 'Banner'],
            'settings' => [DecisionSource::Preferences, 'Cookie settings'],
            'declaration' => [DecisionSource::Declaration, 'Declaration page'],
            'embed' => [DecisionSource::Embed, 'Embed placeholder'],
            'signal' => [DecisionSource::Signal, 'Browser signal'],
            'script' => [DecisionSource::Api, 'Page script'],
            'unknown' => [DecisionSource::Unknown, 'Unknown'],
        ];
    }

    #[DataProvider('sources')]
    public function testEachSourceIsWordedAsWhereTheChoiceWasMade(DecisionSource $source, string $word): void
    {
        $record = $this->record(DecisionMethod::RejectAll, ['necessary'], source: $source);

        self::assertContains('pair:Made in|' . $word, $this->draw($this->detail($record)));
    }

    public function testAWithdrawnRecordShowsTheHistoryOfItsIdOldestFirst(): void
    {
        $accepted = $this->record(
            DecisionMethod::AcceptAll,
            ['necessary', 'preferences', 'marketing'],
            id: 2,
            decidedAt: 1794474843,
            page: '/'
        );
        $own = $this->record(
            DecisionMethod::Custom,
            ['necessary', 'preferences'],
            id: 3,
            decidedAt: 1794598200,
            source: DecisionSource::Preferences,
            page: '/bags/field-satchel.html'
        );
        $withdrawn = $this->record(
            DecisionMethod::Withdraw,
            ['necessary'],
            id: 4,
            source: DecisionSource::Declaration,
            page: '/cookie-policy'
        );
        $detail = $this->detail($withdrawn, askAgain: AskAgain::NextVisit, history: [$accepted, $own, $withdrawn]);

        $calls = $this->draw($detail);

        self::assertContains("pair:Choice|Withdrawn\nWithdrawn on 13 November 2026, 21:41:55 (UTC+1)", $calls);
        self::assertContains('pair:Asked again|On the next visit', $calls);
        self::assertContains('pair:Made in|Declaration page', $calls);
        self::assertSame([
            'heading:History of this ID',
            "pair:12 November 2026, 10:14:03|Accept all\nIn the banner on /, revision 4",
            "pair:13 November 2026, 20:30:00|Own choice: Preferences\n"
            . 'In the cookie settings on /bags/field-satchel.html, revision 4',
            "pair:13 November 2026, 21:41:55|Withdrawn (this record)\n"
            . 'On the declaration page, /cookie-policy, revision 4',
        ], array_slice($calls, -5, 4));
    }

    public function testAHistoryOfOneRecordIsNotRepeated(): void
    {
        $calls = $this->draw($this->detail($this->record(DecisionMethod::AcceptAll, ['necessary'])));

        self::assertNotContains('heading:History of this ID', $calls);
    }

    public function testAPrivacySignalRecordSaysANoticeWasShownInsteadOfABanner(): void
    {
        $record = $this->record(DecisionMethod::PrivacySignal, ['necessary'], source: DecisionSource::Signal);
        $notice = 'Your browser asked us not to track you, so only necessary cookies are in use.';
        $detail = $this->detail(
            $record,
            askAgain: AskAgain::WhileSignal,
            shown: $this->details->shown(true, true, '', $notice, [], true, 17, 4)
        );

        $calls = $this->draw($detail);

        self::assertContains("pair:Choice|Privacy signal\nApplied on 13 November 2026, 21:41:55 (UTC+1)", $calls);
        self::assertContains('pair:Made in|Browser signal (Global Privacy Control), no banner shown', $calls);
        self::assertContains('pair:Asked again|Not asked while the browser sends the signal', $calls);
        $shownAt = array_search('heading:What the visitor was shown', $calls, true);
        self::assertIsInt($shownAt);
        self::assertSame([
            'paragraph:No banner. A notice instead:',
            'pair:Notice|' . $notice,
            'pair:Buttons|OK, Change',
            'paragraph:The declaration listed 17 trackers in 4 categories.',
        ], array_slice($calls, $shownAt + 1, 4));
    }

    public function testASnapshotWithoutTheBannersWordingSaysItWasNotKept(): void
    {
        $detail = $this->detail(
            $this->record(DecisionMethod::RejectAll, ['necessary']),
            shown: $this->details->shown(false, false, '', '', [], true, 1, 1)
        );

        $calls = $this->draw($detail);

        $shownAt = array_search('heading:What the visitor was shown', $calls, true);
        self::assertIsInt($shownAt);
        self::assertSame([
            'paragraph:The wording shown at this revision was not kept.',
            'paragraph:The declaration listed 1 tracker in 1 category.',
        ], array_slice($calls, $shownAt + 1, 2));
    }

    public function testARecordWhoseSnapshotIsGoneListsTheCodesItGranted(): void
    {
        $detail = $this->details->detail(
            $this->record(DecisionMethod::Custom, ['necessary', 'statistics']),
            false,
            [],
            null,
            AskAgain::Unknown,
            null,
            self::RECORDED + 2 * self::YEAR,
            $this->details->shown(false, false, '', '', [], false, 0, 0),
            []
        );

        $calls = $this->draw($detail);

        $categoriesAt = array_search('heading:Categories', $calls, true);
        self::assertIsInt($categoriesAt);
        self::assertSame([
            'paragraph:The categories of this record’s revision are no longer stored.',
            'pair:Allowed codes|necessary, statistics',
        ], array_slice($calls, $categoriesAt + 1, 2));
        self::assertContains('pair:Revision|4', $calls);
        self::assertContains(
            'pair:Asked again|Not known: the settings of this revision are no longer stored',
            $calls
        );
        self::assertNotContains('paragraph:The declaration listed 0 trackers in 0 categories.', $calls);
    }

    public function testATestModeRecordSaysSoOnItsFirstLine(): void
    {
        $calls = $this->draw($this->detail($this->record(DecisionMethod::AcceptAll, ['necessary'], test: true)));

        self::assertSame('paragraph:Made in test mode: not a visitor’s choice', $calls[0]);
        self::assertSame('heading:Consent record', $calls[1]);
    }

    public function testARecordMadeOnAStoreViewDeletedSinceSaysSo(): void
    {
        $calls = $this->draw(
            $this->detail($this->record(DecisionMethod::AcceptAll, ['necessary'], storeId: 7))
        );

        self::assertContains('pair:Store|Not known', $calls);
        self::assertContains('pair:Store view|Deleted store view (ID 7)', $calls);
    }

    public function testLabelsAreWordedByTheTranslatorAndTheStoresTextsAreNot(): void
    {
        $labels = new LabelsFake([
            'Consent record' => 'Einwilligungsnachweis',
            'Choice' => 'Auswahl',
            'Accept all' => 'Alle akzeptieren',
            'Chosen on %1' => 'Gewählt am %1',
            'Always on' => 'Immer aktiv',
            'Allowed' => 'Erlaubt',
            'Title' => 'Titel',
        ]);
        $categories = [
            $this->details->category('necessary', 'Always on', 'Needed.', true, true),
            $this->details->category('preferences', 'Allowed', 'Remembers.', false, true),
        ];
        $detail = $this->detail(
            $this->record(DecisionMethod::AcceptAll, ['necessary', 'preferences']),
            categories: $categories,
            shown: $this->details->shown(true, false, 'Choice %1', self::MESSAGE, ['A', 'B', 'C'], false, 0, 0)
        );

        $calls = $this->draw($detail, $labels);

        self::assertContains('heading:Einwilligungsnachweis', $calls);
        self::assertContains("pair:Auswahl|Alle akzeptieren\nGewählt am 13 November 2026, 21:41:55 (UTC+1)", $calls);
        self::assertContains('pair:Always on|Immer aktiv', $calls, 'The category name is the store\'s text.');
        self::assertContains('pair:Allowed|Erlaubt', $calls);
        self::assertContains('pair:Titel|Choice %1', $calls, 'The banner\'s title is printed as stored.');
        self::assertNotContains('We use cookies', $labels->asked);
        self::assertNotContains(self::MESSAGE, $labels->asked);
    }

    public function testTimesAreFormattedInTheReadersZone(): void
    {
        $calls = $this->draw(
            $this->detail($this->record(DecisionMethod::AcceptAll, ['necessary'])),
            times: new TimesFake(-5 * 3600, 'UTC-5')
        );

        self::assertContains("pair:Choice|Accept all\nChosen on 13 November 2026, 15:41:55 (UTC-5)", $calls);
        self::assertContains('pair:Revision|4, in force since 2 November 2026', $calls);
        self::assertContains('paragraph:This document was made on 15 November 2026, 05:00:00 (UTC-5).', $calls);
    }

    public function testTheAddressAndTheUserAgentNeverReachTheSheet(): void
    {
        $calls = implode("\n", $this->draw($this->detail($this->record(DecisionMethod::AcceptAll, ['necessary']))));

        self::assertStringNotContainsString('SheetProbe', $calls);
        self::assertStringNotContainsString('203.0.113', $calls);
    }

    /**
     * The writer's calls for the detail's sheet, the reader in UTC+1 unless the test says otherwise
     *
     * @param RecordDetailInterface $detail
     * @param LabelTranslatorInterface|null $labels
     * @param TimeFormatterInterface|null $times
     * @return list<string>
     */
    private function draw(
        RecordDetailInterface $detail,
        ?LabelTranslatorInterface $labels = null,
        ?TimeFormatterInterface $times = null
    ): array {
        $sheet = new RecordSheet(
            new SheetLineFactoryFake(),
            new DecisionWording(),
            new StoreFactsFake(),
            new ClockFake(self::NOW)
        );
        $writer = new RecordingWriter();
        foreach ($sheet->lines($detail, $labels ?? new LabelsFake(), $times ?? new TimesFake()) as $line) {
            $line->drawOn($writer);
        }

        return $writer->calls;
    }

    /**
     * A record of revision 4 with an address and a user agent, which the sheet must leave out
     *
     * @param DecisionMethod $method
     * @param list<string> $codes
     * @param int $id
     * @param int $decidedAt
     * @param DecisionSource $source
     * @param string $page
     * @param bool $test
     * @param int $storeId
     * @return ConsentRecordInterface
     */
    private function record(
        DecisionMethod $method,
        array $codes,
        int $id = 1,
        int $decidedAt = self::DECIDED,
        DecisionSource $source = DecisionSource::Banner,
        string $page = '/bags.html',
        bool $test = false,
        int $storeId = 1
    ): ConsentRecordInterface {
        return (new ConsentRecordFactoryFake())->create(
            Ids::of($id),
            $storeId,
            self::HASH,
            4,
            $method,
            $codes,
            $decidedAt,
            $decidedAt + 2,
            self::USER_AGENT,
            null,
            self::ADDRESS,
            $test,
            $page,
            $source
        );
    }

    /**
     * The detail of a record under a snapshot with four categories, the banner's wording and a declaration
     *
     * @param ConsentRecordInterface $record
     * @param AskAgain $askAgain
     * @param list<RecordCategoryStateInterface>|null $categories
     * @param ShownBannerInterface|null $shown
     * @param list<ConsentRecordInterface>|null $history
     * @return RecordDetailInterface
     */
    private function detail(
        ConsentRecordInterface $record,
        AskAgain $askAgain = AskAgain::At,
        ?array $categories = null,
        ?ShownBannerInterface $shown = null,
        ?array $history = null
    ): RecordDetailInterface {
        $granted = array_flip($record->getGrantedCodes());
        $categories ??= [
            $this->details->category('necessary', 'Necessary', 'Needed.', true, true),
            $this->details->category('preferences', 'Preferences', 'Remembers.', false, isset($granted['preferences'])),
            $this->details->category('marketing', 'Marketing', 'Offers.', false, isset($granted['marketing'])),
        ];

        return $this->details->detail(
            $record,
            true,
            $categories,
            self::RAISED,
            $askAgain,
            $askAgain === AskAgain::At ? $record->getDecidedAt() + self::YEAR : null,
            $record->getRecordedAt() + 2 * self::YEAR,
            $shown ?? $this->details->shown(
                true,
                false,
                'We use cookies',
                self::MESSAGE,
                ['Accept all', 'Reject all', 'Let me choose'],
                true,
                17,
                4
            ),
            $history ?? [$record]
        );
    }
}
