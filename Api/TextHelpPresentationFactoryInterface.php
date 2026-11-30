<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpPresentationInterface;

/**
 * Creates the words one admin screen shows for text help
 *
 * @api
 */
interface TextHelpPresentationFactoryInterface
{
    /**
     * The words of one screen
     *
     * @param string $suggestLabel
     * @param string $suggestAgainLabel
     * @param string $translateLabel
     * @param string $busyLabel
     * @param string $progressLabel %1 is how many texts are done, %2 how many there are
     * @param string $attribution
     * @param string $attributionNote
     * @param string $discardLabel empty when the screen shows no discard link
     * @param string $notSetUpText
     * @param string $setUpLabel
     * @param string $setUpRoute an admin route path such as "front_name/controller/action"; empty when the admin may
     *     not open it
     * @param array<string,string> $setUpRouteParams the route's parameters by name; empty when the route is
     * @return TextHelpPresentationInterface
     * @throws \InvalidArgumentException the route is not a route path, or a parameter's name is not a word
     */
    public function create(
        string $suggestLabel,
        string $suggestAgainLabel,
        string $translateLabel,
        string $busyLabel,
        string $progressLabel,
        string $attribution,
        string $attributionNote,
        string $discardLabel,
        string $notSetUpText,
        string $setUpLabel,
        string $setUpRoute = '',
        array $setUpRouteParams = []
    ): TextHelpPresentationInterface;
}
