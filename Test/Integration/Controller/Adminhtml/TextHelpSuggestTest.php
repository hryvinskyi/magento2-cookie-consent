<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Api\TextHelpInterface;
use Hryvinskyi\CookieConsent\Model\TextHelp\TextHelp;
use Hryvinskyi\CookieConsent\Model\TextHelp\TextSuggestion;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsTheWizard;
use Hryvinskyi\CookieConsent\Test\Integration\Model\TextHelp\Fixture\FixedTextHelpProvider;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The suggestion endpoint through the real admin and container: a user who may open the Declaration or Observed
 * and nothing else may ask, a user who may open neither is refused; with a provider contributed to the text-help
 * pool it answers the provider's cleaned suggestion, with none it answers `not_configured`
 *
 * The pool starts each test empty, so a provider an installed module contributes neither answers nor is asked here;
 * the test's provider is added by object manager configuration for the test alone, and taken away again.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class TextHelpSuggestTest extends AbstractBackendController
{
    use AsksAsTheWizard;

    private const SUGGEST = 'backend/cookieconsent/texthelp/suggest';

    /**
     * Objects that hold the text-help facade, built again once the pool changes
     */
    private const HOLDERS = [TextHelp::class, TextHelpInterface::class, TextSuggestion::class];

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::declaration';

    /**
     * @var string
     */
    protected $uri = self::SUGGEST;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_POST;

    /**
     * Start every test with an empty text-help pool, whatever provider an installed module contributes, and send
     * requests the way the browser does, the parent's access tests included
     *
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->providers([]);
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, $this->body());
    }

    /**
     * Take the test's provider away
     *
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $this->providers([]);
        parent::tearDown();
    }

    public function testWithAProviderTheCleanedSuggestionIsAnsweredToAUserOfTheDeclarationOnly(): void
    {
        $this->providers(['fixture' => ['instance' => FixedTextHelpProvider::class]]);
        $this->allowOnly(['Hryvinskyi_CookieConsent::declaration']);

        $answer = $this->post(self::SUGGEST, $this->body());

        self::assertSame('answered', $answer['outcome'] ?? null);
        self::assertSame('Keeps the session of _a2b_probe', $answer['text'] ?? null, 'Markup is cleaned away.');
        self::assertSame('Fixture', $answer['provider'] ?? null);
        self::assertArrayNotHasKey('category', $answer, 'A category no store has is dropped.');
    }

    public function testAUserOfObservedAloneMayAskToo(): void
    {
        $this->providers(['fixture' => ['instance' => FixedTextHelpProvider::class]]);
        $this->allowOnly(['Hryvinskyi_CookieConsent::observed']);

        self::assertSame('answered', $this->post(self::SUGGEST, $this->body())['outcome'] ?? null);
    }

    public function testWithoutAProviderTheAnswerIsNotConfigured(): void
    {
        self::assertSame(['outcome' => 'not_configured'], $this->post(self::SUGGEST, $this->body()));
    }

    public function testARequestOfTheWrongShapeIsRefused(): void
    {
        $nameless = ['name' => ''] + $this->body();
        $beacon = ['kind' => 'beacon'] + $this->body();
        $faraway = ['store' => 9999] + $this->body();

        self::assertSame(['error' => 'body'], $this->post(self::SUGGEST, $nameless, 400));
        self::assertSame(['error' => 'unknown_kind'], $this->post(self::SUGGEST, $beacon, 400));
        self::assertSame(['error' => 'unknown_store'], $this->post(self::SUGGEST, $faraway, 400));
    }

    /**
     * The action has two access rules, any one of which allows it, so taking one away refuses nothing: a user who may
     * open neither screen is refused
     *
     * @inheritDoc
     */
    public function testAclNoAccess(): void
    {
        $this->allowOnly([]);
        $this->newExchange();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, $this->body());
        $this->follow(self::SUGGEST);

        self::assertSame(403, $this->httpResponse()->getHttpResponseCode());
    }

    /**
     * A request for the purpose of a cookie in the default texts
     *
     * @return array<string, mixed>
     */
    private function body(): array
    {
        return [
            'store' => 0,
            'name' => '_a2b_probe',
            'kind' => 'cookie',
            'provider' => '',
            'category' => '',
            'purpose' => '',
        ];
    }

    /**
     * Set the text-help providers of the container, and build the objects that hold the facade again
     *
     * @param array<string, array{instance: class-string}> $providers
     */
    private function providers(array $providers): void
    {
        $objectManager = $this->testObjectManager();
        $objectManager->configure([TextHelp::class => ['arguments' => ['textHelpProviders' => $providers]]]);
        foreach (self::HOLDERS as $holder) {
            $objectManager->removeSharedInstance($holder);
        }
    }
}
