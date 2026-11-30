<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Overview;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Model\Admin\Overview\OverviewRequest;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the Overview's endpoints are asked: a period it offers and a storefront store view, or every store view
 */
class OverviewRequestTest extends TestCase
{
    public function testReadsAnOfferedPeriod(): void
    {
        self::assertSame(30, $this->reader()->days($this->request(['days' => '30'])));
        self::assertSame(90, $this->reader()->days($this->request(['days' => 90])));
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function unofferedPeriods(): array
    {
        return ['none' => [null], 'fourteen' => ['14'], 'negative' => ['-7'], 'text' => ['week'], 'list' => [['7']]];
    }

    #[DataProvider('unofferedPeriods')]
    public function testRefusesAPeriodItDoesNotOffer(mixed $days): void
    {
        self::assertSame(
            OverviewRequest::UNKNOWN_PERIOD,
            $this->refusal(fn () => $this->reader()->days($this->request(['days' => $days])))
        );
    }

    public function testReadsEveryStoreViewFromAnEmptyOrAbsentStore(): void
    {
        self::assertNull($this->reader()->storeId($this->request([])));
        self::assertNull($this->reader()->storeId($this->request(['store' => ''])));
        self::assertSame(2, $this->reader()->storeId($this->request(['store' => '2'])));
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function unknownStores(): array
    {
        return ['admin store' => ['0'], 'no storefront' => ['9'], 'text' => ['de'], 'list' => [['1']]];
    }

    #[DataProvider('unknownStores')]
    public function testRefusesAStoreViewWithoutAStorefront(mixed $store): void
    {
        self::assertSame(
            OverviewRequest::UNKNOWN_STORE,
            $this->refusal(fn () => $this->reader()->storeId($this->request(['store' => $store])))
        );
    }

    private function reader(): OverviewRequest
    {
        return new OverviewRequest(new StorefrontStoresFake([1, 2, 3]));
    }

    /**
     * @param array<string, mixed> $params
     */
    private function request(array $params): RequestInterface
    {
        $request = $this->createMock(RequestInterface::class);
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
        self::fail('The request was read');
    }
}
