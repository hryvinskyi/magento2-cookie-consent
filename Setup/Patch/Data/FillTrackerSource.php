<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Setup\Patch\Data;

use Hryvinskyi\CookieConsent\Model\Tracker\SourceBackfill;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Gives every tracker stored before the source was recorded the source its origin and observations tell
 *
 * The backfill decides and writes; applying the patch again changes nothing.
 */
class FillTrackerSource implements DataPatchInterface
{
    /**
     * @param SourceBackfill $backfill
     */
    public function __construct(private readonly SourceBackfill $backfill)
    {
    }

    /**
     * @inheritDoc
     */
    public function apply(): self
    {
        $this->backfill->fill();

        return $this;
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [SeedPlatformTrackers::class];
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
