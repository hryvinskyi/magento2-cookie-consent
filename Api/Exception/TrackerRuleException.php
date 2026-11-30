<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * A save or a delete of a tracker that the tracker rules refuse
 *
 * Carries a machine-readable reason and no text meant for a person: the delivery layer words it. A pattern
 * outside the grammar also carries the pattern's own reason.
 *
 * @api
 */
class TrackerRuleException extends \DomainException
{
    /**
     * @param TrackerRuleReason $reason
     * @param InvalidPatternReason|null $patternReason why the pattern is outside the grammar; only with
     *     TrackerRuleReason::PatternInvalid
     * @param \Throwable|null $previous
     */
    public function __construct(
        private readonly TrackerRuleReason $reason,
        private readonly ?InvalidPatternReason $patternReason = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct(
            'The tracker change is refused: ' . $reason->value
                . ($patternReason === null ? '' : ' (' . $patternReason->value . ')'),
            0,
            $previous
        );
    }

    /**
     * Why the change was refused
     *
     * @return TrackerRuleReason
     */
    public function getReason(): TrackerRuleReason
    {
        return $this->reason;
    }

    /**
     * Why the pattern is outside the grammar; null for any other reason
     *
     * @return InvalidPatternReason|null
     */
    public function getPatternReason(): ?InvalidPatternReason
    {
        return $this->patternReason;
    }
}
