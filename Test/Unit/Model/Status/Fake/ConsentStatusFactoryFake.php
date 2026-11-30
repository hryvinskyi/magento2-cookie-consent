<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ConsentStatusInterface;
use Hryvinskyi\CookieConsent\Model\Status\ConsentStatus;
use Hryvinskyi\CookieConsent\Model\Status\ConsentStatusFactoryInterface;

/**
 * Builds the module's own status class, as the generated factory does
 */
class ConsentStatusFactoryFake implements ConsentStatusFactoryInterface
{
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
        return new ConsentStatus(
            $live,
            $liveStoreViews,
            $setUp,
            $revision,
            $facts,
            $switchedOnAt,
            $setupFinishedAt,
            $revisionSince
        );
    }
}
