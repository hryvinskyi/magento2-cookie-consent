<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check;

use Hryvinskyi\ConfigurationFields\Model\Colour\HexColourFormat;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Model\Check\CheckDocumentAddition;
use Hryvinskyi\CookieConsent\Model\Config\BannerSettings;
use Hryvinskyi\CookieConsent\Model\Config\DeveloperSettings;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieAttributes;
use Hryvinskyi\CookieConsent\Model\Runtime\ActiveParts;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPool;
use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocument;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake\StorefrontFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\BannerOptionsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\CookieAttributesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimeAddressesFake;
use Hryvinskyi\ThemeAssets\Api\AssetPathResolverInterface;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use Magento\Framework\View\Asset\File;
use PHPUnit\Framework\TestCase;

/**
 * The settings document of a test request carries the check's two addresses and its phrases; an ordinary visitor's
 * document is the same byte for byte with the addition as without it
 */
class CheckDocumentAdditionTest extends TestCase
{
    public function testAnOrdinaryVisitorsDocumentIsTheSameWithTheAdditionAsWithout(): void
    {
        $activity = new ConsentActivityFake(new ConsentSettingsFake(), true, false);

        self::assertSame(
            $this->document($activity, false)->forStore(1),
            $this->document($activity, true)->forStore(1)
        );
    }

    public function testATestRequestsDocumentCarriesTheReportAddressTheAgentAndItsPhrases(): void
    {
        $document = json_decode(
            $this->document(new ConsentActivityFake(new ConsentSettingsFake(), true, true), true)->forStore(1),
            true
        );

        self::assertTrue($this->at($document, 'test'));
        self::assertSame(
            'https://shop.example/cookie-consent/check/report',
            $this->at($document, 'endpoints', 'check')
        );
        $endpoints = $this->at($document, 'endpoints');
        self::assertIsArray($endpoints);
        self::assertSame(['decisions', 'observations', 'declaration', 'check'], array_keys($endpoints));
        self::assertSame('https://shop.example/static/check.js', $this->at($document, 'ui', 'modules', 'check'));
        self::assertSame(
            [
                'step' => '1:Consent check · step %1 of %2',
                'finished' => '1:Check finished: you can close this window',
            ],
            $this->at($document, 'ui', 'check')
        );
    }

    /**
     * A settings document over fakes, with or without the check's addition
     *
     * @param ConsentActivityFake $activity
     * @param bool $withAddition
     * @return SettingsDocument
     */
    private function document(ConsentActivityFake $activity, bool $withAddition): SettingsDocument
    {
        $categories = new PolicyCategoryFactoryFake();
        $file = $this->createMock(File::class);
        $file->method('getUrl')->willReturn('https://shop.example/static/check.js');
        $assets = $this->createMock(AssetPathResolverInterface::class);
        $assets->method('createAsset')
            ->with('Hryvinskyi_CookieConsent::js/ui/check.js', ['area' => 'frontend'])
            ->willReturn($file);

        return new SettingsDocument(
            new StorefrontPolicyFake((new PolicyFactoryFake())->create(
                ConsentModel::OptIn,
                3,
                31536000,
                [$categories->create('necessary', true, 'Necessary', '')]
            )),
            new ConsentSettingsFake(),
            new CookieAttributesFake(new CookieAttributes('n', '/', '', true, 'Lax')),
            new RuntimeAddressesFake(),
            new ActiveParts(new PartPool(), new LoggerFake()),
            new BannerOptionsFake(),
            new BannerSettings(new ScopeConfigFake(), new HexColourFormat()),
            new DeveloperSettings(new ScopeConfigFake()),
            $activity,
            new JsonHexTag(),
            $withAddition
                ? new CheckDocumentAddition(new StorefrontFake(), $assets, new PhraseTranslatorFake())
                : null
        );
    }

    /**
     * The member of a decoded JSON document at a path of names, or null when there is none
     *
     * @param mixed $document
     * @param string ...$path
     * @return mixed
     */
    private function at(mixed $document, string ...$path): mixed
    {
        foreach ($path as $name) {
            if (!is_array($document) || !array_key_exists($name, $document)) {
                return null;
            }
            $document = $document[$name];
        }

        return $document;
    }
}
