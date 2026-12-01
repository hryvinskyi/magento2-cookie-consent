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
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimeElementFake;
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

    protected function setUp(): void
    {
        $this->head = new HeadTagManagerFake();
        $this->logger = new LoggerFake();
    }

    public function testTheSettingsAndTheInlineRuntimeAreRegisteredInTheirOrders(): void
    {
        $this->registrar(new RuntimeElementFake(), new SettingsDocumentFake('{"v":1}'))->register();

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
            new RuntimeElementFake(),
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

    public function testAnElementThatNamesAnAddressIsRegisteredWithItsAttributesAndNoContent(): void
    {
        $address = 'https://shop.example/static/frontend/Hryvinskyi_CookieConsent/js/runtime.js?v=1';
        $element = new RuntimeElementFake(['attributes' => ['src' => $address], 'content' => null]);

        $this->registrar($element, new SettingsDocumentFake('{"v":1}'), ['src' => 'https://other.example/a.js'])
            ->register();

        $runtime = $this->head->elements[RuntimeRegistrar::RUNTIME_KEY];
        self::assertNull($runtime->content);
        self::assertSame(
            ['src' => $address, 'data-consent-category' => 'necessary'],
            $runtime->getAttributes(),
            'The element\'s own attributes win over the critical ones.'
        );
        self::assertSame('{"v":1}', $this->head->elements[RuntimeRegistrar::SETTINGS_KEY]->content);
        self::assertSame([1], $element->asked);
    }

    public function testAStoreWithNoRuntimeElementRegistersNeitherElementAndLogsNothingItself(): void
    {
        $this->registrar(new RuntimeElementFake(null), new SettingsDocumentFake())->register();

        self::assertSame([], $this->head->elements);
        self::assertSame([], $this->logger->records);
    }

    public function testSettingsThatCannotBeBuiltRegisterNothingAndLogOneCriticalLine(): void
    {
        $failure = new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, 1);

        $this->registrar(new RuntimeElementFake(), new SettingsDocumentFake('', $failure))->register();

        self::assertSame([], $this->head->elements);
        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level']);
    }

    public function testAHeadManagerThatCannotBuildTheRuntimeLeavesBothElementsOutAndLogsOneCriticalLine(): void
    {
        $this->head->failingCall = 2;

        $this->registrar(new RuntimeElementFake(), new SettingsDocumentFake())->register();

        self::assertSame([], $this->head->elements);
        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level']);
    }

    public function testAnElementThatCannotBeBuiltRegistersNothingAndLogsOneCriticalLine(): void
    {
        $failure = new \LogicException('No runtime delivery is declared for the mode "deferred".');

        $this->registrar(new RuntimeElementFake($failure), new SettingsDocumentFake())->register();

        self::assertSame([], $this->head->elements);
        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level']);
        self::assertSame($failure, $this->logger->records[0]['context']['exception'] ?? null);
    }

    /**
     * @param array<array-key, mixed> $attributes
     */
    #[DataProvider('badAttributes')]
    public function testACriticalAttributeThatIsNotANameWithTextIsRefused(array $attributes): void
    {
        $this->expectException(\LogicException::class);

        $this->registrar(new RuntimeElementFake(), new SettingsDocumentFake(), $attributes);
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
     * @param RuntimeElementFake $element
     * @param SettingsDocumentFake $settings
     * @param array<array-key, mixed> $critical
     * @return RuntimeRegistrar
     */
    private function registrar(
        RuntimeElementFake $element,
        SettingsDocumentFake $settings,
        array $critical = []
    ): RuntimeRegistrar {
        return new RuntimeRegistrar(
            new RequestFake(1),
            $element,
            $settings,
            $this->head,
            $this->logger,
            $critical
        );
    }
}
