<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RevisionRaiseResultInterface;
use Hryvinskyi\CookieConsent\Api\RevisionRaiseResultFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Revision\RevisionRaiseResult;

/**
 * Creates the module's own raise answer, as the container would
 */
class RevisionRaiseResultFactoryFake implements RevisionRaiseResultFactoryInterface
{
    public function create(int $revision, bool $raised): RevisionRaiseResultInterface
    {
        return new RevisionRaiseResult($revision, $raised);
    }
}
