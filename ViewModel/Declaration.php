<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\DeclarationInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Magento\Framework\Escaper;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Hands a template the current store's cookie declaration and what printing it needs
 *
 * What it answers depends on the store alone, never on the visitor: the template it serves is cached as a public
 * page fragment. Every value it returns is plain text, escaped by the template for the context it prints it in.
 */
class Declaration implements ArgumentInterface
{
    /** An absolute https address with a host: the only kind a provider's name links to */
    private const LINK = '#\Ahttps://[^/?\#\s]#i';

    /**
     * @param DeclarationInterface $declaration
     * @param CurrentStoreInterface $currentStore
     * @param Escaper $escaper
     */
    public function __construct(
        private readonly DeclarationInterface $declaration,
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
     * The current store's active categories in display order, each with its trackers
     *
     * @return list<DeclarationCategoryInterface>
     * @throws PolicyUnavailableException
     */
    public function categories(): array
    {
        return $this->declaration->forStore($this->currentStore->id())->getCategories();
    }

    /**
     * The address the provider's name links to: its privacy page when that is an https address, else empty
     *
     * @param DeclarationTrackerInterface $tracker
     * @return string
     */
    public function providerLink(DeclarationTrackerInterface $tracker): string
    {
        $address = $tracker->getProviderUrl();

        return preg_match(self::LINK, $address) === 1 ? $address : '';
    }

    /**
     * What the provider cell shows: the provider's name, else the link's address, else nothing
     *
     * @param DeclarationTrackerInterface $tracker
     * @return string
     */
    public function providerText(DeclarationTrackerInterface $tracker): string
    {
        return $tracker->getProvider() !== '' ? $tracker->getProvider() : $this->providerLink($tracker);
    }

    /**
     * Where the tracker stores, in the visitor's words
     *
     * @param DeclarationTrackerInterface $tracker
     * @return string
     */
    public function storageLabel(DeclarationTrackerInterface $tracker): string
    {
        return (string) match ($tracker->getStorageKind()) {
            StorageKind::Cookie => __('Cookie'),
            StorageKind::LocalStorage => __('Local storage'),
            StorageKind::SessionStorage => __('Session storage'),
            StorageKind::IndexedDb => __('Browser database'),
            StorageKind::Pixel => __('Tracking pixel'),
        };
    }
}
