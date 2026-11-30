<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

/**
 * Whether a script rule's address pattern covers a host that sets names without consent
 *
 * The pattern is read up to its first `/`. A plain host covers itself and every host below it on a label boundary:
 * `example.net` covers `example.net` and `cdn.example.net`, never `evil-example.net`. A host led by `*.` covers only
 * the hosts below the rest, as the rule matches only those: `*.example.net` covers `cdn.example.net`, not
 * `example.net`. Coverage is looser than matching on purpose — a rule for a host's scripts tells the merchant the
 * host is looked after, whatever path it names.
 */
class HostCoverage
{
    private const WILDCARD_LEAD = '*.';

    /**
     * Whether the pattern covers the host
     *
     * @param string $pattern an address pattern, `host` or `host/path-prefix`
     * @param string $host a lower-cased host
     * @return bool
     */
    public function covers(string $pattern, string $host): bool
    {
        $patternHost = strtolower(substr($pattern, 0, strcspn($pattern, '/')));
        $wildcard = str_starts_with($patternHost, self::WILDCARD_LEAD);
        if ($wildcard) {
            $patternHost = substr($patternHost, strlen(self::WILDCARD_LEAD));
        }
        if ($patternHost === '' || $host === '') {
            return false;
        }

        return (!$wildcard && $host === $patternHost) || str_ends_with($host, '.' . $patternHost);
    }
}
