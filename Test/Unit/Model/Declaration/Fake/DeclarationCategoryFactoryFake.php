<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationCategoryInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationCategory;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationCategoryFactoryInterface;

/**
 * Builds the real declaration category, as the container's factory would
 */
class DeclarationCategoryFactoryFake implements DeclarationCategoryFactoryInterface
{
    public function create(
        string $code,
        bool $essential,
        string $name,
        string $description,
        array $trackers
    ): DeclarationCategoryInterface {
        return new DeclarationCategory(new CategoryCodeGrammar(), $code, $essential, $name, $description, $trackers);
    }
}
