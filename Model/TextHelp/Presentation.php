<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TextHelp;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpPresentationInterface;

/**
 * The words one admin screen shows for text help, with a set-up link that can only point inside the admin
 *
 * The route is a route path of one to three words separated by slashes, so no scheme, host, query or fragment can
 * reach the link; its parameters are named by words and valued by strings, and there are none without a route.
 */
class Presentation implements TextHelpPresentationInterface
{
    /**
     * One to three segments of letters, digits and underscores
     */
    private const ROUTE = '/^[A-Za-z0-9_]+(?:\/[A-Za-z0-9_]+){0,2}$/';

    /**
     * A parameter's name
     */
    private const PARAM_NAME = '/^[A-Za-z0-9_]+$/';

    /**
     * @var array<string,string>
     */
    private readonly array $setUpRouteParams;

    /**
     * @param string $suggestLabel
     * @param string $suggestAgainLabel
     * @param string $translateLabel
     * @param string $busyLabel
     * @param string $progressLabel
     * @param string $attribution
     * @param string $attributionNote
     * @param string $discardLabel
     * @param string $notSetUpText
     * @param string $setUpLabel
     * @param string $setUpRoute
     * @param array<mixed> $setUpRouteParams
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly string $suggestLabel,
        private readonly string $suggestAgainLabel,
        private readonly string $translateLabel,
        private readonly string $busyLabel,
        private readonly string $progressLabel,
        private readonly string $attribution,
        private readonly string $attributionNote,
        private readonly string $discardLabel,
        private readonly string $notSetUpText,
        private readonly string $setUpLabel,
        private readonly string $setUpRoute = '',
        array $setUpRouteParams = []
    ) {
        if ($setUpRoute !== '' && preg_match(self::ROUTE, $setUpRoute) !== 1) {
            throw new \InvalidArgumentException('The set-up link of text help must be an admin route path.');
        }
        if ($setUpRoute === '' && $setUpRouteParams !== []) {
            throw new \InvalidArgumentException('The set-up link of text help has parameters but no route.');
        }
        $params = [];
        foreach ($setUpRouteParams as $name => $value) {
            if (!is_string($name) || preg_match(self::PARAM_NAME, $name) !== 1 || !is_string($value)) {
                throw new \InvalidArgumentException(
                    'Each parameter of the set-up link of text help is a string named by a word.'
                );
            }
            $params[$name] = $value;
        }
        $this->setUpRouteParams = $params;
    }

    /**
     * @inheritDoc
     */
    public function getSuggestLabel(): string
    {
        return $this->suggestLabel;
    }

    /**
     * @inheritDoc
     */
    public function getSuggestAgainLabel(): string
    {
        return $this->suggestAgainLabel;
    }

    /**
     * @inheritDoc
     */
    public function getTranslateLabel(): string
    {
        return $this->translateLabel;
    }

    /**
     * @inheritDoc
     */
    public function getBusyLabel(): string
    {
        return $this->busyLabel;
    }

    /**
     * @inheritDoc
     */
    public function getProgressLabel(): string
    {
        return $this->progressLabel;
    }

    /**
     * @inheritDoc
     */
    public function getAttribution(): string
    {
        return $this->attribution;
    }

    /**
     * @inheritDoc
     */
    public function getAttributionNote(): string
    {
        return $this->attributionNote;
    }

    /**
     * @inheritDoc
     */
    public function getDiscardLabel(): string
    {
        return $this->discardLabel;
    }

    /**
     * @inheritDoc
     */
    public function getNotSetUpText(): string
    {
        return $this->notSetUpText;
    }

    /**
     * @inheritDoc
     */
    public function getSetUpLabel(): string
    {
        return $this->setUpLabel;
    }

    /**
     * @inheritDoc
     */
    public function getSetUpRoute(): string
    {
        return $this->setUpRoute;
    }

    /**
     * @inheritDoc
     */
    public function getSetUpRouteParams(): array
    {
        return $this->setUpRouteParams;
    }
}
