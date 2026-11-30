<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Setup\Patch\Data;

use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

/**
 * Removes the store-view values of the consent settings that are set per website
 *
 * How long a choice lasts, whether the browser's privacy signal is respected and what a withdrawal does are set per
 * website. A value stored for a store view would still be read for that store view, yet the configuration page does
 * not show or change it, so each such value is deleted and how many were deleted is logged per setting. Website and
 * default values stay, as do the store-view values of every other setting — the banner's switch among them, which
 * is set per store view. Magento records an applied patch, so this runs once.
 */
class RemoveStoreViewConsentRules implements DataPatchInterface
{
    /**
     * The settings set per website whose store-view values are removed
     *
     * @var list<string>
     */
    private const PATHS = [
        ConsentSettings::XML_PATH_LIFETIME_DAYS,
        ConsentSettings::XML_PATH_PRIVACY_SIGNAL,
        ConsentSettings::XML_PATH_RELOAD_ON_WITHDRAW,
    ];

    /**
     * @param ModuleDataSetupInterface $setup
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ModuleDataSetupInterface $setup,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Delete the store-view rows of each setting and log how many went
     *
     * @return $this
     */
    public function apply(): self
    {
        $connection = $this->setup->getConnection();
        $table = $this->setup->getTable('core_config_data');
        foreach (self::PATHS as $path) {
            $removed = $connection->delete(
                $table,
                ['path = ?' => $path, 'scope = ?' => ScopeInterface::SCOPE_STORES]
            );
            $this->logger->info(
                'Store-view values of a consent setting that is set per website were removed.',
                ['path' => $path, 'removed' => $removed]
            );
        }

        return $this;
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
