<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check\Stage;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;

/**
 * The agent simulated the privacy signal and reloaded: the decision the page made and whether the notice or the
 * banner shows
 *
 * Only where the store respects the signal.
 */
class GpcStage implements CheckStageInterface
{
    /**
     * @inheritDoc
     */
    public function perPage(): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function appliesTo(ConsentModel $model, bool $signal): bool
    {
        return $signal;
    }

    /**
     * @inheritDoc
     */
    public function fields(): array
    {
        return ['consent', 'banner', 'notice'];
    }

    /**
     * @inheritDoc
     */
    public function instruction(CheckRun $run, string $page): array
    {
        return ['do' => 'simulate_signal'];
    }
}
