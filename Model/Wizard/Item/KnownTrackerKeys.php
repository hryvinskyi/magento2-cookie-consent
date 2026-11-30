<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * The key a known tracker travels under in the setup wizard: its storage kind, a colon, its pattern
 *
 * A catalogue entry has no id of its own; its storage kind and pattern are what a declared tracker is unique by, so
 * the same key names the same entry on every request, and the tracker declared from it.
 */
class KnownTrackerKeys
{
    private const SEPARATOR = ':';

    /**
     * The entry's key, such as `cookie:_track_id`
     *
     * @param KnownTrackerInterface $entry
     * @return string
     */
    public function keyOf(KnownTrackerInterface $entry): string
    {
        return $entry->getStorageKind()->value . self::SEPARATOR . $entry->getPattern();
    }

    /**
     * The storage kind and the pattern a key names; null when it names none
     *
     * @param string $key
     * @return array{kind: StorageKind, pattern: string}|null
     */
    public function parse(string $key): ?array
    {
        $parts = explode(self::SEPARATOR, $key, 2);
        $kind = StorageKind::tryFrom($parts[0]);
        $pattern = $parts[1] ?? '';
        if ($kind === null || $pattern === '') {
            return null;
        }

        return ['kind' => $kind, 'pattern' => $pattern];
    }
}
