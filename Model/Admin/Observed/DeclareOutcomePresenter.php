<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Observed;

use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;

/**
 * How the declaration of one observation ended, with every part the page's message about it is worded from
 *
 * `{"result", "declared", "id", "name", "detail", "trackerId", "trackerPattern", "category", "holdBack", "rule"}`.
 * `result` is the inbox's code (`declared`, `already_declared`, `gone`, `not_waiting`, `pattern_mismatch`,
 * `tracker_refused`, `rule_refused`, `failed`); `detail` the reason of the rules that refused, else empty; `holdBack`
 * what happened about the host (`none`, `created`, `existing`); `rule` the rule that holds the host back, created or
 * already there — `{"id", "host", "label", "category", "active"}` — or null when there is none. The island words
 * every part; nothing here is a sentence.
 *
 * @phpstan-type Rule array{id: int, host: string, label: string, category: string, active: bool}
 * @phpstan-type Outcome array{result: string, declared: bool, id: int, name: string, detail: string,
 *     trackerId: int|null, trackerPattern: string, category: string, holdBack: string, rule: Rule|null}
 */
class DeclareOutcomePresenter
{
    /**
     * The outcome as the page reads it
     *
     * @param DeclareOutcomeInterface $outcome
     * @return Outcome
     */
    public function outcome(DeclareOutcomeInterface $outcome): array
    {
        $ruleId = $outcome->getRuleId();

        return [
            'result' => $outcome->getResult()->value,
            'declared' => $outcome->isDeclared(),
            'id' => $outcome->getObservationId(),
            'name' => $outcome->getName(),
            'detail' => $outcome->getRefusalDetail(),
            'trackerId' => $outcome->getTrackerId(),
            'trackerPattern' => $outcome->getTrackerPattern(),
            'category' => $outcome->getCategoryCode(),
            'holdBack' => $outcome->getHoldBack()->value,
            'rule' => $ruleId === null ? null : [
                'id' => $ruleId,
                'host' => $outcome->getRuleHost(),
                'label' => $outcome->getRuleLabel(),
                'category' => $outcome->getRuleCategoryCode(),
                'active' => $outcome->isRuleActive(),
            ],
        ];
    }
}
