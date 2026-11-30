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
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Rule\StoreRuleSet;
use Hryvinskyi\HeadTagManager\Api\HeadTagManagerInterface;
use Magento\Cms\Api\Data\PageInterface;
use Magento\Cms\Api\GetPageByIdentifierInterface;
use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The home page through real dispatch, its content written by the test with a frame a stored rule holds back: the
 * page carries the placeholder's template, one wording part per active category of the store in its order, and on
 * the frame the attributes the placeholder reads, written by the HTML gate
 *
 * The home page gets its own content back and the stored rule goes back with the transaction; every cleanup step
 * runs whatever an earlier one threw.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class EmbedPlaceholderPageTest extends AbstractController
{
    private const FRAME = '<iframe src="https://player.example.org/v/7" width="560" height="315"></iframe>';
    private const TEMPLATE = '<template id="hryvinskyi-cookie-consent-embed">';
    private const HOME = 'home';

    /**
     * The home page's own content while a test has replaced it; null when the test has not
     *
     * @var string|null
     */
    private ?string $homeContent = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetShared();
        $this->headTagManager()->clear();
    }

    protected function tearDown(): void
    {
        $failure = null;
        foreach ([
            fn () => $this->restoreHomeContent(),
            fn () => $this->policyChange()->flush(),
            fn () => $this->headTagManager()->clear(),
            fn () => $this->resetShared(),
            fn () => parent::tearDown(),
        ] as $step) {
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

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAPageWithAHeldBackFrameCarriesThePlaceholdersTemplateAndTheGatesAttributes(): void
    {
        $this->storeRule();
        $this->writeHomeContent(self::FRAME);

        $this->dispatch('/');

        $body = $this->body();
        self::assertSame(1, substr_count($body, self::TEMPLATE), 'The template is printed once.');
        $xpath = $this->parse($body);
        $codes = [];
        $parts = $this->elements($xpath, '//template[@id="hryvinskyi-cookie-consent-embed"]/*[@data-cc-part]');
        foreach ($parts as $part) {
            $codes[] = $part->getAttribute('data-cc-category');
            self::assertMatchesRegularExpression('#\AAllow .+ cookies\z#', $part->getAttribute('data-cc-phrase-allow'));
            self::assertNotSame('', $part->getAttribute('data-cc-phrase-watch'));
            self::assertNotSame('', $part->getAttribute('data-cc-phrase-see'));
        }
        self::assertSame($this->activeCategoryCodes(), $codes);
        self::assertCount(
            1,
            $this->elements($xpath, '//template[@id="hryvinskyi-cookie-consent-embed"]/*[@data-cc-layer="embed"]')
        );

        $frames = $this->elements($xpath, '//iframe[@data-consent-src="https://player.example.org/v/7"]');
        self::assertCount(1, $frames, 'The frame is held back.');
        $frame = $frames[0];
        self::assertFalse($frame->hasAttribute('src'));
        self::assertNotSame('', $frame->getAttribute('data-consent-category'));
        self::assertContains($frame->getAttribute('data-consent-category'), $codes, 'Its category has a wording.');
        if (!$frame->hasAttribute('data-consent-placeholder')) {
            self::assertNotSame('', $frame->getAttribute('data-consent-label'));
        }
        self::assertStringNotContainsString(self::FRAME, $body);
    }

    /**
     * Store an embed rule for the frame with a placeholder title and a provider, and announce the change
     *
     * @return void
     */
    private function storeRule(): void
    {
        $factory = $this->_objectManager->get(BlockingRuleFactoryInterface::class);
        self::assertInstanceOf(BlockingRuleFactoryInterface::class, $factory);
        $repository = $this->_objectManager->get(BlockingRuleRepositoryInterface::class);
        self::assertInstanceOf(BlockingRuleRepositoryInterface::class, $repository);
        $rule = $factory->create(RuleTarget::EmbedSrc, 'player.example.org/v/', 'marketing', 'Sample videos', true);
        $rule->setPlaceholderTitle('Sample video')->setProvider('Sample Player');
        $repository->save($rule);
        $this->policyChange()->flush();
        $this->resetShared();
    }

    /**
     * The codes of the default store's active categories, in its order
     *
     * @return list<string>
     */
    private function activeCategoryCodes(): array
    {
        $stores = $this->_objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $stores);
        $policy = $this->_objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicyInterface::class, $policy);
        $codes = [];
        foreach ($policy->forStore((int) $stores->getDefaultStoreView()?->getId())->getCategories() as $category) {
            $codes[] = $category->getCode();
        }

        return $codes;
    }

    /**
     * Write the markup of the test into the home page's content, keeping the page's own content to put back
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
     * Put the home page's own content back when the test replaced it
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

    private function parse(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML('<?xml encoding="utf-8"?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        self::assertTrue($loaded, 'The page parses.');

        return new \DOMXPath($document);
    }

    /**
     * @param \DOMXPath $xpath
     * @param string $query
     * @return list<\DOMElement>
     */
    private function elements(\DOMXPath $xpath, string $query): array
    {
        $found = $xpath->query($query);
        self::assertNotFalse($found, $query);
        $elements = [];
        foreach ($found as $node) {
            if ($node instanceof \DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    private function body(): string
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return (string) $response->getBody();
    }

    private function resetShared(): void
    {
        $rules = $this->_objectManager->get(StoreRuleSetInterface::class);
        self::assertInstanceOf(StoreRuleSet::class, $rules);
        $rules->_resetState();
        $policy = $this->_objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $policy);
        $policy->_resetState();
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
}
