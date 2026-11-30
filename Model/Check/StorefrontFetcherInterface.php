<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * Fetches a page of a store's own storefront as a fresh visitor in test mode, for the storefront check
 *
 * Only the store's secure base address and a page path are ever fetched, never an address a request supplied. No
 * cookie is sent and no redirect is followed. A failure is an answer, not an exception: the page reads as not
 * reached, with a reason code.
 *
 * @phpstan-import-type CheckServerCookie from CheckRun
 * @phpstan-type CheckFetch array{
 *     reached: bool,
 *     reason: string,
 *     status: int,
 *     redirect: string,
 *     cookies: list<CheckServerCookie>,
 *     body: string
 * }
 */
interface StorefrontFetcherInterface
{
    /** The path is not a page path of the store's origin */
    public const REFUSED = 'refused';

    /** The page could not be fetched: no connection, a refused certificate, or the time ran out */
    public const UNREACHABLE = 'unreachable';

    /**
     * The page's answer
     *
     * Its status, where it redirects to, the names of the cookies it sets, and its body up to the size limit.
     *
     * @param int $storeId
     * @param string $path a path on the store's origin, starting with `/`
     * @return CheckFetch
     */
    public function fetch(int $storeId, string $path): array;
}
