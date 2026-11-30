<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Category\Fake;

use Hryvinskyi\CookieConsent\Api\Data\CategoryEditorRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryTextInterface;
use Hryvinskyi\CookieConsent\Model\Category\CategoryEditorRow;
use Hryvinskyi\CookieConsent\Model\Category\CategoryEditorRowFactoryInterface;

/**
 * Builds the module's own editor rows, as the generated factory does
 */
class CategoryEditorRowFactoryFake implements CategoryEditorRowFactoryInterface
{
    public function create(
        string $code,
        bool $essential,
        bool $offered,
        int $sortOrder,
        string $namePhrase,
        string $descriptionPhrase,
        bool $ownText,
        string $fallbackName,
        string $fallbackDescription,
        int $trackerCount,
        int $ruleCount,
        ?CategoryTextInterface $defaultText = null,
        ?CategoryTextInterface $storeText = null
    ): CategoryEditorRowInterface {
        return new CategoryEditorRow(
            $code,
            $essential,
            $offered,
            $sortOrder,
            $namePhrase,
            $descriptionPhrase,
            $ownText,
            $fallbackName,
            $fallbackDescription,
            $trackerCount,
            $ruleCount,
            $defaultText,
            $storeText
        );
    }
}
