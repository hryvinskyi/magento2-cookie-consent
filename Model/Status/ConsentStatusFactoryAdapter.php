<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

use Hryvinskyi\CookieConsent\Api\Data\ConsentStatusInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStatusInterfaceFactory;

/**
 * Delegates to the generated factory of the status's contract
 */
class ConsentStatusFactoryAdapter implements ConsentStatusFactoryInterface
{
    /**
     * @param ConsentStatusInterfaceFactory $generated
     */
    public function __construct(private readonly ConsentStatusInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        bool $live,
        int $liveStoreViews,
        bool $setUp,
        int $revision,
        array $facts,
        ?int $switchedOnAt,
        ?int $setupFinishedAt,
        ?int $revisionSince
    ): ConsentStatusInterface {
        return $this->generated->create([
            'live' => $live,
            'liveStoreViews' => $liveStoreViews,
            'setUp' => $setUp,
            'revision' => $revision,
            'facts' => $facts,
            'switchedOnAt' => $switchedOnAt,
            'setupFinishedAt' => $setupFinishedAt,
            'revisionSince' => $revisionSince,
        ]);
    }
}
