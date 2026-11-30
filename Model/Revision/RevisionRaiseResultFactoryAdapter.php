<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Revision;

use Hryvinskyi\CookieConsent\Api\Data\RevisionRaiseResultInterface;
use Hryvinskyi\CookieConsent\Api\Data\RevisionRaiseResultInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\RevisionRaiseResultFactoryInterface;

/**
 * Delegates to the generated factory of the raise answer's contract
 */
class RevisionRaiseResultFactoryAdapter implements RevisionRaiseResultFactoryInterface
{
    /**
     * @param RevisionRaiseResultInterfaceFactory $generated
     */
    public function __construct(private readonly RevisionRaiseResultInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(int $revision, bool $raised): RevisionRaiseResultInterface
    {
        return $this->generated->create(['revision' => $revision, 'raised' => $raised]);
    }
}
