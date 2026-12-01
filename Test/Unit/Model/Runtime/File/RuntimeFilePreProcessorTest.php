<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\File;

use Hryvinskyi\CookieConsent\Model\Runtime\ClosureAssembler;
use Hryvinskyi\CookieConsent\Model\Runtime\File\RuntimeFile;
use Hryvinskyi\CookieConsent\Model\Runtime\File\RuntimeFilePreProcessor;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPool;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPoolInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\RequiredParts;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\MinifierFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\PartSourceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimePartFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\File\Fake\LocalAssetFake;
use Magento\Framework\App\State;
use Magento\Framework\Config\ScopeInterface;
use Magento\Framework\View\Asset\ContentProcessorException;
use Magento\Framework\View\Asset\File\FallbackContext;
use Magento\Framework\View\Asset\Minification;
use Magento\Framework\View\Asset\PreProcessor\Chain;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The asset pipeline builds the runtime file as the closure of every declared part, read for the asset's own design,
 * whatever any store makes active; a build that cannot make it fails with a content-processor error, the one a static
 * deployment ends the package's deployment on, and the placeholder is never left in its place
 */
class RuntimeFilePreProcessorTest extends TestCase
{
    private const MODULE = 'Hryvinskyi_CookieConsent';
    private const PLACEHOLDER = "/* built when the file is deployed */\n";
    private const GATES = 'Hryvinskyi_CookieConsent::js/runtime/gates.js';

    /**
     * @var PartSourceFake
     */
    private PartSourceFake $source;

    /**
     * @var array<string, RuntimePartFake>
     */
    private array $parts;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->source = new PartSourceFake([
            'Hryvinskyi_CookieConsent::js/runtime/config.js' => "parts['config'] = 1;",
            'Hryvinskyi_CookieConsent::js/runtime/kernel.js' => "parts['kernel'] = 2;",
            self::GATES => "parts['gates'] = 3;",
            ClosureAssembler::MAIN_FILE_ID => 'main();',
        ]);
        $this->parts = [
            'config' => new RuntimePartFake('config'),
            'kernel' => new RuntimePartFake('kernel', null, false),
            'gates' => new RuntimePartFake('gates', null, new \RuntimeException('no store configuration')),
        ];
        $this->logger = new LoggerFake();
    }

    public function testTheRuntimeFileIsTheClosureOfEveryDeclaredPartReadForTheAssetsDesign(): void
    {
        $chain = $this->chain('js/runtime.js');

        $this->preProcessor($this->pool())->process($chain);

        self::assertSame(
            "(function () {var parts = {};parts['config'] = 1;parts['kernel'] = 2;parts['gates'] = 3;main();})();",
            $chain->getContent()
        );
        self::assertSame(
            array_fill(0, 4, ['area' => 'frontend', 'theme' => 'Acme/child', 'locale' => 'uk_UA']),
            $this->source->designs
        );
        foreach ($this->parts as $code => $part) {
            self::assertSame([], $part->questions, 'The part "' . $code . '" was asked about a store.');
        }
    }

    public function testAMinifierThatFailsDoesNotFailTheBuildAndIsLoggedWithTheAssetsPath(): void
    {
        $chain = $this->chain('js/runtime.js');
        $minifier = new MinifierFake(new \RuntimeException('unterminated regex'));

        $this->preProcessor($this->pool(), ['config', 'kernel'], $minifier)->process($chain);

        self::assertSame(
            "(function () {\n    var parts = {};\nparts['config'] = 1;\nparts['kernel'] = 2;\nparts['gates'] = 3;\n"
            . "main();\n})();\n",
            $chain->getContent()
        );
        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::ERROR, $this->logger->records[0]['level']);
        self::assertSame(
            'frontend/Acme/child/uk_UA/Hryvinskyi_CookieConsent/js/runtime.js',
            $this->logger->records[0]['context']['file'] ?? null
        );
    }

    public function testAnotherAssetIsLeftAsItIs(): void
    {
        $chain = $this->chain('js/runtime/main.js');

        $this->preProcessor($this->pool())->process($chain);

        self::assertSame(self::PLACEHOLDER, $chain->getContent());
        self::assertSame([], $this->source->reads);
    }

    public function testAPartFileThatCannotBeReadFailsTheBuildNamingTheFile(): void
    {
        unset($this->source->files[self::GATES]);

        $failure = $this->failureOf($this->pool(), ['config', 'kernel']);

        self::assertStringContainsString(self::GATES, $failure->getMessage());
    }

    public function testAPoolWithoutARequiredPartFailsTheBuildNamingThePart(): void
    {
        $failure = $this->failureOf($this->pool(), ['config', 'pending-receipts', 'kernel']);

        self::assertStringContainsString('pending-receipts', $failure->getMessage());
    }

    public function testAnyOtherFailureFailsTheBuildCarryingItsCause(): void
    {
        $cause = new \LogicException('The runtime part "broken" is not a part code.');
        $pool = new class ($cause) implements PartPoolInterface {
            public function __construct(private readonly \LogicException $cause)
            {
            }

            public function parts(): array
            {
                throw $this->cause;
            }
        };

        $failure = $this->failureOf($pool, ['config', 'kernel']);

        self::assertStringContainsString($cause->getMessage(), $failure->getMessage());
        self::assertSame($cause, $failure->getPrevious());
    }

    /**
     * The content-processor error the runtime file's build fails with; the chain keeps the placeholder
     *
     * @param PartPoolInterface $pool
     * @param list<string> $required
     * @return ContentProcessorException
     */
    private function failureOf(PartPoolInterface $pool, array $required): ContentProcessorException
    {
        $chain = $this->chain('js/runtime.js');
        try {
            $this->preProcessor($pool, $required)->process($chain);
        } catch (ContentProcessorException $failure) {
            self::assertSame(self::PLACEHOLDER, $chain->getContent(), 'No content is published.');

            return $failure;
        }

        self::fail('The build did not fail.');
    }

    /**
     * @param PartPoolInterface $pool
     * @param list<string> $required
     * @param MinifierFake|null $minifier
     * @return RuntimeFilePreProcessor
     */
    private function preProcessor(
        PartPoolInterface $pool,
        array $required = ['config', 'kernel'],
        ?MinifierFake $minifier = null
    ): RuntimeFilePreProcessor {
        return new RuntimeFilePreProcessor(
            new RuntimeFile($this->minification()),
            $pool,
            new RequiredParts($required),
            new ClosureAssembler($this->source, $minifier ?? new MinifierFake(), $this->logger)
        );
    }

    /**
     * The test's parts in a pool, in the order given
     *
     * @return PartPool
     */
    private function pool(): PartPool
    {
        $items = [];
        $order = 0;
        foreach ($this->parts as $code => $part) {
            $items[$code] = ['part' => $part, 'sortOrder' => $order += 10];
        }

        return new PartPool($items);
    }

    /**
     * A chain over a JavaScript file of this module in a child theme's Ukrainian design, holding the placeholder
     *
     * @param string $filePath
     * @return Chain
     */
    private function chain(string $filePath): Chain
    {
        $asset = new LocalAssetFake(
            self::MODULE,
            $filePath,
            new FallbackContext('https://example.test/static/', 'frontend', 'Acme/child', 'uk_UA')
        );

        return new Chain($asset, self::PLACEHOLDER, 'js', '/source/' . $filePath);
    }

    /**
     * The platform's minification in developer mode, where file names carry no minified sign
     *
     * @return Minification
     */
    private function minification(): Minification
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

        return new Minification(new ScopeConfigFake(), new State($scope, State::MODE_DEVELOPER));
    }
}
