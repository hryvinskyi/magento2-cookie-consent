<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Rule\StoreRuleSet;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\DeliverySettings;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAssembler;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Html\Fixture\StoredRulesOnly;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\Fixture\PageCacheSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\HtmlGateFixture\GateRewiring;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\HtmlGateFixture\RecordingLogger;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\HtmlGateFixture\ScannerProbe;
use Hryvinskyi\HeadTagManager\Api\HeadTagManagerInterface;
use Laminas\Http\Header\HeaderInterface;
use Magento\Cms\Api\Data\PageInterface;
use Magento\Cms\Api\GetPageByIdentifierInterface;
use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Framework\App\PageCache\Kernel;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;
use Psr\Log\LogLevel;

/**
 * The home page through real dispatch, its content written by the test: the scripts and the frame a stored rule
 * names leave the server held back, a neighbour no rule names is untouched, the built-in page cache stores the
 * gated page, the consent runtime itself stays a running script, a failing gate sends the page as rendered and
 * uncached, and a store without an active rule is not scanned at all
 *
 * The module's cache type and the full-page cache are switched on and emptied for each test and put back as they
 * were, emptied again. A page the built-in cache serves does not reach the response a controller test reads, so the
 * stored page is read from the page cache itself. Every cleanup step runs whatever the test did and whatever an
 * earlier step threw: the scanner and the logger a test planted are removed, the home page gets its own content
 * back, and the stored rules go back with the transaction.
 *
 * Other modules may contribute rules to every store. A case whose assertion depends on exactly which rules the store
 * has gets a gate plugin built over the stored rules alone; the others run on the installation's whole rule set and
 * assert only what holds whatever is added to it.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class HtmlGatePageTest extends AbstractController
{
    private const TRACKER = '<script src="https://tracker.example/t.js" async nonce="fixture"></script>';
    private const TRACKER_GATED = '<script type="text/plain" data-consent-category="marketing"'
        . ' data-consent-rule="%d" src="https://tracker.example/t.js" async nonce="fixture"></script>';
    private const INLINE = "<script>window.fixtureStatsQueue = [];fixtureStatsQueue.push('pv');</script>";
    private const INLINE_GATED = '<script type="text/plain" data-consent-category="statistics" data-consent-rule="%d">'
        . "window.fixtureStatsQueue = [];fixtureStatsQueue.push('pv');</script>";
    private const EMBED = '<iframe src="https://www.video.example/embed/1" width="10" height="10"></iframe>';
    private const EMBED_GATED = '<iframe data-consent-category="marketing" data-consent-rule="%d"'
        . ' data-consent-label="Video player" data-consent-src="https://www.video.example/embed/1" width="10"'
        . ' height="10"></iframe>';
    private const MAP = '<iframe src="https://maps.example.net/embed?q=1"></iframe>';
    private const MAP_GATED = '<iframe data-consent-category="preferences" data-consent-rule="%d"'
        . ' data-consent-placeholder="0" data-consent-src="https://maps.example.net/embed?q=1"></iframe>';
    private const PLAYER = '<iframe src="https://player.example.org/v/1"></iframe>';
    private const PLAYER_GATED = '<iframe data-consent-category="marketing" data-consent-rule="%d"'
        . ' data-consent-label="Example video" data-consent-provider="Example Player"'
        . ' data-consent-src="https://player.example.org/v/1"></iframe>';
    private const NEIGHBOUR = '<script src="https://cdn.example/neighbour.js" data-fixture="neighbour"></script>';
    private const HOME = 'home';

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $consentCache;

    /**
     * @var PageCacheSwitch
     */
    private PageCacheSwitch $pageCache;

    /**
     * @var GateRewiring
     */
    private GateRewiring $rewiring;

    /**
     * The home page's own content while a test has replaced it; null when the test has not
     *
     * @var string|null
     */
    private ?string $homeContent = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->consentCache = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->pageCache = new PageCacheSwitch();
        $this->rewiring = new GateRewiring($this->_objectManager);
        $this->resetShared();
        $this->headTagManager()->clear();
    }

    protected function tearDown(): void
    {
        $this->everyStep(
            fn () => $this->rewiring->restore(),
            fn () => $this->restoreHomeContent(),
            fn () => $this->policyChange()->flush(),
            fn () => $this->headTagManager()->clear(),
            fn () => $this->resetShared(),
            fn () => $this->pageCache->restore(),
            fn () => $this->consentCache->restore(),
            fn () => parent::tearDown()
        );
    }

    /**
     * The exact markup, and the neighbour no rule names, hold only when no other rule outranks or adds to the stored
     * ones, and other modules may contribute rules to every store: the gate's plugin is built by the container over
     * the stored rules alone, with the real scanner behind a counter. Everything else on the page is the
     * installation's own; the page cache case below runs on the installation's whole rule set.
     */
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWhatAStoredRuleNamesLeavesTheServerHeldBackAndTheNeighbourIsUntouched(): void
    {
        $ids = $this->storeRules();
        $this->writeHomeContent(self::TRACKER . self::INLINE . self::EMBED . self::NEIGHBOUR);
        $probe = $this->_objectManager->create(ScannerProbe::class);
        self::assertInstanceOf(ScannerProbe::class, $probe);
        $this->rewiring->plant($probe, null, (new StoredRulesOnly($this->_objectManager))->reader());

        $this->dispatch('/');

        self::assertGreaterThan(0, $probe->scans, 'The page went through the gate.');
        $body = $this->body();
        self::assertStringContainsString(sprintf(self::TRACKER_GATED, $ids[0]), $body);
        self::assertStringContainsString(sprintf(self::INLINE_GATED, $ids[1]), $body);
        self::assertStringContainsString(sprintf(self::EMBED_GATED, $ids[2]), $body);
        self::assertStringContainsString(self::NEIGHBOUR, $body);
        self::assertStringNotContainsString(self::TRACKER, $body);
        self::assertStringNotContainsString(self::EMBED, $body);
    }

    /**
     * A frame held back by a stored rule shows a placeholder with the rule's title and provider, or says it shows
     * none: the gate's plugin is built over the stored rules alone, as above
     */
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAGatedFrameCarriesThePlaceholderAttributesOnlyWhenItsRuleShowsAPlaceholder(): void
    {
        $map = $this->storeRule(
            RuleTarget::EmbedSrc,
            'maps.example.net',
            'preferences',
            'Store map',
            true,
            static function (BlockingRuleInterface $rule): void {
                $rule->setPlaceholder(false)->setPlaceholderTitle('Map')->setProvider('Maps Inc.');
            }
        );
        $player = $this->storeRule(
            RuleTarget::EmbedSrc,
            'player.example.org',
            'marketing',
            'Example videos',
            true,
            static function (BlockingRuleInterface $rule): void {
                $rule->setPatterns(['player.example.org', 'player-nocookie.example.org'])
                    ->setPlaceholderTitle('Example video')
                    ->setProvider('Example Player');
            }
        );
        $this->writeHomeContent(self::MAP . self::PLAYER);
        $probe = $this->_objectManager->create(ScannerProbe::class);
        self::assertInstanceOf(ScannerProbe::class, $probe);
        $this->rewiring->plant($probe, null, (new StoredRulesOnly($this->_objectManager))->reader());

        $this->dispatch('/');

        $body = $this->body();
        self::assertStringContainsString(sprintf(self::MAP_GATED, $map), $body);
        self::assertStringContainsString(sprintf(self::PLAYER_GATED, $player), $body);
    }

    /**
     * Runs on the installation's whole rule set, so it asserts only what holds whichever rules other modules add:
     * the stored rule's tracker and frame leave the server held back, and the page cache keeps the page as gated.
     */
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testThePageCacheStoresTheGatedPage(): void
    {
        $this->storeRules();
        $this->writeHomeContent(self::TRACKER . self::EMBED . self::NEIGHBOUR);

        $this->dispatch('/');
        self::assertSame('MISS', $this->header('X-Magento-Cache-Debug'));
        $rendered = $this->body();
        $stored = $this->storedPage();

        self::assertInstanceOf(HttpResponse::class, $stored, 'The page is served from the built-in page cache.');
        $served = (string) $stored->getBody();
        self::assertSame($rendered, $served);
        self::assertMatchesRegularExpression(
            '#<script type="text/plain" data-consent-category="[^"]+"(?: data-consent-rule="\d+")?'
                . ' src="https://tracker\.example/t\.js"#',
            $served,
            'The tracker is held back.'
        );
        self::assertMatchesRegularExpression(
            '#<iframe data-consent-category="[^"]+"[^>]* data-consent-src="https://www\.video\.example/embed/1"#',
            $served,
            'The frame is held back.'
        );
        self::assertStringNotContainsString(self::TRACKER, $served);
        self::assertStringNotContainsString(self::EMBED, $served);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(DeliverySettings::XML_PATH_DELIVERY, 'inline', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheRuntimeAndItsSettingsStayRunningWhenARuleMatchesTheRuntimesOwnText(): void
    {
        $runtime = $this->runtimeScript();
        $this->storeRule(RuleTarget::ScriptInline, $this->fragmentOf($runtime), 'marketing', '');

        $this->dispatch('/');

        $body = $this->body();
        $runtimeTag = $this->startTagBefore($body, $runtime);
        self::assertStringContainsString('data-consent-category="necessary"', $runtimeTag);
        self::assertStringNotContainsString('text/plain', $runtimeTag);
        self::assertMatchesRegularExpression(
            '#<script(?=[^>]*\btype="application/json")(?=[^>]*\bid="hryvinskyi-cookie-consent-config")[^>]*>#',
            $body,
            'The settings element is still a JSON block.'
        );
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAFailingGateSendsThePageAsRenderedNotCachedAndLogsACriticalLine(): void
    {
        $this->storeRules();
        $this->writeHomeContent(self::TRACKER . self::NEIGHBOUR);
        $probe = $this->_objectManager->create(ScannerProbe::class, ['failing' => true]);
        self::assertInstanceOf(ScannerProbe::class, $probe);
        $logger = new RecordingLogger();
        $this->rewiring->plant($probe, $logger);

        $this->dispatch('/');

        $body = $this->body();
        self::assertStringContainsString('</html>', $body, 'The page is delivered.');
        self::assertStringContainsString(self::TRACKER, $body, 'The page is sent as it was rendered.');
        self::assertStringContainsString('no-store', (string) $this->header('Cache-Control'));
        self::assertGreaterThan(0, $probe->scans);
        self::assertNotSame([], array_filter(
            $logger->records,
            static fn (array $record): bool => $record['level'] === LogLevel::CRITICAL
                && str_contains($record['message'], 'consent gate')
        ), 'A critical line names the gate.');
        self::assertFalse($this->storedPage(), 'The page cache stored nothing.');
    }

    /**
     * Other modules may contribute rules to every store, so the store's whole rule set cannot be made empty: the
     * gate's plugin is built by the container over the stored rules alone, of which the one stored is inactive,
     * with a scanner that counts its calls. Everything else on the page is the installation's own.
     */
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAStoreWithoutAnActiveRuleIsNotScannedAndItsPageIsLeftByteForByte(): void
    {
        $this->storeRule(RuleTarget::ScriptSrc, 'tracker.example', 'marketing', 'Ads', false);
        $rules = (new StoredRulesOnly($this->_objectManager))->reader();
        self::assertSame([], $rules->rulesForStore($this->defaultStoreId()), 'The stored rule is not active.');
        $content = self::TRACKER . self::INLINE . self::EMBED . self::NEIGHBOUR;
        $this->writeHomeContent($content);
        $probe = $this->_objectManager->create(ScannerProbe::class);
        self::assertInstanceOf(ScannerProbe::class, $probe);
        $this->rewiring->plant($probe, null, $rules);

        $this->dispatch('/');

        self::assertSame(0, $probe->scans, 'Nothing was scanned.');
        self::assertStringContainsString($content, $this->body());
    }

    /**
     * Run every cleanup step, then throw the first failure among them
     *
     * @param callable ...$steps
     * @return void
     */
    private function everyStep(callable ...$steps): void
    {
        $failure = null;
        foreach ($steps as $step) {
            try {
                $step();
            } catch (\Throwable $e) {
                $failure ??= $e;
            }
        }
        if ($failure !== null) {
            throw $failure;
        }
    }

    /**
     * Store the rules of these tests
     *
     * @return list<int> the ids of the tracker's, the inline script's and the frame's rule
     */
    private function storeRules(): array
    {
        return [
            $this->storeRule(RuleTarget::ScriptSrc, 'tracker.example', 'marketing', 'Ads'),
            $this->storeRule(RuleTarget::ScriptInline, 'fixtureStatsQueue.push(', 'statistics', ''),
            $this->storeRule(RuleTarget::EmbedSrc, 'www.video.example/embed/', 'marketing', 'Video player'),
        ];
    }

    /**
     * Store a rule and announce the change, so the store's rule set is read anew
     *
     * @param RuleTarget $target
     * @param string $pattern
     * @param string $categoryCode
     * @param string $label
     * @param bool $active
     * @param callable(BlockingRuleInterface): void|null $shape changes the rule before it is saved
     * @return int the rule's id
     */
    private function storeRule(
        RuleTarget $target,
        string $pattern,
        string $categoryCode,
        string $label,
        bool $active = true,
        ?callable $shape = null
    ): int {
        $factory = $this->_objectManager->get(BlockingRuleFactoryInterface::class);
        self::assertInstanceOf(BlockingRuleFactoryInterface::class, $factory);
        $repository = $this->_objectManager->get(BlockingRuleRepositoryInterface::class);
        self::assertInstanceOf(BlockingRuleRepositoryInterface::class, $repository);
        $rule = $factory->create($target, $pattern, $categoryCode, $label, $active);
        if ($shape !== null) {
            $shape($rule);
        }
        $id = (int) $repository->save($rule)->getId();
        $this->policyChange()->flush();
        $this->resetShared();

        return $id;
    }

    /**
     * Write the markup of a test into the home page's content, keeping the page's own content to put back
     *
     * @param string $markup
     * @return void
     */
    private function writeHomeContent(string $markup): void
    {
        $home = $this->homePage();
        $this->homeContent ??= (string) $home->getContent();
        $home->setContent('<div class="fixture">' . $markup . '</div>');
        $this->pages()->save($home);
    }

    /**
     * Put the home page's own content back when a test replaced it
     *
     * @return void
     */
    private function restoreHomeContent(): void
    {
        if ($this->homeContent === null) {
            return;
        }
        $home = $this->homePage();
        $home->setContent($this->homeContent);
        $this->homeContent = null;
        $this->pages()->save($home);
    }

    private function homePage(): PageInterface
    {
        $pages = $this->_objectManager->get(GetPageByIdentifierInterface::class);
        self::assertInstanceOf(GetPageByIdentifierInterface::class, $pages);

        return $pages->execute(self::HOME, 0);
    }

    private function pages(): PageRepositoryInterface
    {
        $repository = $this->_objectManager->get(PageRepositoryInterface::class);
        self::assertInstanceOf(PageRepositoryInterface::class, $repository);

        return $repository;
    }

    /**
     * The page the built-in page cache holds for this request, as it would serve it; false when it holds none
     *
     * @return HttpResponse|false
     */
    private function storedPage(): HttpResponse|false
    {
        $kernel = $this->_objectManager->get(Kernel::class);
        self::assertInstanceOf(Kernel::class, $kernel);
        $stored = $kernel->load();

        return $stored instanceof HttpResponse ? $stored : false;
    }

    /**
     * Thirty-two printable ASCII characters from the runtime, which an inline-text rule can name
     *
     * @param string $runtime
     * @return string
     */
    private function fragmentOf(string $runtime): string
    {
        $offset = 0;
        while ($offset + 32 <= strlen($runtime)) {
            $fragment = substr($runtime, $offset, 32);
            if (preg_match('/\A[\x20-\x7E]{32}\z/', $fragment) === 1) {
                return $fragment;
            }
            ++$offset;
        }
        self::fail('The runtime holds no run of 32 printable ASCII characters.');
    }

    /**
     * The start tag of the script whose text is the given one
     *
     * @param string $body
     * @param string $text
     * @return string
     */
    private function startTagBefore(string $body, string $text): string
    {
        $position = strpos($body, $text);
        self::assertIsInt($position, 'The runtime is printed inline in the page.');
        $start = strrpos(substr($body, 0, $position), '<script');
        self::assertIsInt($start);

        return substr($body, $start, $position - $start);
    }

    private function runtimeScript(): string
    {
        $assembler = $this->_objectManager->get(RuntimeScriptInterface::class);
        self::assertInstanceOf(RuntimeAssembler::class, $assembler);
        $assembler->_resetState();
        $script = $assembler->forStore($this->defaultStoreId());
        self::assertNotSame('', $script);

        return $script;
    }

    private function body(): string
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return (string) $response->getBody();
    }

    private function header(string $name): ?string
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        $header = $response->getHeader($name);

        return $header instanceof HeaderInterface ? $header->getFieldValue() : null;
    }

    private function resetShared(): void
    {
        $this->ruleSets()->_resetState();
        $policy = $this->_objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $policy);
        $policy->_resetState();
    }

    private function ruleSets(): StoreRuleSet
    {
        $rules = $this->_objectManager->get(StoreRuleSetInterface::class);
        self::assertInstanceOf(StoreRuleSet::class, $rules);

        return $rules;
    }

    private function policyChange(): PolicyChangeInterface
    {
        $change = $this->_objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);

        return $change;
    }

    private function headTagManager(): HeadTagManagerInterface
    {
        $manager = $this->_objectManager->get(HeadTagManagerInterface::class);
        self::assertInstanceOf(HeadTagManagerInterface::class, $manager);

        return $manager;
    }

    private function defaultStoreId(): int
    {
        $storeManager = $this->_objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }
}
