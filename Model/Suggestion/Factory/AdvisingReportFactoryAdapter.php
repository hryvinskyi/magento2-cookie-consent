<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion\Factory;

use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisingReportFactoryInterface;

/**
 * Delegates to the generated factory of the advising report contract
 */
class AdvisingReportFactoryAdapter implements AdvisingReportFactoryInterface
{
    /**
     * @param AdvisingReportInterfaceFactory $generated
     */
    public function __construct(private readonly AdvisingReportInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        int $observations,
        int $suggestions,
        string $stoppedBy,
        int $declared = 0
    ): AdvisingReportInterface {
        return $this->generated->create([
            'observations' => $observations,
            'suggestions' => $suggestions,
            'stoppedBy' => $stoppedBy,
            'declared' => $declared,
        ]);
    }
}
