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
 * The agent lists the names it sees on the home page, so the server can tell it what to clear
 */
class InventoryStage implements CheckStageInterface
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
        return ['cookies', 'local', 'session'];
    }

    /**
     * @inheritDoc
     */
    public function instruction(CheckRun $run, string $page): array
    {
        return ['do' => 'visit', 'path' => $run->getPages()[0]];
    }
}
