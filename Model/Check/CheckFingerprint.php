<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocumentInterface;
use Magento\Framework\Serialize\SerializerInterface;

/**
 * Hashes the store's runtime settings document as an ordinary visitor gets it, with the stored "enabled" setting
 *
 * The document is built through the document builder, never by fetching a page; the builder it is given answers as
 * for a visitor's request, so neither the admin's test marker nor test mode changes it. The addresses of the runtime's
 * static files are left out: they follow the deployed static content and the locale of whoever asks, not the store's
 * settings. A document that cannot be built hashes as empty, so the fingerprint changes when it can be built again.
 */
class CheckFingerprint implements CheckFingerprintInterface
{
    /**
     * @param SettingsDocumentInterface $document the builder that answers as for an ordinary visitor
     * @param ConsentSettingsInterface $settings
     * @param SerializerInterface $serializer plain JSON
     */
    public function __construct(
        private readonly SettingsDocumentInterface $document,
        private readonly ConsentSettingsInterface $settings,
        private readonly SerializerInterface $serializer
    ) {
    }

    /**
     * @inheritDoc
     */
    public function of(int $storeId): string
    {
        return hash('sha256', $this->settingsOf($storeId) . "\n" . ($this->settings->isEnabled($storeId) ? '1' : '0'));
    }

    /**
     * The document without the addresses of static files, as JSON; empty when it cannot be built
     *
     * @param int $storeId
     * @return string
     */
    private function settingsOf(int $storeId): string
    {
        try {
            $document = $this->serializer->unserialize($this->document->forStore($storeId));
        } catch (\Exception) {
            return '';
        }
        if (!is_array($document)) {
            return '';
        }
        if (is_array($document['ui'] ?? null)) {
            unset($document['ui']['modules'], $document['ui']['styles']);
        }
        $settings = $this->serializer->serialize($document);

        return is_string($settings) ? $settings : '';
    }
}
