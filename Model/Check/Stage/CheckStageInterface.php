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
 * One stage of the storefront check's loop: what leads the agent into it, and what its report carries
 *
 * The check plan lays the stages out in its order; a stage that repeats per page is laid out once for every page of
 * the run. Each stage is an item of the plan's pool under its code.
 *
 * @phpstan-type CheckInstruction array{
 *     do: string,
 *     path?: string,
 *     cookies?: list<string>,
 *     local?: list<string>,
 *     session?: list<string>
 * }
 */
interface CheckStageInterface
{
    /**
     * Whether the stage is laid out once for every page of the run
     *
     * @return bool
     */
    public function perPage(): bool;

    /**
     * Whether the stage belongs in the loop of a store with this consent model and privacy signal setting
     *
     * @param ConsentModel $model
     * @param bool $signal
     * @return bool
     */
    public function appliesTo(ConsentModel $model, bool $signal): bool;

    /**
     * The report fields the stage takes besides the stage, the page and an error
     *
     * @return list<string>
     */
    public function fields(): array;

    /**
     * The instruction that leads the agent into the stage
     *
     * @param CheckRun $run
     * @param string $page the page of the step; empty for a stage that is not laid out per page
     * @return CheckInstruction
     */
    public function instruction(CheckRun $run, string $page): array;
}
