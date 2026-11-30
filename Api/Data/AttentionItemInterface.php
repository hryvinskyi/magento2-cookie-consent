<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One thing that needs fixing, with the screen that fixes it
 *
 * The title, detail and action label are worded and translated by the module that contributes the item. The action
 * is an admin route path and its parameters, never an address: the page that shows the item builds the address,
 * with its secret key.
 *
 * @api
 */
interface AttentionItemInterface
{
    /**
     * What the item is about, unique among the items
     *
     * A lower-case letter, then lower-case letters, digits or underscores.
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * How urgent it is
     *
     * @return AttentionSeverity
     */
    public function getSeverity(): AttentionSeverity;

    /**
     * What is wrong, in one sentence; never empty
     *
     * @return string
     */
    public function getTitle(): string;

    /**
     * Why it matters or what it is made of; may be empty
     *
     * @return string
     */
    public function getDetail(): string;

    /**
     * The label of the link to the screen that fixes it; never empty
     *
     * @return string
     */
    public function getActionLabel(): string;

    /**
     * The admin route path of that screen: route id, controller and action, `route/controller/action`
     *
     * @return string
     */
    public function getActionRoute(): string;

    /**
     * The parameters of that screen
     *
     * @return array<string, string>
     */
    public function getActionParams(): array;

    /**
     * The item's place among the items of the same severity, lower first
     *
     * @return int
     */
    public function getSortOrder(): int;
}
