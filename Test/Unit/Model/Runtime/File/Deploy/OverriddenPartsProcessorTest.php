<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\File\Deploy;

use Hryvinskyi\CookieConsent\Model\Runtime\File\Deploy\OverriddenPartsProcessor;
use Hryvinskyi\CookieConsent\Model\Runtime\File\RuntimeFileInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPool;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimePartFake;
use Magento\Deploy\Package\Package;
use Magento\Deploy\Package\PackageFile;
use Magento\Deploy\Package\PackagePool;
use Magento\Framework\View\Asset\PreProcessor\FileNameResolver;
use Magento\Framework\View\Design\ThemeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A deployment package that would share the module's runtime file is given a copy of its own, for its own design,
 * exactly when its theme — the theme itself or one it inherits from — overrides a file the runtime file is built
 * from: a part's file or the composition root. A theme whose own files the runtime file is not built from keeps
 * sharing the module's file.
 */
class OverriddenPartsProcessorTest extends TestCase
{
    private const MODULE = 'Hryvinskyi_CookieConsent';
    private const DESIGN = ['area' => 'frontend', 'theme' => 'Acme/child', 'locale' => 'en_US'];

    /**
     * @return array<string, array{array{own?: list<string>, inherited?: list<string>}, bool}>
     */
    public static function themeFiles(): array
    {
        return [
            'a part overridden by the theme itself' => [['own' => ['js/runtime/clock.js']], true],
            'the composition root overridden by a theme it inherits from' => [
                ['inherited' => ['js/runtime/main.js']],
                true,
            ],
            'only a file the runtime file is not built from' => [
                ['own' => ['js/banner.js'], 'inherited' => ['js/banner.js']],
                false,
            ],
        ];
    }

    /**
     * @param array{own?: list<string>, inherited?: list<string>} $themeFiles the module's files the themes override
     * @param bool $ownsACopy
     */
    #[DataProvider('themeFiles')]
    public function testAPackageOwnsARuntimeFileExactlyWhenItsThemesOverrideASourceOfIt(
        array $themeFiles,
        bool $ownsACopy
    ): void {
        $pool = $this->createMock(PackagePool::class);
        $resolver = $this->createMock(FileNameResolver::class);
        $module = new Package($pool, $resolver, 'frontend', Package::BASE_THEME, Package::BASE_LOCALE, true);
        foreach (['js/runtime.js', 'js/runtime/clock.js', 'js/runtime/main.js', 'js/banner.js'] as $fileName) {
            $this->file($fileName, null)->setPackage($module);
        }
        $parent = new Package($pool, $resolver, 'frontend', 'Acme/parent', Package::BASE_LOCALE, true);
        foreach ($themeFiles['inherited'] ?? [] as $fileName) {
            $this->file($fileName, 'Acme/parent')->setPackage($parent);
        }
        $package = new Package($pool, $resolver, 'frontend', self::DESIGN['theme'], self::DESIGN['locale']);
        foreach ($themeFiles['own'] ?? [] as $fileName) {
            $this->file($fileName, self::DESIGN['theme'])->setPackage($package);
        }
        $pool->method('getThemeModel')->willReturn($this->theme(self::DESIGN['theme'], $this->theme('Acme/parent')));
        $pool->method('getPackage')->willReturnCallback(
            static fn (string $path): ?Package => [
                'frontend/Magento/base/default' => $module,
                'frontend/Acme/parent/default' => $parent,
            ][$path] ?? null
        );

        $this->processor()->process($package, []);

        $copy = $package->getFile(RuntimeFileInterface::FILE_ID);
        self::assertSame(
            $ownsACopy ? ['map' => self::DESIGN, 'file' => self::DESIGN] : ['map' => null, 'file' => null],
            [
                'map' => $package->getMap()[RuntimeFileInterface::FILE_ID] ?? null,
                'file' => $copy instanceof PackageFile
                    ? ['area' => $copy->getArea(), 'theme' => $copy->getTheme(), 'locale' => $copy->getLocale()]
                    : null,
            ]
        );
    }

    private function processor(): OverriddenPartsProcessor
    {
        return new OverriddenPartsProcessor(new PartPool([
            'config' => ['part' => new RuntimePartFake('config'), 'sortOrder' => 10],
            'clock' => ['part' => new RuntimePartFake('clock'), 'sortOrder' => 20],
        ]));
    }

    /**
     * One of the module's view files, as the module ships it (no theme) or as a theme overrides it
     *
     * @param string $fileName
     * @param string|null $theme
     * @return PackageFile
     */
    private function file(string $fileName, ?string $theme): PackageFile
    {
        $file = new PackageFile($fileName, '/src/' . $fileName, 'frontend', $theme, null, self::MODULE);
        $file->setDeployedFileName($fileName);

        return $file;
    }

    private function theme(string $path, ?ThemeInterface $parent = null): ThemeInterface
    {
        $theme = $this->createMock(ThemeInterface::class);
        $theme->method('getThemePath')->willReturn($path);
        $theme->method('getParentTheme')->willReturn($parent);

        return $theme;
    }
}
