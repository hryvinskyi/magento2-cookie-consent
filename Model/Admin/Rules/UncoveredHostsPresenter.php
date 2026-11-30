<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Rules;

use Hryvinskyi\CookieConsent\Api\Data\UncoveredHostInterface;
use Hryvinskyi\CookieConsent\Api\UncoveredHostsInterface;

/**
 * The hosts that set trackers without consent and have no blocking rule, as the *Without a rule* panel reads them
 *
 * A row is `{"host", "names": what it sets, "flag": "before"|"refused", "share": 0 to 1, "basis":
 * "visits"|"reports", "suggestedName", "suggestedCategory": a category code or null}`, in the order the observation
 * flags rank the hosts. Everything but the flag and the basis is what browsers reported or a catalogue proposed: the
 * island renders it as text.
 *
 * @phpstan-type UncoveredRow array{host: string, names: list<string>, flag: string, share: float, basis: string,
 *     suggestedName: string, suggestedCategory: string|null}
 */
class UncoveredHostsPresenter
{
    /**
     * @param UncoveredHostsInterface $hosts
     */
    public function __construct(private readonly UncoveredHostsInterface $hosts)
    {
    }

    /**
     * The hosts over the period
     *
     * @param int $days 1 to the longest period the observation flags read
     * @return list<UncoveredRow>
     * @throws \InvalidArgumentException when the days are outside that range
     */
    public function rows(int $days): array
    {
        return array_map(
            static fn (UncoveredHostInterface $host): array => [
                'host' => $host->getHost(),
                'names' => $host->getNames(),
                'flag' => $host->getFlag()->value,
                'share' => $host->getShare(),
                'basis' => $host->getShareBasis()->value,
                'suggestedName' => $host->getSuggestedName(),
                'suggestedCategory' => $host->getSuggestedCategory(),
            ],
            $this->hosts->list($days)
        );
    }
}
