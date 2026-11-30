<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * Every cookie and storage key this module itself writes into a browser, in one list
 *
 * A declared name is one a visitor's browser may hold, so the declaration lists it, with what it is for and how long
 * it stays. The others only a tester's browser holds: the cookies test mode derives from the consent cookie's name,
 * and the keys of the storefront check. None of them is ever an unknown name to observe.
 *
 * @phpstan-type OwnName array{kind: StorageKind, name: string, purpose: string, retention: string}
 */
interface OwnStorageNamesInterface
{
    /**
     * The names a visitor's browser may hold, each with its purpose and retention phrases
     *
     * The consent cookie comes first, under its configured name, then the storage keys of the storefront runtime and
     * its interface.
     *
     * @return list<OwnName>
     */
    public function declared(): array;

    /**
     * Whether the module itself writes the name in that storage, for visitors or in test mode
     *
     * @param StorageKind $kind
     * @param string $name
     * @return bool
     */
    public function covers(StorageKind $kind, string $name): bool;

    /**
     * The storage keys only a tester's browser holds, as the prefix every such key starts with and its storage kind
     *
     * The store never declares them, so a guard that refuses undeclared names lets a write that starts with one of
     * them through.
     *
     * @return list<array{kind: StorageKind, prefix: string}>
     */
    public function testerPrefixes(): array;
}
