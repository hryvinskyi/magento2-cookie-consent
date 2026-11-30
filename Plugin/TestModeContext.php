<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Plugin;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Http\Context as HttpContext;

/**
 * Tells the page cache whether a storefront request is a test request, before the action builds its page
 *
 * The value is a flag, never anything about the visitor, and its default is false, so an ordinary visitor's vary
 * string is what it would be without this module: only a test request's pages are cached apart. A page the cache
 * answers carries the value it was built with. The platform sets its own customer and store values from the same
 * place, before an action runs.
 */
class TestModeContext
{
    public const CONTEXT_KEY = 'hryvinskyi_cookie_consent_test';

    /**
     * @param ConsentActivityInterface $activity
     * @param HttpContext $httpContext
     */
    public function __construct(
        private readonly ConsentActivityInterface $activity,
        private readonly HttpContext $httpContext
    ) {
    }

    /**
     * Set the flag before the action runs
     *
     * @param ActionInterface $subject the action about to run; the flag needs nothing of it
     * @return void
     */
    public function beforeExecute(ActionInterface $subject): void
    {
        $this->httpContext->setValue(self::CONTEXT_KEY, $this->activity->isTestRequest(), false);
    }
}
