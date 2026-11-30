<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Revision\Fake;

/**
 * Takes the name of the generated factory of PHP's DateTimeImmutable when the installation has not generated it yet
 *
 * Magento writes the generated factory on demand; a unit run before that has no class to extend. Aliasing this
 * empty class to the generated name lets the factory fake extend it either way.
 */
class GeneratedDateFactoryStandIn
{
    /**
     * Give the generated factory's name to this class unless the generated factory can be loaded
     *
     * Call it before the factory fake is first loaded.
     *
     * @return void
     */
    public static function standInForDateFactory(): void
    {
        $generated = \DateTimeImmutableFactory::class;
        if (!class_exists($generated)) {
            class_alias(self::class, $generated);
        }
    }
}
