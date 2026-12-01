<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Delivery;

use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\DeliveryMode;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\RuntimeDeliveryInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\StoreRuntimeElement;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\DeliverySettingsFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The store's delivery mode picks the delivery that builds its runtime element; a mode with no delivery fails loudly
 */
class StoreRuntimeElementTest extends TestCase
{
    #[DataProvider('modes')]
    public function testTheStoresModePicksItsDelivery(DeliveryMode $mode, string $content): void
    {
        $element = new StoreRuntimeElement(
            new DeliverySettingsFake($mode),
            ['inline' => $this->delivery('inline'), 'external' => $this->delivery('external')]
        );

        self::assertSame(['attributes' => [], 'content' => $content . ' for store 4'], $element->forStore(4));
    }

    /**
     * @return array<string, array{0: DeliveryMode, 1: string}>
     */
    public static function modes(): array
    {
        return [
            'inline' => [DeliveryMode::Inline, 'inline'],
            'external' => [DeliveryMode::External, 'external'],
        ];
    }

    public function testAModeWithNoDeclaredDeliveryFailsLoudly(): void
    {
        $element = new StoreRuntimeElement(
            new DeliverySettingsFake(DeliveryMode::External),
            ['inline' => $this->delivery('inline')]
        );

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"external"');

        $element->forStore(4);
    }

    /**
     * A delivery whose element names it and the store it was built for
     *
     * @param string $name
     * @return RuntimeDeliveryInterface
     */
    private function delivery(string $name): RuntimeDeliveryInterface
    {
        return new class ($name) implements RuntimeDeliveryInterface {
            public function __construct(private readonly string $name)
            {
            }

            public function element(int $storeId): array
            {
                return ['attributes' => [], 'content' => $this->name . ' for store ' . $storeId];
            }
        };
    }
}
