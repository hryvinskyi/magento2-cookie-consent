<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Records;

use Hryvinskyi\CookieConsent\Api\Data\RecordCategoryStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordDetailInterface;

/**
 * One record as the Records page's drawer reads it: the record, the categories of its snapshot, the revision, when
 * the visitor is asked again, when the record is deleted, what the visitor was shown and the history of its id
 *
 * Facts and codes, never sentences: the page words them in the admin's language and time zone. Times are unix
 * seconds. The snapshot's texts — category names and descriptions, the banner's title, message and button labels —
 * are what the store showed, and the page prints them as text.
 *
 * @phpstan-import-type RecordRow from RecordRowPresenter
 * @phpstan-type CategoryState array{code: string, name: string, essential: bool, allowed: bool}
 * @phpstan-type Shown array{
 *     hasWording: bool,
 *     signalNotice: bool,
 *     title: string,
 *     message: string,
 *     buttons: list<string>,
 *     hasDeclaration: bool,
 *     trackers: int,
 *     categories: int
 * }
 * @phpstan-type RecordDetail array{
 *     record: RecordRow,
 *     hasSnapshot: bool,
 *     categories: list<CategoryState>,
 *     revisionRaisedAt: int|null,
 *     askAgain: string,
 *     askAgainAt: int|null,
 *     deletedAt: int,
 *     shown: Shown,
 *     history: list<RecordRow>
 * }
 */
class RecordDetailPresenter
{
    /**
     * @param RecordRowPresenter $rows
     */
    public function __construct(private readonly RecordRowPresenter $rows)
    {
    }

    /**
     * The record's detail as the drawer reads it
     *
     * @param RecordDetailInterface $detail
     * @return RecordDetail
     */
    public function detail(RecordDetailInterface $detail): array
    {
        $shown = $detail->getShown();

        return [
            'record' => $this->rows->row($detail->getRecord()),
            'hasSnapshot' => $detail->hasSnapshot(),
            'categories' => array_map(
                static fn (RecordCategoryStateInterface $category): array => [
                    'code' => $category->getCode(),
                    'name' => $category->getName(),
                    'essential' => $category->isEssential(),
                    'allowed' => $category->isAllowed(),
                ],
                $detail->getCategories()
            ),
            'revisionRaisedAt' => $detail->getRevisionRaisedAt(),
            'askAgain' => $detail->getAskAgain()->value,
            'askAgainAt' => $detail->getAskAgainAt(),
            'deletedAt' => $detail->getDeletedAt(),
            'shown' => [
                'hasWording' => $shown->hasWording(),
                'signalNotice' => $shown->isSignalNotice(),
                'title' => $shown->getTitle(),
                'message' => $shown->getMessage(),
                'buttons' => $shown->getButtonLabels(),
                'hasDeclaration' => $shown->hasDeclaration(),
                'trackers' => $shown->getTrackerCount(),
                'categories' => $shown->getCategoryCount(),
            ],
            'history' => $this->rows->rows($detail->getHistory()),
        ];
    }
}
