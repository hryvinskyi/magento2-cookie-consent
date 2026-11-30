<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Cron;

use Hryvinskyi\CookieConsent\Api\ObservationAdvisingInterface;
use Hryvinskyi\CookieConsent\Model\Config\SuggestionSettingsInterface;

/**
 * Asks the advisors about the waiting observations, within the configured bounds of one run
 */
class AdviseWaiting
{
    /**
     * @param ObservationAdvisingInterface $advising
     * @param SuggestionSettingsInterface $settings
     */
    public function __construct(
        private readonly ObservationAdvisingInterface $advising,
        private readonly SuggestionSettingsInterface $settings
    ) {
    }

    /**
     * Cron entry point
     *
     * @return void
     */
    public function execute(): void
    {
        $this->advising->adviseWaiting($this->settings->getRunLimit(), $this->settings->getRunSeconds());
    }
}
