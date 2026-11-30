<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Consent;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionReason;

/**
 * A consent state that the cookie codec can spell, and nothing else
 *
 * The state is decided exactly when it has a method. A decided state refuses an id that is not a lower-case
 * UUID v4, a revision outside 1 to 999 999 999, a decided time that is not ten digits of seconds, and granted
 * codes that are none, more than 32, outside the grammar or repeated — checked in that order. An undecided state
 * refuses to hold anything.
 *
 * Every parameter but the two grammars is optional and the method comes last: the undecided state is created by
 * leaving every key out, never by passing null for the method, which a compiled object manager would read as
 * "not given" and answer with an instance of the type.
 */
class ConsentState implements ConsentStateInterface
{
    private const MAX_REVISION = 999999999;
    private const FIRST_SECOND = 1000000000;
    private const LAST_SECOND = 9999999999;
    private const MAX_CODES = 32;

    /**
     * @param CategoryCodeGrammarInterface $grammar
     * @param ConsentIdGrammar $consentIds
     * @param string|null $id
     * @param int|null $revision
     * @param int|null $decidedAt
     * @param list<string> $grantedCodes
     * @param DecisionMethod|null $method
     * @throws InvalidDecisionException
     */
    public function __construct(
        private readonly CategoryCodeGrammarInterface $grammar,
        private readonly ConsentIdGrammar $consentIds,
        private readonly ?string $id = null,
        private readonly ?int $revision = null,
        private readonly ?int $decidedAt = null,
        private readonly array $grantedCodes = [],
        private readonly ?DecisionMethod $method = null
    ) {
        if ($method === null) {
            $this->refuseContent();
            return;
        }

        $this->refuseId();
        $this->refuseRevision();
        $this->refuseTime();
        $this->refuseCodes();
    }

    /**
     * @inheritDoc
     */
    public function isDecided(): bool
    {
        return $this->method !== null;
    }

    /**
     * @inheritDoc
     */
    public function getId(): ?string
    {
        return $this->id;
    }

    /**
     * @inheritDoc
     */
    public function getRevision(): ?int
    {
        return $this->revision;
    }

    /**
     * @inheritDoc
     */
    public function getDecidedAt(): ?int
    {
        return $this->decidedAt;
    }

    /**
     * @inheritDoc
     */
    public function getMethod(): ?DecisionMethod
    {
        return $this->method;
    }

    /**
     * @inheritDoc
     */
    public function getGrantedCodes(): array
    {
        return $this->grantedCodes;
    }

    /**
     * An undecided state holds nothing
     *
     * @return void
     * @throws InvalidDecisionException
     */
    private function refuseContent(): void
    {
        if ($this->id !== null) {
            throw new InvalidDecisionException(InvalidDecisionReason::InvalidId);
        }
        if ($this->revision !== null) {
            throw new InvalidDecisionException(InvalidDecisionReason::InvalidRevision);
        }
        if ($this->decidedAt !== null) {
            throw new InvalidDecisionException(InvalidDecisionReason::InvalidTime);
        }
        if ($this->grantedCodes !== []) {
            throw new InvalidDecisionException(InvalidDecisionReason::InvalidCode);
        }
    }

    /**
     * A decided state needs a lower-case UUID v4
     *
     * @return void
     * @throws InvalidDecisionException
     */
    private function refuseId(): void
    {
        if ($this->id === null || !$this->consentIds->isValid($this->id)) {
            throw new InvalidDecisionException(InvalidDecisionReason::InvalidId);
        }
    }

    /**
     * A decided state needs a revision the cookie can spell in nine digits
     *
     * @return void
     * @throws InvalidDecisionException
     */
    private function refuseRevision(): void
    {
        if ($this->revision === null || $this->revision < 1 || $this->revision > self::MAX_REVISION) {
            throw new InvalidDecisionException(InvalidDecisionReason::InvalidRevision);
        }
    }

    /**
     * A decided state needs ten digits of unix seconds
     *
     * @return void
     * @throws InvalidDecisionException
     */
    private function refuseTime(): void
    {
        if ($this->decidedAt === null
            || $this->decidedAt < self::FIRST_SECOND
            || $this->decidedAt > self::LAST_SECOND
        ) {
            throw new InvalidDecisionException(InvalidDecisionReason::InvalidTime);
        }
    }

    /**
     * A decided state needs one to 32 distinct codes in the grammar
     *
     * @return void
     * @throws InvalidDecisionException
     */
    private function refuseCodes(): void
    {
        $count = count($this->grantedCodes);
        if ($count === 0 || $count > self::MAX_CODES || count(array_unique($this->grantedCodes)) !== $count) {
            throw new InvalidDecisionException(InvalidDecisionReason::InvalidCode);
        }
        foreach ($this->grantedCodes as $code) {
            if (!$this->grammar->isValid($code)) {
                throw new InvalidDecisionException(InvalidDecisionReason::InvalidCode);
            }
        }
    }
}
