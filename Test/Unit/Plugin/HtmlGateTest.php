<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Plugin;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Model\Gate\SkipPathMatcher;
use Hryvinskyi\CookieConsent\Model\Gate\StoreSkipPaths;
use Hryvinskyi\CookieConsent\Model\Html\AttributeText;
use Hryvinskyi\CookieConsent\Model\Html\EmbedTagGate;
use Hryvinskyi\CookieConsent\Model\Html\HtmlGate as Rewriter;
use Hryvinskyi\CookieConsent\Model\Html\ScriptTagGate;
use Hryvinskyi\CookieConsent\Model\Html\StartTagWriter;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Hryvinskyi\CookieConsent\Plugin\HtmlGate;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Gate\Fake\HoldBackSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Gate\Fake\PagePathFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Gate\Fake\StoreBasePathFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\HtmlTagScannerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\StoreRuleSetFake;
use Laminas\Http\Header\HeaderInterface;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Session\Config\ConfigInterface as SessionConfig;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Framework\Stdlib\DateTime;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The plugin gates an HTML body only, returns before reading anything it does not need, leaves the page alone where
 * the store does not hold back and on the store's never-block pages, and on a failure sends the page as rendered,
 * not cacheable, with a critical line
 */
class HtmlGateTest extends TestCase
{
    private const TRACKER = '<script src="https://tracker.example/t.js"></script>';
    private const GATED = '<script type="text/plain" data-consent-category="marketing"'
        . ' src="https://tracker.example/t.js"></script>';
    private const CACHE_CONTROL = 'max-age=86400, public, s-maxage=86400';

    /**
     * @var ConsentSettingsFake
     */
    private ConsentSettingsFake $settings;

    /**
     * @var StoreRuleSetFake
     */
    private StoreRuleSetFake $rules;

    /**
     * @var HtmlTagScannerFake
     */
    private HtmlTagScannerFake $scanner;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    /**
     * @var HoldBackSettingsFake
     */
    private HoldBackSettingsFake $holdBack;

    /**
     * @var StoreBasePathFake
     */
    private StoreBasePathFake $basePath;

    /**
     * @var PagePathFake
     */
    private PagePathFake $page;

    protected function setUp(): void
    {
        $this->settings = new ConsentSettingsFake();
        $this->rules = new StoreRuleSetFake($this->trackerRule());
        $this->scanner = new HtmlTagScannerFake();
        $this->logger = new LoggerFake();
        $this->holdBack = new HoldBackSettingsFake(true, ['/checkout']);
        $this->basePath = new StoreBasePathFake('/de/');
        $this->page = new PagePathFake('/de/catalog/product/view');
    }

    public function testAMatchingTagOfAnHtmlPageIsHeldBackAndThePageStaysCacheable(): void
    {
        $response = $this->response('<html><head>' . self::TRACKER . '</head></html>');

        $result = $this->renderedResult();
        self::assertSame($result, $this->plugin()->afterRenderResult($this->renderedResult(), $result, $response));

        self::assertSame('<html><head>' . self::GATED . '</head></html>', $response->getContent());
        self::assertSame(self::CACHE_CONTROL, $this->header($response, 'Cache-Control'));
        self::assertSame([['rulesForStore', 5], ['forStore', 5]], $this->rules->asked);
        self::assertSame([], $this->logger->records);
    }

    public function testAnHtmlContentTypeWithParametersCountsAsHtml(): void
    {
        $response = $this->response(self::TRACKER, 'Text/HTML; charset=UTF-8');

        $this->afterRender($response);

        self::assertSame(self::GATED, $response->getContent());
    }

    public function testAJsonAnswerHoldingAScriptTagIsLeftAsItIsWithoutReadingAnything(): void
    {
        $json = '{"html":"' . addslashes(self::TRACKER) . '"}';
        $response = $this->response($json, 'application/json');

        $this->afterRender($response);

        self::assertSame($json, $response->getContent());
        self::assertSame(0, $this->settings->reads);
        self::assertSame([], $this->rules->asked);
        self::assertSame(0, $this->scanner->scans);
    }

    public function testAnEmptyBodyIsLeftAsItIs(): void
    {
        $response = $this->response('');

        $this->afterRender($response);

        self::assertSame('', $response->getContent());
        self::assertSame(0, $this->settings->reads);
    }

    public function testAResponseThatIsNotAnHttpOneIsLeftAlone(): void
    {
        $result = $this->renderedResult();

        self::assertSame(
            $result,
            $this->plugin()->afterRenderResult(
                $this->renderedResult(),
                $result,
                $this->createMock(ResponseInterface::class)
            )
        );
        self::assertSame(0, $this->settings->reads);
    }

    public function testWithTheModuleOffNoRuleIsRead(): void
    {
        $this->settings->enabled = false;
        $response = $this->response(self::TRACKER);

        $this->afterRender($response);

        self::assertSame(self::TRACKER, $response->getContent());
        self::assertSame([], $this->rules->asked);
        self::assertSame(0, $this->scanner->scans);
        self::assertSame([], $this->holdBack->reads);
    }

    public function testWithHoldingBackOffThePageIsLeftAsItIsWithoutReadingARuleOrAPath(): void
    {
        $this->holdBack->holdsBack = false;
        $response = $this->response(self::TRACKER);

        $this->afterRender($response);

        self::assertSame(self::TRACKER, $response->getContent());
        self::assertSame([['holdsBack', 5]], $this->holdBack->reads);
        self::assertSame([], $this->rules->asked);
        self::assertSame(0, $this->scanner->scans);
        self::assertSame(self::CACHE_CONTROL, $this->header($response, 'Cache-Control'));
    }

    public function testOnANeverBlockPageThePageIsLeftAsItIsCacheableAndNotScanned(): void
    {
        $this->page->path = '/de/checkout/onepage/success';
        $response = $this->response(self::TRACKER);

        $this->afterRender($response);

        self::assertSame(self::TRACKER, $response->getContent());
        self::assertSame([], $this->rules->asked);
        self::assertSame(0, $this->scanner->scans);
        self::assertSame([5], $this->basePath->asked);
        self::assertSame(self::CACHE_CONTROL, $this->header($response, 'Cache-Control'));
        self::assertSame([], $this->logger->records);
    }

    public function testOnAPageWhosePathOnlyStartsLikeANeverBlockPageTheTagIsHeldBack(): void
    {
        $this->page->path = '/de/checkoutx';
        $response = $this->response(self::TRACKER);

        $this->afterRender($response);

        self::assertSame(self::GATED, $response->getContent());
    }

    public function testTheNeverBlockLinesAreRelativeToTheStoresBasePath(): void
    {
        $this->page->path = '/checkout';
        $response = $this->response(self::TRACKER);

        $this->afterRender($response);

        self::assertSame(self::GATED, $response->getContent(), 'A page outside the base path is held back.');
    }

    public function testAStoreWhoseBasePathCannotBeReadIsTreatedLikeAFailingGate(): void
    {
        $this->basePath->unresolvable = true;
        $response = $this->response(self::TRACKER);

        $this->afterRender($response);

        self::assertSame(self::TRACKER, $response->getContent());
        $this->assertNotCacheable($response);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level'] ?? null);
        self::assertSame(0, $this->scanner->scans);
    }

    public function testAStoreWithoutARuleIsNotScanned(): void
    {
        $this->rules = new StoreRuleSetFake();
        $response = $this->response(self::TRACKER);

        $this->afterRender($response);

        self::assertSame(self::TRACKER, $response->getContent());
        self::assertSame(0, $this->scanner->scans);
        self::assertSame([['rulesForStore', 5]], $this->rules->asked);
        self::assertSame(self::CACHE_CONTROL, $this->header($response, 'Cache-Control'));
    }

    public function testAThrowingScannerSendsThePageAsRenderedNotCacheableWithACriticalLine(): void
    {
        $failure = new \RuntimeException('scanner broke');
        $this->scanner = new HtmlTagScannerFake($failure);
        $response = $this->response(self::TRACKER);

        $this->afterRender($response);

        self::assertSame(self::TRACKER, $response->getContent());
        $this->assertNotCacheable($response);
        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level']);
        self::assertSame($failure, $this->logger->records[0]['context']['exception'] ?? null);
        self::assertSame(5, $this->logger->records[0]['context']['store'] ?? null);
    }

    public function testRulesThatCannotBeReadAreTreatedLikeAFailingGate(): void
    {
        $this->rules = new StoreRuleSetFake([], true);
        $response = $this->response(self::TRACKER);

        $this->afterRender($response);

        self::assertSame(self::TRACKER, $response->getContent());
        $this->assertNotCacheable($response);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level'] ?? null);
        self::assertSame(0, $this->scanner->scans);
    }

    private function assertNotCacheable(HttpResponse $response): void
    {
        $cacheControl = (string) $this->header($response, 'Cache-Control');
        self::assertStringContainsString('no-store', $cacheControl);
        self::assertStringNotContainsString('public', $cacheControl);
    }

    private function afterRender(HttpResponse $response): void
    {
        $this->plugin()->afterRenderResult($this->renderedResult(), $this->renderedResult(), $response);
    }

    private function plugin(): HtmlGate
    {
        $text = new AttributeText();
        $writer = new StartTagWriter($text);
        $store = new class implements CurrentStoreInterface {
            public function id(): int
            {
                return 5;
            }
        };

        return new HtmlGate(
            new ConsentActivityFake($this->settings),
            $this->rules,
            $store,
            new Rewriter($this->scanner, [
                'script' => new ScriptTagGate($text, $writer),
                'iframe' => new EmbedTagGate($text, $writer),
            ]),
            $this->logger,
            $this->holdBack,
            new StoreSkipPaths($this->holdBack, $this->basePath, new SkipPathMatcher()),
            new SkipPathMatcher(),
            $this->page
        );
    }

    /**
     * A real HTTP response with the body, a public caching header and, when given, a content type
     *
     * @param string $body
     * @param string|null $contentType
     * @return HttpResponse
     */
    private function response(string $body, ?string $contentType = null): HttpResponse
    {
        $response = new HttpResponse(
            $this->createMock(HttpRequest::class),
            $this->createMock(CookieManagerInterface::class),
            $this->createMock(CookieMetadataFactory::class),
            $this->createMock(HttpContext::class),
            new DateTime(),
            $this->createMock(SessionConfig::class)
        );
        $response->setContent($body);
        $response->setHeader('Cache-Control', self::CACHE_CONTROL, true);
        if ($contentType !== null) {
            $response->setHeader('Content-Type', $contentType, true);
        }

        return $response;
    }

    private function header(HttpResponse $response, string $name): ?string
    {
        $header = $response->getHeader($name);

        return $header instanceof HeaderInterface ? $header->getFieldValue() : null;
    }

    private function renderedResult(): ResultInterface
    {
        return $this->createMock(ResultInterface::class);
    }

    /**
     * @return list<\Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface>
     */
    private function trackerRule(): array
    {
        return [(new BlockingRuleDataFactoryFake())->create(
            (new RulePatternFactoryFake())->create(RuleTarget::ScriptSrc, 'tracker.example'),
            'marketing',
            'Ads'
        )];
    }
}
