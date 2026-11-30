<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Setup\Patch\Data;

use Hryvinskyi\CookieConsent\Model\Catalog\PlatformCatalogSeed;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Declares the platform's own storage items and this module's own at installation, so that switching the cookie
 * guard on never blocks the store itself
 *
 * What is written and what is left alone is the seed's: every entry of the two catalogues whose storage kind and
 * pattern no tracker has yet, as a reviewed catalogue tracker with its phrases and no text, straight into the
 * table; applying the patch again changes nothing. The trackers name categories by code, so the categories are
 * installed first.
 */
class SeedPlatformTrackers implements DataPatchInterface
{
    /**
     * @param PlatformCatalogSeed $seed
     */
    public function __construct(private readonly PlatformCatalogSeed $seed)
    {
    }

    /**
     * @inheritDoc
     */
    public function apply(): self
    {
        $this->seed->apply();

        return $this;
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [SeedCategories::class];
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
