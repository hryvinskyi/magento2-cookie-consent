<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

use Hryvinskyi\CookieConsent\Api\TextCoverageSourceInterface;
use Hryvinskyi\CookieConsent\Model\Banner\StoreBannerTexts;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Counts the banner texts a store view shows in another language
 *
 * Each of the banner's texts reads as the store view's own saved text, else the default scope's saved text, else the
 * built-in phrase in the store view's language. A text saved for a website or a store view that differs from the
 * default scope's is the store view's own; one the store view merely inherits from the default scope is the default
 * text, which is the store view's own only when it speaks the default texts' language.
 */
class BannerCoverageSource implements TextCoverageSourceInterface
{
    public const CODE = 'banner';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param OwnTexts $ownTexts
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly OwnTexts $ownTexts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function code(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function missing(int $storeId): int
    {
        $fields = [];
        foreach (StoreBannerTexts::PHRASES as $path => $phrase) {
            $default = $this->saved($path);
            $store = $this->saved($path, $storeId);
            $fields[] = ['store' => $store === $default ? '' : $store, 'default' => $default, 'phrase' => $phrase];
        }

        return $this->ownTexts->fallingBack($storeId, $fields);
    }

    /**
     * The text saved at the scope, trimmed; empty when none is saved or it is not text
     *
     * @param string $path
     * @param int|null $storeId the store view; null for the default scope
     * @return string
     */
    private function saved(string $path, ?int $storeId = null): string
    {
        $value = $storeId === null
            ? $this->scopeConfig->getValue($path)
            : $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);

        return is_string($value) ? trim($value) : '';
    }
}
