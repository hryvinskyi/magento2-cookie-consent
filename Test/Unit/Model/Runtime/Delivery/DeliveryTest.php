<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Delivery;

use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\DeliveryMode;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\DeliveryModes;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\DeliverySettings;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\ExternalDelivery;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\InlineDelivery;
use Hryvinskyi\CookieConsent\Model\Runtime\ScriptFingerprint;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimeAddressesFake;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The delivery setting reads defensively, falling back to external; inline prints the script, external names an
 * address that changes with it
 */
class DeliveryTest extends TestCase
{
    #[DataProvider('storedValues')]
    public function testTheSettingReadsAsAModeAndAnythingElseAsExternal(mixed $stored, DeliveryMode $expected): void
    {
        $config = new ScopeConfigFake([DeliverySettings::XML_PATH_DELIVERY => $stored]);

        self::assertSame($expected, (new DeliverySettings($config))->forStore(3));
        self::assertSame(
            [[DeliverySettings::XML_PATH_DELIVERY, ScopeInterface::SCOPE_STORE, 3]],
            $config->reads
        );
    }

    /**
     * @return array<string, array{0: mixed, 1: DeliveryMode}>
     */
    public static function storedValues(): array
    {
        return [
            'inline' => ['inline', DeliveryMode::Inline],
            'external' => ['external', DeliveryMode::External],
            'external with spaces' => [' external ', DeliveryMode::External],
            'inline with spaces' => [' inline ', DeliveryMode::Inline],
            'unknown' => ['deferred', DeliveryMode::External],
            'nothing stored' => [null, DeliveryMode::External],
            'a number' => [1, DeliveryMode::External],
        ];
    }

    public function testEveryModeIsAnOptionOfTheSetting(): void
    {
        $values = array_column((new DeliveryModes())->toOptionArray(), 'value');

        self::assertSame(['inline', 'external'], $values);
    }

    public function testInlineDeliveryPrintsTheScriptWithNoAttributeOfItsOwn(): void
    {
        self::assertSame(
            ['attributes' => [], 'content' => 'parts.run();'],
            (new InlineDelivery())->element(1, 'parts.run();')
        );
    }

    public function testExternalDeliveryNamesTheAddressOfTheScriptsFingerprintAndPrintsNoContent(): void
    {
        $fingerprint = new ScriptFingerprint();
        $delivery = new ExternalDelivery(new RuntimeAddressesFake(), $fingerprint);

        $element = $delivery->element(2, 'parts.run();');

        self::assertNull($element['content']);
        self::assertSame(
            [
                'src' => 'https://shop.example/cookie-consent/runtime/script/store/2/h/'
                    . $fingerprint->of('parts.run();'),
            ],
            $element['attributes']
        );
        self::assertNotSame($element, $delivery->element(2, 'parts.other();'));
    }

    public function testAFingerprintIsSixteenHexDigitsAndMatchesOnlyItsScript(): void
    {
        $fingerprint = new ScriptFingerprint();
        $of = $fingerprint->of('a');

        self::assertMatchesRegularExpression('/^[0-9a-f]{16}$/D', $of);
        self::assertSame(substr(hash('sha256', 'a'), 0, 16), $of);
        self::assertTrue($fingerprint->matches('a', $of));
        self::assertFalse($fingerprint->matches('b', $of));
        self::assertFalse($fingerprint->matches('a', ''));
    }
}
