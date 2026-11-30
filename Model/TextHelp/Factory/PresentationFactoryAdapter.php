<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TextHelp\Factory;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpPresentationInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPresentationInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\TextHelpPresentationFactoryInterface;

/**
 * Delegates to the generated factory of the text-help presentation contract
 */
class PresentationFactoryAdapter implements TextHelpPresentationFactoryInterface
{
    /**
     * @param TextHelpPresentationInterfaceFactory $generated
     */
    public function __construct(private readonly TextHelpPresentationInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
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
    ): TextHelpPresentationInterface {
        return $this->generated->create([
            'suggestLabel' => $suggestLabel,
            'suggestAgainLabel' => $suggestAgainLabel,
            'translateLabel' => $translateLabel,
            'busyLabel' => $busyLabel,
            'progressLabel' => $progressLabel,
            'attribution' => $attribution,
            'attributionNote' => $attributionNote,
            'discardLabel' => $discardLabel,
            'notSetUpText' => $notSetUpText,
            'setUpLabel' => $setUpLabel,
            'setUpRoute' => $setUpRoute,
            'setUpRouteParams' => $setUpRouteParams,
        ]);
    }
}
