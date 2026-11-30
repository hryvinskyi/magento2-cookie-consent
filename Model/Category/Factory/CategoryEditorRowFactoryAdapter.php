<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category\Factory;

use Hryvinskyi\CookieConsent\Api\Data\CategoryEditorRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryEditorRowInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\CategoryTextInterface;
use Hryvinskyi\CookieConsent\Model\Category\CategoryEditorRowFactoryInterface;

/**
 * Delegates to the generated factory of the category editor row contract
 */
class CategoryEditorRowFactoryAdapter implements CategoryEditorRowFactoryInterface
{
    /**
     * @param CategoryEditorRowInterfaceFactory $generated
     */
    public function __construct(private readonly CategoryEditorRowInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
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
        return $this->generated->create([
            'code' => $code,
            'essential' => $essential,
            'offered' => $offered,
            'sortOrder' => $sortOrder,
            'namePhrase' => $namePhrase,
            'descriptionPhrase' => $descriptionPhrase,
            'ownText' => $ownText,
            'fallbackName' => $fallbackName,
            'fallbackDescription' => $fallbackDescription,
            'trackerCount' => $trackerCount,
            'ruleCount' => $ruleCount,
            'defaultText' => $defaultText,
            'storeText' => $storeText,
        ]);
    }
}
