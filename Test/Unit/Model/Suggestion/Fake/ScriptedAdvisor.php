<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\AdviceInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisorInterface;

/**
 * An advisor whose answers the test scripts, call by call, and that records whom it was asked about
 *
 * Each script step is called with the observation and returns the advice, or throws. The last step repeats.
 */
class ScriptedAdvisor implements ObservationAdvisorInterface
{
    /**
     * The ids of the observations it was asked about, in order
     *
     * @var list<int>
     */
    public array $asked = [];

    /**
     * Every advisor's calls, in the order they happened across advisors
     *
     * @var EventJournal|null
     */
    public ?EventJournal $journal = null;

    /**
     * @param string $code
     * @param int $maxAttempts
     * @param list<\Closure(ObservationInterface): AdviceInterface> $script
     */
    public function __construct(
        private readonly string $code,
        private readonly int $maxAttempts,
        private readonly array $script
    ) {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getMaxAttempts(): int
    {
        return $this->maxAttempts;
    }

    public function advise(ObservationInterface $observation): AdviceInterface
    {
        $step = $this->script[count($this->asked)] ?? $this->script[count($this->script) - 1];
        $this->asked[] = $observation->getId();
        $this->journal?->note($this->code . '#' . $observation->getId());

        return $step($observation);
    }
}
