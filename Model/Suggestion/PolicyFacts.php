<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherInterface;
use Hryvinskyi\CookieConsent\Model\Config\SuggestionSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackersInterface;

/**
 * What the suggestion policy decides from besides the observation and its suggestions, for one run on one UTC day
 *
 * The run creates one for itself and tells it each declaration it makes; a person's question about one observation
 * gets one of its own, with nothing declared yet. Every fact is read on first need and kept for the facts' life,
 * so a decision that stops early reads nothing it did not need: with automatic declaration off, neither the known
 * providers nor the day's count of automatic declarations are ever read.
 *
 * The declared trackers are kept until a declaration is recorded, then read again on next need. A tracker another
 * process declares meanwhile is not seen until then; the tracker rules still refuse its pattern when it is saved.
 */
class PolicyFacts
{
    /**
     * @var bool|null
     */
    private ?bool $autoDeclare = null;

    /**
     * @var float|null
     */
    private ?float $threshold = null;

    /**
     * @var int|null
     */
    private ?int $minDays = null;

    /**
     * @var int|null
     */
    private ?int $runCap = null;

    /**
     * @var int|null
     */
    private ?int $dayCap = null;

    /**
     * Each category code to whether it is active and whether it is the essential one
     *
     * @var array<string, array{active: bool, essential: bool}>|null
     */
    private ?array $categoryFlags = null;

    /**
     * The known provider names, trimmed and lower-cased, as keys
     *
     * @var array<string, true>|null
     */
    private ?array $providers = null;

    /**
     * @var TrackerMatcherInterface|null
     */
    private ?TrackerMatcherInterface $declared = null;

    /**
     * @var int
     */
    private int $declaredThisRun = 0;

    /**
     * @var int|null
     */
    private ?int $declaredToday = null;

    /**
     * @param string $day the UTC day the facts are for, YYYY-MM-DD
     * @param SuggestionSettingsInterface $settings
     * @param CategoryRepositoryInterface $categories
     * @param KnownProvidersInterface $knownProviders
     * @param AutoDeclarationLogInterface $log
     * @param DeclaredTrackersInterface $declaredTrackers
     * @param TrackerMatcherFactoryInterface $matchers
     */
    public function __construct(
        private readonly string $day,
        private readonly SuggestionSettingsInterface $settings,
        private readonly CategoryRepositoryInterface $categories,
        private readonly KnownProvidersInterface $knownProviders,
        private readonly AutoDeclarationLogInterface $log,
        private readonly DeclaredTrackersInterface $declaredTrackers,
        private readonly TrackerMatcherFactoryInterface $matchers
    ) {
    }

    /**
     * The UTC day the facts are for, YYYY-MM-DD
     *
     * @return string
     */
    public function getDay(): string
    {
        return $this->day;
    }

    /**
     * Whether automatic declaration is switched on
     *
     * @return bool
     */
    public function isAutoDeclare(): bool
    {
        return $this->autoDeclare ??= $this->settings->isAutoDeclare();
    }

    /**
     * The confidence a suggestion needs, from 0.5 to 1
     *
     * @return float
     */
    public function getThreshold(): float
    {
        return $this->threshold ??= $this->settings->getThreshold();
    }

    /**
     * On how many distinct days a name must have been seen, at least 1
     *
     * @return int
     */
    public function getMinDays(): int
    {
        return $this->minDays ??= $this->settings->getMinDays();
    }

    /**
     * How many trackers one run may declare
     *
     * @return int
     */
    public function getRunCap(): int
    {
        return $this->runCap ??= $this->settings->getRunCap();
    }

    /**
     * How many trackers one UTC day may see declared
     *
     * @return int
     */
    public function getDayCap(): int
    {
        return $this->dayCap ??= $this->settings->getDayCap();
    }

    /**
     * Whether an active category has this code
     *
     * @param string $code
     * @return bool
     */
    public function isActiveCategory(string $code): bool
    {
        return $this->categoryFlags()[$code]['active'] ?? false;
    }

    /**
     * Whether the category with this code is the essential one, as the categories say
     *
     * @param string $code
     * @return bool
     */
    public function isEssentialCategory(string $code): bool
    {
        return $this->categoryFlags()[$code]['essential'] ?? false;
    }

    /**
     * Whether a catalogue or a reviewed tracker carries this provider name, compared trimmed and case-insensitively
     *
     * @param string $provider
     * @return bool
     */
    public function isKnownProvider(string $provider): bool
    {
        $key = $this->providerKey($provider);
        if ($key === '') {
            return false;
        }
        if ($this->providers === null) {
            $this->providers = [];
            foreach ($this->knownProviders->all() as $known) {
                $this->providers[$this->providerKey($known)] = true;
            }
            unset($this->providers['']);
        }

        return isset($this->providers[$key]);
    }

    /**
     * Whether a declared tracker already matches the observed name for its storage kind
     *
     * @param ObservationInterface $observation
     * @return bool
     * @phpstan-impure
     */
    public function isTracked(ObservationInterface $observation): bool
    {
        $this->declared ??= $this->matchers->create($this->declaredTrackers->all());

        return $this->declared->match($observation->getName(), $observation->getStorageKind()) !== null;
    }

    /**
     * How many trackers these facts have been told were declared
     *
     * @return int
     * @phpstan-impure
     */
    public function getDeclaredThisRun(): int
    {
        return $this->declaredThisRun;
    }

    /**
     * How many trackers the day saw declared without a person, the ones undone since included
     *
     * @return int
     * @phpstan-impure
     */
    public function getDeclaredToday(): int
    {
        return $this->declaredToday ??= $this->log->countOn($this->day);
    }

    /**
     * Whether either cap leaves nothing more to declare
     *
     * @return bool
     * @phpstan-impure
     */
    public function isCapReached(): bool
    {
        return $this->getDeclaredThisRun() >= $this->getRunCap() || $this->getDeclaredToday() >= $this->getDayCap();
    }

    /**
     * Note a declaration made with these facts
     *
     * It counts for the run and for the day, and the declared trackers are read again on next need.
     *
     * @return void
     */
    public function recordDeclaration(): void
    {
        ++$this->declaredThisRun;
        if ($this->declaredToday !== null) {
            ++$this->declaredToday;
        }
        $this->declared = null;
    }

    /**
     * Each category code to its two flags, read once
     *
     * @return array<string, array{active: bool, essential: bool}>
     */
    private function categoryFlags(): array
    {
        if ($this->categoryFlags === null) {
            $this->categoryFlags = [];
            foreach ($this->categories->getList() as $category) {
                $this->categoryFlags[$category->getCode()] = [
                    'active' => $category->isActive(),
                    'essential' => $category->isEssential(),
                ];
            }
        }

        return $this->categoryFlags;
    }

    /**
     * A provider name as it is compared: trimmed and lower-cased
     *
     * @param string $provider
     * @return string
     */
    private function providerKey(string $provider): string
    {
        return mb_strtolower(trim($provider));
    }
}
