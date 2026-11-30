<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture;

use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation;

/**
 * The observation table, failing to mark an observation declared once the tracker is already stored
 *
 * Stands in for any storage failure after the tracker's save, so a test can see the whole classification undone.
 */
class FailingDeclarationResource extends Observation
{
    /**
     * @inheritDoc
     */
    public function markDeclared(int $id, int $trackerId, DecisionStamp $stamp): bool
    {
        throw new \RuntimeException('The observation table refuses the change.');
    }
}
