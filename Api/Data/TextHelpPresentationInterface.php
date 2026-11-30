<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * The words one admin screen shows for text help, worded and translated by the implementation
 *
 * The core has no words of its own for text help: every label, line and note comes from here and is shown as plain
 * text. Built through Hryvinskyi\CookieConsent\Api\TextHelpPresentationFactoryInterface; the set-up link is an admin
 * route, never an absolute address.
 *
 * @api
 */
interface TextHelpPresentationInterface
{
    /**
     * The label of the button that asks for a suggestion
     *
     * @return string
     */
    public function getSuggestLabel(): string;

    /**
     * The label of the button that asks for another suggestion once one is shown
     *
     * @return string
     */
    public function getSuggestAgainLabel(): string;

    /**
     * The label of the button that asks for a translation
     *
     * @return string
     */
    public function getTranslateLabel(): string;

    /**
     * The label shown while a request runs
     *
     * @return string
     */
    public function getBusyLabel(): string;

    /**
     * The label shown while several texts run in a row: %1 is how many are done, %2 how many there are
     *
     * @return string
     */
    public function getProgressLabel(): string;

    /**
     * The line that says where a suggested text comes from
     *
     * @return string
     */
    public function getAttribution(): string;

    /**
     * The note beside the attribution line
     *
     * @return string
     */
    public function getAttributionNote(): string;

    /**
     * The label of the link that discards a suggestion
     *
     * @return string empty when the screen shows none
     */
    public function getDiscardLabel(): string;

    /**
     * The line shown instead of the buttons while nothing is set up to answer
     *
     * @return string
     */
    public function getNotSetUpText(): string;

    /**
     * The label of the link to where text help is set up
     *
     * @return string
     */
    public function getSetUpLabel(): string;

    /**
     * The admin route of that link: a route path such as "front_name/controller/action"
     *
     * @return string empty when the admin may not open it
     */
    public function getSetUpRoute(): string;

    /**
     * The parameters of that route, by name
     *
     * @return array<string,string> empty when the route is
     */
    public function getSetUpRouteParams(): array;
}
