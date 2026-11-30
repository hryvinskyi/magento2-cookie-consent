<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * Whether one action of text help can be asked now, and why not when it is paused
 *
 * Built through Hryvinskyi\CookieConsent\Api\TextHelpAvailabilityFactoryInterface: only a paused action carries a
 * reason, and may offer one link to the admin page where the person can lift the pause — a label and an admin route
 * path with its parameters; a page that shows the action builds the address and shows the link beside the reason.
 *
 * @api
 */
interface TextHelpAvailabilityInterface
{
    /**
     * Whether the action can be asked
     *
     * @return TextHelpAvailability
     */
    public function getStatus(): TextHelpAvailability;

    /**
     * The implementation's worded reason, shown as plain text
     *
     * @return string empty unless the status is TextHelpAvailability::Paused, and may be empty then
     */
    public function getReason(): string;

    /**
     * The label of the link a paused action offers, already translated
     *
     * @return string empty when the action offers no link, and always unless it is paused
     */
    public function getLinkLabel(): string;

    /**
     * The admin route path the link opens, of one to three segments, such as `route_id/controller/action`
     *
     * @return string empty exactly when the label is
     */
    public function getLinkRoute(): string;

    /**
     * The parameters of the link's route
     *
     * @return array<string,string>
     */
    public function getLinkRouteParams(): array;
}
