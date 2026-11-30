<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Observed;

use Magento\Framework\AuthorizationInterface;

/**
 * What the signed-in admin may do from the Observed page beyond deciding observations: switch collection on, ask
 * every visitor again, and open the Declaration and the settings
 *
 * The page hides what the admin may not do; each endpoint checks its own permission again, so a hidden button is
 * never the only guard.
 */
class ObservedPermissions
{
    public const READ_RESOURCE = 'Hryvinskyi_CookieConsent::observed';
    public const SETTINGS_RESOURCE = 'Hryvinskyi_CookieConsent::observation_settings';
    public const DECLARATION_RESOURCE = 'Hryvinskyi_CookieConsent::declaration';
    public const CONFIG_RESOURCE = 'Hryvinskyi_CookieConsent::config';

    /**
     * @param AuthorizationInterface $authorization
     */
    public function __construct(private readonly AuthorizationInterface $authorization)
    {
    }

    /**
     * Whether the admin may switch the collection of observed names on
     *
     * @return bool
     */
    public function mayStartCollecting(): bool
    {
        return $this->authorization->isAllowed(self::SETTINGS_RESOURCE);
    }

    /**
     * Whether the admin may ask every visitor again: the revision raise answers to the Declaration's permission
     *
     * @return bool
     */
    public function mayRaise(): bool
    {
        return $this->authorization->isAllowed(self::DECLARATION_RESOURCE);
    }

    /**
     * Whether the admin may open the Declaration page
     *
     * @return bool
     */
    public function mayOpenDeclaration(): bool
    {
        return $this->authorization->isAllowed(self::DECLARATION_RESOURCE);
    }

    /**
     * Whether the admin may open the module's settings
     *
     * @return bool
     */
    public function mayOpenSettings(): bool
    {
        return $this->authorization->isAllowed(self::CONFIG_RESOURCE);
    }
}
