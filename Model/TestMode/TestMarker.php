<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TestMode;

use Hryvinskyi\CookieConsent\Model\Config\TestModeSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNamesInterface;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieAttributes;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieAttributesInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Hryvinskyi\CookieConsent\Model\Request\TestModeRequestInterface;
use Magento\Framework\Stdlib\Cookie\CookieMetadata;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Writes the test marker cookie on entering test mode and removes it on leaving, through the platform's cookie
 * manager
 *
 * The marker is a session cookie: path `/`, the store's cookie domain, `Secure` where the store's every page is
 * served over HTTPS, `SameSite=Lax`, and HttpOnly, since no script reads it. Only a change is written: a request
 * that enters while carrying the marker, or leaves without it, sets no cookie, so a cacheable answer is not
 * turned into one that sets a cookie. With test mode off, nothing is read and nothing is written.
 */
class TestMarker implements TestMarkerInterface
{
    private const PATH = '/';

    /**
     * @param TestModeSettingsInterface $testMode
     * @param TestModeRequestInterface $request
     * @param ConsentCookieNamesInterface $names
     * @param CookieAttributesInterface $attributes
     * @param CurrentStoreInterface $currentStore
     * @param CookieManagerInterface $cookies
     * @param CookieMetadataFactory $metadata
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly TestModeSettingsInterface $testMode,
        private readonly TestModeRequestInterface $request,
        private readonly ConsentCookieNamesInterface $names,
        private readonly CookieAttributesInterface $attributes,
        private readonly CurrentStoreInterface $currentStore,
        private readonly CookieManagerInterface $cookies,
        private readonly CookieMetadataFactory $metadata,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function apply(): void
    {
        if (!$this->testMode->isOn()) {
            return;
        }
        try {
            if ($this->request->asksToEnter() && !$this->request->carriesMarker()) {
                $this->enter();

                return;
            }
            if ($this->request->asksToLeave() && $this->request->carriesMarker()) {
                $this->leave();
            }
        } catch (\Exception $e) {
            $this->logger->warning(
                'The consent test mode marker could not be written.',
                ['exception' => get_class($e)]
            );
        }
    }

    /**
     * Write the marker
     *
     * @return void
     * @throws \Exception the cookie cannot be sent
     */
    private function enter(): void
    {
        $attributes = $this->attributes->forStore($this->currentStore->id());
        $metadata = $this->metadata->createPublicCookieMetadata();
        $metadata->setHttpOnly(true);
        $metadata->setSecure($attributes->isSecure());
        $this->scope($metadata, $attributes);

        $this->cookies->setPublicCookie($this->names->marker(), TestModeRequestInterface::MARKER_VALUE, $metadata);
    }

    /**
     * Remove the marker
     *
     * @return void
     * @throws \Exception the cookie cannot be removed
     */
    private function leave(): void
    {
        $metadata = $this->metadata->createCookieMetadata();
        $this->scope($metadata, $this->attributes->forStore($this->currentStore->id()));

        $this->cookies->deleteCookie($this->names->marker(), $metadata);
    }

    /**
     * Give the metadata the marker's path, domain and `SameSite` value
     *
     * @param CookieMetadata $metadata
     * @param CookieAttributes $attributes the store's consent cookie attributes
     * @return void
     */
    private function scope(CookieMetadata $metadata, CookieAttributes $attributes): void
    {
        $metadata->setPath(self::PATH);
        $metadata->setSameSite($attributes->getSameSite());
        if ($attributes->getDomain() !== '') {
            $metadata->setDomain($attributes->getDomain());
        }
    }
}
