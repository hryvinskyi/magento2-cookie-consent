<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Consent;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyReason;

/**
 * A policy that cannot be built broken
 *
 * Refused, in this order: a revision outside 1 to 999 999 999, a lifetime of zero or less, more than 32
 * categories, a code outside the grammar, a repeated code, no essential category, more than one.
 *
 * The categories granted before a decision keep only the active, non-essential codes the policy holds, in display
 * order: a setting that names a category since deactivated or made essential grants nothing more.
 */
class Policy implements PolicyInterface
{
    private const MAX_REVISION = 999999999;
    private const MAX_CATEGORIES = 32;

    /** How far ahead of the server's clock a decided time may lie, in seconds */
    private const CLOCK_SKEW = 300;

    /**
     * @var list<string>
     */
    private readonly array $codes;

    /**
     * @var string
     */
    private readonly string $essentialCode;

    /**
     * @var list<string>
     */
    private readonly array $grantedBeforeDecision;

    /**
     * @param CategoryCodeGrammarInterface $grammar
     * @param ConsentModel $model
     * @param int $revision
     * @param int $lifetime
     * @param list<PolicyCategoryInterface> $categories
     * @param string $hash
     * @param list<string> $grantedBeforeDecision codes of categories allowed before a choice under opt-in
     * @throws InvalidPolicyException
     */
    public function __construct(
        CategoryCodeGrammarInterface $grammar,
        private readonly ConsentModel $model,
        private readonly int $revision,
        private readonly int $lifetime,
        private readonly array $categories,
        private readonly string $hash = '',
        array $grantedBeforeDecision = []
    ) {
        if ($revision < 1 || $revision > self::MAX_REVISION) {
            throw new InvalidPolicyException(InvalidPolicyReason::InvalidRevision);
        }
        if ($lifetime <= 0) {
            throw new InvalidPolicyException(InvalidPolicyReason::InvalidLifetime);
        }
        if (count($categories) > self::MAX_CATEGORIES) {
            throw new InvalidPolicyException(InvalidPolicyReason::TooManyCategories);
        }

        $codes = [];
        $essential = [];
        foreach ($categories as $category) {
            $code = $category->getCode();
            if (!$grammar->isValid($code)) {
                throw new InvalidPolicyException(InvalidPolicyReason::InvalidCode);
            }
            if (in_array($code, $codes, true)) {
                throw new InvalidPolicyException(InvalidPolicyReason::DuplicateCode);
            }
            $codes[] = $code;
            if ($category->isEssential()) {
                $essential[] = $code;
            }
        }

        if ($essential === []) {
            throw new InvalidPolicyException(InvalidPolicyReason::MissingEssential);
        }
        if (count($essential) > 1) {
            throw new InvalidPolicyException(InvalidPolicyReason::SeveralEssential);
        }

        $this->codes = $codes;
        $this->essentialCode = $essential[0];
        $this->grantedBeforeDecision = array_values(array_filter(
            $codes,
            static fn (string $code): bool => $code !== $essential[0]
                && in_array($code, $grantedBeforeDecision, true)
        ));
    }

    /**
     * @inheritDoc
     */
    public function getModel(): ConsentModel
    {
        return $this->model;
    }

    /**
     * @inheritDoc
     */
    public function getRevision(): int
    {
        return $this->revision;
    }

    /**
     * @inheritDoc
     */
    public function getLifetime(): int
    {
        return $this->lifetime;
    }

    /**
     * @inheritDoc
     */
    public function getCategories(): array
    {
        return $this->categories;
    }

    /**
     * @inheritDoc
     */
    public function getCodes(): array
    {
        return $this->codes;
    }

    /**
     * @inheritDoc
     */
    public function getEssentialCode(): string
    {
        return $this->essentialCode;
    }

    /**
     * @inheritDoc
     */
    public function getGrantedBeforeDecision(): array
    {
        return $this->grantedBeforeDecision;
    }

    /**
     * @inheritDoc
     */
    public function allowedBeforeDecision(bool $privacySignal): array
    {
        if ($privacySignal) {
            return [$this->essentialCode];
        }
        if ($this->model->grantsBeforeDecision()) {
            return $this->codes;
        }

        return array_values(array_filter(
            $this->codes,
            fn (string $code): bool => $code === $this->essentialCode
                || in_array($code, $this->grantedBeforeDecision, true)
        ));
    }

    /**
     * @inheritDoc
     */
    public function getHash(): string
    {
        return $this->hash;
    }

    /**
     * @inheritDoc
     */
    public function hasCode(string $code): bool
    {
        return in_array($code, $this->codes, true);
    }

    /**
     * @inheritDoc
     */
    public function validates(ConsentStateInterface $state, int $now): bool
    {
        $decidedAt = $state->getDecidedAt();

        return $state->isDecided()
            && $decidedAt !== null
            && $state->getRevision() === $this->revision
            && $decidedAt <= $now + self::CLOCK_SKEW
            && $now - $decidedAt < $this->lifetime;
    }
}
