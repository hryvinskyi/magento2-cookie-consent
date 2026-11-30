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
 * The consent wizard's `trackers` item: the trackers the shop declares and their categories, the known trackers it
 * can add, and the names visitors' browsers met that wait to be classified
 *
 * Saved through its own endpoint, which never raises the policy revision.
 */
class TrackersItem implements DraftItemProviderInterface
{
    public const ID = 'trackers';
    public const ACL_RESOURCE = 'Hryvinskyi_CookieConsent::setup';
    public const SAVE_ROUTE = 'hryvinskyi_cookieconsent/wizard_trackers/save';

    /**
     * @param TrackersSlice $slice
     */
    public function __construct(private readonly TrackersSlice $slice)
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
