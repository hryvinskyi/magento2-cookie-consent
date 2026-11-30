<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Runtime;

use Hryvinskyi\CookieConsent\Model\Runtime\ActiveParts;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPool;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPoolInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAssembler;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The real assembler over the real part files: the required parts come first in the declared pool, and on their
 * own they make a runtime that is wrapped, minified and within its byte budget
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class RuntimeAssemblyTest extends TestCase
{
    /**
     * The emitted core runtime (default settings, no optional part), rounded up to the next whole kilobyte
     *
     * Measured through the platform's script minifier at 31 270 bytes, 9 123 gzipped.
     */
    private const BUDGET_BYTES = 31 * 1024;

    /** The parts the composition root requires, in the order the pool joins them */
    private const CORE = [
        'config', 'consent', 'logger', 'clock', 'id', 'cookie-jar', 'page', 'signals', 'pending-receipts', 'kernel',
    ];

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function testThePoolDeclaresTheRequiredPartsFirstInTheirOrder(): void
    {
        $parts = $this->declaredPool()->parts();

        self::assertSame(self::CORE, array_slice(array_keys($parts), 0, count(self::CORE)));
        foreach (self::CORE as $code) {
            self::assertSame('Hryvinskyi_CookieConsent::js/runtime/' . $code . '.js', $parts[$code]->getFileId());
        }
    }

    public function testTheRequiredPartsAloneAreWrappedMinifiedAndWithinTheirBudget(): void
    {
        $script = $this->coreAssembler()->forStore($this->defaultStoreId());

        self::assertStringStartsWith('(function(){var parts={};', $script);
        self::assertStringEndsWith('})();', rtrim($script));
        foreach (self::CORE as $code) {
            self::assertStringContainsString("parts['" . $code . "']=", $script);
        }
        self::assertStringContainsString('hryvinskyi-cookie-consent-config', $script, 'The composition root is in.');
        self::assertStringNotContainsString('/**', $script, 'Comments are stripped.');
        self::assertStringNotContainsString("\n    ", $script, 'Indentation is stripped.');
        self::assertLessThanOrEqual(
            self::BUDGET_BYTES,
            strlen($script),
            sprintf('The core runtime is %d bytes, %d gzipped.', strlen($script), strlen((string) gzencode($script, 9)))
        );
    }

    public function testNoOptionalPartIsInTheRequiredPartsRuntime(): void
    {
        $script = $this->coreAssembler()->forStore($this->defaultStoreId());

        foreach (['pattern', 'rule', 'sweep', 'gates', 'api', 'ui-loader', 'receipt', 'observer'] as $code) {
            self::assertStringNotContainsString("parts['" . $code . "']=", $script);
        }
    }

    /**
     * The pool the container declares
     *
     * @return PartPoolInterface
     */
    private function declaredPool(): PartPoolInterface
    {
        $pool = $this->objectManager->get(PartPoolInterface::class);
        self::assertInstanceOf(PartPoolInterface::class, $pool);

        return $pool;
    }

    /**
     * An assembler wired as the container wires it, over a pool of the declared required parts alone
     *
     * Built for this test only: the shared assembler and the declared pool are left as they are.
     *
     * @return RuntimeAssembler
     */
    private function coreAssembler(): RuntimeAssembler
    {
        $declared = $this->declaredPool()->parts();
        $items = [];
        foreach (self::CORE as $index => $code) {
            $items[$code] = ['part' => $declared[$code], 'sortOrder' => $index];
        }
        $pool = $this->objectManager->create(PartPool::class, ['parts' => $items]);
        $activeParts = $this->objectManager->create(ActiveParts::class, ['pool' => $pool]);
        $assembler = $this->objectManager->create(RuntimeAssembler::class, ['activeParts' => $activeParts]);
        self::assertInstanceOf(RuntimeAssembler::class, $assembler);

        return $assembler;
    }

    private function defaultStoreId(): int
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }
}
