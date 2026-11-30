<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationData;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationDataFactoryInterface;

/**
 * Builds the real declaration, as the container's factory would
 */
class DeclarationDataFactoryFake implements DeclarationDataFactoryInterface
{
    public function create(array $categories): DeclarationDataInterface
    {
        return new DeclarationData($categories);
    }
}
