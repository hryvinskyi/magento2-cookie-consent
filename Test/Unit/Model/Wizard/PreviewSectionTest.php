<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard;

use Hryvinskyi\CookieConsent\Model\Wizard\Section\PreviewSection;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\PreviewAddressesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\ScopeLocalesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\StoreBannerTextsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\StoreTemplatesFake;
use PHPUnit\Framework\TestCase;

/**
 * The banner preview's section: the host's specifier and the storefront files' addresses, and per locale of a store
 * view that store view's templates and empty texts, with the admin user's as the fallback; a store view whose
 * language cannot be entered is logged and left to the fallback
 */
class PreviewSectionTest extends TestCase
{
    private const SPECIFIER = '@hryvinskyi/cookie-consent-banner-preview';

    /**
     * The specifier as wired, and the banner module's, the trigger module's and the stylesheet's addresses
     *
     * @return void
     */
    public function testNamesTheHostAndTheStorefrontFiles(): void
    {
        $data = $this->section(['store:1' => 'en_GB'])->getData();

        self::assertSame(PreviewSection::KEY, $this->section([])->getKey());
        self::assertSame(self::SPECIFIER, $data['host']);
        self::assertSame(PreviewAddressesFake::BASE . 'Hryvinskyi_CookieConsent/js/ui/banner.js', $data['banner']);
        self::assertSame(PreviewAddressesFake::BASE . 'Hryvinskyi_CookieConsent/js/ui/trigger.js', $data['trigger']);
        self::assertSame(
            PreviewAddressesFake::BASE . 'Hryvinskyi_CookieConsent/css/cookie-consent.css',
            $data['styles']
        );
    }

    /**
     * One wording per locale a store view has, from the lowest store view of that locale; the default scope and the
     * websites add none; the fallback is store 0's
     *
     * @return void
     */
    public function testGivesEachStoreViewLocaleOnceAndTheAdminsAsFallback(): void
    {
        $templates = new StoreTemplatesFake(
            [0 => 'admin markup', 2 => 'German markup', 3 => 'other German', 5 => 'French markup']
        );
        $texts = new StoreBannerTextsFake(
            [0 => ['textTitle' => 'Admin'], 2 => ['textTitle' => 'Deutsch'], 5 => ['textTitle' => 'Français']]
        );
        $section = $this->section([
            'default' => 'en_US',
            'website:1' => 'nl_NL',
            'store:3' => 'de_DE',
            'store:2' => 'de_DE',
            'store:5' => 'fr_FR',
        ], $templates, $texts);

        $data = $section->getData();

        self::assertSame([
            'de_DE' => ['templates' => 'German markup', 'texts' => ['textTitle' => 'Deutsch']],
            'fr_FR' => ['templates' => 'French markup', 'texts' => ['textTitle' => 'Français']],
        ], $data['languages']);
        self::assertSame(['templates' => 'admin markup', 'texts' => ['textTitle' => 'Admin']], $data['fallback']);
        self::assertSame([2, 5, 0], $templates->asked);
        self::assertSame([2, 5, 0], $texts->asked);
    }

    /**
     * A store view whose language cannot be entered gives no wording of its own, and the reason is logged
     *
     * @return void
     */
    public function testLeavesABrokenLanguageToTheFallback(): void
    {
        $logger = new LoggerFake();
        $section = $this->section(
            ['store:1' => 'en_GB', 'store:2' => 'de_DE'],
            new StoreTemplatesFake([0 => 'admin', 1 => 'English'], [2]),
            new StoreBannerTextsFake([]),
            $logger
        );

        $data = $section->getData();

        self::assertSame(['en_GB'], array_keys((array) $data['languages']));
        self::assertCount(1, $logger->records);
        self::assertSame(2, $logger->records[0]['context']['store'] ?? null);
        self::assertSame('admin', $data['fallback']['templates']);
    }

    /**
     * Without a store view the languages are still an object in JSON
     *
     * @return void
     */
    public function testWithoutStoreViewsTheLanguagesAreAnEmptyObject(): void
    {
        self::assertSame('{}', json_encode($this->section(['default' => 'en_US'])->getData()['languages']));
    }

    /**
     * @param array<string, string> $locales
     * @param StoreTemplatesFake|null $templates
     * @param StoreBannerTextsFake|null $texts
     * @param LoggerFake|null $logger
     * @return PreviewSection
     */
    private function section(
        array $locales,
        ?StoreTemplatesFake $templates = null,
        ?StoreBannerTextsFake $texts = null,
        ?LoggerFake $logger = null
    ): PreviewSection {
        return new PreviewSection(
            new PreviewAddressesFake(),
            $templates ?? new StoreTemplatesFake([]),
            $texts ?? new StoreBannerTextsFake([]),
            new ScopeLocalesFake($locales),
            $logger ?? new LoggerFake(),
            self::SPECIFIER
        );
    }
}
