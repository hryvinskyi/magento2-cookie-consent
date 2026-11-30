<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * Whether the module manages consent: on a store, for this request, or for work done outside a visitor's request
 *
 * The module is on for a store when its setting says so. Test mode is a global setting: with it on, a browser that
 * opened the storefront with `?consent_test=1`, and so carries the test marker cookie, is in a test request until it
 * opens a page with `?consent_test=0`. A test request sees the module as on whatever the store's setting says, uses
 * a consent cookie of its own, and its decisions are kept apart from the real ones. With test mode off, neither the
 * parameter nor the marker counts.
 *
 * Two of the answers depend on the request being served: ask them while serving a visitor's request, and ask
 * `isServed()` from work that has no visitor — a job, a cache rebuild, the script every page of a store shares.
 *
 * @api
 */
interface ConsentActivityInterface
{
    /**
     * Whether the module manages consent on the store for this request
     *
     * True when the module is on for the store, or when this is a test request.
     *
     * @param int $storeId
     * @return bool
     */
    public function isActive(int $storeId): bool;

    /**
     * Whether this request is a test request
     *
     * True when test mode is on and the request carries `consent_test=1`, or carries the test marker cookie and not
     * `consent_test=0`.
     *
     * @return bool
     */
    public function isTestRequest(): bool;

    /**
     * Whether anything of the module may be served on the store, to anyone
     *
     * True when the module is on for the store, or when test mode is on: what a tester will see — the policy
     * snapshot, the runtime script — must exist even where the banner is off for everyone else.
     *
     * @param int $storeId
     * @return bool
     */
    public function isServed(int $storeId): bool;
}
