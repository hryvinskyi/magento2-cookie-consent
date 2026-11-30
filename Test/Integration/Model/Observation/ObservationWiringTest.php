<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation;

use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredMatcher;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The inbox's settings and the forgetting of the cached declared trackers, through the real container
 *
 * Nothing here touches the observation table; whatever the flushed change writes is rolled back with the test's
 * transaction. The module's cache type is switched on, emptied and put back.
 */
#[DbIsolation(true)]
class ObservationWiringTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function testTheShippedSettingsAreOnAThousandAndThirtyDays(): void
    {
        $settings = $this->objectManager->get(ObservationSettingsInterface::class);
        self::assertInstanceOf(ObservationSettings::class, $settings);

        self::assertTrue($settings->isEnabled(1));
        self::assertSame(1000, $settings->getCap());
        self::assertSame(30, $settings->getKeepDays());
    }

    /**
     * @return array<string, array{string, string, string|null}>
     */
    public static function savedValues(): array
    {
        return [
            'the cap at its lowest' => ['HryvinskyiCookieConsentObservationCapBackend', ' 100 ', '100'],
            'the cap at its highest' => ['HryvinskyiCookieConsentObservationCapBackend', '10000', '10000'],
            'the cap below its range' => ['HryvinskyiCookieConsentObservationCapBackend', '99', null],
            'the cap above its range' => ['HryvinskyiCookieConsentObservationCapBackend', '10001', null],
            'the keep at a day' => ['HryvinskyiCookieConsentObservationKeepDaysBackend', '1', '1'],
            'the keep at a year' => ['HryvinskyiCookieConsentObservationKeepDaysBackend', '365', '365'],
            'the keep at zero' => ['HryvinskyiCookieConsentObservationKeepDaysBackend', '0', null],
            'the keep in words' => ['HryvinskyiCookieConsentObservationKeepDaysBackend', 'a month', null],
        ];
    }

    #[DataProvider('savedValues')]
    public function testTheFormRefusesAValueOutsideTheSettingsRange(string $backend, string $value, ?string $kept): void
    {
        $model = $this->objectManager->create($backend);
        self::assertInstanceOf(Value::class, $model);
        $model->setValue($value);

        if ($kept === null) {
            $this->expectException(ValidatorException::class);
        }
        $model->beforeSave();

        self::assertSame($kept, $model->getValue());
    }

    public function testAFlushedPolicyChangeDropsTheCachedDeclaredTrackers(): void
    {
        $cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        try {
            $cache = $this->objectManager->get(ConsentCacheInterface::class);
            self::assertInstanceOf(ConsentCacheInterface::class, $cache);
            $cache->save(DeclaredMatcher::CACHE_ID, '{"v":1,"trackers":[]}', [DeclaredMatcher::CACHE_TAG]);
            self::assertNotNull($cache->load(DeclaredMatcher::CACHE_ID));

            $change = $this->objectManager->get(PolicyChangeInterface::class);
            self::assertInstanceOf(PolicyChangeInterface::class, $change);
            $change->announce();
            $change->flush();

            self::assertNull($cache->load(DeclaredMatcher::CACHE_ID));
        } finally {
            $cacheType->restore();
        }
    }
}
