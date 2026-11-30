<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Consent\Factory;

use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\PolicyCategoryFactoryInterface;

/**
 * Delegates to the generated factory of the policy category contract
 */
class PolicyCategoryFactoryAdapter implements PolicyCategoryFactoryInterface
{
    /**
     * @param PolicyCategoryInterfaceFactory $generated
     */
    public function __construct(private readonly PolicyCategoryInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(string $code, bool $essential, string $name, string $description): PolicyCategoryInterface
    {
        return $this->generated->create([
            'code' => $code,
            'essential' => $essential,
            'name' => $name,
            'description' => $description,
        ]);
    }
}
