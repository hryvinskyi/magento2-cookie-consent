<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * Starts a storefront check of a store view
 *
 * @phpstan-import-type CheckStatusShape from CheckStatusView
 */
interface StartCheckInterface
{
    /** The fragment parameter the test window's address carries the token in */
    public const FRAGMENT = 'hryvinskyi-consent-check';

    /**
     * Create the run and its token; answer the run and the address of the test window
     *
     * The address is the store's secure base address with the test mode parameter, the store parameter when the store
     * view shares its website's address, and the token in the fragment, so the token never reaches a server log, a
     * page cache or a referrer. The store's running run, if any, stops.
     *
     * @param int $storeId
     * @param int $adminUserId
     * @return array{address: string, run: CheckStatusShape}
     * @throws CheckRefusedException the store view does not exist, or test mode is off
     */
    public function start(int $storeId, int $adminUserId): array;
}
