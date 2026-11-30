<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * Splits an absolute address into the parts the storefront check keeps: scheme, host, port and path
 *
 * Credentials, the query and the fragment are never part of the answer. The scheme and the host are lower-cased; an
 * address without a scheme and a host has no parts.
 *
 * @phpstan-type Parts array{scheme: string, host: string, port: string, path: string}
 */
class AddressParts
{
    private const ADDRESS = '~\A([a-zA-Z][a-zA-Z0-9+.-]*)://(?:[^@/?#]*@)?([^:/?#\s]+)(?::([0-9]{1,5}))?([^?#\s]*)~';

    /**
     * The address's parts; null when it is no absolute address
     *
     * @param string $address
     * @return Parts|null
     */
    public function split(string $address): ?array
    {
        if (preg_match(self::ADDRESS, trim($address), $match) !== 1) {
            return null;
        }

        return [
            'scheme' => strtolower($match[1]),
            'host' => strtolower($match[2]),
            'port' => $match[3],
            'path' => $match[4],
        ];
    }

    /**
     * The lower-case host of an address; empty when it has none
     *
     * @param string $address
     * @return string
     */
    public function host(string $address): string
    {
        return $this->split($address)['host'] ?? '';
    }

    /**
     * The path of an address; empty when it has none
     *
     * @param string $address
     * @return string
     */
    public function path(string $address): string
    {
        return $this->split($address)['path'] ?? '';
    }
}
