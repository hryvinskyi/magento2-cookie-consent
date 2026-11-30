<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text\Factory;

use Hryvinskyi\CookieConsent\Api\Data\StoreCoverageInterface;
use Hryvinskyi\CookieConsent\Api\Data\StoreCoverageInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Text\StoreCoverageFactoryInterface;

/**
 * Delegates to the generated factory of the store coverage contract
 */
class StoreCoverageFactoryAdapter implements StoreCoverageFactoryInterface
{
    /**
     * @param StoreCoverageInterfaceFactory $generated
     */
    public function __construct(private readonly StoreCoverageInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(int $storeId, string $locale, array $missingByPart): StoreCoverageInterface
    {
        return $this->generated->create([
            'storeId' => $storeId,
            'locale' => $locale,
            'missingByPart' => $missingByPart,
        ]);
    }
}
