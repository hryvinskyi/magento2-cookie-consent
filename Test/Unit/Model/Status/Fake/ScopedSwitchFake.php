<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * A configuration that answers the banner's switch as the test sets it per store view and per website, with the
 * configuration's inheritance: a store view without its own value takes its website's, a website without one the
 * default scope's
 */
class ScopedSwitchFake implements ScopeConfigInterface
{
    /**
     * @var list<array{0: string, 1: string, 2: mixed}>
     */
    public array $reads = [];

    /**
     * @param array<int, string> $byWebsite website id → the switch's own value there
     * @param array<int, string> $byStore store view id → the switch's own value there
     * @param array<int, list<int>> $storesByWebsite website id → its store view ids
     * @param string|null $default the default scope's value
     */
    public function __construct(
        public array $byWebsite = [],
        public array $byStore = [],
        private readonly array $storesByWebsite = [1 => [1, 2], 2 => [3]],
        public ?string $default = null
    ) {
    }

    public function getValue($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        $this->reads[] = [(string) $path, (string) $scopeType, $scopeCode];
        if ($scopeType === 'stores' && is_int($scopeCode)) {
            return $this->byStore[$scopeCode] ?? $this->atWebsite($this->websiteOf($scopeCode));
        }
        if ($scopeType === 'websites' && is_int($scopeCode)) {
            return $this->atWebsite($scopeCode);
        }

        return $this->default;
    }

    public function isSetFlag($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        return (bool) $this->getValue($path, $scopeType, $scopeCode);
    }

    /**
     * The website's own value, else the default scope's
     *
     * @param int|null $websiteId
     * @return string|null
     */
    private function atWebsite(?int $websiteId): ?string
    {
        return ($websiteId === null ? null : $this->byWebsite[$websiteId] ?? null) ?? $this->default;
    }

    /**
     * The website of a store view; null for one the test did not set
     *
     * @param int $storeId
     * @return int|null
     */
    private function websiteOf(int $storeId): ?int
    {
        foreach ($this->storesByWebsite as $websiteId => $storeIds) {
            if (in_array($storeId, $storeIds, true)) {
                return $websiteId;
            }
        }

        return null;
    }
}
