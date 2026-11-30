<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\FlaggedHostInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\ObservationFlagsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Sighting\FlaggedHostFactoryInterface;

/**
 * Groups the waiting names seen without consent by the host that set them, in two reads and one count of the basis
 *
 * A name's flag is the worst state it was seen in during the period. A host takes the worst flag of its names, and
 * the sightings of its most widely seen name: a visit that met several of its names is not known to be one visit.
 * Names keep the order of their sightings, the most first, then their own order; a name stored for two storage kinds
 * is listed once.
 *
 * @phpstan-import-type FlaggedRow from SightingRowsInterface
 * @phpstan-type NameCount array{name: string, sightings: int}
 * @phpstan-type HostGroup array{host: string, flag: ObservationState, sightings: int, names: list<NameCount>}
 * @phpstan-type HostTally array{host: string, flag: ObservationState, sightings: int, names: array<string, NameCount>}
 */
class ObservationFlags implements ObservationFlagsInterface
{
    /**
     * @param SharePeriods $periods
     * @param SightingRowsInterface $rows
     * @param SightingShare $shares
     * @param FlaggedHostFactoryInterface $hosts
     * @param SightingStates $states
     */
    public function __construct(
        private readonly SharePeriods $periods,
        private readonly SightingRowsInterface $rows,
        private readonly SightingShare $shares,
        private readonly FlaggedHostFactoryInterface $hosts,
        private readonly SightingStates $states
    ) {
    }

    /**
     * @inheritDoc
     */
    public function flaggedWaiting(int $days): array
    {
        if ($days < 1 || $days > self::MAX_DAYS) {
            throw new \InvalidArgumentException('The flags are read over 1 to ' . self::MAX_DAYS . ' days.');
        }
        $period = $this->periods->lastDays($days);

        $groups = $this->groups($this->rows->flaggedWaiting($period['from']));
        usort($groups, $this->hostOrder(...));

        $hosts = [];
        foreach ($groups as $group) {
            $names = $group['names'];
            usort($names, $this->nameOrder(...));
            $hosts[] = $this->hosts->create(
                $group['host'],
                array_column($names, 'name'),
                $group['flag'],
                $group['sightings'],
                $this->shares->share($group['sightings'], $period['whole']),
                $period['basis']
            );
        }

        return $hosts;
    }

    /**
     * The worst flag first, then the most sightings, then the host in byte order
     *
     * @param HostGroup $a
     * @param HostGroup $b
     * @return int
     */
    private function hostOrder(array $a, array $b): int
    {
        return $a['flag']->severity() <=> $b['flag']->severity()
            ?: $b['sightings'] <=> $a['sightings']
            ?: strcmp($a['host'], $b['host']);
    }

    /**
     * The most sightings first, then the name in byte order
     *
     * @param NameCount $a
     * @param NameCount $b
     * @return int
     */
    private function nameOrder(array $a, array $b): int
    {
        return $b['sightings'] <=> $a['sightings'] ?: strcmp($a['name'], $b['name']);
    }

    /**
     * The rows grouped by host, each name once with its most sightings
     *
     * @param list<FlaggedRow> $rows
     * @return list<HostGroup>
     */
    private function groups(array $rows): array
    {
        /** @var array<string, HostTally> $groups */
        $groups = [];
        foreach ($rows as $row) {
            $flag = $this->states->worst($row['states']);
            if (!$flag->isFlag()) {
                continue;
            }
            $key = 'host:' . $row['initiator'];
            $group = $groups[$key] ?? [
                'host' => $row['initiator'],
                'flag' => $flag,
                'sightings' => 0,
                'names' => [],
            ];
            $nameKey = 'name:' . $row['name'];
            $group['flag'] = $group['flag']->worse($flag);
            $group['sightings'] = max($group['sightings'], $row['sightings']);
            $group['names'][$nameKey] = [
                'name' => $row['name'],
                'sightings' => max($group['names'][$nameKey]['sightings'] ?? 0, $row['sightings']),
            ];
            $groups[$key] = $group;
        }

        $list = [];
        foreach ($groups as $group) {
            $group['names'] = array_values($group['names']);
            $list[] = $group;
        }

        return $list;
    }
}
