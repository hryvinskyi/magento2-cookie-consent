<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Api\CategoryEditorListInterface;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Model\Revision\RevisionSince;

/**
 * The categories of one scope as the Declaration page reads them, with the current revision:
 * `{"categories": [row], "revision": {"current", "since"}}`
 *
 * @phpstan-import-type Row from CategoryRowsPresenter
 * @phpstan-type Listing array{categories: list<Row>, revision: array{current: int, since: string|null}}
 */
class CategoryListing
{
    /**
     * @param CategoryEditorListInterface $editorList
     * @param CategoryRowsPresenter $rowsPresenter
     * @param PolicyRevisionInterface $policyRevision
     * @param RevisionSince $revisionSince
     */
    public function __construct(
        private readonly CategoryEditorListInterface $editorList,
        private readonly CategoryRowsPresenter $rowsPresenter,
        private readonly PolicyRevisionInterface $policyRevision,
        private readonly RevisionSince $revisionSince
    ) {
    }

    /**
     * The categories as the scope lists them now, and the revision
     *
     * @param int $storeId a store view, or 0 for the default texts
     * @return Listing
     */
    public function of(int $storeId): array
    {
        return [
            'categories' => $this->rowsPresenter->present($this->editorList->forStore($storeId)),
            'revision' => $this->revisionSince->of($this->policyRevision->current()),
        ];
    }
}
