<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Head;

use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Api\Head\HeadSortOrderInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\DeliveryMode;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\ExternalDelivery;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\InlineDelivery;
use Hryvinskyi\CookieConsent\Model\Runtime\ScriptFingerprint;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\DeliverySettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimeAddressesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimeScriptFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\SettingsDocumentFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Head\Fake\HeadTagManagerFake;
use Hryvinskyi\CookieConsent\ViewModel\Head\RuntimeRegistrar;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The registrar hands the head tag manager two elements in their order: the settings document, then the runtime
 */
class RuntimeRegistrarTest extends TestCase
{
    /**
     * @var HeadTagManagerFake
     */
    private HeadTagManagerFake $head;
    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;
    /**
     * @var DeliverySettingsFake
     */
    private DeliverySettingsFake $delivery;

    protected function setUp(): void
    {
        $this->head = new HeadTagManagerFake();
        $this->logger = new LoggerFake();
        $this->delivery = new DeliverySettingsFake(DeliveryMode::Inline);
    }

    public function testTheSettingsAndTheInlineRuntimeAreRegisteredInTheirOrders(): void
    {
        $this->registrar(new RuntimeScriptFake('parts.run();'), new SettingsDocumentFake('{"v":1}'))->register();

        self::assertSame(
            [RuntimeRegistrar::SETTINGS_KEY, RuntimeRegistrar::RUNTIME_KEY],
            array_keys($this->head->elements)
        );
        $settings = $this->head->elements[RuntimeRegistrar::SETTINGS_KEY];
        self::assertSame('script', $settings->type);
        self::assertSame(
            [
                'type' => 'application/json',
                'id' => 'hryvinskyi-cookie-consent-config',
                'data-consent-category' => 'necessary',
            ],
            $settings->getAttributes()
        );
        self::assertSame('{"v":1}', $settings->content);
        self::assertSame(HeadSortOrderInterface::SETTINGS, $settings->getSortOrder());

        $runtime = $this->head->elements[RuntimeRegistrar::RUNTIME_KEY];
        self::assertSame('script', $runtime->type);
        self::assertSame(['data-consent-category' => 'necessary'], $runtime->getAttributes());
        self::assertSame('parts.run();', $runtime->content);
        self::assertSame(HeadSortOrderInterface::RUNTIME, $runtime->getSortOrder());
        self::assertLessThan(HeadSortOrderInterface::RUNTIME, HeadSortOrderInterface::SETTINGS);
        self::assertLessThan(100, HeadSortOrderInterface::RUNTIME, 'Before the head manager\'s default order.');
    }

    public function testTheCriticalAttributesGoOnTheRuntimeElementOnly(): void
    {
        $this->registrar(
            new RuntimeScriptFake(),
            new SettingsDocumentFake(),
            ['data-run-early' => '1', 'data-consent-category' => 'marketing']
        )->register();

        self::assertSame(
            ['data-run-early' => '1', 'data-consent-category' => 'necessary'],
            $this->head->elements[RuntimeRegistrar::RUNTIME_KEY]->getAttributes(),
            'The opt-out marker cannot be overridden.'
        );
        self::assertArrayNotHasKey(
            'data-run-early',
            $this->head->elements[RuntimeRegistrar::SETTINGS_KEY]->getAttributes()
        );
    }

    public function testWithExternalDeliveryTheRuntimeNamesItsAddressAndHasNoContent(): void
    {
        $this->delivery->mode = DeliveryMode::External;

        $this->registrar(new RuntimeScriptFake('parts.run();'), new SettingsDocumentFake('{"v":1}'))->register();

        $runtime = $this->head->elements[RuntimeRegistrar::RUNTIME_KEY];
        self::assertNull($runtime->content);
        self::assertSame(
            [
                'src' => 'https://shop.example/cookie-consent/runtime/script/store/1/h/'
                    . (new ScriptFingerprint())->of('parts.run();'),
                'data-consent-category' => 'necessary',
            ],
            $runtime->getAttributes()
        );
        self::assertSame('{"v":1}', $this->head->elements[RuntimeRegistrar::SETTINGS_KEY]->content);
    }

    public function testAnUnavailableRuntimeRegistersNothing(): void
    {
        $this->registrar(new RuntimeScriptFake(''), new SettingsDocumentFake())->register();

        self::assertSame([], $this->head->elements);
    }

    public function testSettingsThatCannotBeBuiltRegisterNothingAndLogOneCriticalLine(): void
    {
        $failure = new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, 1);

        $this->registrar(new RuntimeScriptFake(), new SettingsDocumentFake('', $failure))->register();

        self::assertSame([], $this->head->elements);
        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level']);
    }

    public function testAHeadManagerThatCannotBuildTheRuntimeLeavesBothElementsOutAndLogsOneCriticalLine(): void
    {
        $this->head->failingCall = 2;

        $this->registrar(new RuntimeScriptFake(), new SettingsDocumentFake())->register();

        self::assertSame([], $this->head->elements);
        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level']);
    }

    public function testAModeWithNoDeclaredDeliveryRegistersNothing(): void
    {
        $registrar = new RuntimeRegistrar(
            new RequestFake(),
            new RuntimeScriptFake(),
            new SettingsDocumentFake(),
            $this->delivery,
            $this->head,
            $this->logger,
            []
        );

        $registrar->register();

        self::assertSame([], $this->head->elements);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level']);
    }

    /**
     * @param array<array-key, mixed> $attributes
     */
    #[DataProvider('badAttributes')]
    public function testACriticalAttributeThatIsNotANameWithTextIsRefused(array $attributes): void
    {
        $this->expectException(\LogicException::class);

        $this->registrar(new RuntimeScriptFake(), new SettingsDocumentFake(), $attributes);
    }

    /**
     * @return array<string, array{0: array<array-key, mixed>}>
     */
    public static function badAttributes(): array
    {
        return [
            'a list' => [['async']],
            'a name with a space' => [['data run' => '1']],
            'a name that closes the tag' => [['x>' => '1']],
            'a value that is not text' => [['data-run' => ['a']]],
        ];
    }

    /**
     * @param RuntimeScriptFake $runtime
     * @param SettingsDocumentFake $settings
     * @param array<array-key, mixed> $critical
     * @return RuntimeRegistrar
     */
    private function registrar(
        RuntimeScriptFake $runtime,
        SettingsDocumentFake $settings,
        array $critical = []
    ): RuntimeRegistrar {
        return new RuntimeRegistrar(
            new RequestFake(1),
            $runtime,
            $settings,
            $this->delivery,
            $this->head,
            $this->logger,
            [
                'inline' => new InlineDelivery(),
                'external' => new ExternalDelivery(new RuntimeAddressesFake(), new ScriptFingerprint()),
            ],
            $critical
        );
    }
}
