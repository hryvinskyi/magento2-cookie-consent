<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Delivery;

use Hryvinskyi\CookieConsent\Model\Runtime\ActiveParts;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\DeliveryMode;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\DeliveryModes;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\DeliverySettings;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\ExternalDelivery;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\InlineDelivery;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPool;
use Hryvinskyi\CookieConsent\Model\Runtime\RequiredParts;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimeAddressesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimePartFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimeScriptFake;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The delivery setting reads defensively, falling back to external; inline prints the store's script, file delivery
 * names the runtime file when every required part is active for the store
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

    public function testInlineDeliveryPrintsTheStoresScriptWithNoAttributeOfItsOwn(): void
    {
        $script = new RuntimeScriptFake('parts.run();');

        self::assertSame(
            ['attributes' => [], 'content' => 'parts.run();'],
            (new InlineDelivery($script))->element(1)
        );
        self::assertSame([1], $script->asked);
    }

    public function testInlineDeliveryOfAnUnavailableScriptHasNoElement(): void
    {
        self::assertNull((new InlineDelivery(new RuntimeScriptFake('')))->element(1));
    }

    public function testFileDeliveryNamesTheRuntimeFileAndPrintsNoContent(): void
    {
        $logger = new LoggerFake();

        $element = $this->fileDelivery([new RuntimePartFake('config'), new RuntimePartFake('kernel')], $logger)
            ->element(2);

        self::assertSame(
            ['attributes' => ['src' => RuntimeAddressesFake::SCRIPT], 'content' => null],
            $element
        );
        self::assertSame([], $logger->records);
    }

    public function testFileDeliveryOfAStoreWhereARequiredPartIsNotActiveHasNoElementAndLogsTheParts(): void
    {
        $logger = new LoggerFake();
        $config = new RuntimePartFake('config', null, true, new \RuntimeException('no settings'));

        $element = $this->fileDelivery([$config, new RuntimePartFake('kernel')], $logger)->element(2);

        self::assertNull($element);
        self::assertSame(['isActive', 'config'], $config->questions, 'The part says it is active; its slice fails.');
        self::assertSame(
            [[
                'level' => LogLevel::CRITICAL,
                'message' => 'The consent runtime is unavailable: the required parts config are not active.',
                'context' => ['store' => 2],
            ]],
            $logger->records
        );
    }

    /**
     * File delivery over the real active parts of a pool of these parts, with `config` and `kernel` required
     *
     * The active parts log to a logger of their own, so the delivery's logger holds only the delivery's lines.
     *
     * @param list<RuntimePartFake> $parts
     * @param LoggerFake $logger
     * @return ExternalDelivery
     */
    private function fileDelivery(array $parts, LoggerFake $logger): ExternalDelivery
    {
        $items = [];
        foreach ($parts as $index => $part) {
            $items[$part->getCode()] = ['part' => $part, 'sortOrder' => $index];
        }

        return new ExternalDelivery(
            new ActiveParts(new PartPool($items), new LoggerFake()),
            new RequiredParts(['config', 'kernel']),
            new RuntimeAddressesFake(),
            $logger
        );
    }
}
