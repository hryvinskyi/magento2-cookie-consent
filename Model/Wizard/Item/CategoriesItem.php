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
 * The consent wizard's `categories` item: what visitors can allow, the order they see it in, and each category's
 * texts per store view
 *
 * Saved in one batch through its own endpoint; a save that changes the offered set raises the policy revision once.
 */
class CategoriesItem implements DraftItemProviderInterface
{
    public const ID = 'categories';
    public const ACL_RESOURCE = 'Hryvinskyi_CookieConsent::setup';
    public const SAVE_ROUTE = 'hryvinskyi_cookieconsent/wizard_categories/save';

    /**
     * @param CategoriesSlice $slice
     */
    public function __construct(private readonly CategoriesSlice $slice)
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
