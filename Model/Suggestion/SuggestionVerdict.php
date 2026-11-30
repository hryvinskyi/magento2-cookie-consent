<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;

/**
 * What the suggestion policy decided for one waiting observation, valid by construction
 *
 * Declare carries the suggestion to declare, wait carries the first reason that applied, close carries neither: a
 * declared tracker already matches the name, so the observation is removed and nothing is declared.
 */
class SuggestionVerdict
{
    public const DECLARE = 'declare';
    public const CLOSE = 'close';
    public const WAIT = 'wait';

    /**
     * @param string $kind DECLARE, CLOSE or WAIT
     * @param WaitReason|null $reason with WAIT only
     * @param SuggestionInterface|null $suggestion with DECLARE only
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly string $kind,
        private readonly ?WaitReason $reason = null,
        private readonly ?SuggestionInterface $suggestion = null
    ) {
        if (($reason !== null) !== ($kind === self::WAIT)
            || ($suggestion !== null) !== ($kind === self::DECLARE)
            || !in_array($kind, [self::DECLARE, self::CLOSE, self::WAIT], true)
        ) {
            throw new \InvalidArgumentException(
                'A verdict declares a suggestion, closes, or waits for a reason; "' . $kind . '" with what it was'
                    . ' given is none of them.'
            );
        }
    }

    /**
     * DECLARE, CLOSE or WAIT
     *
     * @return string
     */
    public function getKind(): string
    {
        return $this->kind;
    }

    /**
     * The reason it waits; null unless it waits
     *
     * @return WaitReason|null
     */
    public function getReason(): ?WaitReason
    {
        return $this->reason;
    }

    /**
     * The suggestion to declare; null unless it declares
     *
     * @return SuggestionInterface|null
     */
    public function getSuggestion(): ?SuggestionInterface
    {
        return $this->suggestion;
    }

    /**
     * The verdict as one reason code: "declare", "close", or the code of the reason it waits for
     *
     * @return string
     */
    public function getCode(): string
    {
        return $this->reason->value ?? $this->kind;
    }
}
