<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake;

use Magento\Framework\AuthorizationInterface;

/**
 * Allows exactly the resources it is given
 */
class AuthorizationFake implements AuthorizationInterface
{
    /**
     * @param list<string> $allowed
     */
    public function __construct(private readonly array $allowed)
    {
    }

    /**
     * @inheritDoc
     */
    public function isAllowed($resource, $privilege = null)
    {
        return in_array($resource, $this->allowed, true);
    }
}
