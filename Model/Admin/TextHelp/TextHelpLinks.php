<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\TextHelp;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailabilityInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPresentationInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;

/**
 * The addresses an admin page prints for text help: the links, as `{"label", "url"}` or null — where text help is set
 * up, and where the pause of a paused action is lifted — and the address an action is asked at
 *
 * Each address carries the session's secret key.
 *
 * @phpstan-type Link array{label: string, url: string}
 */
class TextHelpLinks
{
    /**
     * @param KeyedAdminUrlInterface $urlBuilder
     */
    public function __construct(private readonly KeyedAdminUrlInterface $urlBuilder)
    {
    }

    /**
     * The link to where text help is set up, or null when the admin may not open one
     *
     * @param TextHelpPresentationInterface $presentation
     * @return Link|null
     */
    public function setUp(TextHelpPresentationInterface $presentation): ?array
    {
        return $this->link(
            $presentation->getSetUpLabel(),
            $presentation->getSetUpRoute(),
            $presentation->getSetUpRouteParams()
        );
    }

    /**
     * The link a paused action offers, or null when it offers none
     *
     * @param TextHelpAvailabilityInterface $availability
     * @return Link|null
     */
    public function paused(TextHelpAvailabilityInterface $availability): ?array
    {
        return $this->link(
            $availability->getLinkLabel(),
            $availability->getLinkRoute(),
            $availability->getLinkRouteParams()
        );
    }

    /**
     * The address of an admin route without parameters, such as the one an action is asked at
     *
     * @param string $route
     * @return string
     */
    public function address(string $route): string
    {
        return $this->urlBuilder->getUrl($route);
    }

    /**
     * A link to an admin route, or null without a route
     *
     * @param string $label
     * @param string $route
     * @param array<string,string> $params
     * @return Link|null
     */
    private function link(string $label, string $route, array $params): ?array
    {
        if ($route === '') {
            return null;
        }
        return ['label' => $label, 'url' => $this->urlBuilder->getUrl($route, $params)];
    }
}
