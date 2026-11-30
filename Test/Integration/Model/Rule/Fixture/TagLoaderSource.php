<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Fixture;

use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;
use Hryvinskyi\CookieConsent\Api\TagManagementFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TagManagementSourceInterface;

/**
 * A module a test registers that loads tags itself on every store view, from one neutral host
 */
class TagLoaderSource implements TagManagementSourceInterface
{
    public const LABEL = 'Example tag loader';
    public const NOTE = 'The example tag loader passes the choice on.';

    /**
     * @param TagManagementFactoryInterface $managements
     */
    public function __construct(private readonly TagManagementFactoryInterface $managements)
    {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): ?TagManagementInterface
    {
        return $this->managements->create([DescribedRuleSource::HOST], self::LABEL, self::NOTE);
    }
}
