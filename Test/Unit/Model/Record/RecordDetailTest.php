<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record;

use Hryvinskyi\CookieConsent\Api\Data\AskAgain;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\RecordDetailInterface;
use Hryvinskyi\CookieConsent\Model\Record\Detail\ShownWording;
use Hryvinskyi\CookieConsent\Model\Record\RecordDetail;
use Hryvinskyi\CookieConsent\Model\Snapshot\PolicySnapshot;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Detail\Fake\HistoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Detail\Fake\RecordDetailFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Detail\Fake\RecordRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Detail\Fake\StoredSnapshotsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\ConsentRecordFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\Ids;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Purge\Fake\RetentionFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\RevisionDateFake;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Describing a record: its snapshot's categories allowed or not, its revision's date, when the visitor is asked
 * again for each method, when the record is deleted, what the visitor was shown and its history
 */
class RecordDetailTest extends TestCase
{
    private const DECIDED = 1794528000;
    private const RECORDED = 1794528002;
    private const LIFETIME = 31536000;
    private const DAY = 86400;

    /**
     * @var StoredSnapshotsFake
     */
    private StoredSnapshotsFake $snapshots;
    /**
     * @var RecordRepositoryFake
     */
    private RecordRepositoryFake $records;
    /**
     * @var HistoryFake
     */
    private HistoryFake $history;
    /**
     * @var string
     */
    private string $hash;

    protected function setUp(): void
    {
        $this->snapshots = new StoredSnapshotsFake();
        $this->records = new RecordRepositoryFake();
        $this->history = new HistoryFake();
        $this->hash = $this->storeSnapshot($this->document(true));
    }

    /**
     * @return array<string, array{DecisionMethod, AskAgain, bool}>
     */
    public static function askedAgain(): array
    {
        return [
            'accept all asks when the consent expires' => [DecisionMethod::AcceptAll, AskAgain::At, true],
            'reject all asks when the consent expires' => [DecisionMethod::RejectAll, AskAgain::At, true],
            'an own choice asks when the consent expires' => [DecisionMethod::Custom, AskAgain::At, true],
            'a withdrawal asks on the next visit' => [DecisionMethod::Withdraw, AskAgain::NextVisit, false],
            'a privacy signal never asks while it is sent' => [
                DecisionMethod::PrivacySignal,
                AskAgain::WhileSignal,
                false,
            ],
        ];
    }

    #[DataProvider('askedAgain')]
    public function testWhenTheVisitorIsAskedAgainFollowsTheMethod(
        DecisionMethod $method,
        AskAgain $kind,
        bool $hasTime
    ): void {
        $detail = $this->describe($method);

        self::assertSame($kind, $detail->getAskAgain());
        self::assertSame($hasTime ? self::DECIDED + self::LIFETIME : null, $detail->getAskAgainAt());
    }

    #[DataProvider('askedAgain')]
    public function testTheRecordIsDeletedTheRetentionDaysAfterItWasRecordedWhateverTheMethod(
        DecisionMethod $method
    ): void {
        self::assertSame(self::RECORDED + 400 * self::DAY, $this->describe($method, 400)->getDeletedAt());
    }

    public function testWithoutItsSnapshotTheExpiryIsUnknownButAWithdrawalStillAsksNextVisit(): void
    {
        $this->snapshots->policies = [];
        $this->snapshots->snapshots = [];

        $accepted = $this->describe(DecisionMethod::AcceptAll);
        $withdrawn = $this->describe(DecisionMethod::Withdraw);

        self::assertFalse($accepted->hasSnapshot());
        self::assertSame([], $accepted->getCategories());
        self::assertSame(AskAgain::Unknown, $accepted->getAskAgain());
        self::assertNull($accepted->getAskAgainAt());
        self::assertSame(AskAgain::NextVisit, $withdrawn->getAskAgain());
        self::assertFalse($accepted->getShown()->hasWording());
        self::assertFalse($accepted->getShown()->hasDeclaration());
    }

    public function testTheCategoriesAreTheSnapshotsInItsOrderEachAllowedOrNot(): void
    {
        $detail = $this->describe(DecisionMethod::Custom, codes: ['necessary', 'marketing']);

        $states = array_map(
            static fn ($category): array => [
                $category->getCode(),
                $category->getName(),
                $category->isEssential(),
                $category->isAllowed(),
            ],
            $detail->getCategories()
        );
        self::assertTrue($detail->hasSnapshot());
        self::assertSame(
            [
                ['necessary', 'Necessary', true, true],
                ['statistics', 'Statistics', false, false],
                ['marketing', 'Marketing <b>', false, true],
            ],
            $states
        );
        self::assertSame('Ads & offers', $detail->getCategories()[2]->getDescription());
    }

    public function testTheRevisionsDateIsWhenItWasRaisedOrUnknown(): void
    {
        $consentId = $this->stored(DecisionMethod::AcceptAll);
        $raised = $this->detail([1 => '2026-11-02T09:00:00+00:00'])->describe($consentId);
        $unknown = $this->detail()->describe($consentId);

        self::assertSame(strtotime('2026-11-02T09:00:00+00:00'), $raised->getRevisionRaisedAt());
        self::assertNull($unknown->getRevisionRaisedAt());
    }

    public function testTheBannerShownIsItsTitleMessageAndButtonsAsTheStoreWroteThem(): void
    {
        $shown = $this->describe(DecisionMethod::AcceptAll)->getShown();

        self::assertTrue($shown->hasWording());
        self::assertFalse($shown->isSignalNotice());
        self::assertSame('We use <cookies>', $shown->getTitle());
        self::assertSame('Necessary cookies make the shop work.', $shown->getMessage());
        self::assertSame(['Accept all', 'Reject all', 'Let me choose'], $shown->getButtonLabels());
    }

    public function testAPrivacySignalShowedTheNoticeWithoutTitleOrLabels(): void
    {
        $shown = $this->describe(DecisionMethod::PrivacySignal)->getShown();

        self::assertTrue($shown->hasWording());
        self::assertTrue($shown->isSignalNotice());
        self::assertSame('', $shown->getTitle());
        self::assertSame('Your browser asked us not to track you.', $shown->getMessage());
        self::assertSame([], $shown->getButtonLabels());
    }

    public function testTheDeclarationShownIsCountedInTrackersAndCategories(): void
    {
        $shown = $this->describe(DecisionMethod::AcceptAll)->getShown();

        self::assertTrue($shown->hasDeclaration());
        self::assertSame(3, $shown->getTrackerCount());
        self::assertSame(3, $shown->getCategoryCount());
    }

    public function testASnapshotStoredBeforeTheBannersWordingWasKeptSaysSo(): void
    {
        $this->hash = $this->storeSnapshot($this->document(false));

        $shown = $this->describe(DecisionMethod::AcceptAll)->getShown();

        self::assertFalse($shown->hasWording());
        self::assertSame('', $shown->getMessage());
        self::assertSame([], $shown->getButtonLabels());
        self::assertTrue($shown->hasDeclaration(), 'The declaration is still read.');
    }

    public function testADocumentWhoseBytesNoLongerHashToItsHashIsNotRead(): void
    {
        $policy = $this->snapshots->policies[$this->hash];
        $altered = $this->document(true) . ' ';
        $this->snapshots->snapshots[$this->hash] = new PolicySnapshot(1, $this->hash, 1, $altered, 1);
        $this->snapshots->policies[$this->hash] = $policy;

        $shown = $this->describe(DecisionMethod::AcceptAll)->getShown();

        self::assertFalse($shown->hasWording());
        self::assertFalse($shown->hasDeclaration());
    }

    public function testTheHistoryIsTheConsentIdsAskedInLowerCase(): void
    {
        $record = $this->record(DecisionMethod::AcceptAll);
        $this->records->records[Ids::of(1)] = $record;
        $this->history->history = [$record];

        $detail = $this->detail()->describe(strtoupper(Ids::of(1)));

        self::assertSame([Ids::of(1)], $this->records->asked);
        self::assertSame([Ids::of(1)], $this->history->asked);
        self::assertSame([$record], $detail->getHistory());
        self::assertSame($record, $detail->getRecord());
    }

    public function testATestModeRecordIsDescribedAndSaysSo(): void
    {
        $this->records->records[Ids::of(1)] = $this->record(DecisionMethod::AcceptAll, test: true);

        self::assertTrue($this->detail()->describe(Ids::of(1))->getRecord()->isTest());
    }

    public function testAnIdWithoutARecordIsNotFound(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->detail()->describe(Ids::of(9));
    }

    /**
     * Describe a record of the method under the stored snapshot
     *
     * @param DecisionMethod $method
     * @param int $retentionDays
     * @param list<string> $codes
     * @return RecordDetailInterface
     */
    private function describe(
        DecisionMethod $method,
        int $retentionDays = 1095,
        array $codes = ['necessary']
    ): RecordDetailInterface {
        return $this->detail([], $retentionDays)->describe($this->stored($method, $codes));
    }

    /**
     * Store a record of the method under the first consent id
     *
     * @param DecisionMethod $method
     * @param list<string> $codes
     * @return string its consent id
     */
    private function stored(DecisionMethod $method, array $codes = ['necessary']): string
    {
        $this->records->records[Ids::of(1)] = $this->record($method, $codes);

        return Ids::of(1);
    }

    /**
     * @param DecisionMethod $method
     * @param list<string> $codes
     * @param bool $test
     * @return ConsentRecordInterface
     */
    private function record(
        DecisionMethod $method,
        array $codes = ['necessary'],
        bool $test = false
    ): ConsentRecordInterface {
        return (new ConsentRecordFactoryFake())->create(
            Ids::of(1),
            1,
            $this->hash,
            1,
            $method,
            $codes,
            self::DECIDED,
            self::RECORDED,
            '',
            null,
            null,
            $test
        );
    }

    /**
     * Store the document as a snapshot with the policy it holds; answer its hash
     *
     * @param string $document
     * @return string
     */
    private function storeSnapshot(string $document): string
    {
        $hash = (new SnapshotHash())->of($document);
        $categories = new PolicyCategoryFactoryFake();
        $this->snapshots->policies = [$hash => (new PolicyFactoryFake())->create(
            ConsentModel::OptIn,
            1,
            self::LIFETIME,
            [
                $categories->create('necessary', true, 'Necessary', 'The shop works'),
                $categories->create('statistics', false, 'Statistics', 'How the shop is used'),
                $categories->create('marketing', false, 'Marketing <b>', 'Ads & offers'),
            ],
            $hash
        )];
        $this->snapshots->snapshots = [$hash => new PolicySnapshot(1, $hash, 1, $document, 1)];

        return $hash;
    }

    /**
     * A snapshot document, with or without the banner's section
     *
     * @param bool $banner
     * @return string
     */
    private function document(bool $banner): string
    {
        $sections = [
            'declaration' => ['categories' => [
                ['code' => 'necessary', 'trackers' => [['pattern' => 'PHPSESSID'], ['pattern' => 'form_key']]],
                ['code' => 'statistics', 'trackers' => [['pattern' => '_ga']]],
                ['code' => 'marketing', 'trackers' => []],
            ]],
            'policy' => [],
        ];
        if ($banner) {
            $sections['banner'] = ['privacyUrl' => '', 'texts' => [
                'accept' => 'Accept all',
                'choose' => 'Let me choose',
                'link' => 'Privacy policy',
                'message' => 'Necessary cookies make the shop work.',
                'reject' => 'Reject all',
                'renewalMessage' => 'We changed what we ask.',
                'renewalTitle' => 'Our cookies changed',
                'saved' => 'Saved',
                'signalNotice' => 'Your browser asked us not to track you.',
                'title' => 'We use <cookies>',
            ]];
        }

        return json_encode(['sections' => $sections, 'v' => 1], JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<int, string> $revisionDates
     * @param int $retentionDays
     * @return RecordDetail
     */
    private function detail(array $revisionDates = [], int $retentionDays = 1095): RecordDetail
    {
        $details = new RecordDetailFactoryFake();

        return new RecordDetail(
            $this->records,
            $this->snapshots,
            new RevisionDateFake($revisionDates),
            new RetentionFake($retentionDays),
            $this->history,
            new ShownWording(new SnapshotHash(), $details),
            $details
        );
    }
}
