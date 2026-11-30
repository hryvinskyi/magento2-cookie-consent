<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cookie;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;

/**
 * The configured consent cookie name, or its test variant when the request is a test request
 */
class ConsentCookieName implements ConsentCookieNameInterface
{
    /**
     * @param ConsentCookieNamesInterface $names
     * @param ConsentActivityInterface $activity
     */
    public function __construct(
        private readonly ConsentCookieNamesInterface $names,
        private readonly ConsentActivityInterface $activity
    ) {
    }

    /**
     * @inheritDoc
     */
    public function name(): string
    {
        return $this->activity->isTestRequest() ? $this->names->testVariant() : $this->names->configured();
    }
}
