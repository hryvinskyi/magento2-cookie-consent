<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

use Hryvinskyi\CookieConsent\Api\TextCoverageSourceInterface;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationRowsInterface;

/**
 * Counts the declared trackers whose purpose a store view shows in another language
 *
 * Every declared tracker counts, as the declaration editor lists them all; one without any purpose is missing, not
 * falling back, and is not counted. One query for the trackers and their texts, and one translation call.
 */
class TrackerCoverageSource implements TextCoverageSourceInterface
{
    public const CODE = 'trackers';

    /**
     * @param DeclarationRowsInterface $rows
     * @param OwnTexts $ownTexts
     */
    public function __construct(
        private readonly DeclarationRowsInterface $rows,
        private readonly OwnTexts $ownTexts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function code(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function missing(int $storeId): int
    {
        $fields = [];
        foreach ($this->rows->forStore($storeId) as $row) {
            $fields[] = [
                'store' => $row['store_purpose'],
                'default' => $row['default_purpose'],
                'phrase' => $row['purpose_phrase'],
            ];
        }

        return $this->ownTexts->fallingBack($storeId, $fields);
    }
}
