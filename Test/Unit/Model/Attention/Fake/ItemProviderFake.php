<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Attention\Fake;

use Hryvinskyi\CookieConsent\Api\AttentionItemProviderInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Model\Attention\AttentionItem;

/**
 * Answers the items the test sets, or throws when the test says it fails
 */
class ItemProviderFake implements AttentionItemProviderInterface
{
    /**
     * @var list<int|null>
     */
    public array $asked = [];

    /**
     * @param list<array{0: string, 1: AttentionSeverity, 2: int}> $items code, severity and sort order of each
     * @param bool $fails
     */
    public function __construct(private readonly array $items = [], private readonly bool $fails = false)
    {
    }

    /**
     * @param int|null $storeId
     * @return list<AttentionItemInterface>
     */
    public function items(?int $storeId): array
    {
        $this->asked[] = $storeId;
        if ($this->fails) {
            throw new \RuntimeException('The provider broke.');
        }

        return array_map(
            static fn (array $item): AttentionItemInterface => new AttentionItem(
                $item[0],
                $item[1],
                'Title of ' . $item[0],
                '',
                'Open',
                'route/controller/action',
                [],
                $item[2]
            ),
            $this->items
        );
    }
}
