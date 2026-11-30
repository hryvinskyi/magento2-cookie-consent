<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * A suggestion that cannot exist
 *
 * Carries a machine-readable reason and no text meant for a person, and none of the refused values: what an advisor
 * returned is data, and it is not repeated in a message that may be logged. A pattern outside the grammar also
 * carries the pattern's own reason.
 *
 * @api
 */
class InvalidSuggestionException extends \DomainException
{
    /**
     * @param InvalidSuggestionReason $reason
     * @param InvalidPatternReason|null $patternReason why the pattern is outside the grammar; only with
     *     InvalidSuggestionReason::PatternInvalid
     * @param \Throwable|null $previous
     */
    public function __construct(
        private readonly InvalidSuggestionReason $reason,
        private readonly ?InvalidPatternReason $patternReason = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct(
            'The suggestion is refused: ' . $reason->value
                . ($patternReason === null ? '' : ' (' . $patternReason->value . ')'),
            0,
            $previous
        );
    }

    /**
     * Why the suggestion was refused
     *
     * @return InvalidSuggestionReason
     */
    public function getReason(): InvalidSuggestionReason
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
