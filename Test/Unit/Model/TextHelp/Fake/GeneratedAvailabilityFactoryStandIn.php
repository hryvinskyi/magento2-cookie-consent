<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailabilityInterfaceFactory;

/**
 * Lets a test extend the generated factory of the text-help availability on an installation that has not generated it
 */
class GeneratedAvailabilityFactoryStandIn
{
    /**
     * Give the generated factory's name to this class unless the generated factory can be loaded
     *
     * Call it before the recording factory is first loaded.
     *
     * @return void
     */
    public static function standIn(): void
    {
        $generated = TextHelpAvailabilityInterfaceFactory::class;
        if (!class_exists($generated)) {
            class_alias(self::class, $generated);
        }
    }
}
