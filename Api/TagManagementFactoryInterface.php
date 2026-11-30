<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;

/**
 * Creates what a module that loads tags itself says about a store view
 *
 * @api
 */
interface TagManagementFactoryInterface
{
    /**
     * A tag management; hosts are lower-cased and kept once, in the order first given
     *
     * @param list<string> $hosts the script hosts the module loads tags from: host names, at least one
     * @param string $managedBy the label a managed row shows, in the contributing module's wording; not empty
     * @param string $note a sentence for the "How it works" panel, in the same wording; may be empty
     * @return TagManagementInterface
     * @throws \InvalidArgumentException no host, a host that is not a host name, or an empty label
     */
    public function create(array $hosts, string $managedBy, string $note = ''): TagManagementInterface;
}
