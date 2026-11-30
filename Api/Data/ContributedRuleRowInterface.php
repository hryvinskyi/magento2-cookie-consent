<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One read-only row of the blocking rules a module contributes: what a source does on the store views listed
 *
 * A source that describes itself gives the texts in its own words; one that does not is shown by its code, the
 * addresses of its rules and the category of its first rule, held back while it has rules and off otherwise, with
 * no reason. When another module manages the tags one of the row's addresses covers, the row carries that module's
 * label and note.
 *
 * @api
 */
interface ContributedRuleRowInterface
{
    /**
     * The code of the source the row describes
     *
     * @return string
     */
    public function getSourceCode(): string;

    /**
     * What the source is called
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * What the source does on the store views of the row
     *
     * @return RuleSourceStatus
     */
    public function getStatus(): RuleSourceStatus;

    /**
     * The code of the category its rules wait for; empty unless it holds something back
     *
     * @return string
     */
    public function getCategoryCode(): string;

    /**
     * Why it does what it does; may be empty
     *
     * @return string
     */
    public function getReason(): string;

    /**
     * The address fragments its rules cover, for display
     *
     * @return list<string>
     */
    public function getAddresses(): array;

    /**
     * A sentence for the "How it works" panel; may be empty
     *
     * @return string
     */
    public function getHowItWorks(): string;

    /**
     * The storefront store views the row applies to, in ascending order
     *
     * @return list<int>
     */
    public function getStoreIds(): array;

    /**
     * Whether the row applies to every storefront store view, the same in each
     *
     * @return bool
     */
    public function appliesToEveryStoreView(): bool;

    /**
     * The label of the module that loads the row's tags itself; empty when no module manages them
     *
     * @return string
     */
    public function getManagedBy(): string;

    /**
     * That module's sentence for the "How it works" panel; empty when no module manages the tags, or it has none
     *
     * @return string
     */
    public function getManagedNote(): string;
}
