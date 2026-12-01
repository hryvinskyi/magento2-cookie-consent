<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\File;

use Hryvinskyi\CookieConsent\Model\Runtime\File\RuntimeFile;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\File\Fake\LocalAssetFake;
use Magento\Framework\App\State;
use Magento\Framework\Config\ScopeInterface;
use Magento\Framework\View\Asset\File\FallbackContext;
use Magento\Framework\View\Asset\Minification;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The runtime file is this module's `js/runtime.js`, under its plain name or the minified one the store asks for
 * when it minifies JavaScript, and no other file
 */
class RuntimeFileTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string, 2: bool}>
     */
    public static function assets(): array
    {
        return [
            'the module\'s runtime file' => ['Hryvinskyi_CookieConsent', 'js/runtime.js', true],
            'the same under its minified name' => ['Hryvinskyi_CookieConsent', 'js/runtime.min.js', true],
            'another file of the module' => ['Hryvinskyi_CookieConsent', 'js/runtime/main.js', false],
            'the same path under another module' => ['Magento_Theme', 'js/runtime.js', false],
        ];
    }

    #[DataProvider('assets')]
    public function testIsTheRuntimeFileOnlyWhenItIsThisModulesRuntimeScript(
        string $module,
        string $filePath,
        bool $expected
    ): void {
        $runtimeFile = new RuntimeFile($this->minifyingJavaScript());

        self::assertSame(
            $expected,
            $runtimeFile->isAsset(new LocalAssetFake(
                $module,
                $filePath,
                new FallbackContext('https://example.test/static/', 'frontend', 'Magento/luma', 'en_US')
            ))
        );
    }

    /**
     * The platform's minification as a store that minifies JavaScript outside developer mode has it
     *
     * @return Minification
     */
    private function minifyingJavaScript(): Minification
    {
        $scope = new class implements ScopeInterface {
            /**
             * @var string
             */
            private string $scope = 'global';

            public function getCurrentScope()
            {
                return $this->scope;
            }

            public function setCurrentScope($scope)
            {
                $this->scope = (string) $scope;
            }
        };

        return new Minification(
            new ScopeConfigFake(['dev/js/minify_files' => '1']),
            new State($scope, State::MODE_PRODUCTION)
        );
    }
}
