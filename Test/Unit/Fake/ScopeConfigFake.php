<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Configuration values by path and scope code, as the platform's scope configuration answers them
 */
class ScopeConfigFake implements ScopeConfigInterface
{
    /**
     * @var list<array{0: string, 1: string, 2: mixed}>
     */
    public array $reads = [];

    /**
     * @param array<string, mixed> $values each path to its value
     */
    public function __construct(private array $values = [])
    {
    }

    public function getValue($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        $this->reads[] = [(string) $path, (string) $scopeType, $scopeCode];

        return $this->values[(string) $path] ?? null;
    }

    public function isSetFlag($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        return (bool) $this->getValue($path, $scopeType, $scopeCode);
    }
}
