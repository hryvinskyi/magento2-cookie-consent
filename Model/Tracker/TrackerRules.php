<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerTextInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;

/**
 * What a save or a delete of a tracker may do
 *
 * A tracker's pattern is in the tracker-pattern grammar and unique per storage kind; its category exists, active
 * or not (the trackers of an inactive category are refused like undeclared ones, which is the merchant's to see).
 * The storage kind, the origin and the required flag never change. A required tracker — one the platform cannot
 * work without — keeps its pattern, stays in the essential category and is never deleted: moving the session
 * cookie out of it would log every visitor out. The origin says how the tracker came to exist, and only an
 * advisor's proposal carries a confidence. Provider and texts are plain text that fits its column and holds no
 * control character; the provider's address is printed as a link on a public page, so it is an absolute https
 * address or nothing. No text is required.
 *
 * Checks run in a fixed order and the first failure is the reason (see the reason enum). What only storage knows
 * — the stored row, whether the pattern is taken, which categories and stores exist — is handed in by the caller.
 *
 * One change sets the pattern lock aside: the module's own consent cookie is declared under the cookie name setting,
 * and when the setting changes its declared tracker moves to the new name. That move is checked by every other rule
 * and is offered to nothing a merchant edits.
 */
class TrackerRules
{
    public const MAX_PROVIDER_LENGTH = 100;
    public const MAX_PROVIDER_URL_LENGTH = 1024;
    public const MAX_PURPOSE_LENGTH = 1000;
    public const MAX_RETENTION_LENGTH = 100;

    private const DEFAULT_STORE_ID = 0;
    private const HTTPS_PREFIX = 'https://';

    /**
     * The origins that are not an advisor, and so carry no confidence
     */
    private const ORIGINS_WITHOUT_CONFIDENCE = [TrackerInterface::ORIGIN_MANUAL, TrackerInterface::ORIGIN_CATALOG];

    /**
     * @param TrackerPatternFactoryInterface $patterns
     * @param CategoryCodeGrammarInterface $grammar
     */
    public function __construct(
        private readonly TrackerPatternFactoryInterface $patterns,
        private readonly CategoryCodeGrammarInterface $grammar
    ) {
    }

    /**
     * Refuse a save the rules do not allow
     *
     * @param TrackerInterface $tracker what is being saved
     * @param TrackerInterface|null $stored the stored row of the same id, read again; null for a new tracker
     * @param bool $patternTaken whether another stored tracker of the same storage kind has the pattern
     * @param list<CategoryInterface> $categories every stored category, active or not
     * @param list<int> $storeIds the stores that exist
     * @return void
     * @throws TrackerRuleException
     */
    public function assertSavable(
        TrackerInterface $tracker,
        ?TrackerInterface $stored,
        bool $patternTaken,
        array $categories,
        array $storeIds
    ): void {
        $this->assertRules($tracker, $stored, $patternTaken, $categories, $storeIds, true);
    }

    /**
     * Refuse a move of a stored required tracker to another pattern that any rule but the pattern lock refuses
     *
     * @param TrackerInterface $tracker the stored tracker, its pattern already changed
     * @param TrackerInterface $stored the stored row of the same id, read again
     * @param bool $patternTaken whether another stored tracker of the same storage kind has the new pattern
     * @param list<CategoryInterface> $categories every stored category, active or not
     * @param list<int> $storeIds the stores that exist
     * @return void
     * @throws TrackerRuleException
     */
    public function assertMovable(
        TrackerInterface $tracker,
        TrackerInterface $stored,
        bool $patternTaken,
        array $categories,
        array $storeIds
    ): void {
        $this->assertRules($tracker, $stored, $patternTaken, $categories, $storeIds, false);
    }

    /**
     * Every rule of a save, with or without the pattern lock of a required tracker
     *
     * @param TrackerInterface $tracker
     * @param TrackerInterface|null $stored
     * @param bool $patternTaken
     * @param list<CategoryInterface> $categories
     * @param list<int> $storeIds
     * @param bool $patternLocked whether a required tracker keeps its stored pattern
     * @return void
     * @throws TrackerRuleException
     */
    private function assertRules(
        TrackerInterface $tracker,
        ?TrackerInterface $stored,
        bool $patternTaken,
        array $categories,
        array $storeIds,
        bool $patternLocked
    ): void {
        $this->assertPattern($tracker->getPattern());
        if ($stored !== null) {
            $this->assertUnchanged($tracker, $stored);
        }
        if ($patternTaken) {
            $this->refuse(TrackerRuleReason::PatternTaken);
        }

        $category = $this->category($tracker->getCategoryCode(), $categories)
            ?? $this->refuse(TrackerRuleReason::CategoryUnknown);
        $patternMoved = $stored !== null && $stored->getPattern() !== $tracker->getPattern();
        if ($tracker->isRequired() && (!$category->isEssential() || ($patternLocked && $patternMoved))) {
            $this->refuse(TrackerRuleReason::RequiredLocked);
        }

        $this->assertOrigin($tracker);
        $this->assertProvider($tracker);

        $texts = $tracker->getTexts();
        ksort($texts);
        foreach ($texts as $text) {
            $this->assertText($text, $storeIds);
        }
    }

    /**
     * Refuse a delete the rules do not allow
     *
     * @param TrackerInterface $tracker the stored tracker
     * @return void
     * @throws TrackerRuleException
     */
    public function assertDeletable(TrackerInterface $tracker): void
    {
        if ($tracker->isRequired()) {
            $this->refuse(TrackerRuleReason::RequiredLocked);
        }
    }

    /**
     * The pattern is in the tracker-pattern grammar, which the pattern value itself enforces
     *
     * @param string $pattern
     * @return void
     * @throws TrackerRuleException carrying the pattern's own reason
     */
    private function assertPattern(string $pattern): void
    {
        try {
            $this->patterns->create($pattern);
        } catch (InvalidPatternException $e) {
            throw new TrackerRuleException(TrackerRuleReason::PatternInvalid, $e->getReason(), $e);
        }
    }

    /**
     * What is fixed at creation is still what the stored row holds
     *
     * The contract offers no change to any of them; this guards against a model whose data was set by hand.
     *
     * @param TrackerInterface $tracker
     * @param TrackerInterface $stored
     * @return void
     * @throws TrackerRuleException
     */
    private function assertUnchanged(TrackerInterface $tracker, TrackerInterface $stored): void
    {
        if ($tracker->getStorageKind() !== $stored->getStorageKind()) {
            $this->refuse(TrackerRuleReason::KindChanged);
        }
        if ($tracker->getOrigin() !== $stored->getOrigin()) {
            $this->refuse(TrackerRuleReason::OriginChanged);
        }
        if ($tracker->isRequired() !== $stored->isRequired()) {
            $this->refuse(TrackerRuleReason::RequiredChanged);
        }
    }

    /**
     * The category with the code, active or not
     *
     * @param string $code
     * @param list<CategoryInterface> $categories
     * @return CategoryInterface|null
     */
    private function category(string $code, array $categories): ?CategoryInterface
    {
        foreach ($categories as $category) {
            if ($category->getCode() === $code) {
                return $category;
            }
        }

        return null;
    }

    /**
     * The origin is a known one or an advisor's code, and only an advisor's proposal carries a confidence
     *
     * @param TrackerInterface $tracker
     * @return void
     * @throws TrackerRuleException
     */
    private function assertOrigin(TrackerInterface $tracker): void
    {
        $origin = $tracker->getOrigin();
        if (!$this->grammar->isValid($origin)) {
            $this->refuse(TrackerRuleReason::OriginInvalid);
        }

        $confidence = $tracker->getConfidence();
        $byAdvisor = !in_array($origin, self::ORIGINS_WITHOUT_CONFIDENCE, true);
        if ($byAdvisor !== ($confidence !== null)
            || ($confidence !== null && !($confidence >= 0.0 && $confidence <= 1.0))
        ) {
            $this->refuse(TrackerRuleReason::ConfidenceInvalid);
        }
    }

    /**
     * The provider's name fits, and its address is empty or an absolute https address
     *
     * @param TrackerInterface $tracker
     * @return void
     * @throws TrackerRuleException
     */
    private function assertProvider(TrackerInterface $tracker): void
    {
        if (!$this->fits(trim($tracker->getProvider()), self::MAX_PROVIDER_LENGTH, '')) {
            $this->refuse(TrackerRuleReason::ProviderInvalid);
        }

        $url = $tracker->getProviderUrl();
        if ($url !== '' && !$this->isHttpsAddress($url)) {
            $this->refuse(TrackerRuleReason::ProviderUrlInvalid);
        }
    }

    /**
     * Whether the value is an absolute https address with a host, of at most 1024 characters
     *
     * PHP's URL filter refuses an http or https address without a host, and any whitespace or control character.
     *
     * @param string $url
     * @return bool
     */
    private function isHttpsAddress(string $url): bool
    {
        return strlen($url) <= self::MAX_PROVIDER_URL_LENGTH
            && strncasecmp($url, self::HTTPS_PREFIX, strlen(self::HTTPS_PREFIX)) === 0
            && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * One text: a store that exists, then a purpose and a retention that fit
     *
     * @param TrackerTextInterface $text
     * @param list<int> $storeIds
     * @return void
     * @throws TrackerRuleException
     */
    private function assertText(TrackerTextInterface $text, array $storeIds): void
    {
        if ($text->getStoreId() !== self::DEFAULT_STORE_ID && !in_array($text->getStoreId(), $storeIds, true)) {
            $this->refuse(TrackerRuleReason::TextStore);
        }
        if (!$this->fits(trim($text->getPurpose()), self::MAX_PURPOSE_LENGTH, "\n")) {
            $this->refuse(TrackerRuleReason::PurposeInvalid);
        }
        if (!$this->fits(trim($text->getRetention()), self::MAX_RETENTION_LENGTH, '')) {
            $this->refuse(TrackerRuleReason::RetentionInvalid);
        }
    }

    /**
     * Whether the value is UTF-8, no longer than the limit, and free of control characters but the allowed ones
     *
     * A control character is any of Unicode's category Cc: C0, DEL and C1.
     *
     * @param string $value
     * @param int $maxLength in characters
     * @param string $allowedControls control characters the value may hold
     * @return bool
     */
    private function fits(string $value, int $maxLength, string $allowedControls): bool
    {
        if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > $maxLength) {
            return false;
        }
        $checked = $allowedControls === '' ? $value : str_replace(str_split($allowedControls), '', $value);

        return preg_match('/\p{Cc}/u', $checked) === 0;
    }

    /**
     * Refuse the change for this reason
     *
     * @param TrackerRuleReason $reason
     * @return never
     * @throws TrackerRuleException
     */
    private function refuse(TrackerRuleReason $reason): never
    {
        throw new TrackerRuleException($reason);
    }
}
