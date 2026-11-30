<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Locale\Fake;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * One configuration path's value at each scope, as the platform's scope configuration answers after inheritance
 *
 * A scope is keyed `<scope type>:<scope id>`, the default scope `default:`. Every read is kept.
 */
class ScopedConfigFake implements ScopeConfigInterface
{
    /**
     * @var list<array{0: string, 1: string, 2: mixed}>
     */
    public array $reads = [];

    /**
     * @param array<string, mixed> $values each scope key to its value
     */
    public function __construct(private readonly array $values)
    {
    }

    public function getValue($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        $this->reads[] = [(string) $path, (string) $scopeType, $scopeCode];
        $code = is_int($scopeCode) || is_string($scopeCode) ? (string) $scopeCode : '';

        return $this->values[$scopeType . ':' . $code] ?? null;
    }

    public function isSetFlag($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        return (bool) $this->getValue($path, $scopeType, $scopeCode);
    }
}
