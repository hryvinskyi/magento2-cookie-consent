<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Rules;

use Hryvinskyi\CookieConsent\Api\Data\ContributedRuleRowInterface;
use Hryvinskyi\CookieConsent\Model\Admin\StoreViewsInterface;

/**
 * The rules other modules contribute as the Blocking rules page's list reads them: read-only rows, worded by the
 * source that contributes each
 *
 * A row is `{"source", "label", "status": "held_back"|"passed_through"|"off", "category": the category code, empty
 * unless it holds something back, "reason", "addresses", "managedBy": the label of the module that loads the row's
 * tags, empty for none, "stores": the names of the store views the row applies to, empty when it applies to every
 * one}`. Every text is the source's own wording, printed as text; the page words nothing about any source.
 *
 * @phpstan-type ContributedRow array{source: string, label: string, status: string, category: string,
 *     reason: string, addresses: list<string>, managedBy: string, stores: list<string>}
 */
class ContributedRowsPresenter
{
    /**
     * @param StoreViewsInterface $storeViews
     */
    public function __construct(private readonly StoreViewsInterface $storeViews)
    {
    }

    /**
     * The rows
     *
     * @param list<ContributedRuleRowInterface> $rows
     * @return list<ContributedRow>
     */
    public function rows(array $rows): array
    {
        $names = $this->storeNames($rows);

        return array_map(
            static fn (ContributedRuleRowInterface $row): array => [
                'source' => $row->getSourceCode(),
                'label' => $row->getLabel(),
                'status' => $row->getStatus()->value,
                'category' => $row->getCategoryCode(),
                'reason' => $row->getReason(),
                'addresses' => $row->getAddresses(),
                'managedBy' => $row->getManagedBy(),
                'stores' => $row->appliesToEveryStoreView() ? [] : array_map(
                    static fn (int $storeId): string => $names[$storeId] ?? (string) $storeId,
                    $row->getStoreIds()
                ),
            ],
            $rows
        );
    }

    /**
     * The names of the store views by id; read only when a row applies to some store views alone
     *
     * @param list<ContributedRuleRowInterface> $rows
     * @return array<int, string>
     */
    private function storeNames(array $rows): array
    {
        $names = [];
        foreach ($rows as $row) {
            if (!$row->appliesToEveryStoreView()) {
                foreach ($this->storeViews->all() as $view) {
                    $names[$view['id']] = $view['name'];
                }

                break;
            }
        }

        return $names;
    }
}
