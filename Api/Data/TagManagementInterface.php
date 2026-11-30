<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * That a module loads tags on a store view itself, from which script hosts, and what it is called
 *
 * Valid by construction: at least one host, each a lower-case host name and listed once, and a label that is not
 * empty. The texts are already in the wording of the module that contributes them.
 *
 * @api
 */
interface TagManagementInterface
{
    /**
     * The script hosts the module loads tags from, lower-case host names, at least one
     *
     * @return list<string>
     */
    public function getHosts(): array;

    /**
     * The label a managed row shows, such as the module's name
     *
     * @return string
     */
    public function getManagedBy(): string;

    /**
     * A sentence for the "How it works" panel; may be empty
     *
     * @return string
     */
    public function getNote(): string;
}
