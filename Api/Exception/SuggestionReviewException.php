<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * A person's act on a suggestion that is refused
 *
 * Carries a machine-readable reason and no text meant for a person, and never the observed name: the delivery
 * layer words it.
 *
 * @api
 */
class SuggestionReviewException extends \DomainException
{
    /**
     * @param SuggestionReviewReason $reason
     * @param \Throwable|null $previous
     */
    public function __construct(private readonly SuggestionReviewReason $reason, ?\Throwable $previous = null)
    {
        parent::__construct('The suggestion review is refused: ' . $reason->value, 0, $previous);
    }

    /**
     * Why the act was refused
     *
     * @return SuggestionReviewReason
     */
    public function getReason(): SuggestionReviewReason
    {
        return $this->reason;
    }
}
