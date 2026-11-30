<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Check;

use Hryvinskyi\CookieConsent\Model\Config\TestModeSettings;
use Hryvinskyi\CookieConsent\Model\Request\TestModeRequestInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocument;
use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocumentInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * The settings document through the container: an ordinary visitor's is the same as a builder without the check's
 * addition gives, byte for byte; a test request's carries the report address and the check agent's module
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class CheckSettingsDocumentTest extends TestCase
{
    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    public function testAnOrdinaryVisitorsDocumentIsTheSameAsWithoutTheCheck(): void
    {
        $storeId = $this->storeId();
        $withoutCheck = $this->objectManager()->create(SettingsDocument::class, ['testAddition' => null]);
        self::assertInstanceOf(SettingsDocument::class, $withoutCheck);

        self::assertSame($withoutCheck->forStore($storeId), $this->document()->forStore($storeId));
    }

    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    public function testATestRequestsDocumentCarriesTheReportAddressAndTheAgent(): void
    {
        $request = $this->objectManager()->get(RequestInterface::class);
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setParam(TestModeRequestInterface::PARAM, TestModeRequestInterface::ENTER);

        $document = json_decode($this->document()->forStore($this->storeId()), true);

        self::assertTrue($this->at($document, 'test'));
        $report = $this->at($document, 'endpoints', 'check');
        self::assertIsString($report);
        self::assertStringEndsWith('/cookie-consent/check/report', $report);
        $agent = $this->at($document, 'ui', 'modules', 'check');
        self::assertIsString($agent);
        self::assertStringEndsWith('/js/ui/check.js', $agent);
        self::assertIsString($this->at($document, 'ui', 'check', 'step'));
        self::assertIsString($this->at($document, 'ui', 'check', 'finished'));
    }

    private function document(): SettingsDocumentInterface
    {
        $document = $this->objectManager()->create(SettingsDocumentInterface::class);
        self::assertInstanceOf(SettingsDocumentInterface::class, $document);

        return $document;
    }

    private function storeId(): int
    {
        $stores = $this->objectManager()->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $stores);

        return (int) $stores->getStore('default')->getId();
    }

    private function objectManager(): ObjectManager
    {
        $objectManager = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objectManager);

        return $objectManager;
    }

    /**
     * The member of a decoded JSON document at a path of names, or null when there is none
     *
     * @param mixed $document
     * @param string ...$path
     * @return mixed
     */
    private function at(mixed $document, string ...$path): mixed
    {
        foreach ($path as $name) {
            if (!is_array($document) || !array_key_exists($name, $document)) {
                return null;
            }
            $document = $document[$name];
        }

        return $document;
    }
}
