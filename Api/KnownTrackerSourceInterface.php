<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;

/**
 * A catalogue of known trackers: the storage items one module knows, so that nobody has to type them
 *
 * An item of the catalogue pool: the `sources` argument of Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackerSources,
 * declared in a global di.xml only (an area di.xml that names the argument replaces the whole list instead of adding
 * to it). The platform's own cookies and storage keys come first; a module that ships a vendor's integration adds
 * that vendor's catalogue after them.
 *
 * A catalogue builds every entry through KnownTrackerFactoryInterface. Its label, and each entry's purpose and
 * retention, are source phrases of the module that ships the catalogue and are translated in that module's i18n.
 * A catalogue whose code is outside the category-code grammar or already taken by an earlier one, that throws, or
 * that returns anything but a list of entries, is left out as a whole and logged with its code; the others still
 * answer. When two catalogues know the same storage kind and pattern, the earlier one's entry is kept.
 *
 * @api
 */
interface KnownTrackerSourceInterface
{
    /**
     * The catalogue's code, in the category-code grammar, unique in the pool
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * The catalogue's name, as an untranslated source phrase
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * The catalogue's entries, in the order it presents them
     *
     * @return list<KnownTrackerInterface>
     */
    public function trackers(): array;
}
