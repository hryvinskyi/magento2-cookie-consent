<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Search\Factory;

use Hryvinskyi\CookieConsent\Api\Data\RecordPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordPageInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordPageFactoryInterface;

/**
 * Delegates to the generated factory of the record page contract
 *
 * The last page's absent cursor is left out of the arguments rather than passed as null, so the page's own default
 * applies whichever object manager builds it.
 */
class RecordPageFactoryAdapter implements RecordPageFactoryInterface
{
    /**
     * @param RecordPageInterfaceFactory $generated
     */
    public function __construct(private readonly RecordPageInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(array $records, ?int $nextBefore, int $total, bool $totalCapped): RecordPageInterface
    {
        $data = ['records' => $records, 'total' => $total, 'totalCapped' => $totalCapped];
        if ($nextBefore !== null) {
            $data['nextBefore'] = $nextBefore;
        }

        return $this->generated->create($data);
    }
}
