<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerPatternInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;

/**
 * A declared tracker whose category code is in the grammar
 */
class DeclaredTracker implements DeclaredTrackerInterface
{
    /**
     * @param CategoryCodeGrammarInterface $grammar
     * @param TrackerPatternInterface $pattern
     * @param StorageKind $storageKind
     * @param string $categoryCode
     * @param bool $required
     * @throws InvalidPatternException
     */
    public function __construct(
        CategoryCodeGrammarInterface $grammar,
        private readonly TrackerPatternInterface $pattern,
        private readonly StorageKind $storageKind,
        private readonly string $categoryCode,
        private readonly bool $required = false
    ) {
        if (!$grammar->isValid($categoryCode)) {
            throw new InvalidPatternException(InvalidPatternReason::CategoryCode);
        }
    }

    /**
     * @inheritDoc
     */
    public function getPattern(): TrackerPatternInterface
    {
        return $this->pattern;
    }

    /**
     * @inheritDoc
     */
    public function getStorageKind(): StorageKind
    {
        return $this->storageKind;
    }

    /**
     * @inheritDoc
     */
    public function getCategoryCode(): string
    {
        return $this->categoryCode;
    }

    /**
     * @inheritDoc
     */
    public function isRequired(): bool
    {
        return $this->required;
    }
}
