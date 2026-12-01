<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Setup\Patch\Data;

use Hryvinskyi\CookieConsent\Model\Tracker\StoreProviderBackfill;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Makes the store the provider of the trackers the built-in catalogues declared under another name
 *
 * The backfill decides and writes; applying the patch again changes nothing. The declaration shows the store's name
 * once its cache is cleaned, and the next snapshot reconciliation records it.
 */
class NameTheStoreAsProviderOfItsOwnTrackers implements DataPatchInterface
{
    /**
     * @param StoreProviderBackfill $backfill
     */
    public function __construct(private readonly StoreProviderBackfill $backfill)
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
        return [SeedPlatformTrackers::class, DeclareOwnSessionKeys::class, DeclarePlatformNamespaceCopies::class];
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
