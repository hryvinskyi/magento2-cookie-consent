<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture;

use Hryvinskyi\CookieConsent\Api\AdviceFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdviceInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisorInterface;

/**
 * An advisor contributed for a test: three attempts an observation, and it never has a proposal
 *
 * It answers through the core's own advice factory, and notes the ids it was asked about.
 */
class LimitedNothingAdvisor implements ObservationAdvisorInterface
{
    public const CODE = 'test_limited';

    /**
     * @var list<int>
     */
    public array $asked = [];

    /**
     * @param AdviceFactoryInterface $advice
     */
    public function __construct(private readonly AdviceFactoryInterface $advice)
    {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getMaxAttempts(): int
    {
        return 3;
    }

    /**
     * @inheritDoc
     */
    public function advise(ObservationInterface $observation): AdviceInterface
    {
        $this->asked[] = $observation->getId();

        return $this->advice->nothing();
    }

    /**
     * How often it was asked about the observation
     *
     * @param int $observationId
     * @return int
     */
    public function timesAsked(int $observationId): int
    {
        return count(array_keys($this->asked, $observationId, true));
    }
}
