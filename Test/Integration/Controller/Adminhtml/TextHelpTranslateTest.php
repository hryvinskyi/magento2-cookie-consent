<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\AdminSetupWizard\Api\WizardContributionInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpInterface;
use Hryvinskyi\CookieConsent\Model\TextHelp\TextHelp;
use Hryvinskyi\CookieConsent\Model\TextHelp\TextTranslation;
use Hryvinskyi\CookieConsent\Model\Wizard\ConsentWizardData;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\TextHelpSection;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsTheWizard;
use Hryvinskyi\CookieConsent\Test\Integration\Model\TextHelp\Fixture\FixedTextHelpProvider;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The translate endpoint through the real admin and container: with a provider contributed to the text-help pool it
 * answers the provider's cleaned text, for a user who may open the setup and nothing else; with none it answers
 * `not_configured`; a user who may open none of the screens that translate is refused; and the wizard's `textHelp`
 * section says whether text help is there
 *
 * The pool starts each test empty, so a provider an installed module contributes neither answers nor is asked here;
 * the test's provider is added by object manager configuration for the test alone, and taken away again. The
 * parent class's access test with every rule is kept; its test without the rule is replaced, since one rule taken away
 * leaves the other two.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class TextHelpTranslateTest extends AbstractBackendController
{
    use AsksAsTheWizard;

    private const TRANSLATE = 'backend/cookieconsent/texthelp/translate';

    /**
     * Objects that hold the text-help facade, built again once the pool changes
     */
    private const HOLDERS = [
        TextHelp::class,
        TextHelpInterface::class,
        TextTranslation::class,
        TextHelpSection::class,
        ConsentWizardData::class,
    ];

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::setup';

    /**
     * @var string
     */
    protected $uri = self::TRANSLATE;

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

    public function testWithAProviderTheProvidersTextIsAnsweredToASetupOnlyUser(): void
    {
        $this->providers(['fixture' => ['instance' => FixedTextHelpProvider::class]]);
        $this->allowOnly(['Hryvinskyi_CookieConsent::setup']);

        self::assertSame(
            ['outcome' => 'answered', 'text' => 'Übersetzt: Accept all'],
            $this->post(self::TRANSLATE, $this->body())
        );
        $section = $this->textHelpSection();
        self::assertTrue($section['present'] ?? null);
        self::assertSame('Translate', $this->at($section, 'presentation', 'translateLabel'));
        self::assertSame('paused', $this->at($section, 'availability', 'state'));
        self::assertIsString($section['endpoint'] ?? null);
        self::assertStringContainsString('/cookieconsent/texthelp/translate/', $section['endpoint']);
    }

    public function testWithoutAProviderTheAnswerIsNotConfigured(): void
    {
        self::assertSame(['outcome' => 'not_configured'], $this->post(self::TRANSLATE, $this->body()));
        self::assertSame(['present' => false], $this->textHelpSection());
    }

    public function testAnUnknownKindOrStoreIsRefused(): void
    {
        self::assertSame(
            ['error' => 'unknown_kind'],
            $this->post(self::TRANSLATE, ['kind' => 'headline'] + $this->body(), 400)
        );
        self::assertSame(
            ['error' => 'unknown_store'],
            $this->post(self::TRANSLATE, ['to' => 999999] + $this->body(), 400)
        );
    }

    /**
     * The action has three access rules, any one of which allows it, so taking one away refuses nothing: a user who
     * may open none of the screens that translate is refused
     *
     * @inheritDoc
     */
    public function testAclNoAccess(): void
    {
        $this->allowOnly([]);
        $this->newExchange();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, $this->body());
        $this->follow(self::TRANSLATE);

        self::assertSame(403, $this->httpResponse()->getHttpResponseCode());
    }

    /**
     * A translation request of a button label from the default texts into the default store view
     *
     * @return array<string, mixed>
     */
    private function body(): array
    {
        return ['text' => 'Accept all', 'kind' => 'button_label', 'from' => 0, 'to' => $this->storeViewId()];
    }

    /**
     * The wizard's `textHelp` section as its contribution gives it now
     *
     * @return array<mixed>
     */
    private function textHelpSection(): array
    {
        $data = $this->testObjectManager()->get(ConsentWizardData::class);
        self::assertInstanceOf(WizardContributionInterface::class, $data);
        $section = $this->at($data->getExtensionData(), 'cookie_consent', 'textHelp');
        self::assertIsArray($section);

        return $section;
    }

    /**
     * Set the text-help pool and build its holders again
     *
     * @param array<string, array{instance: class-string}> $providers
     * @return void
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
