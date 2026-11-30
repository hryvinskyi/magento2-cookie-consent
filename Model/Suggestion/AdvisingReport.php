<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;

/**
 * What one advising run did; counts that are not negative and one of the known reasons to stop
 */
class AdvisingReport implements AdvisingReportInterface
{
    /**
     * The reasons a run stops for
     */
    private const REASONS = [
        self::STOPPED_DONE => true,
        self::STOPPED_LIMIT => true,
        self::STOPPED_TIME => true,
        self::STOPPED_BUSY => true,
    ];

    /**
     * @param int $observations
     * @param int $suggestions
     * @param string $stoppedBy
     * @param int $declared
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly int $observations,
        private readonly int $suggestions,
        private readonly string $stoppedBy,
        private readonly int $declared = 0
    ) {
        if ($observations < 0 || $suggestions < 0 || $declared < 0 || !isset(self::REASONS[$stoppedBy])) {
            throw new \InvalidArgumentException(
                'An advising report counts from 0 and stops for a known reason; "' . $stoppedBy . '" is not one.'
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function getObservations(): int
    {
        return $this->observations;
    }

    /**
     * @inheritDoc
     */
    public function getSuggestions(): int
    {
        return $this->suggestions;
    }

    /**
     * @inheritDoc
     */
    public function getDeclared(): int
    {
        return $this->declared;
    }

    /**
     * @inheritDoc
     */
    public function getStoppedBy(): string
    {
        return $this->stoppedBy;
    }
}
