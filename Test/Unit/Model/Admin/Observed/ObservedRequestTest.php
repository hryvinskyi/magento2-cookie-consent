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
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedRequest;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\DraftFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\ListQueryFactoryFake;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the Observed page's address and its requests ask for: the page opens on a known tab or the waiting one; a
 * read of the list names a tab and a whole-number offset; a write names its observations, its tracker and what the
 * drawer filled in, each of the right shape, or is refused before anything is decided
 */
class ObservedRequestTest extends TestCase
{
    public function testThePageOpensOnTheTabAndTheFilterItsAddressNames(): void
    {
        $start = $this->reader()->start($this->request(['tab' => 'declared', 'flagged' => '1']));

        self::assertSame(ObservationStatus::Declared, $start['tab']);
        self::assertTrue($start['flagged']);
    }

    public function testAnUnknownTabOpensTheWaitingOnes(): void
    {
        $start = $this->reader()->start($this->request(['tab' => 'archived']));

        self::assertSame(ObservationStatus::Waiting, $start['tab']);
        self::assertFalse($start['flagged']);
    }

    public function testTheFirstPageFiltersOnlyTheWaitingTab(): void
    {
        $reader = $this->reader();

        self::assertTrue($reader->firstPage(ObservationStatus::Waiting, true)->isFlaggedOnly());
        self::assertFalse($reader->firstPage(ObservationStatus::Declared, true)->isFlaggedOnly());
        self::assertSame(ObservedRequest::PAGE_SIZE, $reader->firstPage(ObservationStatus::Ignored, false)->getLimit());
    }

    public function testAReadOfTheListNamesTheTabSearchFilterAndOffset(): void
    {
        $query = $this->reader()->listQuery(
            $this->request(['tab' => 'waiting', 'q' => ' _exa ', 'flagged' => '1', 'offset' => '50'])
        );

        self::assertSame(ObservationStatus::Waiting, $query->getTab());
        self::assertSame('_exa', $query->getSearch());
        self::assertTrue($query->isFlaggedOnly());
        self::assertSame(50, $query->getOffset());
        self::assertSame(ObservedRequest::PAGE_SIZE, $query->getLimit());
    }

    public function testTheFilterIsNotReadOnADecidedTab(): void
    {
        $query = $this->reader()->listQuery($this->request(['tab' => 'ignored', 'flagged' => '1']));

        self::assertFalse($query->isFlaggedOnly());
        self::assertSame(0, $query->getOffset());
    }

    public function testAReadOfAnUnknownTabIsRefused(): void
    {
        self::assertSame(
            ObservedRequest::REASON_UNKNOWN_TAB,
            $this->refusal(fn () => $this->reader()->listQuery($this->request(['tab' => 'archived'])))
        );
    }

    public function testAReadAtAnOffsetThatIsNoWholeNumberIsRefused(): void
    {
        self::assertSame(
            ObservedRequest::REASON_OFFSET,
            $this->refusal(fn () => $this->reader()->listQuery($this->request(['tab' => 'waiting', 'offset' => '-5'])))
        );
    }

    public function testTheIdsAreKeptOnceEachInTheirOrder(): void
    {
        self::assertSame([4, 2], $this->reader()->observationIds(['ids' => [4, 2, 4]]));
    }

    /**
     * @return array<string, array{0: array<mixed>}>
     */
    public static function badIds(): array
    {
        return [
            'missing' => [[]],
            'empty' => [['ids' => []]],
            'not a list' => [['ids' => ['a' => 1]]],
            'a text' => [['ids' => ['3']]],
            'zero' => [['ids' => [0]]],
            'too many' => [['ids' => range(1, ObservedRequest::MAX_IDS + 1)]],
        ];
    }

    /**
     * @param array<mixed> $body
     */
    #[DataProvider('badIds')]
    public function testIdsOfTheWrongShapeAreRefused(array $body): void
    {
        self::assertSame(
            InvalidWizardRequestException::REASON_BODY,
            $this->refusal(fn () => $this->reader()->observationIds($body))
        );
    }

    public function testATrackerIsAWholeNumber(): void
    {
        self::assertSame(7, $this->reader()->trackerId(['tracker' => 7]));
        self::assertSame(
            InvalidWizardRequestException::REASON_BODY,
            $this->refusal(fn () => $this->reader()->trackerId(['tracker' => '7']))
        );
    }

    public function testTheDraftIsWhatTheDrawerFilledInWithoutSurroundingSpace(): void
    {
        $draft = $this->reader()->draft([
            'category' => ' statistics ',
            'pattern' => '_exa_uid_*',
            'provider' => 'Example Analytics',
            'providerUrl' => 'https://analytics.example/privacy',
            'purpose' => 'Recognises a returning visitor.',
            'retention' => '1 year',
            'holdBackHost' => true,
        ]);

        self::assertSame('statistics', $draft->getCategoryCode());
        self::assertSame('_exa_uid_*', $draft->getPattern());
        self::assertSame('Example Analytics', $draft->getProvider());
        self::assertSame('https://analytics.example/privacy', $draft->getProviderUrl());
        self::assertSame('Recognises a returning visitor.', $draft->getPurpose());
        self::assertSame('1 year', $draft->getRetention());
        self::assertTrue($draft->holdsBackHost());
    }

    public function testADraftWithoutTheHoldBackChoiceIsRefused(): void
    {
        self::assertSame(
            InvalidWizardRequestException::REASON_BODY,
            $this->refusal(fn () => $this->reader()->draft([
                'category' => 'statistics', 'pattern' => '', 'provider' => '', 'providerUrl' => '',
                'purpose' => '', 'retention' => '',
            ]))
        );
    }

    public function testADraftWithATextOfTheWrongShapeIsRefused(): void
    {
        self::assertSame(
            InvalidWizardRequestException::REASON_BODY,
            $this->refusal(fn () => $this->reader()->draft([
                'category' => 'statistics', 'pattern' => 3, 'provider' => '', 'providerUrl' => '',
                'purpose' => '', 'retention' => '', 'holdBackHost' => false,
            ]))
        );
    }

    private function reader(): ObservedRequest
    {
        return new ObservedRequest(new ListQueryFactoryFake(), new DraftFactoryFake());
    }

    /**
     * @param array<string, mixed> $params
     */
    private function request(array $params): RequestInterface
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn (string $name): mixed => $params[$name] ?? null
        );

        return $request;
    }

    /**
     * The reason a read is refused with
     *
     * @param callable(): mixed $read
     * @return string
     */
    private function refusal(callable $read): string
    {
        try {
            $read();
        } catch (InvalidWizardRequestException $refusal) {
            return $refusal->getReason();
        }
        self::fail('The request was not refused.');
    }
}
