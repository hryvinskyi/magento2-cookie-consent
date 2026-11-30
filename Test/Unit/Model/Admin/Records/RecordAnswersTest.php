<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Records;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;
use Hryvinskyi\CookieConsent\Model\Admin\Records\HistoryDeletion;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordExportPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordExports;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordLookup;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsPermissions;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsRequest;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordQuery;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Records\Fake\ErasureFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Records\Fake\RecordExportsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake\RecordDetailsFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\AuthorizationFake;
use PHPUnit\Framework\TestCase;

/**
 * What the Records page's endpoints answer: a record opened, with how much deleting its history takes only for an
 * admin who may delete; the whole history of an id deleted, or refused when it is too long; an export started, asked
 * about and cancelled, only the signed-in admin's own. A refusal never carries the consent id.
 */
class RecordAnswersTest extends TestCase
{
    private const ID = '8d41c0f7-52ab-4c3e-9a6d-71e0b3f5c2a8';

    private const OWNER = 5;

    public function testARecordOpenedForAnAdminWhoMayDeleteSaysHowManyRecordsItsHistoryHolds(): void
    {
        $erasure = new ErasureFake(3);

        $answer = $this->lookup($erasure, [RecordsPermissions::DELETE_RESOURCE])->open(self::ID);

        self::assertSame(
            ['detail' => RecordsFixture::at('opened', 'detail'), 'erase' => ['count' => 3, 'tooLong' => false]],
            $answer
        );
        self::assertSame(RecordsFixture::at('opened'), $answer);
        self::assertSame([self::ID], $erasure->counted);
        self::assertSame([], $erasure->erased, 'opening deletes nothing');
    }

    public function testARecordOpenedForAnAdminWhoMayNotDeleteSaysNothingAboutDeleting(): void
    {
        $erasure = new ErasureFake(3);

        $answer = $this->lookup($erasure, [RecordsPermissions::READ_RESOURCE])->open(self::ID);

        self::assertSame(['detail'], array_keys($answer));
        self::assertSame([], $erasure->counted, 'the history is not even counted');
    }

    public function testAHistoryTooLongToDeleteHereIsSaidSoWhenOpened(): void
    {
        $answer = $this->lookup(new ErasureFake(3, true), [RecordsPermissions::DELETE_RESOURCE])->open(self::ID);

        self::assertSame(['count' => 0, 'tooLong' => true], $answer['erase'] ?? null);
    }

    public function testAnIdNoRecordHasIsRefusedAsNotFound(): void
    {
        $lookup = $this->lookup(new ErasureFake(), [RecordsPermissions::DELETE_RESOURCE]);

        $unknown = '6b1d9e40-2f7a-4c85-b3e6-0a9c5d17f284';

        self::assertSame(RecordLookup::NOT_FOUND, $this->refusal(fn (): array => $lookup->open($unknown)));
    }

    public function testDeletingAnIdsHistoryAnswersHowManyRecordsWent(): void
    {
        $erasure = new ErasureFake(3);

        self::assertSame(['deleted' => 3], (new HistoryDeletion($erasure))->delete(self::ID));
        self::assertSame([self::ID], $erasure->erased);
    }

    public function testAHistoryTooLongToDeleteIsRefusedAndNothingIsDeleted(): void
    {
        $deletion = new HistoryDeletion(new ErasureFake(3, true));

        self::assertSame(HistoryDeletion::TOO_LONG, $this->refusal(fn (): array => $deletion->delete(self::ID)));
    }

    public function testAnExportStartsForTheSignedInAdminWithTheFiltersAsTheyStand(): void
    {
        $exports = new RecordExportsFake(RecordsFixture::export(), self::OWNER);
        $filters = new RecordQuery(50, false, null, null, 2);

        $answer = (new RecordExports($exports, new RecordExportPresenter()))->start($filters, self::OWNER);

        self::assertSame(['export' => RecordsFixture::at('export')], $answer);
        self::assertSame([[$filters, self::OWNER]], $exports->started);
    }

    public function testAnExportIsAskedAboutAndCancelledByItsOwner(): void
    {
        $exports = new RecordExportsFake(RecordsFixture::export(), self::OWNER);
        $service = new RecordExports($exports, new RecordExportPresenter());

        self::assertSame('ready', $service->status(7, self::OWNER)['export']['status']);
        self::assertSame(RecordExportStatus::Cancelled->value, $service->cancel(7, self::OWNER)['export']['status']);
        self::assertSame([[7, self::OWNER]], $exports->cancelled);
    }

    public function testAnotherAdminsExportIsUnknownToBothAskingAndCancelling(): void
    {
        $exports = new RecordExportsFake(RecordsFixture::export(), self::OWNER);
        $service = new RecordExports($exports, new RecordExportPresenter());

        self::assertSame(RecordsRequest::UNKNOWN_EXPORT, $this->refusal(fn (): array => $service->status(7, 6)));
        self::assertSame(RecordsRequest::UNKNOWN_EXPORT, $this->refusal(fn (): array => $service->cancel(7, 6)));
        self::assertSame(
            RecordsRequest::UNKNOWN_EXPORT,
            $this->refusal(fn (): array => $service->status(8, self::OWNER))
        );
        self::assertSame([], $exports->cancelled);
    }

    /**
     * @param list<string> $allowed
     */
    private function lookup(ErasureFake $erasure, array $allowed): RecordLookup
    {
        return new RecordLookup(
            new RecordDetailsFake(RecordsFixture::detail()),
            $erasure,
            RecordsFixture::details(),
            new RecordsPermissions(new AuthorizationFake($allowed))
        );
    }

    /**
     * The reason the answer is refused for
     *
     * @param callable(): mixed $answer
     */
    private function refusal(callable $answer): string
    {
        try {
            $answer();
        } catch (InvalidWizardRequestException $refusal) {
            self::assertStringNotContainsString(self::ID, $refusal->getMessage(), 'a consent id is never logged');

            return $refusal->getReason();
        }

        self::fail('The answer was given');
    }
}
