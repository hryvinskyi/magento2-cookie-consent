<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Consent;

use Hryvinskyi\CookieConsent\Api\ConsentCookieCodecInterface;
use Hryvinskyi\CookieConsent\Api\ConsentStateFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionException;

/**
 * Cookie value, version 1
 *
 * Decoding splits the value into its six fields and checks only how they are spelled — the version is `1`,
 * both numbers are digits without a leading zero, the method is one of the five; the consent state itself
 * refuses an id, revision, time or code list it cannot hold, so the rules on those have one owner. Whatever
 * fails is undecided.
 */
class ConsentCookieCodec implements ConsentCookieCodecInterface
{
    private const VERSION = '1';
    private const FIELD_SEPARATOR = '.';
    private const CODE_SEPARATOR = '-';
    private const FIELD_COUNT = 6;

    /** Longer than any value a state can have: 32 codes of 32 characters make 1126 */
    private const MAX_LENGTH = 1200;

    /** A positive number without a leading zero, short enough to stay an integer */
    private const NUMBER = '/^[1-9][0-9]{0,9}\z/';

    /**
     * @param ConsentStateFactoryInterface $states
     */
    public function __construct(private readonly ConsentStateFactoryInterface $states)
    {
    }

    /**
     * @inheritDoc
     */
    public function encode(ConsentStateInterface $state): string
    {
        $method = $state->getMethod();
        if ($method === null) {
            return '';
        }

        return implode(self::FIELD_SEPARATOR, [
            self::VERSION,
            (string)$state->getId(),
            (string)$state->getRevision(),
            (string)$state->getDecidedAt(),
            $method->value,
            implode(self::CODE_SEPARATOR, $state->getGrantedCodes()),
        ]);
    }

    /**
     * @inheritDoc
     */
    public function decode(?string $value): ConsentStateInterface
    {
        if ($value === null || $value === '' || strlen($value) > self::MAX_LENGTH) {
            return $this->states->undecided();
        }

        $fields = explode(self::FIELD_SEPARATOR, $value);
        if (count($fields) !== self::FIELD_COUNT || $fields[0] !== self::VERSION) {
            return $this->states->undecided();
        }

        [, $id, $revision, $decidedAt, $method, $codes] = $fields;
        $decisionMethod = DecisionMethod::tryFrom($method);
        if ($decisionMethod === null
            || preg_match(self::NUMBER, $revision) !== 1
            || preg_match(self::NUMBER, $decidedAt) !== 1
        ) {
            return $this->states->undecided();
        }

        try {
            return $this->states->decided(
                $id,
                (int)$revision,
                (int)$decidedAt,
                $decisionMethod,
                explode(self::CODE_SEPARATOR, $codes)
            );
        } catch (InvalidDecisionException) {
            return $this->states->undecided();
        }
    }
}
