<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * A save of a blocking rule refused because of one of its patterns: invalid, given twice, or taken by another rule
 *
 * Names the pattern as the rule gave it, so a form can mark the field, and for a taken one the rule that has it.
 *
 * @api
 */
class BlockingRulePatternException extends BlockingRuleException
{
    /**
     * @param BlockingRuleReason $reason
     * @param string $pattern the pattern as the rule gave it
     * @param int $holderRuleId the id of the stored rule that has the pattern; 0 when it is not known
     * @param InvalidPatternException|null $patternError the grammar's refusal, for a pattern that is invalid
     */
    public function __construct(
        BlockingRuleReason $reason,
        private readonly string $pattern,
        private readonly int $holderRuleId = 0,
        ?InvalidPatternException $patternError = null
    ) {
        parent::__construct($reason, $patternError);
    }

    /**
     * @inheritDoc
     */
    public function getPattern(): string
    {
        return $this->pattern;
    }

    /**
     * @inheritDoc
     */
    public function getHolderRuleId(): ?int
    {
        return $this->holderRuleId > 0 ? $this->holderRuleId : null;
    }
}
