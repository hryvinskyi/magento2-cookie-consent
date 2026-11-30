<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Banner\Preview;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads the inherited values from the configuration of the scope one level up, with the configuration's own
 * inheritance above it
 *
 * A store view that does not exist inherits nothing.
 */
class InheritedValues implements InheritedValuesInterface
{
    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @inheritDoc
     */
    public function at(int $websiteId, int $storeId, array $paths): array
    {
        if ($storeId > 0) {
            try {
                $websiteOfStore = (int) $this->storeManager->getStore($storeId)->getWebsiteId();
            } catch (NoSuchEntityException) {
                return [];
            }

            return $this->read($paths, ScopeInterface::SCOPE_WEBSITES, $websiteOfStore);
        }
        if ($websiteId > 0) {
            return $this->read($paths, ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null);
        }

        return [];
    }

    /**
     * Each path's value at one scope, with the configuration's own inheritance above it
     *
     * @param list<string> $paths
     * @param string $scope
     * @param int|null $scopeId
     * @return array<string,string>
     */
    private function read(array $paths, string $scope, ?int $scopeId): array
    {
        $values = [];
        foreach ($paths as $path) {
            $value = $this->scopeConfig->getValue($path, $scope, $scopeId);
            $values[$path] = is_scalar($value) ? (string) $value : '';
        }

        return $values;
    }
}
