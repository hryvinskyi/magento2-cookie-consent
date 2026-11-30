<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Model\Check\Stage\CheckStageInterface;

/**
 * The loop the server drives a storefront check through, as the ordered steps of a run
 *
 * The order is fixed: the start, an inventory and the clearing it leads to, the "before" visit of every page,
 * "Reject all" and the visit of every page after it, a second inventory and clearing, "Accept all", and the privacy
 * signal. A stage that does not apply to the store's consent model or signal setting is left out, and a stage laid
 * out per page repeats for every page of the run, so the steps grow when the run adds a page. Each stage is an item
 * of the `stages` pool under its code; a code of the order with no item is a configuration fault and fails loudly.
 *
 * @phpstan-import-type CheckInstruction from CheckStageInterface
 * @phpstan-type CheckStep array{stage: string, page: string}
 */
class CheckPlan
{
    public const START = 'start';
    public const INVENTORY = 'inventory';
    public const CLEARED = 'cleared';
    public const BEFORE = 'before';
    public const REJECT = 'reject';
    public const AFTER_REJECT = 'after_reject';
    public const ACCEPT = 'accept';
    public const GPC = 'gpc';

    /** How long the agent lets a page settle after it loads, in milliseconds */
    public const SETTLE = 1500;

    private const ORDER = [
        self::START,
        self::INVENTORY,
        self::CLEARED,
        self::BEFORE,
        self::REJECT,
        self::AFTER_REJECT,
        self::INVENTORY,
        self::CLEARED,
        self::ACCEPT,
        self::GPC,
    ];

    /**
     * @param StorefrontInterface $storefront
     * @param array<string,object> $stages the stages by code
     */
    public function __construct(
        private readonly StorefrontInterface $storefront,
        private readonly array $stages
    ) {
    }

    /**
     * The run's steps, in order
     *
     * @param CheckRun $run
     * @return list<CheckStep>
     */
    public function steps(CheckRun $run): array
    {
        $model = ConsentModel::tryFrom($run->getModel()) ?? ConsentModel::OptIn;
        $steps = [];
        foreach (self::ORDER as $code) {
            $stage = $this->stage($code);
            if (!$stage->appliesTo($model, $run->respectsSignal())) {
                continue;
            }
            foreach ($stage->perPage() ? $run->getPages() : [''] as $page) {
                $steps[] = ['stage' => $code, 'page' => $page];
            }
        }

        return $steps;
    }

    /**
     * The step at an index; null past the last one
     *
     * @param CheckRun $run
     * @param int $index
     * @return CheckStep|null
     */
    public function stepAt(CheckRun $run, int $index): ?array
    {
        return $this->steps($run)[$index] ?? null;
    }

    /**
     * The instruction that leads the agent into a step
     *
     * A page to visit is the stage's path, with the store parameter when the run's store view shares its website's
     * address: the agent keeps the query of the path it is given, so every page of the run is served by the store
     * view under check, as its first page was.
     *
     * @param CheckRun $run
     * @param CheckStep $step
     * @return CheckInstruction
     */
    public function instruction(CheckRun $run, array $step): array
    {
        $instruction = $this->stage($step['stage'])->instruction($run, $step['page']);
        if (isset($instruction['path'])) {
            $instruction['path'] = $this->storefront->reach($run->getStoreId(), $instruction['path']);
        }

        return $instruction;
    }

    /**
     * The report fields a stage takes besides the stage, the page and an error
     *
     * @param string $code
     * @return list<string>
     */
    public function fields(string $code): array
    {
        return $this->stage($code)->fields();
    }

    /**
     * The stage under a code
     *
     * @param string $code
     * @return CheckStageInterface
     * @throws \LogicException no stage is configured under the code
     */
    private function stage(string $code): CheckStageInterface
    {
        $stage = $this->stages[$code] ?? null;
        if (!$stage instanceof CheckStageInterface) {
            throw new \LogicException('No storefront check stage is configured under the code "' . $code . '".');
        }

        return $stage;
    }
}
