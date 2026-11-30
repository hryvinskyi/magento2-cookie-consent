<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads a whole-number setting from the configuration, defending against values no form checked
 */
class StoredWholeNumber implements StoredWholeNumberInterface
{
    /** A stored string longer than this is out of range without being read */
    private const MAX_DIGITS = 6;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * @inheritDoc
     */
    public function read(string $path, int $max, ?int $storeId = null): ?int
    {
        $value = $storeId === null
            ? $this->scopeConfig->getValue($path)
            : $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
        if (is_string($value)) {
            $value = trim($value);
            if ($value === '' || strlen($value) > self::MAX_DIGITS || !ctype_digit($value)) {
                return null;
            }
            $value = (int) $value;
        }

        return is_int($value) && $value >= 0 && $value <= $max ? $value : null;
    }
}
