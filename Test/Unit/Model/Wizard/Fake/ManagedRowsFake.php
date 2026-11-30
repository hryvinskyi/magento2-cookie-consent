<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;
use Hryvinskyi\CookieConsent\Model\Rule\ManagedRowsInterface;

/**
 * Tag managements by store view, each covering the addresses given for it
 */
class ManagedRowsFake implements ManagedRowsInterface
{
    /**
     * @var list<array{0: list<string>, 1: int}>
     */
    public array $asked = [];

    /**
     * @param array<int, array{addresses: list<string>, management: TagManagementInterface}> $managements by store id
     */
    public function __construct(private readonly array $managements = [])
    {
    }

    public function managementFor(array $addresses, int $storeId): ?TagManagementInterface
    {
        $this->asked[] = [$addresses, $storeId];
        $managed = $this->managements[$storeId] ?? null;
        if ($managed === null || array_intersect($addresses, $managed['addresses']) === []) {
            return null;
        }

        return $managed['management'];
    }
}
