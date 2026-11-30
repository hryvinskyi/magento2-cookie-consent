<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TextHelp;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailabilityInterface;

/**
 * Whether an action of text help can be asked now; only a paused action carries a reason, and a link to where the
 * pause is lifted: a label and an admin route path, both or neither
 */
class Availability implements TextHelpAvailabilityInterface
{
    /** An admin route path: one to three segments of letters, digits and underscores */
    private const ROUTE = '/\A[A-Za-z0-9_]+(?:\/[A-Za-z0-9_]+){0,2}\z/';

    /** A parameter's name */
    private const PARAM_NAME = '/\A[A-Za-z0-9_]+\z/';

    /**
     * @param TextHelpAvailability $status
     * @param string $reason
     * @param string $linkLabel
     * @param string $linkRoute
     * @param array<string,string> $linkRouteParams
     * @throws \InvalidArgumentException a reason or a link with a status other than paused, a link without its
     *     label or its route, a route that is not an admin route path, or a parameter named by more than a word
     */
    public function __construct(
        private readonly TextHelpAvailability $status,
        private readonly string $reason = '',
        private readonly string $linkLabel = '',
        private readonly string $linkRoute = '',
        private readonly array $linkRouteParams = []
    ) {
        $linked = $linkLabel !== '' || $linkRoute !== '' || $linkRouteParams !== [];
        if (($reason !== '' || $linked) && $status !== TextHelpAvailability::Paused) {
            throw new \InvalidArgumentException(
                'Only a paused text-help action carries a reason or a link; this one is "' . $status->value . '".'
            );
        }
        if ($linked && (trim($linkLabel) === '' || preg_match(self::ROUTE, $linkRoute) !== 1)) {
            throw new \InvalidArgumentException(
                'A paused text-help action\'s link needs a label and an admin route path, "' . $linkRoute . '" given.'
            );
        }
        foreach (array_keys($linkRouteParams) as $name) {
            if (preg_match(self::PARAM_NAME, (string) $name) !== 1) {
                throw new \InvalidArgumentException(
                    'A paused text-help action\'s link parameter must be named by a word, "' . $name . '" given.'
                );
            }
        }
    }

    /**
     * @inheritDoc
     */
    public function getStatus(): TextHelpAvailability
    {
        return $this->status;
    }

    /**
     * @inheritDoc
     */
    public function getReason(): string
    {
        return $this->reason;
    }

    /**
     * @inheritDoc
     */
    public function getLinkLabel(): string
    {
        return $this->linkLabel;
    }

    /**
     * @inheritDoc
     */
    public function getLinkRoute(): string
    {
        return $this->linkRoute;
    }

    /**
     * @inheritDoc
     */
    public function getLinkRouteParams(): array
    {
        return $this->linkRouteParams;
    }
}
