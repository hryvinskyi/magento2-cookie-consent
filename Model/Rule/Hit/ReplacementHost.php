<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\ObservationFlagsInterface;
use Hryvinskyi\CookieConsent\Api\RuleActivityInterface;

/**
 * The host that probably replaced what a stale rule held back
 *
 * The candidates are the hosts that set waiting names without consent over the stale window, in the order the
 * observation flags give them: the worst flag first, then the widest seen. The first candidate whose registrable
 * part is that of one of the rule's address patterns — the pattern's host read up to its first `/`, without a
 * leading `*.` — is the one: the script moved to another host of the same owner. An inline-text rule has no address
 * and so no replacement.
 */
class ReplacementHost
{
    private const WILDCARD_LEAD = '*.';
    private const ADDRESS_TARGETS = [RuleTarget::ScriptSrc, RuleTarget::EmbedSrc];

    /**
     * @param ObservationFlagsInterface $flags
     * @param RegistrableHost $registrable
     */
    public function __construct(
        private readonly ObservationFlagsInterface $flags,
        private readonly RegistrableHost $registrable
    ) {
    }

    /**
     * The hosts that set waiting names without consent over the stale window, in the flags' order
     *
     * @return list<string>
     */
    public function candidates(): array
    {
        $hosts = [];
        foreach ($this->flags->flaggedWaiting(RuleActivityInterface::STALE_DAYS) as $flagged) {
            if ($flagged->getHost() !== '') {
                $hosts[] = $flagged->getHost();
            }
        }

        return $hosts;
    }

    /**
     * The first candidate that shares the registrable part of one of the patterns; null when none does
     *
     * @param RuleTarget $target
     * @param list<string> $patterns
     * @param list<string> $candidates
     * @return string|null
     */
    public function among(RuleTarget $target, array $patterns, array $candidates): ?string
    {
        if (!in_array($target, self::ADDRESS_TARGETS, true)) {
            return null;
        }

        $owners = [];
        foreach ($patterns as $pattern) {
            $host = substr($pattern, 0, strcspn($pattern, '/'));
            if (str_starts_with($host, self::WILDCARD_LEAD)) {
                $host = substr($host, strlen(self::WILDCARD_LEAD));
            }
            if ($host !== '') {
                $owners[] = $this->registrable->of($host);
            }
        }

        foreach ($candidates as $candidate) {
            if (in_array($this->registrable->of($candidate), $owners, true)) {
                return $candidate;
            }
        }

        return null;
    }
}
