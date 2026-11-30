<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailabilityInterface;

/**
 * Creates whether an action of text help can be asked now, one method per status
 *
 * @api
 */
interface TextHelpAvailabilityFactoryInterface
{
    /**
     * The action can be asked
     *
     * @return TextHelpAvailabilityInterface with TextHelpAvailability::Available
     */
    public function available(): TextHelpAvailabilityInterface;

    /**
     * Nothing is set up to answer the action
     *
     * @return TextHelpAvailabilityInterface with TextHelpAvailability::NotConfigured
     */
    public function notConfigured(): TextHelpAvailabilityInterface;

    /**
     * The action is set up but cannot answer for now
     *
     * @param string $reason the worded reason, shown as plain text; may be empty
     * @return TextHelpAvailabilityInterface with TextHelpAvailability::Paused
     */
    public function paused(string $reason = ''): TextHelpAvailabilityInterface;

    /**
     * The action is set up but cannot answer for now, and an admin page is where the pause is lifted
     *
     * @param string $reason the worded reason, shown as plain text; may be empty
     * @param string $linkLabel the link's label, already translated; not empty
     * @param string $linkRoute the admin route path the link opens, of one to three segments, such as
     *     `route_id/controller/action`
     * @param array<string,string> $linkRouteParams the route's parameters, each named by a word
     * @return TextHelpAvailabilityInterface with TextHelpAvailability::Paused
     * @throws \InvalidArgumentException an empty label, a route that is not an admin route path, or a parameter
     *     named by more than a word
     */
    public function pausedWithLink(
        string $reason,
        string $linkLabel,
        string $linkRoute,
        array $linkRouteParams = []
    ): TextHelpAvailabilityInterface;
}
