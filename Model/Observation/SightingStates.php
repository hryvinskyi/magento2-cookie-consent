<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;

/**
 * Reads the consent states of sightings — as a browser sends one, or as the counters store them — and the worst
 * of several
 *
 * A value is a state only when it is exactly one state's value; anything else, the empty value included, reads as
 * unknown. The worst state is the one of lowest severity; unknown when nothing known was seen, so a name only ever
 * reported by an older script carries no flag.
 */
class SightingStates
{
    /**
     * The state a value names; unknown for any other value
     *
     * @param string $value
     * @return ObservationState
     */
    public function parse(string $value): ObservationState
    {
        return ObservationState::tryFrom($value) ?? ObservationState::Unknown;
    }

    /**
     * The worst of the states the values name; unknown when none names a known state
     *
     * @param list<string> $values
     * @return ObservationState
     */
    public function worst(array $values): ObservationState
    {
        $worst = ObservationState::Unknown;
        foreach ($values as $value) {
            $worst = $worst->worse($this->parse($value));
        }

        return $worst;
    }
}
