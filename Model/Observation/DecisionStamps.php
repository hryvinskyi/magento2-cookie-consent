<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Psr\Clock\ClockInterface;

/**
 * Stamps a decision with the server's time now and who took it
 *
 * An empty name means no person, so a person's act must name one: an act by a person is never mistaken for a
 * decision nobody took.
 */
class DecisionStamps
{
    /**
     * @param DecisionStampFactoryInterface $stamps
     * @param ClockInterface $clock
     */
    public function __construct(
        private readonly DecisionStampFactoryInterface $stamps,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * A decision the admin user with this name takes now
     *
     * @param string $actor
     * @return DecisionStamp
     * @throws \InvalidArgumentException the name is empty, or cannot be stamped
     */
    public function byPerson(string $actor): DecisionStamp
    {
        if ($actor === '') {
            throw new \InvalidArgumentException('A person\'s decision is stamped with the admin user\'s name.');
        }

        return $this->stamps->create($actor, $this->clock->now()->getTimestamp());
    }

    /**
     * A decision taken now with no person named: by the advising run, or through a contract that takes no name
     *
     * @return DecisionStamp
     */
    public function unnamed(): DecisionStamp
    {
        return $this->stamps->create('', $this->clock->now()->getTimestamp());
    }
}
