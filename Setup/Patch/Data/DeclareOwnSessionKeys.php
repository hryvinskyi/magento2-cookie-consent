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
 * Declares, on an installation that has the module already, the storage keys of the module's own that its catalogue
 * gained since: the rule-hit memory, the visit memory and the withdrawal notice
 *
 * The seed does the work: it writes every entry of the platform's and the module's catalogues that no tracker has
 * yet and leaves every declared one as it is, so on a new installation, where the first seed declared them all,
 * applying this changes nothing.
 */
class DeclareOwnSessionKeys implements DataPatchInterface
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
