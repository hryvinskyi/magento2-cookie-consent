<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\DraftItemProviderInterface;

/**
 * The consent wizard's `live` item: whether visitors see the banner, and whether setup was finished
 *
 * The switch is not one of the wizard's settings, which are saved before every item: it is an item the page saves
 * after everything else, and only once everything sent before it was stored, so the banner is switched on for
 * settings that are stored, never for some of them. The page sends it with the first complete save even when the
 * choice is the stored one, which marks setup finished.
 *
 * Slice: `{"stored": bool, "setupFinished": bool, "scopes": [{"id", "name", "own", "value"}]}`, `scopes` holding
 * every website and store view of the tree in its order.
 *
 * @phpstan-import-type LiveSwitch from LiveSwitchState
 */
class LiveItem implements DraftItemProviderInterface
{
    public const ID = 'live';
    public const ACL_RESOURCE = 'Hryvinskyi_CookieConsent::setup';
    public const SAVE_ROUTE = 'hryvinskyi_cookieconsent/wizard_live/save';

    /**
     * @param LiveSwitchState $switchState
     */
    public function __construct(
        private readonly LiveSwitchState $switchState
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getId(): string
    {
        return self::ID;
    }

    /**
     * @inheritDoc
     */
    public function getAclResource(): string
    {
        return self::ACL_RESOURCE;
    }

    /**
     * @inheritDoc
     */
    public function getEndpoints(): array
    {
        return ['save' => self::SAVE_ROUTE];
    }

    /**
     * @inheritDoc
     *
     * @return LiveSwitch
     */
    public function state(): array
    {
        return $this->switchState->read();
    }
}
