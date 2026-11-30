<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration\Factory;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationDataFactoryInterface;

/**
 * Delegates to the generated factory of the declaration contract
 */
class DeclarationDataFactoryAdapter implements DeclarationDataFactoryInterface
{
    /**
     * @param DeclarationDataInterfaceFactory $generated
     */
    public function __construct(private readonly DeclarationDataInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(array $categories): DeclarationDataInterface
    {
        return $this->generated->create(['categories' => $categories]);
    }
}
