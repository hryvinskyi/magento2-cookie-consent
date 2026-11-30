<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion\Factory;

use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFacts;
use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFactsFactory;
use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFactsFactoryInterface;

/**
 * Delegates to the generated factory of the policy facts; the container hands them the ports they read through
 */
class PolicyFactsFactoryAdapter implements PolicyFactsFactoryInterface
{
    /**
     * @param PolicyFactsFactory $generated
     */
    public function __construct(private readonly PolicyFactsFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(string $day): PolicyFacts
    {
        return $this->generated->create(['day' => $day]);
    }
}
