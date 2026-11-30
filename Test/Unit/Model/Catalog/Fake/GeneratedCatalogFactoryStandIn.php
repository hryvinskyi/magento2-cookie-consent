<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\KnownTrackersResultInterfaceFactory;

/**
 * Takes the names of the catalogue's generated factories when the installation has not generated them yet
 *
 * Magento writes a generated factory on demand; a unit run before that has no class to extend. Aliasing an empty
 * class to each generated name lets the factory fakes extend them either way.
 */
class GeneratedCatalogFactoryStandIn
{
    /**
     * Give each generated factory's name to an empty class unless the generated factory can be loaded
     *
     * Call it before a factory fake is first loaded.
     *
     * @return void
     */
    public static function standIn(): void
    {
        foreach ([KnownTrackerInterfaceFactory::class, KnownTrackersResultInterfaceFactory::class] as $generated) {
            if (!class_exists($generated)) {
                class_alias(GeneratedFactoryShell::class, $generated);
            }
        }
    }
}
