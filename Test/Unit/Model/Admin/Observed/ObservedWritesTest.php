<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Observed;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Exception\ObservationRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\ObservationRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewException;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\DeclareOutcomePresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservationRowPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedListing;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedRequest;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedWrites;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Observed\Fake\ObservedInboxFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\StoreProviderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\DraftFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\ListQueryFactoryFake;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The Observed page's reads and writes: a page of the list comes with the tabs' counts and the count of names set
 * without consent; every write is decided by the inbox in the admin's name and answers the counts after it; what the
 * inbox refuses comes back as a reason the page words
 */
class ObservedWritesTest extends TestCase
{
    private const COUNTS = ['waiting' => 7, 'declared' => 2, 'ignored' => 2];

    public function testAPageComesWithTheContractsCounts(): void
    {
        $inbox = new ObservedInboxFake([ObservedFixture::waitingRow()], 4, self::COUNTS);
        $listing = $this->listing($inbox);

        $page = $listing->page($this->request()->firstPage(ObservationStatus::Waiting, false));

        self::assertSame(ObservedFixture::at('counts'), $page['counts']);
        self::assertSame([ObservedFixture::at('row')], $page['listing']['rows']);
        self::assertSame(1, $page['listing']['total']);
        self::assertFalse($page['listing']['more']);
    }

    public function testTheFlaggedCountReadsOnlyTheTotalOfTheWaitingNamesSetWithoutConsent(): void
    {
        $inbox = new ObservedInboxFake([], 4, self::COUNTS);

        $this->listing($inbox)->counts();

        $query = $inbox->queries[0];
        self::assertSame(ObservationStatus::Waiting, $query->getTab());
        self::assertTrue($query->isFlaggedOnly());
        self::assertSame(1, $query->getLimit());
    }

    public function testADeclarationIsDecidedInTheAdminsNameWithTheDrawersDraft(): void
    {
        $inbox = new ObservedInboxFake([], 3, self::COUNTS, [ObservedFixture::declaredOutcome()]);

        $answer = $this->writes($inbox)->declare($this->body(), 'ada');

        self::assertSame([['declare', 11, 'ada']], $inbox->decided);
        self::assertTrue($inbox->drafts[0]->holdsBackHost());
        self::assertSame('_exa_uid_*', $inbox->drafts[0]->getPattern());
        self::assertSame(ObservedFixture::at('outcome'), $answer['outcome']);
        self::assertSame(3, $answer['counts']['flagged']);
    }

    public function testABulkDeclarationAnswersEachOutcomeTheRefusalAmongThem(): void
    {
        $inbox = new ObservedInboxFake(
            [],
            0,
            self::COUNTS,
            [ObservedFixture::declaredOutcome(), ObservedFixture::refusedOutcome()]
        );

        $answer = $this->writes($inbox)->declareMany(['ids' => [11, 12], 'category' => 'statistics'], 'ada');

        self::assertSame([['declareMany', [[11, 12], 'statistics'], 'ada']], $inbox->decided);
        self::assertSame([ObservedFixture::at('outcome'), ObservedFixture::at('refusedOutcome')], $answer['outcomes']);
    }

    public function testIgnoringAnswersHowManyWereIgnored(): void
    {
        $inbox = new ObservedInboxFake([], 0, self::COUNTS);

        $answer = $this->writes($inbox)->ignore(['ids' => [11, 12, 13]], 'ada');

        self::assertSame(3, $answer['ignored']);
        self::assertSame([['ignore', [11, 12, 13], 'ada']], $inbox->decided);
        self::assertSame(7, $answer['counts']['waiting']);
    }

    public function testRestoringUndoingAndReviewingAnswerTheCounts(): void
    {
        $inbox = new ObservedInboxFake([], 1, self::COUNTS);
        $writes = $this->writes($inbox);

        $writes->restore(['id' => 11]);
        $writes->undo(['tracker' => 7]);
        $answer = $writes->review(['tracker' => 8], 'ada');

        self::assertSame([['restore', 11, ''], ['undo', 7, ''], ['review', 8, 'ada']], $inbox->decided);
        self::assertSame(['waiting' => 7, 'declared' => 2, 'ignored' => 2, 'flagged' => 1], $answer['counts']);
    }

    public function testABodyOfTheWrongShapeIsRefusedBeforeAnythingIsDecided(): void
    {
        $inbox = new ObservedInboxFake([], 0, self::COUNTS);

        self::assertSame(
            InvalidWizardRequestException::REASON_BODY,
            $this->refusal(fn () => $this->writes($inbox)->ignore(['ids' => 'all'], 'ada'))
        );
        self::assertSame([], $inbox->decided);
    }

    /**
     * @return array<string, array{0: string, 1: \Throwable, 2: string}>
     */
    public static function refusals(): array
    {
        $missing = new NoSuchEntityException(new Phrase('missing'));

        return [
            'restore of a missing observation' => ['restore', $missing, ObservedWrites::REASON_UNKNOWN_OBSERVATION],
            'restore of one that is not ignored' => [
                'restore',
                new ObservationRuleException(ObservationRuleReason::Status),
                ObservedWrites::REASON_NOT_IGNORED,
            ],
            'undo of a missing tracker' => ['undo', $missing, ObservedWrites::REASON_UNKNOWN_TRACKER],
            'undo of a reviewed tracker' => [
                'undo',
                new SuggestionReviewException(SuggestionReviewReason::Reviewed),
                ObservedWrites::REASON_NOT_UNDOABLE,
            ],
            'undo the tracker rules refuse' => [
                'undo',
                new TrackerRuleException(TrackerRuleReason::RequiredLocked),
                ObservedWrites::REASON_TRACKER_REFUSED,
            ],
            'review of a missing tracker' => ['review', $missing, ObservedWrites::REASON_UNKNOWN_TRACKER],
            'review the tracker rules refuse' => [
                'review',
                new TrackerRuleException(TrackerRuleReason::OriginInvalid),
                ObservedWrites::REASON_TRACKER_REFUSED,
            ],
        ];
    }

    #[DataProvider('refusals')]
    public function testWhatTheInboxRefusesComesBackAsAReason(string $act, \Throwable $refusal, string $reason): void
    {
        $inbox = new ObservedInboxFake([], 0, self::COUNTS);
        $inbox->refusal = $refusal;
        $writes = $this->writes($inbox);
        $acts = [
            'restore' => static fn () => $writes->restore(['id' => 11]),
            'undo' => static fn () => $writes->undo(['tracker' => 7]),
            'review' => static fn () => $writes->review(['tracker' => 7], 'ada'),
        ];

        self::assertSame($reason, $this->refusal($acts[$act]));
    }

    /**
     * @return array<string, mixed>
     */
    private function body(): array
    {
        return [
            'id' => 11,
            'category' => 'statistics',
            'pattern' => '_exa_uid_*',
            'provider' => 'Example Analytics',
            'providerUrl' => 'https://analytics.example/privacy',
            'purpose' => 'Recognises a returning visitor in recordings and surveys.',
            'retention' => '1 year',
            'holdBackHost' => true,
        ];
    }

    private function request(): ObservedRequest
    {
        return new ObservedRequest(new ListQueryFactoryFake(), new DraftFactoryFake());
    }

    private function listing(ObservedInboxFake $inbox): ObservedListing
    {
        return new ObservedListing(
            $inbox,
            $inbox,
            new ListQueryFactoryFake(),
            new ObservationRowPresenter(new StoreProviderFake())
        );
    }

    private function writes(ObservedInboxFake $inbox): ObservedWrites
    {
        return new ObservedWrites($inbox, $this->request(), new DeclareOutcomePresenter(), $this->listing($inbox));
    }

    /**
     * The reason a write is refused with
     *
     * @param callable(): mixed $write
     * @return string
     */
    private function refusal(callable $write): string
    {
        try {
            $write();
        } catch (InvalidWizardRequestException $refusal) {
            return $refusal->getReason();
        }
        self::fail('The write was not refused.');
    }
}
