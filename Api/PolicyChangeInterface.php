<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * Announces that what stores ask their visitors has changed, and acts on it once
 *
 * A change to a category, the revision or a setting must drop the cached policy and every cached storefront page of
 * the stores it affects. Doing that once per changed row would purge the page cache as often as a mass action saves,
 * so a writer only announces, and the announcements are acted on once, after the work is committed.
 *
 * Who calls `flush()`: in an admin request, the module does when the response is about to be sent, by when every
 * transaction of the request has committed. Outside an admin request nobody does it for the caller: a cron job, a
 * console command or any other process that changed something calls `flush()` itself once its work is committed.
 * Calling it inside an open transaction lets another request rebuild the cache from the rows as they were before.
 * An admin request that fails before its response is sent does not flush: what it announced is not acted on, and
 * the caches keep what they held until a run that reconciles them with what is stored rebuilds them.
 *
 * @api
 */
interface PolicyChangeInterface
{
    /**
     * Note that what these stores ask has changed; nothing is cleaned yet
     *
     * @param list<int> $storeIds empty for every store
     * @return void
     */
    public function announce(array $storeIds = []): void;

    /**
     * Do now what the announcements call for, once; nothing when nothing was announced
     *
     * @return void
     */
    public function flush(): void;
}
