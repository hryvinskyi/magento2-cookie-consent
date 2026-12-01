<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Runtime\File;

use Hryvinskyi\CookieConsent\Model\Runtime\File\RuntimeFileInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPoolInterface;
use Magento\Deploy\Console\DeployStaticOptions as Options;
use Magento\Deploy\Package\PackagePool;
use Magento\Deploy\Service\Bundle;
use Magento\Deploy\Service\DeployStaticContent;
use Magento\Deploy\Strategy\DeployStrategyFactory;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Utility\Files;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\View\Asset\Minification;
use Magento\Framework\View\Asset\Repository;
use Magento\Framework\View\Asset\RepositoryMap;
use Magento\TestFramework\App\State;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager as TestObjectManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * What a static deployment publishes of the runtime: each theme's runtime file holds the theme's own part files, and
 * no JavaScript bundle holds the runtime file or one of the module's part files
 *
 * A theme's override of a runtime part reaches the runtime file the theme's pages load, under each static deployment
 * strategy, and a theme without the override is given the module's part. The runtime file and the module's part
 * files are classic scripts that no RequireJS module asks for, and the page loads the runtime file by a script
 * element of its own, so a bundle that held them would only add their bytes to every page.
 *
 * A real deployment of the frontend's JavaScript into the sandbox's static directory, in production mode, for themes
 * of the test's own: one with no override, one that overrides the clock part, and a child of that one. Each theme's
 * address is resolved the way a page resolves it, through the asset repository and the deployment's map.
 *
 * The test leaves the process and the sandbox as it found them: the application mode, the static and preprocessed
 * directories (moved aside before, put back after), the shared objects a deployment fills, the static list of view
 * files the deployment collects, and the locale it switches to.
 */
#[DbIsolation(false)]
#[DataFixture('Hryvinskyi_CookieConsent::Test/Integration/_files/consent_test_themes.php')]
class RuntimeFileDeploymentTest extends TestCase
{
    private const LOCALE = 'en_US';

    /** The test's themes, by the name the expectations use */
    private const THEMES = [
        'plain' => 'HryvinskyiConsentTest/plain',
        'override' => 'HryvinskyiConsentTest/override',
        'child' => 'HryvinskyiConsentTest/child',
    ];

    /** A string literal only the theme's clock part holds */
    private const THEME_CLOCK_MARK = 'hryvinskyi-consent-test-theme-clock';

    /** Printed only by the composition root, the last file of the closure */
    private const COMPOSITION_ROOT_MARK = 'hryvinskyi-cookie-consent-config';

    private const THEME_CLOCK = 'the theme\'s clock';
    private const MODULE_CLOCK = 'the module\'s clock';

    /**
     * The opening of the runtime file's closure, as a bundle stores it: each bundled file is a value of a JSON object
     * written with unescaped slashes, so these characters are kept as they are
     */
    private const CLOSURE_OPENING = '(function(){var parts={};';

    /** Where the module keeps the runtime file and its part files, as the start of a bundle entry's name */
    private const RUNTIME_ENTRY = '"Hryvinskyi_CookieConsent/js/runtime';

    /** The file id prefix of the module's own part files */
    private const MODULE_PART_FILE = 'Hryvinskyi_CookieConsent::js/runtime/';

    /** A bundle entry of another module's RequireJS script, which a bundle of the theme holds */
    private const OTHER_MODULE_ENTRY = '"Magento_Ui/js/core/app.js":';

    /**
     * Shared objects that keep what one deployment found for the life of the process: the packages and their
     * files, and every deployment map read so far, the answer "there is none" included
     */
    private const DEPLOYMENT_STATE = [PackagePool::class, RepositoryMap::class, Repository::class];

    /** Directories the deployment writes, each moved aside for the test's duration */
    private const WRITTEN = [
        [DirectoryList::PUB, DirectoryList::STATIC_VIEW],
        [DirectoryList::VAR_DIR, DirectoryList::TMP_MATERIALIZATION_DIR],
    ];

    /**
     * @var TestObjectManager
     */
    private TestObjectManager $objectManager;

    /** @var array<class-string, object> */
    private array $sharedBefore = [];

    /**
     * @var string
     */
    private string $modeBefore;

    /**
     * @var string
     */
    private string $localeBefore;

    /**
     * @var mixed the view files list as the process held it before the test
     */
    private mixed $viewFilesBefore;

    /** @var list<array{WriteInterface, string, string}> */
    private array $movedAside = [];

    /**
     * @return array<string, array{string}>
     */
    public static function strategies(): array
    {
        return [
            'quick' => [DeployStrategyFactory::DEPLOY_STRATEGY_QUICK],
            'compact' => [DeployStrategyFactory::DEPLOY_STRATEGY_COMPACT],
            'standard' => [DeployStrategyFactory::DEPLOY_STRATEGY_STANDARD],
        ];
    }

    protected function setUp(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        self::assertInstanceOf(TestObjectManager::class, $objectManager);
        $this->objectManager = $objectManager;
        foreach (self::DEPLOYMENT_STATE as $type) {
            $this->sharedBefore[$type] = $this->get($type);
        }
        $this->localeBefore = $this->get(ResolverInterface::class)->getLocale();
        $this->viewFilesBefore = $this->viewFiles()->getValue();

        $filesystem = $this->get(Filesystem::class);
        $suffix = '.aside-' . bin2hex(random_bytes(4));
        foreach (self::WRITTEN as [$code, $name]) {
            $directory = $filesystem->getDirectoryWrite($code);
            if ($directory->isExist($name)) {
                $directory->getDriver()->rename(
                    $directory->getAbsolutePath($name),
                    $directory->getAbsolutePath($name . $suffix)
                );
                $this->movedAside[] = [$directory, $name, $name . $suffix];
            }
        }

        $state = $this->get(State::class);
        $this->modeBefore = (string) $state->getMode();
        $state->setMode(State::MODE_PRODUCTION);
        $this->get(Minification::class)->_resetState();
    }

    protected function tearDown(): void
    {
        $this->get(State::class)->setMode($this->modeBefore);
        $this->get(Minification::class)->_resetState();

        $filesystem = $this->get(Filesystem::class);
        foreach (self::WRITTEN as [$code, $name]) {
            $filesystem->getDirectoryWrite($code)->delete($name);
        }
        foreach ($this->movedAside as [$directory, $name, $aside]) {
            $directory->getDriver()->rename($directory->getAbsolutePath($aside), $directory->getAbsolutePath($name));
        }

        $this->viewFiles()->setValue(null, $this->viewFilesBefore);
        $this->get(ResolverInterface::class)->setLocale($this->localeBefore);
        foreach ($this->sharedBefore as $type => $instance) {
            $this->objectManager->addSharedInstance($instance, $type);
        }
    }

    #[DataProvider('strategies')]
    public function testEachThemesRuntimeFileHoldsTheClockPartItsDesignResolves(string $strategy): void
    {
        $this->deploy($strategy, array_values(self::THEMES), false);

        $served = [];
        foreach (self::THEMES as $name => $theme) {
            $served[$name] = $this->clockServedTo($theme);
        }

        self::assertSame(
            ['plain' => self::MODULE_CLOCK, 'override' => self::THEME_CLOCK, 'child' => self::THEME_CLOCK],
            $served
        );
    }

    /**
     * The bundler takes the same path for every file under each strategy: the compact strategy's map and the quick
     * and standard strategies' scan of the package both name a file "<Module>/<path>", which is what the exclusions
     * of the theme's view configuration are compared with, so one strategy shows the rule
     */
    public function testNoJavaScriptBundleHoldsTheRuntimeFileOrOneOfTheModulesPartFiles(): void
    {
        $theme = self::THEMES['plain'];
        $this->deploy(DeployStrategyFactory::DEPLOY_STRATEGY_QUICK, [$theme], true);

        $bundles = $this->bundlesOf($theme);
        $runtime = [];
        foreach ($bundles as $name => $content) {
            foreach ($this->runtimeNeedles() as $what => $holds) {
                if ($holds($content)) {
                    $runtime[] = $name . ' holds ' . $what;
                }
            }
        }

        self::assertSame(
            ['bundles written' => true, 'another module\'s script bundled' => true, 'runtime in a bundle' => []],
            [
                'bundles written' => $bundles !== [],
                'another module\'s script bundled' => str_contains(implode('', $bundles), self::OTHER_MODULE_ENTRY),
                'runtime in a bundle' => $runtime,
            ]
        );
    }

    /**
     * What only the runtime file or one of the module's part files holds, each as a test of a bundle's text
     *
     * @return array<string, callable(string): bool>
     */
    private function runtimeNeedles(): array
    {
        $needles = [
            'the runtime file\'s closure' => static fn (string $bundle): bool => str_contains(
                $bundle,
                self::CLOSURE_OPENING
            ),
            'an entry of the module\'s runtime directory or file' => static fn (string $bundle): bool => str_contains(
                $bundle,
                self::RUNTIME_ENTRY
            ),
        ];
        foreach ($this->get(PartPoolInterface::class)->parts() as $code => $part) {
            if (!str_starts_with($part->getFileId(), self::MODULE_PART_FILE)) {
                continue;
            }
            $assignment = '/parts\[\'' . preg_quote($code, '/') . '\'\]\s*=\s*function/';
            $needles['the part file of "' . $code . '"'] = static fn (string $bundle): bool => preg_match(
                $assignment,
                $bundle
            ) === 1;
        }

        return $needles;
    }

    /**
     * The JavaScript bundles the deployment wrote for a theme, by file name
     *
     * @param string $theme
     * @return array<string, string>
     */
    private function bundlesOf(string $theme): array
    {
        $static = $this->get(Filesystem::class)->getDirectoryRead(DirectoryList::STATIC_VIEW);
        $directory = 'frontend/' . $theme . '/' . self::LOCALE . '/' . Bundle::BUNDLE_JS_DIR;
        if (!$static->isDirectory($directory)) {
            return [];
        }
        $bundles = [];
        foreach ($static->read($directory) as $path) {
            if (is_string($path) && $static->isFile($path)) {
                $bundles[basename($path)] = $static->readFile($path);
            }
        }

        return $bundles;
    }

    /**
     * Deploy the frontend's JavaScript of the given themes, then let the next asset request read the new map
     *
     * @param string $strategy
     * @param list<string> $themes
     * @param bool $bundles
     * @return void
     */
    private function deploy(string $strategy, array $themes, bool $bundles): void
    {
        $this->forget(...self::DEPLOYMENT_STATE);
        $deployment = $this->objectManager->create(DeployStaticContent::class, ['logger' => new NullLogger()]);
        self::assertInstanceOf(DeployStaticContent::class, $deployment);
        $deployment->deploy($this->options($strategy, $themes, $bundles));
        $this->forget(RepositoryMap::class, Repository::class);
    }

    /**
     * Which clock part the runtime file at the theme's address holds, or what is wrong with the file
     *
     * @param string $theme
     * @return string
     */
    private function clockServedTo(string $theme): string
    {
        $path = $this->get(Repository::class)->createAsset(
            RuntimeFileInterface::FILE_ID,
            ['area' => 'frontend', 'theme' => $theme, 'locale' => self::LOCALE]
        )->getPath();
        $static = $this->get(Filesystem::class)->getDirectoryRead(DirectoryList::STATIC_VIEW);
        if (!$static->isFile($path)) {
            return 'no file at ' . $path;
        }
        $content = $static->readFile($path);
        $clock = strpos($content, "parts['clock']=");
        $root = strrpos($content, self::COMPOSITION_ROOT_MARK);
        if (!str_starts_with($content, '(function(){var parts={};')
            || !str_ends_with(rtrim($content), '})();')
            || $clock === false
            || $root === false
            || $root < $clock
        ) {
            return 'no closure of the parts and the composition root at ' . $path;
        }

        return str_contains($content, self::THEME_CLOCK_MARK) ? self::THEME_CLOCK : self::MODULE_CLOCK;
    }

    /**
     * The frontend's JavaScript of the given themes in one locale, nothing else, in this process; with bundles, the
     * deployment also writes each theme's RequireJS bundles, which it builds whenever this option allows it
     *
     * @param string $strategy
     * @param list<string> $themes
     * @param bool $bundles
     * @return array<string, mixed>
     */
    private function options(string $strategy, array $themes, bool $bundles): array
    {
        return [
            Options::DRY_RUN => false,
            Options::NO_JAVASCRIPT => false,
            Options::NO_JS_BUNDLE => !$bundles,
            Options::NO_CSS => true,
            Options::NO_LESS => true,
            Options::NO_IMAGES => true,
            Options::NO_FONTS => true,
            Options::NO_HTML => true,
            Options::NO_MISC => true,
            Options::NO_HTML_MINIFY => true,
            Options::NO_PARENT => false,
            Options::AREA => ['frontend'],
            Options::EXCLUDE_AREA => ['none'],
            Options::THEME => $themes,
            Options::EXCLUDE_THEME => ['none'],
            Options::LANGUAGE => [self::LOCALE],
            Options::EXCLUDE_LANGUAGE => ['none'],
            Options::JOBS_AMOUNT => 0,
            Options::SYMLINK_LOCALE => false,
            Options::STRATEGY => $strategy,
        ];
    }

    /**
     * Drop shared instances, so the next request for each builds a fresh one
     *
     * @param class-string ...$types
     * @return void
     */
    private function forget(string ...$types): void
    {
        foreach ($types as $type) {
            $this->objectManager->removeSharedInstance($type);
        }
    }

    /**
     * The process-wide list of view files a deployment collects once and keeps
     *
     * @return \ReflectionProperty
     */
    private function viewFiles(): \ReflectionProperty
    {
        return new \ReflectionProperty(Files::class, '_cache');
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $instance = $this->objectManager->get($type);
        self::assertInstanceOf($type, $instance);

        return $instance;
    }
}
