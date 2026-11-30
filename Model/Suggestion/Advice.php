<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\AdviceInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdviceOutcome;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;

/**
 * An advisor's answer that carries a suggestion exactly when it suggests something
 *
 * The suggestion is the last parameter and defaults to none: the platform's compiled container reads a null passed
 * at run time for a class-typed parameter as "not given", so the factory leaves the key out instead of passing null.
 */
class Advice implements AdviceInterface
{
    /**
     * @param AdviceOutcome $outcome
     * @param SuggestionInterface|null $suggestion required with AdviceOutcome::Suggested, refused with any other
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly AdviceOutcome $outcome,
        private readonly ?SuggestionInterface $suggestion = null
    ) {
        if (($outcome === AdviceOutcome::Suggested) !== ($suggestion !== null)) {
            throw new \InvalidArgumentException(
                'An advice carries a suggestion exactly when it suggests something; this one is "'
                    . $outcome->value . '".'
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function getOutcome(): AdviceOutcome
    {
        return $this->outcome;
    }

    /**
     * @inheritDoc
     */
    public function getSuggestion(): ?SuggestionInterface
    {
        return $this->suggestion;
    }
}
