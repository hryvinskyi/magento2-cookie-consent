<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Records;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsRequest;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\RecordQueryFactoryFake;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the Records page's endpoints are asked: a period it offers, a storefront store view, a decision method, test
 * records only when asked for, a cursor for the next page; a consent id is read in any case and must be a whole UUID
 * v4; an export by its id
 */
class RecordsRequestTest extends TestCase
{
    /** 14 November 2026, 15:00 UTC: 16:00 in Berlin. */
    private const NOW = 1794668400;

    /** Midnight of 14 November 2026 in Berlin. */
    private const BERLIN_MIDNIGHT = 1794610800;

    private const ID = '8d41c0f7-52ab-4c3e-9a6d-71e0b3f5c2a8';

    public function testAskedForNothingItIsTheNewestPageOfEveryRecordButTheTestOnes(): void
    {
        $query = $this->request()->page([]);

        self::assertSame(
            [RecordsRequest::PAGE_SIZE, false, null, null, null, null, null],
            $this->facts($query)
        );
    }

    public function testEveryFilterAndTheCursorAreRead(): void
    {
        $query = $this->request()->page(
            ['period' => '7d', 'store' => '2', 'method' => 'withdraw', 'test' => '1', 'before' => '801']
        );

        self::assertSame(
            [RecordsRequest::PAGE_SIZE, true, self::NOW - 7 * 86400, null, 2, DecisionMethod::Withdraw, 801],
            $this->facts($query)
        );
    }

    public function testTodayStartsAtMidnightOnTheConfiguredClock(): void
    {
        self::assertSame(self::BERLIN_MIDNIGHT, $this->request()->page(['period' => 'today'])->getFrom());
        self::assertNull($this->request()->page(['period' => 'all'])->getFrom());
    }

    public function testTheFiltersOfAnExportAreTheListsWithoutItsCursor(): void
    {
        $query = $this->request()->filters(
            ['period' => 'all', 'store' => 3, 'method' => 'gpc', 'test' => true, 'before' => '801']
        );

        self::assertSame(
            [RecordQueryInterface::MAX_LIMIT, true, null, null, 3, DecisionMethod::PrivacySignal, null],
            $this->facts($query)
        );
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function notTest(): array
    {
        return ['nothing' => [null], 'zero' => ['0'], 'empty' => [''], 'a word' => ['yes'], 'false' => [false]];
    }

    #[DataProvider('notTest')]
    public function testTestRecordsAreLeftOutUnlessAskedFor(mixed $test): void
    {
        self::assertFalse($this->request()->page(['test' => $test])->includesTest());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refused(): array
    {
        return [
            'a period it does not offer' => [['period' => '30d'], RecordsRequest::UNKNOWN_PERIOD],
            'a store view without a storefront' => [['store' => '9'], RecordsRequest::UNKNOWN_STORE],
            'a store view that is no number' => [['store' => 'default'], RecordsRequest::UNKNOWN_STORE],
            'a method it does not know' => [['method' => 'maybe'], RecordsRequest::UNKNOWN_METHOD],
            'a method that is no text' => [['method' => ['custom']], RecordsRequest::UNKNOWN_METHOD],
            'a cursor of zero' => [['before' => '0'], RecordsRequest::INVALID_CURSOR],
            'a cursor that is no number' => [['before' => 'next'], RecordsRequest::INVALID_CURSOR],
        ];
    }

    /**
     * @param array<string, mixed> $params
     */
    #[DataProvider('refused')]
    public function testARequestTheListCannotAnswerIsRefusedWithItsReason(array $params, string $reason): void
    {
        self::assertSame($reason, $this->refusal(fn (): RecordQueryInterface => $this->request()->page($params)));
    }

    public function testAConsentIdIsReadInAnyCaseWithSpacesAround(): void
    {
        self::assertSame(self::ID, $this->request()->consentId(['id' => '  ' . strtoupper(self::ID) . "\n"]));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function notAnId(): array
    {
        return [
            'nothing' => [null],
            'part of an id' => ['8d41c0f7-52ab'],
            'not version 4' => ['8d41c0f7-52ab-1c3e-9a6d-71e0b3f5c2a8'],
            'a list' => [[self::ID]],
        ];
    }

    #[DataProvider('notAnId')]
    public function testAnythingButAWholeConsentIdIsRefused(mixed $id): void
    {
        self::assertSame(
            RecordsRequest::INVALID_ID,
            $this->refusal(fn (): string => $this->request()->consentId(['id' => $id]))
        );
    }

    public function testAnExportIsNamedByItsId(): void
    {
        self::assertSame(7, $this->request()->exportId(['export' => '7']));
        self::assertSame(7, $this->request()->exportId(['export' => 7]));
    }

    public function testAnExportNamedByNothingIsRefused(): void
    {
        self::assertSame(
            RecordsRequest::UNKNOWN_EXPORT,
            $this->refusal(fn (): int => $this->request()->exportId(['export' => '-1']))
        );
    }

    /**
     * The reason the request is refused for
     *
     * @param callable(): mixed $read
     */
    private function refusal(callable $read): string
    {
        try {
            $read();
        } catch (InvalidWizardRequestException $refusal) {
            self::assertStringNotContainsString(self::ID, $refusal->getMessage(), 'a consent id is never logged');

            return $refusal->getReason();
        }

        self::fail('The request was read');
    }

    /**
     * @return list<mixed>
     */
    private function facts(RecordQueryInterface $query): array
    {
        return [
            $query->getLimit(),
            $query->includesTest(),
            $query->getFrom(),
            $query->getTo(),
            $query->getStoreId(),
            $query->getMethod(),
            $query->getBefore(),
        ];
    }

    private function request(): RecordsRequest
    {
        $timezone = $this->createStub(TimezoneInterface::class);
        $timezone->method('date')->willReturnCallback(
            static fn (mixed $at = null): \DateTime => (new \DateTime('@' . (is_int($at) ? $at : 0)))
                ->setTimezone(new \DateTimeZone('Europe/Berlin'))
        );

        return new RecordsRequest(
            new RecordQueryFactoryFake(),
            new StorefrontStoresFake([1, 2, 3]),
            new ConsentIdGrammar(),
            new ClockFake(self::NOW),
            $timezone
        );
    }
}
