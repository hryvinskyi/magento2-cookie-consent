<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime;

use Hryvinskyi\CookieConsent\Model\Cache\PolicyCacheTag;
use Hryvinskyi\CookieConsent\Model\Runtime\ActiveParts;
use Hryvinskyi\CookieConsent\Model\Runtime\ClosureAssembler;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPool;
use Hryvinskyi\CookieConsent\Model\Runtime\RequiredParts;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAssembler;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentCacheFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\MinifierFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\PartSourceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimePartFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\ViewContextFake;
use Magento\Framework\Code\Minifier\AdapterInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The assembler wraps the active parts and the composition root exactly as the browser tests do, minifies the
 * result, caches it outside developer mode, and answers nothing at all rather than half a runtime
 */
class RuntimeAssemblerTest extends TestCase
{
    private const CONFIG = 'Hryvinskyi_CookieConsent::js/runtime/config.js';
    private const CONSENT = 'Hryvinskyi_CookieConsent::js/runtime/consent.js';
    private const CONFIG_SOURCE = "parts['config'] = function (deps) {\n    return 1;\n};\n";
    private const CONSENT_SOURCE = "parts['consent'] = function () {\n    return 2;\n};\n";
    private const MAIN_SOURCE = "(function () {\n    parts.config();\n})();\n";

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;
    /**
     * @var ConsentCacheFake
     */
    private ConsentCacheFake $cache;
    /**
     * @var PartSourceFake
     */
    private PartSourceFake $source;
    /**
     * @var ViewContextFake
     */
    private ViewContextFake $view;

    protected function setUp(): void
    {
        $this->logger = new LoggerFake();
        $this->cache = new ConsentCacheFake();
        $this->source = new PartSourceFake([
            self::CONFIG => self::CONFIG_SOURCE,
            self::CONSENT => self::CONSENT_SOURCE,
            ClosureAssembler::MAIN_FILE_ID => self::MAIN_SOURCE,
        ]);
        $this->view = new ViewContextFake();
    }

    public function testTheWrapperIsTheBrowserTestsOwnByteForByte(): void
    {
        $script = $this->assembler($this->identity())->forStore(1);

        self::assertSame(
            "(function () {\n    var parts = {};\n"
            . self::CONFIG_SOURCE . "\n" . self::CONSENT_SOURCE . "\n" . self::MAIN_SOURCE
            . "\n})();\n",
            $script
        );
        self::assertSame([self::CONFIG, self::CONSENT, ClosureAssembler::MAIN_FILE_ID], $this->source->reads);
    }

    public function testThePartsAreJoinedInPoolOrderWithTheCompositionRootLast(): void
    {
        $script = $this->assembler($this->identity(), [
            'consent' => ['part' => new RuntimePartFake('consent'), 'sortOrder' => 5],
            'config' => ['part' => new RuntimePartFake('config'), 'sortOrder' => 50],
        ])->forStore(1);

        self::assertLessThan(strpos($script, 'return 1'), strpos($script, 'return 2'));
        self::assertLessThan(strpos($script, 'parts.config()'), strpos($script, 'return 1'));
    }

    public function testTheScriptIsMinified(): void
    {
        $minifier = new MinifierFake();

        $script = $this->assembler($minifier)->forStore(1);

        self::assertSame(1, $minifier->calls);
        self::assertStringNotContainsString("\n", $script);
        self::assertStringStartsWith('(function () {var parts = {};parts[\'config\']', $script);
    }

    #[DataProvider('failingMinifiers')]
    public function testAFailingMinifierLeavesTheScriptUnminifiedAndIsLoggedWithTheStore(
        AdapterInterface $minifier
    ): void {
        $script = $this->assembler($minifier)->forStore(3);

        self::assertStringStartsWith("(function () {\n    var parts = {};\n", $script);
        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::ERROR, $this->logger->records[0]['level']);
        self::assertSame(3, $this->logger->records[0]['context']['store'] ?? null);
    }

    /**
     * A minifier that throws, and one that returns nothing: the two ways the closure stays unminified
     *
     * @return array<string, array{AdapterInterface}>
     */
    public static function failingMinifiers(): array
    {
        return [
            'it throws' => [new MinifierFake(new \RuntimeException('unterminated regex'))],
            'it returns nothing' => [new class implements AdapterInterface {
                /**
                 * @param string $content
                 * @return string
                 */
                public function minify($content)
                {
                    return " \n";
                }
            }],
        ];
    }

    public function testAnEmptyPartFileMakesTheScriptUnavailableNamingTheFile(): void
    {
        $this->source->files[self::CONSENT] = " \n";

        self::assertSame('', $this->assembler(new MinifierFake())->forStore(1));
        $this->assertOneCriticalLineNaming(self::CONSENT);
    }

    public function testAMissingPartFileMakesTheScriptUnavailableNamingTheFile(): void
    {
        unset($this->source->files[self::CONFIG]);

        self::assertSame('', $this->assembler(new MinifierFake())->forStore(1));
        $this->assertOneCriticalLineNaming(self::CONFIG);
    }

    public function testAnEmptyCompositionRootMakesTheScriptUnavailable(): void
    {
        $this->source->files[ClosureAssembler::MAIN_FILE_ID] = '';

        self::assertSame('', $this->assembler(new MinifierFake())->forStore(1));
        $this->assertOneCriticalLineNaming(ClosureAssembler::MAIN_FILE_ID);
    }

    public function testAMissingRequiredPartMakesTheScriptUnavailable(): void
    {
        $script = $this->assembler(new MinifierFake(), [
            'config' => ['part' => new RuntimePartFake('config'), 'sortOrder' => 10],
            'consent' => ['part' => new RuntimePartFake('consent', null, false), 'sortOrder' => 20],
        ])->forStore(1);

        self::assertSame('', $script);
        $this->assertOneCriticalLineNaming('consent');
        self::assertSame([], $this->source->reads, 'Nothing is read for a runtime that cannot start.');
    }

    public function testARequiredPartWhoseActivityThrowsMakesTheScriptUnavailable(): void
    {
        $script = $this->assembler(new MinifierFake(), [
            'config' => [
                'part' => new RuntimePartFake('config', null, new \RuntimeException('down')),
                'sortOrder' => 1,
            ],
            'consent' => ['part' => new RuntimePartFake('consent'), 'sortOrder' => 2],
        ])->forStore(1);

        self::assertSame('', $script);
    }

    public function testAnOptionalPartThatThrowsIsLeftOutAndTheScriptStillBuilt(): void
    {
        $this->source->files['Hryvinskyi_CookieConsent::js/runtime/gates.js'] = "parts['gates'] = 1;";

        $script = $this->assembler($this->identity(), [
            'config' => ['part' => new RuntimePartFake('config'), 'sortOrder' => 10],
            'consent' => ['part' => new RuntimePartFake('consent'), 'sortOrder' => 20],
            'gates' => ['part' => new RuntimePartFake('gates', null, new \RuntimeException('x')), 'sortOrder' => 30],
        ])->forStore(1);

        self::assertNotSame('', $script);
        self::assertStringNotContainsString("parts['gates']", $script);
    }

    public function testAScriptThatWouldEndItsElementIsUnavailable(): void
    {
        $this->source->files[self::CONSENT] = "parts['consent'] = function () { return '</SCRIPT>'; };";

        self::assertSame('', $this->assembler(new MinifierFake())->forStore(1));
        $this->assertOneCriticalLineNaming('</script');
    }

    public function testOutsideDeveloperModeTheScriptIsCachedUnderTheStoresTag(): void
    {
        $first = $this->assembler(new MinifierFake())->forStore(2);
        $this->source->files[self::CONFIG] = "parts['config'] = 'changed';";

        $second = $this->assembler(new MinifierFake())->forStore(2);

        self::assertSame($first, $second, 'A fresh assembler reads the cached script.');
        self::assertCount(1, $this->cache->entries);
        $entry = array_values($this->cache->entries)[0];
        self::assertSame($first, $entry['data']);
        self::assertSame([(new PolicyCacheTag())->forStore(2)], $entry['tags']);
    }

    public function testInDeveloperModeTheScriptIsNeitherCachedNorReadFromTheCache(): void
    {
        $this->view->developerMode = true;

        $this->assembler(new MinifierFake())->forStore(1);

        self::assertSame(0, $this->cache->saves);
        self::assertSame(0, $this->cache->loads);
    }

    public function testAnUnavailableScriptIsNotCached(): void
    {
        $this->source->files[self::CONSENT] = '';

        $this->assembler(new MinifierFake())->forStore(1);

        self::assertSame(0, $this->cache->saves);
    }

    public function testTheScriptIsKeptForTheRestOfTheRequestUntilReset(): void
    {
        $assembler = $this->assembler(new MinifierFake());
        $assembler->forStore(1);
        $loads = $this->cache->loads;

        $assembler->forStore(1);
        self::assertSame($loads, $this->cache->loads);

        $assembler->_resetState();
        $assembler->forStore(1);
        self::assertSame($loads + 1, $this->cache->loads);
    }

    public function testTheCacheKeyVariesByStoreThemeAndStaticVersion(): void
    {
        $this->assembler(new MinifierFake())->forStore(1);
        $this->assembler(new MinifierFake())->forStore(2);
        $this->view->theme = 'frontend/Acme/child';
        $this->assembler(new MinifierFake())->forStore(1);
        $this->view->version = '1794528001';
        $this->assembler(new MinifierFake())->forStore(1);

        self::assertCount(4, $this->cache->entries);
        foreach (array_keys($this->cache->entries) as $id) {
            self::assertMatchesRegularExpression('/^' . RuntimeAssembler::CACHE_ID_PREFIX . '\d+_[0-9a-f]{40}$/D', $id);
        }
    }

    /**
     * An assembler over the given pool items; config and consent, both required, by default
     *
     * @param AdapterInterface $minifier
     * @param array<string, array{part: RuntimePartFake, sortOrder: int}>|null $items
     * @return RuntimeAssembler
     */
    private function assembler(AdapterInterface $minifier, ?array $items = null): RuntimeAssembler
    {
        $items ??= [
            'config' => ['part' => new RuntimePartFake('config'), 'sortOrder' => 10],
            'consent' => ['part' => new RuntimePartFake('consent'), 'sortOrder' => 20],
        ];

        return new RuntimeAssembler(
            new ActiveParts(new PartPool($items), $this->logger),
            new RequiredParts(['config', 'consent']),
            new ClosureAssembler($this->source, $minifier, $this->logger),
            $this->cache,
            new PolicyCacheTag(),
            $this->view,
            $this->logger
        );
    }

    /**
     * A minifier that changes nothing, so the wrapper itself can be compared
     *
     * @return AdapterInterface
     */
    private function identity(): AdapterInterface
    {
        return new class implements AdapterInterface {
            /**
             * @param string $content
             * @return string
             */
            public function minify($content)
            {
                return $content;
            }
        };
    }

    private function assertOneCriticalLineNaming(string $what): void
    {
        $critical = array_values(array_filter(
            $this->logger->records,
            static fn (array $record): bool => $record['level'] === LogLevel::CRITICAL
        ));
        self::assertCount(1, $critical);
        self::assertStringContainsString($what, $critical[0]['message']);
    }
}
