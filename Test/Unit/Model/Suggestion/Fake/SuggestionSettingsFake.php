<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Model\Config\SuggestionSettingsInterface;

/**
 * The advising run's and automatic declaration's settings as the test sets them; counts how often automatic
 * declaration's own settings were read
 */
class SuggestionSettingsFake implements SuggestionSettingsInterface
{
    /**
     * Every automatic-declaration setting read, by name, in order
     *
     * @var list<string>
     */
    public array $reads = [];

    public function __construct(
        public int $runLimit = 50,
        public int $runSeconds = 50,
        public bool $autoDeclare = false,
        public float $threshold = 0.85,
        public int $minDays = 2,
        public int $runCap = 5,
        public int $dayCap = 20
    ) {
    }

    public function getRunLimit(): int
    {
        return $this->runLimit;
    }

    public function getRunSeconds(): int
    {
        return $this->runSeconds;
    }

    public function isAutoDeclare(): bool
    {
        $this->reads[] = 'auto_declare';

        return $this->autoDeclare;
    }

    public function getThreshold(): float
    {
        $this->reads[] = 'threshold';

        return $this->threshold;
    }

    public function getMinDays(): int
    {
        $this->reads[] = 'min_days';

        return $this->minDays;
    }

    public function getRunCap(): int
    {
        $this->reads[] = 'run_cap';

        return $this->runCap;
    }

    public function getDayCap(): int
    {
        $this->reads[] = 'day_cap';

        return $this->dayCap;
    }
}
