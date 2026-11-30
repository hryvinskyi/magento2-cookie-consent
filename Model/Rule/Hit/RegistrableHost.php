<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

/**
 * The part of a host one owner registers: what two hosts of the same owner share
 *
 * The last two labels of the host, or the last three when the top-level label has two letters (a country) and the
 * label before it is one of the generic second levels such countries register under — `co.uk`, `com.au`, `ne.jp`. A
 * host with fewer labels than that is its own registrable part, and so is an IPv4 address. An approximation without
 * the public suffix list: good enough to point at a likely replacement, never a security boundary.
 */
class RegistrableHost
{
    /** The second-level labels a two-letter top-level label commonly registers under */
    private const SECOND_LEVELS = ['ac', 'co', 'com', 'edu', 'go', 'gob', 'gov', 'mil', 'ne', 'net', 'or', 'org'];

    private const IPV4 = '/\A[0-9]{1,3}(?:\.[0-9]{1,3}){3}\z/';
    private const COUNTRY = '/\A[a-z]{2}\z/';

    /**
     * The registrable part of a host, lower-cased
     *
     * @param string $host
     * @return string
     */
    public function of(string $host): string
    {
        $host = strtolower(rtrim($host, '.'));
        if (preg_match(self::IPV4, $host) === 1) {
            return $host;
        }

        $labels = explode('.', $host);
        $count = count($labels);
        $kept = $count >= 3
            && preg_match(self::COUNTRY, $labels[$count - 1]) === 1
            && in_array($labels[$count - 2], self::SECOND_LEVELS, true)
            ? 3
            : 2;

        return implode('.', array_slice($labels, -min($kept, $count)));
    }
}
