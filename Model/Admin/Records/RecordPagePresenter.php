<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Records;

use Hryvinskyi\CookieConsent\Api\Data\RecordPageInterface;

/**
 * One page of a record search as the Records page's list reads it
 *
 * `{"records": [row], "next": the cursor of the next, older page or null, "total": n, "capped": bool}`: the total
 * counts every matching record exactly up to the search's cap; past it, `capped` says the count stopped there.
 *
 * @phpstan-import-type RecordRow from RecordRowPresenter
 * @phpstan-type RecordList array{records: list<RecordRow>, next: int|null, total: int, capped: bool}
 */
class RecordPagePresenter
{
    /**
     * @param RecordRowPresenter $rows
     */
    public function __construct(private readonly RecordRowPresenter $rows)
    {
    }

    /**
     * The page as the list reads it
     *
     * @param RecordPageInterface $page
     * @return RecordList
     */
    public function page(RecordPageInterface $page): array
    {
        return [
            'records' => $this->rows->rows($page->getRecords()),
            'next' => $page->getNextBefore(),
            'total' => $page->getTotal(),
            'capped' => $page->isTotalCapped(),
        ];
    }
}
