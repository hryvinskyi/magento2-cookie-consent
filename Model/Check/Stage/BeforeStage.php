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
 * On each page, before any choice: the names the page set, the script and frame addresses that loaded, whether the
 * banner and the notice show; on the home page also the first same-origin link of its navigation landmark
 */
class BeforeStage implements CheckStageInterface
{
    /**
     * @inheritDoc
     */
    public function perPage(): bool
    {
        return true;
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
        return ['cookies', 'local', 'session', 'scripts', 'frames', 'banner', 'notice', 'nav'];
    }

    /**
     * @inheritDoc
     */
    public function instruction(CheckRun $run, string $page): array
    {
        return ['do' => 'visit', 'path' => $page];
    }
}
