<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export\Factory;

use Hryvinskyi\CookieConsent\Api\Data\RecordExportInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordExportInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;
use Hryvinskyi\CookieConsent\Model\Export\RecordExportFactoryInterface;

/**
 * Delegates to the generated factory of the export contract
 *
 * A time that is not known yet is left out of the arguments rather than passed as null, so the export's own
 * default applies whichever object manager builds it.
 */
class RecordExportFactoryAdapter implements RecordExportFactoryInterface
{
    /**
     * @param RecordExportInterfaceFactory $generated
     */
    public function __construct(private readonly RecordExportInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        int $exportId,
        RecordExportStatus $status,
        int $total,
        bool $totalCapped,
        int $done,
        bool $includeTest,
        string $fileName,
        int $createdAt,
        ?int $readyAt,
        ?int $expiresAt
    ): RecordExportInterface {
        $data = [
            'exportId' => $exportId,
            'status' => $status,
            'total' => $total,
            'totalCapped' => $totalCapped,
            'done' => $done,
            'includeTest' => $includeTest,
            'fileName' => $fileName,
            'createdAt' => $createdAt,
        ];
        if ($readyAt !== null) {
            $data['readyAt'] = $readyAt;
        }
        if ($expiresAt !== null) {
            $data['expiresAt'] = $expiresAt;
        }

        return $this->generated->create($data);
    }
}
