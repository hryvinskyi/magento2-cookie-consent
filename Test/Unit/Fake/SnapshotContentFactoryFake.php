<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotContent;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotContentFactoryInterface;

/**
 * Builds the real snapshot content, as the container's factory would
 */
class SnapshotContentFactoryFake implements SnapshotContentFactoryInterface
{
    public function create(string $document, string $hash): SnapshotContent
    {
        return new SnapshotContent($document, $hash);
    }
}
