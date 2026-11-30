<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidSuggestionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidSuggestionReason;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerRules;

/**
 * A suggestion that cannot be built in a state the core could not use
 *
 * Refused, in the order of the reason enum: an advisor or a category code outside the category-code grammar; a
 * pattern outside the tracker-pattern grammar, or one that does not match the observed name; a confidence that is
 * not a finite number from 0 to 1; a provider, a purpose or a retention that is too long, is not UTF-8, or holds
 * `<`, `>` or a control character (a line feed is allowed in the purpose); a link that is neither empty nor an
 * absolute https address. The lengths are the ones the tracker rules allow for the same fields, so a suggestion
 * always fits a tracker. The values are kept exactly as given: a refused text is refused, never cleaned.
 */
class Suggestion implements SuggestionInterface
{
    private const HTTPS_PREFIX = 'https://';

    /**
     * Unicode's control characters (category Cc: C0, DEL and C1) and the two characters that open and close markup
     */
    private const FORBIDDEN = '/[\p{Cc}<>]/u';

    /**
     * The same, with the line feed allowed
     */
    private const FORBIDDEN_BUT_LINE_FEED = '/[^\P{Cc}\n]|[<>]/u';

    /**
     * @var int
     */
    private readonly int $observationId;

    /**
     * @param TrackerPatternFactoryInterface $patterns
     * @param CategoryCodeGrammarInterface $grammar
     * @param ObservationInterface $observation
     * @param string $advisor
     * @param string $categoryCode
     * @param string $pattern
     * @param float $confidence
     * @param bool $estimated
     * @param string $provider
     * @param string $providerUrl
     * @param string $purpose
     * @param string $retention
     * @throws InvalidSuggestionException
     */
    public function __construct(
        TrackerPatternFactoryInterface $patterns,
        CategoryCodeGrammarInterface $grammar,
        ObservationInterface $observation,
        private readonly string $advisor,
        private readonly string $categoryCode,
        private readonly string $pattern,
        private readonly float $confidence,
        private readonly bool $estimated,
        private readonly string $provider = '',
        private readonly string $providerUrl = '',
        private readonly string $purpose = '',
        private readonly string $retention = ''
    ) {
        $this->observationId = $observation->getId();

        if (!$grammar->isValid($advisor)) {
            throw new InvalidSuggestionException(InvalidSuggestionReason::AdvisorInvalid);
        }
        if (!$grammar->isValid($categoryCode)) {
            throw new InvalidSuggestionException(InvalidSuggestionReason::CategoryCodeInvalid);
        }
        try {
            $matches = $patterns->create($pattern)->matches($observation->getName());
        } catch (InvalidPatternException $e) {
            throw new InvalidSuggestionException(InvalidSuggestionReason::PatternInvalid, $e->getReason(), $e);
        }
        if (!$matches) {
            throw new InvalidSuggestionException(InvalidSuggestionReason::PatternMismatch);
        }
        if (!is_finite($confidence) || $confidence < 0.0 || $confidence > 1.0) {
            throw new InvalidSuggestionException(InvalidSuggestionReason::ConfidenceInvalid);
        }
        if (!$this->fits($provider, TrackerRules::MAX_PROVIDER_LENGTH, self::FORBIDDEN)) {
            throw new InvalidSuggestionException(InvalidSuggestionReason::ProviderInvalid);
        }
        if ($providerUrl !== '' && !$this->isHttpsAddress($providerUrl)) {
            throw new InvalidSuggestionException(InvalidSuggestionReason::ProviderUrlInvalid);
        }
        if (!$this->fits($purpose, TrackerRules::MAX_PURPOSE_LENGTH, self::FORBIDDEN_BUT_LINE_FEED)) {
            throw new InvalidSuggestionException(InvalidSuggestionReason::PurposeInvalid);
        }
        if (!$this->fits($retention, TrackerRules::MAX_RETENTION_LENGTH, self::FORBIDDEN)) {
            throw new InvalidSuggestionException(InvalidSuggestionReason::RetentionInvalid);
        }
    }

    /**
     * @inheritDoc
     */
    public function getObservationId(): int
    {
        return $this->observationId;
    }

    /**
     * @inheritDoc
     */
    public function getAdvisor(): string
    {
        return $this->advisor;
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
    public function getPattern(): string
    {
        return $this->pattern;
    }

    /**
     * @inheritDoc
     */
    public function getProvider(): string
    {
        return $this->provider;
    }

    /**
     * @inheritDoc
     */
    public function getProviderUrl(): string
    {
        return $this->providerUrl;
    }

    /**
     * @inheritDoc
     */
    public function getPurpose(): string
    {
        return $this->purpose;
    }

    /**
     * @inheritDoc
     */
    public function getRetention(): string
    {
        return $this->retention;
    }

    /**
     * @inheritDoc
     */
    public function getConfidence(): float
    {
        return $this->confidence;
    }

    /**
     * @inheritDoc
     */
    public function isEstimated(): bool
    {
        return $this->estimated;
    }

    /**
     * Whether the text is UTF-8, no longer than the limit, and holds none of the forbidden characters
     *
     * @param string $value
     * @param int $maxLength in characters
     * @param string $forbidden a regular expression matching any character the text may not hold
     * @return bool
     */
    private function fits(string $value, int $maxLength, string $forbidden): bool
    {
        return mb_check_encoding($value, 'UTF-8')
            && mb_strlen($value, 'UTF-8') <= $maxLength
            && preg_match($forbidden, $value) === 0;
    }

    /**
     * Whether the value is an absolute https address with a host, of the length the tracker rules allow
     *
     * PHP's URL filter refuses an http or https address without a host, and any whitespace or control character.
     *
     * @param string $url
     * @return bool
     */
    private function isHttpsAddress(string $url): bool
    {
        return strlen($url) <= TrackerRules::MAX_PROVIDER_URL_LENGTH
            && strncasecmp($url, self::HTTPS_PREFIX, strlen(self::HTTPS_PREFIX)) === 0
            && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
}
