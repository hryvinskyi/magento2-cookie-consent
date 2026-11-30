<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;

/**
 * A policy category that checks nothing, so a test reaches the policy's own checks
 */
class UncheckedPolicyCategory implements PolicyCategoryInterface
{
    /**
     * @param string $code
     * @param bool $essential
     */
    public function __construct(private readonly string $code, private readonly bool $essential)
    {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function isEssential(): bool
    {
        return $this->essential;
    }

    public function getName(): string
    {
        return $this->code;
    }

    public function getDescription(): string
    {
        return '';
    }
}
