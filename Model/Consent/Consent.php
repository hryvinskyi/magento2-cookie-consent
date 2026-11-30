<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Consent;

use Hryvinskyi\CookieConsent\Api\Data\ConsentInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionReason;

/**
 * A judged consent: the allowed codes, and the decision's id, method and time exactly when it is decided
 *
 * Decided exactly when it has a method; a decided consent refuses to lack an id or a time, an undecided one
 * refuses to carry either. The method comes last and defaults to null so that the undecided consent is created
 * by leaving the key out, never by passing null, which a compiled object manager would read as "not given".
 */
class Consent implements ConsentInterface
{
    /**
     * @param list<string> $allowedCodes
     * @param string|null $id
     * @param int|null $decidedAt
     * @param DecisionMethod|null $method
     * @throws InvalidDecisionException
     */
    public function __construct(
        private readonly array $allowedCodes,
        private readonly ?string $id = null,
        private readonly ?int $decidedAt = null,
        private readonly ?DecisionMethod $method = null
    ) {
        $decided = $method !== null;
        if (($id !== null) !== $decided) {
            throw new InvalidDecisionException(InvalidDecisionReason::InvalidId);
        }
        if (($decidedAt !== null) !== $decided) {
            throw new InvalidDecisionException(InvalidDecisionReason::InvalidTime);
        }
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
    public function allows(string $categoryCode): bool
    {
        return in_array($categoryCode, $this->allowedCodes, true);
    }

    /**
     * @inheritDoc
     */
    public function getAllowedCodes(): array
    {
        return $this->allowedCodes;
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
    public function getMethod(): ?DecisionMethod
    {
        return $this->method;
    }

    /**
     * @inheritDoc
     */
    public function getDecidedAt(): ?int
    {
        return $this->decidedAt;
    }
}
