<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Consent\Factory;

use Hryvinskyi\CookieConsent\Api\ConsentStateFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;

/**
 * Delegates to the generated factory of the consent state contract
 *
 * The undecided state is created with no arguments at all: passing null for the method would make a compiled
 * object manager inject an instance of the method's type instead.
 */
class ConsentStateFactoryAdapter implements ConsentStateFactoryInterface
{
    /**
     * @param ConsentStateInterfaceFactory $generated
     */
    public function __construct(private readonly ConsentStateInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function undecided(): ConsentStateInterface
    {
        return $this->generated->create();
    }

    /**
     * @inheritDoc
     */
    public function decided(
        string $id,
        int $revision,
        int $decidedAt,
        DecisionMethod $method,
        array $grantedCodes
    ): ConsentStateInterface {
        return $this->generated->create([
            'id' => $id,
            'revision' => $revision,
            'decidedAt' => $decidedAt,
            'grantedCodes' => $grantedCodes,
            'method' => $method,
        ]);
    }
}
