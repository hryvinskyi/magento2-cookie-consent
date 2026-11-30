<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

/**
 * Words the module's source phrases the way a reader sees them
 *
 * An empty list returns an empty map and touches nothing.
 */
interface PhraseTranslatorInterface
{
    /**
     * The wording a visitor of the store's storefront reads, whoever asks
     *
     * The store's locale, its storefront theme and its own translations decide, not the language of the request
     * that asks: what this returns is cached and kept as proof of what a visitor was shown. The request is left as
     * it was found.
     *
     * @param int $storeId
     * @param list<string> $phrases
     * @return array<string, string> each phrase to its wording on the storefront of that store
     * @throws StoreEnvironmentException the store's storefront environment could not be entered
     */
    public function inStore(int $storeId, array $phrases): array;

    /**
     * The wording for the user of the current request, in the request as it is
     *
     * @param list<string> $phrases
     * @return array<string, string> each phrase to its wording for the user of the current request
     */
    public function inCurrentLocale(array $phrases): array;
}
