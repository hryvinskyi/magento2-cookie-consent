<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerRules;

/**
 * A catalogue entry that cannot be built in a state the tracker rules would refuse
 *
 * Refused, in this order: a pattern outside the tracker-pattern grammar; a category code outside the category-code
 * grammar; a provider that is not a plain name; a provider address that is neither empty nor an absolute https
 * address; a purpose or a retention phrase that is not a plain phrase; a required entry outside the essential
 * category. A plain name or phrase is UTF-8, not empty, without surrounding whitespace or control characters, and
 * fits the length the tracker rules allow for the matching field. The values are kept exactly as given.
 */
class KnownTracker implements KnownTrackerInterface
{
    private const HTTPS_PREFIX = 'https://';

    /**
     * @param TrackerPatternFactoryInterface $patterns
     * @param CategoryCodeGrammarInterface $grammar
     * @param string $pattern
     * @param StorageKind $storageKind
     * @param string $categoryCode
     * @param string $provider
     * @param string $providerUrl
     * @param string $purposePhrase
     * @param string $retentionPhrase
     * @param bool $required
     * @throws \InvalidArgumentException
     */
    public function __construct(
        TrackerPatternFactoryInterface $patterns,
        CategoryCodeGrammarInterface $grammar,
        private readonly string $pattern,
        private readonly StorageKind $storageKind,
        private readonly string $categoryCode,
        private readonly string $provider,
        private readonly string $providerUrl,
        private readonly string $purposePhrase,
        private readonly string $retentionPhrase,
        private readonly bool $required
    ) {
        try {
            $patterns->create($pattern);
        } catch (InvalidPatternException $e) {
            $this->refuse('its pattern is outside the tracker-pattern grammar (' . $e->getReason()->value . ')', $e);
        }
        if (!$grammar->isValid($categoryCode)) {
            $this->refuse('its category code is outside the category-code grammar');
        }
        if (!$this->isPlain($provider, TrackerRules::MAX_PROVIDER_LENGTH)) {
            $this->refuse('its provider is not a plain name');
        }
        if ($providerUrl !== '' && !$this->isHttpsAddress($providerUrl)) {
            $this->refuse('its provider address is not an absolute https address');
        }
        if (!$this->isPlain($purposePhrase, TrackerRules::MAX_PURPOSE_LENGTH)) {
            $this->refuse('its purpose phrase is not a plain phrase');
        }
        if (!$this->isPlain($retentionPhrase, TrackerRules::MAX_RETENTION_LENGTH)) {
            $this->refuse('its retention phrase is not a plain phrase');
        }
        if ($required && $categoryCode !== self::ESSENTIAL_CATEGORY_CODE) {
            $this->refuse('it is required but suggests a category other than the essential one');
        }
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
    public function getPurposePhrase(): string
    {
        return $this->purposePhrase;
    }

    /**
     * @inheritDoc
     */
    public function getRetentionPhrase(): string
    {
        return $this->retentionPhrase;
    }

    /**
     * @inheritDoc
     */
    public function isRequired(): bool
    {
        return $this->required;
    }

    /**
     * Whether the value is UTF-8, not empty, without surrounding whitespace and control characters, and fits
     *
     * A control character is any of Unicode's category Cc: C0, DEL and C1.
     *
     * @param string $value
     * @param int $maxLength in characters
     * @return bool
     */
    private function isPlain(string $value, int $maxLength): bool
    {
        return $value !== ''
            && trim($value) === $value
            && mb_check_encoding($value, 'UTF-8')
            && mb_strlen($value, 'UTF-8') <= $maxLength
            && preg_match('/\p{Cc}/u', $value) === 0;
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

    /**
     * Refuse the entry for this reason
     *
     * @param string $why
     * @param \Throwable|null $previous
     * @return never
     * @throws \InvalidArgumentException
     */
    private function refuse(string $why, ?\Throwable $previous = null): never
    {
        throw new \InvalidArgumentException(
            'The known tracker "' . $this->pattern . '" is refused: ' . $why . '.',
            0,
            $previous
        );
    }
}
