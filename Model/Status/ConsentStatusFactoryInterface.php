<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

use Hryvinskyi\CookieConsent\Api\Data\ConsentStatusInterface;
use Hryvinskyi\CookieConsent\Api\Data\StatusFactInterface;

/**
 * Creates the status of the banner and the setup
 */
interface ConsentStatusFactoryInterface
{
    /**
     * A status; refused when it contradicts itself
     *
     * @param bool $live
     * @param int $liveStoreViews
     * @param bool $setUp
     * @param int $revision
     * @param list<StatusFactInterface> $facts
     * @param int|null $switchedOnAt
     * @param int|null $setupFinishedAt
     * @param int|null $revisionSince
     * @return ConsentStatusInterface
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
    ): ConsentStatusInterface;
}
