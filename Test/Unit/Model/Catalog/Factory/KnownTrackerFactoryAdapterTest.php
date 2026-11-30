<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Factory;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Catalog\Factory\KnownTrackerFactoryAdapter;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\GeneratedCatalogFactoryStandIn;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerInterfaceFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * The adapter hands the generated factory every value under the entry's constructor parameter name, and an entry
 * the entry refuses stays refused
 */
class KnownTrackerFactoryAdapterTest extends TestCase
{
    /**
     * @var KnownTrackerInterfaceFactoryFake
     */
    private KnownTrackerInterfaceFactoryFake $generated;

    protected function setUp(): void
    {
        GeneratedCatalogFactoryStandIn::standIn();
        $this->generated = new KnownTrackerInterfaceFactoryFake();
    }

    public function testEveryValueReachesTheEntryUnderItsParameterName(): void
    {
        $entry = (new KnownTrackerFactoryAdapter($this->generated))->create(
            'form_key',
            StorageKind::Cookie,
            'necessary',
            'Magento',
            'https://shop.example/privacy',
            'Protects forms against forged requests.',
            '1 day',
            true
        );

        self::assertSame(
            [[
                'pattern' => 'form_key',
                'storageKind' => StorageKind::Cookie,
                'categoryCode' => 'necessary',
                'provider' => 'Magento',
                'providerUrl' => 'https://shop.example/privacy',
                'purposePhrase' => 'Protects forms against forged requests.',
                'retentionPhrase' => '1 day',
                'required' => true,
            ]],
            $this->generated->created
        );
        self::assertSame('form_key', $entry->getPattern());
        self::assertTrue($entry->isRequired());
        self::assertSame('1 day', $entry->getRetentionPhrase());
    }

    public function testARefusedEntryIsNotCreated(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new KnownTrackerFactoryAdapter($this->generated))->create(
            'form_key',
            StorageKind::Cookie,
            'statistics',
            'Magento',
            '',
            'Protects forms against forged requests.',
            '1 day',
            true
        );
    }
}
