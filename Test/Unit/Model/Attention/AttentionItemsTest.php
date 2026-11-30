<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Attention;

use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Model\Attention\AttentionItem;
use Hryvinskyi\CookieConsent\Model\Attention\AttentionItems;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Attention\Fake\ItemProviderFake;
use PHPUnit\Framework\TestCase;

/**
 * The attention list orders every provider's items by severity, sort order and listing, and leaves a broken provider
 * out, logged with its class and message only
 */
class AttentionItemsTest extends TestCase
{
    public function testItemsAreOrderedBySeverityThenSortOrderThenListing(): void
    {
        $items = new AttentionItems(new LoggerFake(), [
            'a' => new ItemProviderFake([
                ['info_late', AttentionSeverity::Info, 10],
                ['warning_late', AttentionSeverity::Warning, 30],
            ]),
            'b' => new ItemProviderFake([
                ['warning_first', AttentionSeverity::Warning, 10],
                ['error', AttentionSeverity::Error, 90],
                ['warning_tie', AttentionSeverity::Warning, 30],
            ]),
        ]);

        self::assertSame(
            ['error', 'warning_first', 'warning_late', 'warning_tie', 'info_late'],
            $this->codes($items->forStore(4))
        );
    }

    public function testABrokenProviderIsLeftOutAndLoggedAndTheRestStay(): void
    {
        $logger = new LoggerFake();
        $after = new ItemProviderFake([['after', AttentionSeverity::Info, 0]]);
        $items = new AttentionItems($logger, [
            'before' => new ItemProviderFake([['before', AttentionSeverity::Warning, 0]]),
            'broken' => new ItemProviderFake([], true),
            'after' => $after,
        ]);

        self::assertSame(['before', 'after'], $this->codes($items->forStore()));
        self::assertSame([null], $after->asked);
        self::assertCount(1, $logger->records);
        self::assertSame(
            ['provider' => ItemProviderFake::class, 'message' => 'The provider broke.'],
            $logger->records[0]['context']
        );
    }

    public function testNoProviderNoItems(): void
    {
        self::assertSame([], (new AttentionItems(new LoggerFake()))->forStore());
    }

    public function testAnActionThatIsAnAddressIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new AttentionItem('x', AttentionSeverity::Info, 'Title', '', 'Open', 'https://example.test/a/b', [], 0);
    }

    public function testAnActionParameterWithoutANameIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new AttentionItem('x', AttentionSeverity::Info, 'Title', '', 'Open', 'route/controller/action', ['a'], 0);
    }

    /**
     * @param list<AttentionItemInterface> $items
     * @return list<string>
     */
    private function codes(array $items): array
    {
        return array_map(static fn (AttentionItemInterface $item): string => $item->getCode(), $items);
    }
}
