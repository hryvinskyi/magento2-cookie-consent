<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel;

use Hryvinskyi\CookieConsent\Api\BannerSettingsInterface;
use Hryvinskyi\CookieConsent\Api\BannerTextsInterface;
use Hryvinskyi\CookieConsent\Api\Data\SettingsTrigger;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Magento\Framework\Escaper;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Hands the footer's cookie settings item what it prints: whether the store chose the footer link as its way back to
 * the settings, and the address a visitor without script lands on
 *
 * Both depend on the store alone, never on the visitor: the footer is part of every cached page of the store.
 */
class FooterLink implements ArgumentInterface
{
    /**
     * @param BannerSettingsInterface $settings
     * @param BannerTextsInterface $texts
     * @param CurrentStoreInterface $currentStore
     * @param Escaper $escaper
     */
    public function __construct(
        private readonly BannerSettingsInterface $settings,
        private readonly BannerTextsInterface $texts,
        private readonly CurrentStoreInterface $currentStore,
        private readonly Escaper $escaper
    ) {
    }

    /**
     * The escaper the template prints every value through
     *
     * @return Escaper
     */
    public function escaper(): Escaper
    {
        return $this->escaper;
    }

    /**
     * Whether the current store's way back to the cookie settings is a link in the footer
     *
     * @return bool
     */
    public function isShown(): bool
    {
        return $this->settings->getTrigger($this->currentStore->id()) === SettingsTrigger::Footer;
    }

    /**
     * The link's text
     *
     * @return string
     */
    public function label(): string
    {
        return (string) __('Cookie settings');
    }

    /**
     * The address of the store's privacy page, where a visitor without script lands; `#` when the store has none
     *
     * @return string
     * @throws \RuntimeException the store view's language could not be entered for a built-in phrase
     */
    public function address(): string
    {
        $address = $this->texts->forStore($this->currentStore->id())->getPrivacyUrl();

        return $address !== '' ? $address : '#';
    }
}
