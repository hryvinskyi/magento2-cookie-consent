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
 * The consent wizard's `blocking` item: the blocking rules a merchant stored, and rules suggested for the providers
 * of the trackers the shop declares or can add
 *
 * Saved through its own endpoint, which creates and changes stored rules only; a module's contributed rules are rows
 * of the `rows` data section, edited through that module's settings.
 */
class BlockingItem implements DraftItemProviderInterface
{
    public const ID = 'blocking';
    public const ACL_RESOURCE = 'Hryvinskyi_CookieConsent::setup';
    public const SAVE_ROUTE = 'hryvinskyi_cookieconsent/wizard_blocking/save';

    /**
     * @param BlockingSlice $slice
     */
    public function __construct(private readonly BlockingSlice $slice)
    {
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
     */
    public function state(): array
    {
        return $this->slice->state();
    }
}
