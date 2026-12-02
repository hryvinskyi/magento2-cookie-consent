<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\View;

use Magento\Deploy\Service\Bundle;
use Magento\Deploy\Service\DeployStaticFile;
use Magento\Framework\App\Area;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Module\Dir;
use Magento\Framework\Module\Dir\Reader as ModuleDirReader;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * What the platform's bundler writes into a theme's JavaScript bundles once every script this module ships for the
 * theme's area is deployed beside it: none of the module's ES modules or classic scripts, in the storefront's theme
 * and in the admin's alike, and in the admin only the configuration page's field logic, a RequireJS module.
 *
 * The scripts go through the static-content deployment's own per-file step and the bundles through the deployment's
 * own bundler, for one theme of each area, so the exclusions are judged the way a deployment with JavaScript bundling
 * on applies them.
 */
class ScriptBundleExclusionTest extends TestCase
{
    private const MODULE = 'Hryvinskyi_CookieConsent';

    private const LOCALE = 'en_US';

    /** A script of the storefront's library that no theme keeps out of its bundles */
    private const STOREFRONT_LIBRARY_SCRIPT = 'mage/cookies.js';

    /** A script of the admin library that the admin theme keeps in its bundles */
    private const ADMIN_LIBRARY_SCRIPT = 'mage/adminhtml/accordion.js';

    /** The configuration page's field logic, as the bundles name it */
    private const FIELDS_MODULE = self::MODULE . '/js/config/banner-fields.js';

    /**
     * The files a test published into the static view directory, to remove afterwards
     *
     * @var list<string>
     */
    private array $published = [];

    /**
     * The bundle directories a test wrote, to remove afterwards
     *
     * @var list<string>
     */
    private array $bundles = [];

    protected function tearDown(): void
    {
        $static = $this->service(Filesystem::class)->getDirectoryWrite(DirectoryList::STATIC_VIEW);
        foreach ([...$this->published, ...$this->bundles] as $path) {
            $static->delete($path);
        }
        $this->published = [];
        $this->bundles = [];
    }

    public function testTheStorefrontThemesBundlesHoldNoScriptOfTheModule(): void
    {
        $bundled = $this->bundle(Area::AREA_FRONTEND, 'Magento/blank', [self::STOREFRONT_LIBRARY_SCRIPT => '']);

        self::assertContains(
            self::STOREFRONT_LIBRARY_SCRIPT,
            $bundled,
            'The bundler wrote no bundle holding the library script deployed beside the module\'s scripts.'
        );
        self::assertSame([], $this->ofTheModule($bundled));
    }

    public function testTheAdminThemesBundlesHoldOnlyTheConfigurationPagesFieldLogic(): void
    {
        $bundled = $this->bundle(Area::AREA_ADMINHTML, 'Magento/backend', [self::ADMIN_LIBRARY_SCRIPT => '']);

        self::assertContains(
            self::ADMIN_LIBRARY_SCRIPT,
            $bundled,
            'The bundler wrote no bundle holding the library script deployed beside the module\'s scripts.'
        );
        self::assertSame([self::FIELDS_MODULE], $this->ofTheModule($bundled));
    }

    /**
     * Deploys every script the module ships for the area, and the given other scripts, for the theme; runs the
     * bundler for it; and answers the scripts its bundles hold, as the bundles name them
     *
     * @param string $area
     * @param string $theme
     * @param array<string, string> $others each other script's file name, with its module ('' for the library)
     * @return list<string>
     */
    private function bundle(string $area, string $theme, array $others): array
    {
        $deploy = $this->service(DeployStaticFile::class);
        $scripts = array_fill_keys($this->moduleScripts($area), self::MODULE) + $others;
        $static = $this->service(Filesystem::class)->getDirectoryRead(DirectoryList::STATIC_VIEW);
        foreach ($scripts as $fileName => $module) {
            $path = $deploy->deployFile(
                (string) $fileName,
                ['area' => $area, 'theme' => $theme, 'locale' => self::LOCALE, 'module' => $module]
            );
            self::assertStringStartsWith($area . '/' . $theme . '/' . self::LOCALE . '/', $path);
            self::assertTrue($static->isFile($path), 'The static deployment published no file at ' . $path . '.');
            $this->published[] = $path;
        }

        $this->service(Bundle::class)->deploy($area, $theme, self::LOCALE);

        $directory = $area . '/' . $theme . '/' . self::LOCALE . '/' . Bundle::BUNDLE_JS_DIR;
        $this->bundles[] = $directory;
        $bundled = [];
        foreach ($static->search('*.js', $directory) as $file) {
            self::assertIsString($file);
            $bundled = [...$bundled, ...$this->namesIn($static->readFile($file))];
        }
        sort($bundled);

        return $bundled;
    }

    /**
     * The file names, below the module's `web` directory, of every script the module ships for the area: its own
     * and those of the base area, which every area serves
     *
     * @param string $area
     * @return list<string>
     */
    private function moduleScripts(string $area): array
    {
        $view = $this->service(ModuleDirReader::class)->getModuleDir(Dir::MODULE_VIEW_DIR, self::MODULE);
        $scripts = [];
        foreach (['base', $area] as $scope) {
            $web = $view . '/' . $scope . '/web';
            if (!is_dir($web . '/js')) {
                continue;
            }
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($web . '/js', \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($files as $file) {
                if ($file instanceof \SplFileInfo && $file->getExtension() === 'js') {
                    $scripts[] = substr($file->getPathname(), strlen($web) + 1);
                }
            }
        }
        self::assertNotSame([], $scripts, 'The module ships no script for the ' . $area . ' area.');

        return $scripts;
    }

    /**
     * The scripts one bundle file holds: each content pool of a bundle is a JSON object keyed by the script's path
     *
     * @param string $bundle
     * @return list<string>
     */
    private function namesIn(string $bundle): array
    {
        preg_match_all('/^\s*"[a-z]+":(\{.*\})$/m', $bundle, $pools);
        $names = [];
        foreach ($pools[1] as $pool) {
            $contents = json_decode($pool, true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($contents);
            foreach (array_keys($contents) as $name) {
                $names[] = str_replace('.min.js', '.js', (string) $name);
            }
        }

        return $names;
    }

    /**
     * The module's own scripts among the bundled ones
     *
     * @param list<string> $bundled
     * @return list<string>
     */
    private function ofTheModule(array $bundled): array
    {
        return array_values(array_filter(
            $bundled,
            static fn (string $name): bool => str_starts_with($name, self::MODULE . '/')
        ));
    }

    /**
     * The application's shared instance of a service
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function service(string $type): object
    {
        $service = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $service);

        return $service;
    }
}
