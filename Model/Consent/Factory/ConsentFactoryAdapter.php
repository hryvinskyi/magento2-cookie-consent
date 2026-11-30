<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Consent\Factory;

use Hryvinskyi\CookieConsent\Api\ConsentFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;

/**
 * Delegates to the generated factory of the consent contract
 *
 * The undecided consent is created with the allowed codes only: passing null for the method would make a
 * compiled object manager inject an instance of the method's type instead.
 */
class ConsentFactoryAdapter implements ConsentFactoryInterface
{
    /**
     * @param ConsentInterfaceFactory $generated
     */
    public function __construct(private readonly ConsentInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function undecided(array $allowedCodes): ConsentInterface
    {
        return $this->generated->create(['allowedCodes' => $allowedCodes]);
    }

    /**
     * @inheritDoc
     */
    public function decided(array $allowedCodes, string $id, DecisionMethod $method, int $decidedAt): ConsentInterface
    {
        return $this->generated->create([
            'allowedCodes' => $allowedCodes,
            'id' => $id,
            'decidedAt' => $decidedAt,
            'method' => $method,
        ]);
    }
}
