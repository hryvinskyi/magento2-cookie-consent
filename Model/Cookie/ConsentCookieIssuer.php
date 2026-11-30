<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cookie;

use Hryvinskyi\CookieConsent\Api\ConsentCookieCodecInterface;
use Hryvinskyi\CookieConsent\Api\ConsentCookieIssuerInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;
use Hryvinskyi\CookieConsent\Model\Request\ConsentCookieInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Sets the consent cookie through the platform's cookie manager, as a public cookie
 *
 * The cookie manager writes the header itself, which is why this works from a web API call as well as from a
 * page; an answer to a POST is never cached, so the header reaches only the visitor who sent the request. The
 * name, path, domain, `Secure` flag and `SameSite` value come from the one reader the storefront script's settings
 * are printed from. The manager takes a lifetime rather than a moment, so the lifetime given is what is left until
 * the decided time plus the policy's lifetime.
 *
 * A cookie the manager refuses to send (the headers are out already, the request carries too many cookies) does
 * not fail the call: the decision is recorded either way and the storefront script keeps the cookie it wrote. The
 * refusal is logged without the cookie's value.
 */
class ConsentCookieIssuer implements ConsentCookieIssuerInterface
{
    /**
     * @param ConsentCookieInterface $requestCookie
     * @param ConsentCookieCodecInterface $codec
     * @param CookieAttributesInterface $attributes
     * @param ClockInterface $clock
     * @param CookieManagerInterface $cookies
     * @param CookieMetadataFactory $metadata
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ConsentCookieInterface $requestCookie,
        private readonly ConsentCookieCodecInterface $codec,
        private readonly CookieAttributesInterface $attributes,
        private readonly ClockInterface $clock,
        private readonly CookieManagerInterface $cookies,
        private readonly CookieMetadataFactory $metadata,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function reissue(int $storeId, ConsentStateInterface $state, int $lifetime): bool
    {
        $id = $state->getId();
        $decidedAt = $state->getDecidedAt();
        if ($id === null || $decidedAt === null || !$this->requestHolds($id)) {
            return false;
        }

        $remaining = $decidedAt + $lifetime - $this->clock->now()->getTimestamp();
        if ($remaining <= 0) {
            return false;
        }

        $attributes = $this->attributes->forStore($storeId);
        $metadata = $this->metadata->createPublicCookieMetadata();
        $metadata->setDuration($remaining);
        $metadata->setPath($attributes->getPath());
        $metadata->setDomain($attributes->getDomain());
        $metadata->setSecure($attributes->isSecure());
        $metadata->setHttpOnly(false);
        $metadata->setSameSite($attributes->getSameSite());

        try {
            $this->cookies->setPublicCookie($attributes->getName(), $this->codec->encode($state), $metadata);
        } catch (LocalizedException $e) {
            $this->logger->warning(
                'The consent cookie could not be set again by the server.',
                ['exception' => get_class($e)]
            );

            return false;
        }

        return true;
    }

    /**
     * Whether the request's own consent cookie holds a decided consent with this id
     *
     * @param string $consentId
     * @return bool
     */
    private function requestHolds(string $consentId): bool
    {
        $held = $this->codec->decode($this->requestCookie->value());

        return $held->isDecided() && $held->getId() === $consentId;
    }
}
