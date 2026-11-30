<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * A save of a blocking rule that the blocking rule rules refuse
 *
 * Carries a machine-readable reason and no text meant for a person: the delivery layer words it. A pattern refused
 * by its grammar keeps the grammar's own reason as the detail, and the grammar's exception as the previous one. A
 * refusal about one of the rule's patterns is a BlockingRulePatternException, which also names the pattern.
 *
 * @api
 */
class BlockingRuleException extends \DomainException
{
    /**
     * @param BlockingRuleReason $reason
     * @param InvalidPatternException|null $patternError the grammar's refusal, for a pattern that is invalid
     */
    public function __construct(
        private readonly BlockingRuleReason $reason,
        private readonly ?InvalidPatternException $patternError = null
    ) {
        parent::__construct(
            'The blocking rule change is refused: ' . $reason->value
                . ($patternError === null ? '' : ' (' . $patternError->getReason()->value . ')'),
            0,
            $patternError
        );
    }

    /**
     * Why the change was refused
     *
     * @return BlockingRuleReason
     */
    public function getReason(): BlockingRuleReason
    {
        return $this->reason;
    }

    /**
     * Why the grammar refused the pattern; null unless the reason is an invalid pattern
     *
     * @return InvalidPatternReason|null
     */
    public function getPatternReason(): ?InvalidPatternReason
    {
        return $this->patternError?->getReason();
    }

    /**
     * The pattern the refusal is about, as the rule gave it; empty when it is about no single pattern
     *
     * @return string
     */
    public function getPattern(): string
    {
        return '';
    }

    /**
     * The id of the stored rule that already has the pattern; null unless that is known
     *
     * @return int|null
     */
    public function getHolderRuleId(): ?int
    {
        return null;
    }
}
