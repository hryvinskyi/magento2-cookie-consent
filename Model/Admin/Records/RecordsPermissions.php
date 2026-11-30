<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Records;

use Magento\Framework\AuthorizationInterface;

/**
 * What the signed-in admin may do on the Records page beyond reading it: export what the filters match, and delete
 * the whole history of a consent id
 *
 * Each is its own permission under the page's own. The page hides what the admin may not do; each endpoint checks
 * its permission again, so a hidden button is never the only guard.
 */
class RecordsPermissions
{
    public const READ_RESOURCE = 'Hryvinskyi_CookieConsent::records';
    public const EXPORT_RESOURCE = 'Hryvinskyi_CookieConsent::records_export';
    public const DELETE_RESOURCE = 'Hryvinskyi_CookieConsent::records_delete';

    /**
     * @param AuthorizationInterface $authorization
     */
    public function __construct(private readonly AuthorizationInterface $authorization)
    {
    }

    /**
     * Whether the admin may export records
     *
     * @return bool
     */
    public function mayExport(): bool
    {
        return $this->authorization->isAllowed(self::EXPORT_RESOURCE);
    }

    /**
     * Whether the admin may delete the history of a consent id
     *
     * @return bool
     */
    public function mayDelete(): bool
    {
        return $this->authorization->isAllowed(self::DELETE_RESOURCE);
    }
}
