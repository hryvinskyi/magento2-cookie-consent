<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime;

use Hryvinskyi\ConfigurationFields\Model\Colour\HexColourFormat;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Banner\BannerOptions;
use Hryvinskyi\CookieConsent\Model\Banner\StoreBannerTexts;
use Hryvinskyi\CookieConsent\Model\Config\BannerColours;
use Hryvinskyi\CookieConsent\Model\Config\BannerSettings;
use Hryvinskyi\CookieConsent\Model\Config\DeveloperSettings;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieAttributes;
use Hryvinskyi\CookieConsent\Model\Runtime\ActiveParts;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPool;
use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocument;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BannerTextsFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PrivacyPageFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\SourcePhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\BannerOptionsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\CookieAttributesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimeAddressesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimePartFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The settings document matches the shared vector key for key, the banner's options included, prints empty objects
 * as objects, leaves empty and refused slices out, and cannot end the element it is printed into; it says whether
 * the console log is on, whether the request is a test request, and how the store's trigger is drawn
 *
 * The vector's document names the required parts, which have no slice, and the parts with one; the pool is declared
 * in that order, so the vector proves that every active part is listed in pool order, an empty slice included, and
 * that only the slices that are not empty are printed.
 *
 * The vector's options are built by the real options builder from the vector's look and the module's built-in
 * phrases as a store in the source language reads them, so the vector proves the keys, their order and the English
 * wording the storefront receives.
 */
class SettingsDocumentTest extends TestCase
{
    /** The parts the composition root requires, in pool order; none of them has a slice */
    private const REQUIRED = [
        'config', 'consent', 'logger', 'clock', 'id', 'cookie-jar', 'page', 'signals', 'pending-receipts', 'kernel',
    ];

    /**
     * @param array<array-key, mixed> $expected
     */
    #[DataProvider('vectorDocuments')]
    public function testTheDocumentBuiltFromTheVectorsValuesIsTheVectorsDocument(array $expected): void
    {
        $parts = Vectors::map($expected['parts'] ?? null, 'document.parts');
        $items = [];
        $order = 1;
        foreach (self::REQUIRED as $code) {
            $items[$code] = ['part' => new RuntimePartFake($code), 'sortOrder' => $order++];
        }
        foreach ($parts as $code => $slice) {
            $items[(string) $code] = [
                'part' => new RuntimePartFake((string) $code, null, true, Vectors::map($slice, (string) $code)),
                'sortOrder' => $order++,
            ];
        }

        $json = $this->document($expected, $items)->forStore(1);

        self::assertSame($expected, json_decode($json, true, 64, JSON_THROW_ON_ERROR));
    }

    public function testTheTestFlagIsTrueOnlyForATestRequest(): void
    {
        $vector = $this->vectorDocument();
        $items = ['config' => ['part' => new RuntimePartFake('config'), 'sortOrder' => 1]];
        $cases = [
            'a test request' => [new ConsentActivityFake(testMode: true, testRequest: true), true],
            'test mode without the test request' => [new ConsentActivityFake(testMode: true), false],
            'a request with the parameter but test mode off' => [new ConsentActivityFake(testRequest: true), false],
            'an ordinary request' => [new ConsentActivityFake(), false],
        ];

        foreach ($cases as $case => [$activity, $test]) {
            $document = json_decode(
                $this->document($vector, $items, null, $activity)->forStore(1),
                true,
                64,
                JSON_THROW_ON_ERROR
            );
            self::assertIsArray($document);
            self::assertSame($test, $document['test'] ?? null, $case);
        }
    }

    public function testTheLogFlagIsTheConsoleLogSetting(): void
    {
        $vector = $this->vectorDocument();

        foreach (['1' => true, '0' => false] as $stored => $log) {
            $json = $this->document($vector, [], null, null, new DeveloperSettings(new ScopeConfigFake([
                DeveloperSettings::XML_PATH_CONSOLE_LOG => $stored,
            ])))->forStore(1);
            $document = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
            self::assertIsArray($document);

            self::assertSame($log, $document['log'] ?? null);
        }
    }

    public function testTheTriggerIsTheStoresTriggerStyle(): void
    {
        $vector = $this->vectorDocument();
        $ui = Vectors::map($vector['ui'] ?? null, 'ui');
        $options = Vectors::map($ui['options'] ?? null, 'ui.options');
        $ui['options'] = ['trigger' => 'footer'] + $options;
        $vector['ui'] = $ui;

        $document = json_decode($this->document($vector, [])->forStore(1), true, 64, JSON_THROW_ON_ERROR);

        self::assertIsArray($document);
        self::assertIsArray($document['ui'] ?? null);
        self::assertSame('footer', $document['ui']['trigger'] ?? null);
    }

    public function testWithNoOptionsTheOptionsAreAnEmptyObject(): void
    {
        $json = $this->document($this->vectorDocument(), [
            'config' => ['part' => new RuntimePartFake('config'), 'sortOrder' => 1],
        ], new BannerOptionsFake())->forStore(1);

        self::assertStringContainsString('"options":{}', $json);
    }

    public function testTheBannerOptionsCannotEndTheScriptElement(): void
    {
        $json = $this->document($this->vectorDocument(), [], new BannerOptionsFake([
            'textTitle' => '</script><script>alert(1)</script>',
        ]))->forStore(1);

        $decoded = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        self::assertIsArray($decoded['ui'] ?? null);

        self::assertStringNotContainsString('<', $json);
        self::assertSame(['textTitle' => '</script><script>alert(1)</script>'], $decoded['ui']['options'] ?? null);
    }

    public function testAPartWithASliceIsUnderPartsAndOneWithAnEmptySliceIsNot(): void
    {
        $json = $this->document($this->vectorDocument(), [
            'config' => ['part' => new RuntimePartFake('config'), 'sortOrder' => 1],
            'gates' => ['part' => new RuntimePartFake('gates', null, true, ['necessary']), 'sortOrder' => 2],
            'sweep' => ['part' => new RuntimePartFake('sweep', null, true, []), 'sortOrder' => 3],
        ])->forStore(1);

        self::assertSame(['gates' => ['necessary']], $this->decoded($json)['parts']);
    }

    public function testWithNoSliceThePartsAreAnEmptyObject(): void
    {
        $json = $this->document($this->vectorDocument(), [
            'config' => ['part' => new RuntimePartFake('config'), 'sortOrder' => 1],
        ])->forStore(1);

        self::assertStringEndsWith('"parts":{}}', $json);
    }

    public function testWithNoActivePartTheActiveListIsAnEmptyList(): void
    {
        $json = $this->document($this->vectorDocument(), [
            'gates' => ['part' => new RuntimePartFake('gates', null, false, ['necessary']), 'sortOrder' => 1],
        ])->forStore(1);

        self::assertStringEndsWith('"active":[],"parts":{}}', $json);
    }

    public function testASliceThatIsNotJsonDataIsRefused(): void
    {
        $json = $this->document($this->vectorDocument(), [
            'gates' => [
                'part' => new RuntimePartFake('gates', null, true, ['since' => new \DateTimeImmutable('@0')]),
                'sortOrder' => 1,
            ],
        ])->forStore(1);

        self::assertStringEndsWith('"parts":{}}', $json);
    }

    public function testTheDocumentCannotEndItsScriptElement(): void
    {
        $json = $this->document($this->vectorDocument(), [
            'gates' => [
                'part' => new RuntimePartFake('gates', null, true, ['note' => '</script><script>alert(1)</script>']),
                'sortOrder' => 1,
            ],
        ])->forStore(1);

        self::assertStringNotContainsString('<', $json);
        self::assertStringNotContainsString('>', $json);
        self::assertSame(
            '</script><script>alert(1)</script>',
            $this->decoded($json)['parts']['gates']['note']
        );
    }

    public function testAnUnavailablePolicyIsThrown(): void
    {
        $policies = new class implements StorefrontPolicyInterface {
            public function forStore(int $storeId): \Hryvinskyi\CookieConsent\Api\Data\PolicyInterface
            {
                throw new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, $storeId);
            }
        };
        $document = new SettingsDocument(
            $policies,
            new ConsentSettingsFake(),
            new CookieAttributesFake(new CookieAttributes('n', '/', '', true, 'Lax')),
            new RuntimeAddressesFake(),
            new ActiveParts(new PartPool(), new LoggerFake()),
            new BannerOptionsFake(),
            new BannerSettings(new ScopeConfigFake(), new HexColourFormat()),
            new DeveloperSettings(new ScopeConfigFake()),
            new ConsentActivityFake(),
            new JsonHexTag()
        );

        $this->expectException(PolicyUnavailableException::class);

        $document->forStore(4);
    }

    /**
     * The vectors' canonical document, and the accepted one that grants a category before a decision
     *
     * @return array<string, array{0: array<array-key, mixed>}>
     */
    public static function vectorDocuments(): array
    {
        $vectors = Vectors::load('config');
        $granting = [];
        foreach (Vectors::records($vectors, 'accepted') as $vector) {
            if (Vectors::string($vector, 'change') === 'statistics granted before a decision') {
                $granting = Vectors::map($vector['document'] ?? null, 'document');
            }
        }

        return [
            'the canonical document' => [Vectors::map($vectors['document'] ?? null, 'document')],
            'a document granting statistics before a decision' => [$granting],
        ];
    }

    /**
     * A document built from the values of an expected document and the given pool items
     *
     * @param array<array-key, mixed> $expected
     * @param array<string, array{part: RuntimePartFake, sortOrder: int}> $items
     * @param BannerOptionsFake|null $options the options; built from the expected document's when null
     * @param ConsentActivityFake|null $activity the request's activity; a test request when the document says so
     * @param DeveloperSettings|null $developer the console log setting; the expected document's when null
     * @return SettingsDocument
     */
    private function document(
        array $expected,
        array $items,
        ?BannerOptionsFake $options = null,
        ?ConsentActivityFake $activity = null,
        ?DeveloperSettings $developer = null
    ): SettingsDocument {
        $test = Vectors::bool($expected, 'test');
        $policy = Vectors::policy($expected, new PolicyFactoryFake(), new PolicyCategoryFactoryFake());
        $policy = (new PolicyFactoryFake())->create(
            $policy->getModel(),
            $policy->getRevision(),
            $policy->getLifetime(),
            $policy->getCategories(),
            Vectors::string($expected, 'policyHash'),
            $policy->getGrantedBeforeDecision()
        );
        $cookie = Vectors::map($expected['cookie'] ?? null, 'cookie');
        $endpoints = Vectors::map($expected['endpoints'] ?? null, 'endpoints');
        $ui = Vectors::map($expected['ui'] ?? null, 'ui');
        $modules = Vectors::map($ui['modules'] ?? null, 'ui.modules');
        $printed = Vectors::map($ui['options'] ?? null, 'ui.options');
        $format = new HexColourFormat();
        $settings = new BannerSettings(new ScopeConfigFake([
            BannerSettings::XML_PATH_LOOK => Vectors::string($printed, 'look'),
            BannerSettings::XML_PATH_LAYOUT => Vectors::string($printed, 'layout'),
            BannerSettings::XML_PATH_BAR_POSITION => Vectors::string($printed, 'barPosition'),
            BannerSettings::XML_PATH_CORNER => Vectors::string($printed, 'corner'),
            BannerSettings::XML_PATH_SCHEME => Vectors::string($printed, 'scheme'),
            BannerSettings::XML_PATH_CORNERS => Vectors::string($printed, 'corners'),
            BannerSettings::XML_PATH_BUTTONS => Vectors::string($printed, 'buttons'),
            BannerSettings::XML_PATH_ACCENT => Vectors::string($printed, 'accent'),
            BannerSettings::XML_PATH_TRIGGER => Vectors::string($printed, 'trigger'),
            BannerSettings::XML_PATH_STACKING_LEVEL => (string) Vectors::int($printed, 'zIndex'),
        ]), $format);
        $colours = new BannerColours(new ScopeConfigFake([
            BannerColours::XML_PATH_BACKGROUND => Vectors::string($printed, 'backgroundColour'),
            BannerColours::XML_PATH_TEXT => Vectors::string($printed, 'textColour'),
            BannerColours::XML_PATH_BUTTON_TEXT => Vectors::string($printed, 'buttonTextColour'),
        ]), $format);
        $texts = new StoreBannerTexts(
            new ScopeConfigFake(),
            new SourcePhraseTranslatorFake(),
            new PrivacyPageFake([1 => Vectors::string($printed, 'privacyUrl')]),
            new BannerTextsFactoryFake()
        );

        return new SettingsDocument(
            new StorefrontPolicyFake($policy),
            new ConsentSettingsFake(
                true,
                ConsentModel::from(Vectors::string($expected, 'model')),
                Vectors::int($expected, 'lifetime'),
                Vectors::bool($expected, 'privacySignal'),
                Vectors::bool($expected, 'reloadOnWithdraw')
            ),
            new CookieAttributesFake(new CookieAttributes(
                Vectors::string($cookie, 'name'),
                Vectors::string($cookie, 'path'),
                Vectors::string($cookie, 'domain'),
                Vectors::bool($cookie, 'secure'),
                Vectors::string($cookie, 'sameSite')
            )),
            new RuntimeAddressesFake(
                [
                    'decisions' => Vectors::string($endpoints, 'decisions'),
                    'observations' => Vectors::string($endpoints, 'observations'),
                    'declaration' => Vectors::string($endpoints, 'declaration'),
                ],
                [
                    'modules' => [
                        'banner' => Vectors::string($modules, 'banner'),
                        'preferences' => Vectors::string($modules, 'preferences'),
                        'declaration' => Vectors::string($modules, 'declaration'),
                        'embed' => Vectors::string($modules, 'embed'),
                        'trigger' => Vectors::string($modules, 'trigger'),
                    ],
                    'styles' => Vectors::string($ui, 'styles'),
                ]
            ),
            new ActiveParts(new PartPool($items), new LoggerFake()),
            $options ?? new BannerOptions($settings, $texts, $colours),
            $settings,
            $developer ?? new DeveloperSettings(new ScopeConfigFake([
                DeveloperSettings::XML_PATH_CONSOLE_LOG => Vectors::bool($expected, 'log') ? '1' : '0',
            ])),
            $activity ?? new ConsentActivityFake(testMode: $test, testRequest: $test),
            new JsonHexTag()
        );
    }

    /**
     * The vector's canonical document
     *
     * @return array<array-key, mixed>
     */
    private function vectorDocument(): array
    {
        return Vectors::map(Vectors::load('config')['document'] ?? null, 'document');
    }

    /**
     * @param string $json
     * @return array{parts: array<string, array<array-key, mixed>>}
     */
    private function decoded(string $json): array
    {
        $decoded = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        self::assertIsArray($decoded['parts'] ?? null);

        /** @var array{parts: array<string, array<array-key, mixed>>} $decoded */
        return $decoded;
    }
}
