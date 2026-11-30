<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration\Factory;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationCategoryInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationCategoryFactoryInterface;

/**
 * Delegates to the generated factory of the declaration category contract
 */
class DeclarationCategoryFactoryAdapter implements DeclarationCategoryFactoryInterface
{
    /**
     * @param DeclarationCategoryInterfaceFactory $generated
     */
    public function __construct(private readonly DeclarationCategoryInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $code,
        bool $essential,
        string $name,
        string $description,
        array $trackers
    ): DeclarationCategoryInterface {
        return $this->generated->create([
            'code' => $code,
            'essential' => $essential,
            'name' => $name,
            'description' => $description,
            'trackers' => $trackers,
        ]);
    }
}
