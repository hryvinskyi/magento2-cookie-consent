<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Data\Factory;

use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;
use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\TagManagementFactoryInterface;

/**
 * Delegates to the generated factory of the tag management contract
 */
class TagManagementFactoryAdapter implements TagManagementFactoryInterface
{
    /**
     * @param TagManagementInterfaceFactory $generated
     */
    public function __construct(private readonly TagManagementInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(array $hosts, string $managedBy, string $note = ''): TagManagementInterface
    {
        return $this->generated->create(['hosts' => $hosts, 'managedBy' => $managedBy, 'note' => $note]);
    }
}
