<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel\Admin;

use Hryvinskyi\AdminUi\Api\Page\IslandInterface;

/**
 * What one consent admin page hands its island, besides its wording: the addresses of its endpoints, its first data
 * and its two lines
 *
 * Addresses are built on the server with the admin URL builder, secret key included; the island never assembles one.
 *
 * @phpstan-import-type JsonLevel5 from IslandInterface
 */
interface PageContentInterface
{
    /**
     * The addresses of the page's endpoints, by the name the island knows each by
     *
     * @return array<string, string>
     */
    public function getUrls(): array;

    /**
     * The page's first data, so the island draws without a round trip
     *
     * Plain JSON data, five array levels below its own keys, as it sits one level inside the island's document.
     *
     * @return array<string, JsonLevel5>
     */
    public function getData(): array;

    /**
     * The line shown while the island loads
     *
     * @return string Translated
     */
    public function getLoadingText(): string;

    /**
     * The line the island shows when it cannot start
     *
     * @return string Translated
     */
    public function getFailedText(): string;
}
