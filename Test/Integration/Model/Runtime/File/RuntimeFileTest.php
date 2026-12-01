<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Runtime\File;

use Hryvinskyi\CookieConsent\Model\Runtime\ClosureAssemblerInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\File\RuntimeFileInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPool;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPoolInterface;
use Magento\Framework\View\Asset\File;
use Magento\Framework\View\Asset\Minification;
use Magento\Framework\View\Asset\Repository;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\App\State;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The runtime file built through the real asset pipeline and the real container, in the global scope a static
 * deployment builds it in: one minified closure of every declared part in pool order, the composition root last,
 * under its plain name and under the minified name a store that minifies JavaScript asks for
 */
class RuntimeFileTest extends TestCase
{
    /** A frontend theme's design, named in the asset's parameters as a deployment names it */
    private const DESIGN = ['area' => 'frontend', 'theme' => 'Magento/luma', 'locale' => 'en_US'];

    /** Printed only by the composition root */
    private const COMPOSITION_ROOT_MARK = 'hryvinskyi-cookie-consent-config';

    /** The core module's view files */
    private const CORE_PREFIX = 'Hryvinskyi_CookieConsent::';

    /**
     * The runtime file of every part the core module declares, rounded up to the next whole kilobyte
     *
     * Measured through the platform's script minifier at 75 743 bytes, 20 983 gzipped.
     */
    private const CORE_BUDGET_BYTES = 74 * 1024;

    public function testTheFileIsOneMinifiedClosureOfEveryDeclaredPartWithTheCompositionRootLast(): void
    {
        $this->assertClosureOfThePool($this->runtimeAsset()->getContent());
    }

    #[Config('dev/js/minify_files', '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheStoreMinifyingJavaScriptTheMinifiedNameHoldsTheClosure(): void
    {
        $state = $this->get(State::class);
        $minification = $this->get(Minification::class);
        $mode = $state->getMode();
        $state->setMode(State::MODE_PRODUCTION);
        $minification->_resetState();
        try {
            $asset = $this->runtimeAsset();

            self::assertStringEndsWith('runtime.min.js', $asset->getPath());
            $this->assertClosureOfThePool($asset->getContent());
        } finally {
            $state->setMode($mode);
            $minification->_resetState();
        }
    }

    public function testTheRuntimeFileOfTheCoresPartsStaysWithinItsBudget(): void
    {
        $items = [];
        $order = 0;
        foreach ($this->get(PartPoolInterface::class)->parts() as $code => $part) {
            if (str_starts_with($part->getFileId(), self::CORE_PREFIX)) {
                $items[$code] = ['part' => $part, 'sortOrder' => $order += 10];
            }
        }
        $pool = Bootstrap::getObjectManager()->create(PartPool::class, ['parts' => $items]);
        self::assertInstanceOf(PartPool::class, $pool);

        $script = $this->get(ClosureAssemblerInterface::class)->assemble($pool->parts(), self::DESIGN);

        $sizes = sprintf(
            'The runtime file of the core\'s %d parts is %d bytes, %d gzipped.',
            count($items),
            strlen($script),
            strlen((string) gzencode($script, 9))
        );
        foreach (array_keys($items) as $code) {
            self::assertStringContainsString("parts['" . $code . "']=", $script, $sizes);
        }
        self::assertLessThanOrEqual(self::CORE_BUDGET_BYTES, strlen($script), $sizes);
    }

    /**
     * The content is the wrapper around every code of the declared pool in its order, then the composition root,
     * with comments and indentation stripped
     *
     * @param string $content
     * @return void
     */
    private function assertClosureOfThePool(string $content): void
    {
        self::assertStringStartsWith('(function(){var parts={};', $content);
        self::assertStringEndsWith('})();', rtrim($content));
        $previous = -1;
        foreach (array_keys($this->get(PartPoolInterface::class)->parts()) as $code) {
            $position = strpos($content, "parts['" . $code . "']=");
            self::assertIsInt($position, 'The part "' . $code . '" is in the file.');
            self::assertGreaterThan($previous, $position, 'The part "' . $code . '" keeps its pool order.');
            $previous = $position;
        }
        $root = strpos($content, self::COMPOSITION_ROOT_MARK);
        self::assertIsInt($root, 'The composition root is in the file.');
        self::assertGreaterThan($previous, $root, 'The composition root is last.');
        self::assertStringNotContainsString('/**', $content, 'Comments are stripped.');
        self::assertStringNotContainsString("\n    ", $content, 'Indentation is stripped.');
    }

    private function runtimeAsset(): File
    {
        return $this->get(Repository::class)->createAsset(RuntimeFileInterface::FILE_ID, self::DESIGN);
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $instance = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $instance);

        return $instance;
    }
}
