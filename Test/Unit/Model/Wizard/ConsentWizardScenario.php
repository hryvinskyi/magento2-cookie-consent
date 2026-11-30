<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;
use Hryvinskyi\CookieConsent\Model\Admin\TextHelp\TextHelpLinks;
use Hryvinskyi\CookieConsent\Model\Revision\RevisionSince;
use Hryvinskyi\CookieConsent\Model\Revision\SeenRevisionRaise;
use Hryvinskyi\CookieConsent\Model\TextHelp\Availability;
use Hryvinskyi\CookieConsent\Model\TextHelp\Presentation;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\CategoriesSave;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\CategoriesSlice;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\CategoryEdits;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\CategoryShownTexts;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\LimitsSection;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\LocalesSection;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\PreviewSection;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\TextHelpSection;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyRevisionFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\CategoryBatchSaveFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\CategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\DictionaryTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\LanguageNamesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\PreviewAddressesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\RevisionDateFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\RevisionRaiseFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\ScopeLocalesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\StoreBannerTextsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\StoredCategoriesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\StoreTemplatesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\TextHelpFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\TrackerCountsFake;

/**
 * The shop of the consent wizard's contract fixture (`Test/_contract/consent-wizard.json`): one website with an English
 * store view (1, en_GB) and a German one (2, de_DE) under an en_US default; the shipped categories `necessary` and
 * `marketing` and the merchant's `loyalty`; revision 4, written on 2 September 2026
 *
 * The browser's tests read the same documents, so what the server's classes produce here is what the plug-in parses.
 */
trait ConsentWizardScenario
{
    /**
     * @var PolicyRevisionFake|null
     */
    private ?PolicyRevisionFake $scenarioRevision = null;

    /**
     * @var StoredCategoriesFake|null
     */
    private ?StoredCategoriesFake $scenarioCategories = null;

    /**
     * @var CategoryBatchSaveFake|null
     */
    private ?CategoryBatchSaveFake $scenarioBatch = null;

    /**
     * @var DictionaryTranslatorFake|null
     */
    private ?DictionaryTranslatorFake $scenarioTranslator = null;

    /**
     * @var LoggerFake|null
     */
    private ?LoggerFake $scenarioLogger = null;

    /**
     * One document of the fixture, by its path of member names
     *
     * @param string ...$path
     * @return mixed
     */
    private function contract(string ...$path): mixed
    {
        $json = file_get_contents(__DIR__ . '/../../../_contract/consent-wizard.json');
        self::assertIsString($json);
        $document = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        foreach ($path as $name) {
            self::assertIsArray($document);
            self::assertArrayHasKey($name, $document);
            $document = $document[$name];
        }

        return $document;
    }

    /**
     * One request body of the fixture, by its path of member names
     *
     * @param string ...$path
     * @return array<mixed>
     */
    private function contractBody(string ...$path): array
    {
        $body = $this->contract(...$path);
        self::assertIsArray($body);

        return $body;
    }

    /**
     * Assert a value is the fixture's document, as JSON
     *
     * @param mixed $actual
     * @param string ...$path
     * @return void
     */
    private function assertContract(mixed $actual, string ...$path): void
    {
        self::assertSame(
            json_encode($this->contract(...$path), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            json_encode($actual, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * The source phrase of the necessary category's description
     *
     * @return string
     */
    private function necessaryDescription(): string
    {
        return 'Needed for the shop to work: the basket, checkout, sign-in and security. They cannot be switched off.';
    }

    /**
     * The source phrase of the marketing category's description
     *
     * @return string
     */
    private function marketingDescription(): string
    {
        return 'Used to show you relevant offers here and on other sites, and to measure how well our advertising '
            . 'works.';
    }

    /**
     * The policy revision, 4 to start with
     *
     * @return PolicyRevisionFake
     */
    private function revision(): PolicyRevisionFake
    {
        return $this->scenarioRevision ??= new PolicyRevisionFake(4);
    }

    /**
     * The stored categories
     *
     * @return StoredCategoriesFake
     */
    private function storedCategories(): StoredCategoriesFake
    {
        if ($this->scenarioCategories === null) {
            $necessary = new CategoryFake('necessary', true, true, 0, 'Necessary', $this->necessaryDescription(), 1);
            $marketing = new CategoryFake('marketing', false, true, 30, 'Marketing', $this->marketingDescription(), 4);
            $marketing->setText(0, 'Advertising', '');
            $loyalty = new CategoryFake('loyalty', false, false, 40, '', '', 7);
            $loyalty->setText(0, 'Loyalty', 'Remembers your loyalty level, so the right prices are shown.');
            $loyalty->setText(2, 'Treue', 'Merkt sich Ihre Treuestufe, damit die richtigen Preise erscheinen.');
            $this->scenarioCategories = new StoredCategoriesFake([$necessary, $marketing, $loyalty]);
        }

        return $this->scenarioCategories;
    }

    /**
     * The batch save over the stored categories and the revision
     *
     * @return CategoryBatchSaveFake
     */
    private function batchSave(): CategoryBatchSaveFake
    {
        return $this->scenarioBatch ??= new CategoryBatchSaveFake($this->storedCategories(), $this->revision());
    }

    /**
     * The storefront wording: German at store 2, as written elsewhere
     *
     * @return DictionaryTranslatorFake
     */
    private function translator(): DictionaryTranslatorFake
    {
        return $this->scenarioTranslator ??= new DictionaryTranslatorFake([
            2 => [
                'Necessary' => 'Notwendig',
                $this->necessaryDescription() => 'Für den Betrieb des Shops erforderlich: Warenkorb, Kasse, Anmeldung '
                    . 'und Sicherheit. Sie lassen sich nicht abschalten.',
                $this->marketingDescription() => 'Dienen dazu, Ihnen hier und auf anderen Websites passende '
                    . 'Angebote zu zeigen und die Wirkung unserer Werbung zu messen.',
            ],
        ]);
    }

    /**
     * What the wizard's classes logged
     *
     * @return LoggerFake
     */
    private function logger(): LoggerFake
    {
        return $this->scenarioLogger ??= new LoggerFake();
    }

    /**
     * The locales of the scenario's scopes
     *
     * @return ScopeLocalesFake
     */
    private function scopeLocales(): ScopeLocalesFake
    {
        return new ScopeLocalesFake([
            'default' => 'en_US',
            'website:1' => 'en_US',
            'store:1' => 'en_GB',
            'store:2' => 'de_DE',
        ]);
    }

    /**
     * The categories item's slice over the scenario
     *
     * @return CategoriesSlice
     */
    private function categoriesSlice(): CategoriesSlice
    {
        return new CategoriesSlice(
            $this->storedCategories(),
            new TrackerCountsFake(['necessary' => 5, 'marketing' => 3]),
            new CategoryShownTexts(
                $this->translator(),
                new StorefrontStoresFake([1, 2]),
                $this->scopeLocales(),
                $this->logger()
            ),
            $this->revision()
        );
    }

    /**
     * The categories item's save over the scenario
     *
     * @return CategoriesSave
     */
    private function categoriesSave(): CategoriesSave
    {
        return new CategoriesSave(
            new CategoryEdits($this->storedCategories(), new CategoryFactoryFake()),
            $this->batchSave(),
            $this->categoriesSlice()
        );
    }

    /**
     * The revision item's slice: revision 4 written on 2 September 2026, revision 5 on 14 November 2026
     *
     * @return RevisionSince
     */
    private function revisionSince(): RevisionSince
    {
        return new RevisionSince(new RevisionDateFake([
            4 => '2026-09-02T08:15:00Z',
            5 => '2026-11-14T10:00:00Z',
        ]));
    }

    /**
     * The revision item's save over the scenario
     *
     * @return SeenRevisionRaise
     */
    private function seenRevisionRaise(): SeenRevisionRaise
    {
        return new SeenRevisionRaise(new RevisionRaiseFake($this->revision()), $this->revisionSince());
    }

    /**
     * The locales section over the scenario
     *
     * @return LocalesSection
     */
    private function localesSection(): LocalesSection
    {
        return new LocalesSection(
            $this->scopeLocales(),
            new LanguageNamesFake(['en_US' => 'English', 'en_GB' => 'English', 'de_DE' => 'German'])
        );
    }

    /**
     * The limits section, with the banner texts' kinds as the module wires them
     *
     * @return LimitsSection
     */
    private function limitsSection(): LimitsSection
    {
        return new LimitsSection([
            'text_title' => 'banner_title',
            'text_message' => 'banner_message',
            'text_accept' => 'button_label',
            'text_reject' => 'button_label',
            'text_choose' => 'button_label',
            'text_link' => 'link_text',
        ]);
    }

    /**
     * The preview section over the scenario: the fixture's addresses, and each store view's templates and empty
     * texts (the admin's, store 0, in the default's English) as the fixture holds them
     *
     * @return PreviewSection
     */
    private function previewSection(): PreviewSection
    {
        $wording = fn (string ...$path): mixed
            => $this->contract('extensionData', 'cookie_consent', 'preview', ...$path);
        $templates = [];
        $texts = [];
        foreach ([0 => ['fallback'], 1 => ['languages', 'en_GB'], 2 => ['languages', 'de_DE']] as $store => $path) {
            $markup = $wording(...[...$path, 'templates']);
            $words = $wording(...[...$path, 'texts']);
            self::assertIsString($markup);
            self::assertIsArray($words);
            $templates[$store] = $markup;
            $texts[$store] = [];
            foreach ($words as $key => $text) {
                self::assertIsString($text);
                $texts[$store][(string) $key] = $text;
            }
        }

        return new PreviewSection(
            new PreviewAddressesFake(),
            new StoreTemplatesFake($templates),
            new StoreBannerTextsFake($texts),
            $this->scopeLocales(),
            $this->logger(),
            '@hryvinskyi/cookie-consent-banner-preview'
        );
    }

    /**
     * The text-help section over text help as given, with the fixture's admin addresses
     *
     * @param TextHelpFake $textHelp
     * @return TextHelpSection
     */
    private function textHelpSection(TextHelpFake $textHelp): TextHelpSection
    {
        $backendUrl = $this->createMock(KeyedAdminUrlInterface::class);
        $backendUrl->method('getUrl')->willReturnCallback(
            static fn (?string $route = null, mixed $params = null): string => match ($route) {
                'hryvinskyi_cookieconsent/texthelp/translate' =>
                    'https://admin.test/admin/cookieconsent/texthelp/translate/key/1a2b3c/',
                'texthelp/setup/index' => 'https://admin.test/admin/texthelp/setup/index/key/5e6f7a/',
                'texthelp/usage/index' => 'https://admin.test/admin/texthelp/usage/index/'
                    . http_build_query(is_array($params) ? $params : []) . '/key/9b8c7d/',
                default => 'https://admin.test/admin/unexpected/',
            }
        );

        return new TextHelpSection($textHelp, new TextHelpLinks($backendUrl));
    }

    /**
     * Text help that is set up and can translate, worded as the fixture has it
     *
     * @param string $setUpRoute
     * @return TextHelpFake
     */
    private function presentTextHelp(string $setUpRoute = 'texthelp/setup/index'): TextHelpFake
    {
        return new TextHelpFake(
            new Presentation(
                'Suggest a purpose',
                'Suggest another',
                'Translate the texts',
                'Translating…',
                '%1 of %2',
                'Suggested text',
                'Read it before you save.',
                '',
                'Text help is not set up yet.',
                'Set it up',
                $setUpRoute
            ),
            new Availability(TextHelpAvailability::Available)
        );
    }
}
