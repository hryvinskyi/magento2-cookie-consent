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
 * The agent's first report, from the page the test window opened on; its answer hands out the plan
 *
 * Nothing leads into it but opening the window on the home page, which is the instruction it stands for.
 */
class StartStage implements CheckStageInterface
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
        return true;
    }

    /**
     * @inheritDoc
     */
    public function fields(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function instruction(CheckRun $run, string $page): array
    {
        return ['do' => 'visit', 'path' => $run->getPages()[0]];
    }
}
