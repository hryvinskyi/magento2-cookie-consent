<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Record;

use Hryvinskyi\CookieConsent\Api\RecordKeepingInterface;
use Hryvinskyi\CookieConsent\Model\Config\RecordSettings;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The published facts of what a record keeps, through the real container and the store-scoped configuration
 *
 * The address mode is read per store view, so every value a test relies on is set at the scope of each store view,
 * whichever store views the installation holds; the second store view comes from a fixture, so the comparison
 * always has two to compare. Every value set here is put back afterwards; the configuration fixtures are taken back
 * by the framework.
 */
#[DbIsolation(true)]
class RecordKeepingTest extends TestCase
{
    private const SECOND_STORE = 'fixture_second_store';

    /**
     * @var array<string, mixed> the address mode each store view read before the test, by store code
     */
    private array $before = [];

    protected function tearDown(): void
    {
        foreach ($this->before as $code => $value) {
            $this->config()->setValue(
                RecordSettings::XML_PATH_ADDRESS_MODE,
                $value,
                ScopeInterface::SCOPE_STORE,
                $code
            );
        }
        $this->before = [];
    }

    #[Config(RecordSettings::XML_PATH_RETENTION_DAYS, '730')]
    #[Config(RecordSettings::XML_PATH_ADDRESS_MODE, 'nothing', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheFactsAreTheSettings(): void
    {
        $keeping = $this->keeping();

        self::assertSame(730, $keeping->getRetentionDays());
        self::assertSame('nothing', $keeping->getAddressMode($this->storeId('default')));
        self::assertTrue($keeping->keepsUserAgent());
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    public function testStoreViewsThatAgreeGiveTheirMode(): void
    {
        $this->addressModes([], 'nothing');

        self::assertSame('nothing', $this->keeping()->getAddressMode(null));
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    public function testStoreViewsThatDifferGiveNoMode(): void
    {
        $this->addressModes([self::SECOND_STORE => 'nothing'], 'anonymised');

        self::assertNull($this->keeping()->getAddressMode(null));
        self::assertSame('nothing', $this->keeping()->getAddressMode($this->storeId(self::SECOND_STORE)));
        self::assertSame('anonymised', $this->keeping()->getAddressMode($this->storeId('default')));
    }

    /**
     * Set the address mode at the scope of every store view: the one given for its code, else the other
     *
     * @param array<string, string> $byCode
     * @param string $others
     * @return void
     */
    private function addressModes(array $byCode, string $others): void
    {
        foreach (self::service(StoreManagerInterface::class)->getStores(false, true) as $code => $store) {
            $code = (string) $code;
            $this->before[$code] = $this->config()->getValue(
                RecordSettings::XML_PATH_ADDRESS_MODE,
                ScopeInterface::SCOPE_STORE,
                $code
            );
            $this->config()->setValue(
                RecordSettings::XML_PATH_ADDRESS_MODE,
                $byCode[$code] ?? $others,
                ScopeInterface::SCOPE_STORE,
                $code
            );
        }
    }

    private function storeId(string $code): int
    {
        return (int) self::service(StoreManagerInterface::class)->getStore($code)->getId();
    }

    private function config(): MutableScopeConfigInterface
    {
        return self::service(MutableScopeConfigInterface::class);
    }

    private function keeping(): RecordKeepingInterface
    {
        return self::service(RecordKeepingInterface::class);
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private static function service(string $class): object
    {
        $service = Bootstrap::getObjectManager()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
