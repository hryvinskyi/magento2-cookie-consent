<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Client;

/**
 * What the server notes about one request's caller, already made fit to keep
 *
 * The address is anonymised or absent, the user agent cleaned and cut. The throttle subject stands for the full
 * address without being it: a keyed hash that only the throttle uses, so the full address never leaves the class
 * that reads it. The address comes last and defaults to null so that a fingerprint without one is created by
 * leaving the key out.
 */
class ClientFingerprint
{
    /**
     * @param string $userAgent
     * @param string $throttleSubject
     * @param string|null $ip
     */
    public function __construct(
        private readonly string $userAgent,
        private readonly string $throttleSubject,
        private readonly ?string $ip = null
    ) {
    }

    /**
     * The caller's address with its host part zeroed; null when the request has none or the store keeps none
     *
     * @return string|null
     */
    public function getIp(): ?string
    {
        return $this->ip;
    }

    /**
     * The caller's user agent, cleaned and cut to 255 bytes; empty when the request sends none
     *
     * @return string
     */
    public function getUserAgent(): string
    {
        return $this->userAgent;
    }

    /**
     * What a per-client throttle counts this caller by
     *
     * A keyed hash of the full address, so that callers behind one shared address prefix are told apart while
     * the address itself is never handed out. Empty when the request carries no address: such callers share
     * one counter. Never stored, logged or shown.
     *
     * @return string
     */
    public function getThrottleSubject(): string
    {
        return $this->throttleSubject;
    }
}
