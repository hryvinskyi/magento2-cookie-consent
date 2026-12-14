<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Consent\Factory;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\PolicyFactoryInterface;

/**
 * Delegates to the generated factory of the policy contract
 */
class PolicyFactoryAdapter implements PolicyFactoryInterface
{
    /**
     * @param PolicyInterfaceFactory $generated
     */
    public function __construct(private readonly PolicyInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        ConsentModel $model,
        int $revision,
        int $lifetime,
        array $categories,
        string $hash = '',
        array $grantedBeforeDecision = []
    ): PolicyInterface {
        return $this->generated->create([
            'model' => $model,
            'revision' => $revision,
            'lifetime' => $lifetime,
            'categories' => $categories,
            'hash' => $hash,
            'grantedBeforeDecision' => $grantedBeforeDecision,
        ]);
    }
}
