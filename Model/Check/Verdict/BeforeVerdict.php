<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check\Verdict;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Check\CheckClassifierInterface;
use Hryvinskyi\CookieConsent\Model\Check\CheckPlan;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use Hryvinskyi\CookieConsent\Model\Check\NameClass;
use Hryvinskyi\CookieConsent\Model\Check\OptionalNames;
use Hryvinskyi\CookieConsent\Model\Check\UncoveredHosts;

/**
 * Before a choice, only necessary names and names of the categories the store grants before a decision are set: on
 * no page the agent visited before a choice, and in no cookie the server's fresh-visitor fetch was sent, is there
 * another name that needs consent
 *
 * The server's fetch is how an `HttpOnly` cookie, which the agent cannot read, is seen at all. When it fails it
 * names the names (`names`, with `undeclared` and `http_only` among them), the pages they were on, and the
 * third-party hosts of scripts and frames that loaded while nothing of the store holds them back (`hosts`), and it
 * carries the blocking fix. Skipped with `model_grants` where the consent model grants every category before a
 * decision; not run before any page was looked at.
 */
class BeforeVerdict implements CheckVerdictInterface
{
    public const MODEL_GRANTS = 'model_grants';

    /**
     * @param CheckResults $results
     * @param OptionalNames $optionalNames
     * @param CheckClassifierInterface $classifier
     * @param UncoveredHosts $uncoveredHosts
     */
    public function __construct(
        private readonly CheckResults $results,
        private readonly OptionalNames $optionalNames,
        private readonly CheckClassifierInterface $classifier,
        private readonly UncoveredHosts $uncoveredHosts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function judge(CheckRun $run): array
    {
        if ((ConsentModel::tryFrom($run->getModel()) ?? ConsentModel::OptIn)->grantsBeforeDecision()) {
            return $this->results->skipped(self::MODEL_GRANTS);
        }
        $reports = $run->reportsOf(CheckPlan::BEFORE);
        $served = array_values(array_filter(
            $run->getServerPages(),
            static fn (array $page): bool => $page['reached']
        ));
        if ($reports === [] && $served === []) {
            return $this->results->notRun();
        }
        $seen = $this->optionalNames->heldBackAcross($run->getStoreId(), $reports);
        $names = array_flip($seen['names']);
        $undeclared = array_flip($seen['undeclared']);
        $pages = array_flip($seen['pages']);
        $checked = array_flip(array_column($reports, 'page'));
        $httpOnly = [];
        foreach ($served as $page) {
            $checked[$page['page']] = true;
            foreach ($page['cookies'] as $cookie) {
                $class = $this->classifier->classify($run->getStoreId(), $cookie['name'], StorageKind::Cookie);
                if (!$class->heldBackBeforeDecision()) {
                    continue;
                }
                $names[$cookie['name']] = true;
                $pages[$page['page']] = true;
                if ($class === NameClass::Undeclared) {
                    $undeclared[$cookie['name']] = true;
                }
                if ($cookie['http_only']) {
                    $httpOnly[$cookie['name']] = true;
                }
            }
        }
        if ($names === []) {
            return $this->results->passed(['pages' => $this->keys($checked)]);
        }

        return $this->results->failed([
            'names' => $this->keys($names),
            'undeclared' => $this->keys($undeclared),
            'http_only' => $this->keys($httpOnly),
            'pages' => $this->keys($pages),
            'hosts' => $this->uncoveredHosts->across($run->getStoreId(), $reports),
        ], CheckResults::FIX_BLOCKING);
    }

    /**
     * The keys of a set, as text
     *
     * @param array<array-key,mixed> $set
     * @return list<string>
     */
    private function keys(array $set): array
    {
        return array_map('strval', array_keys($set));
    }
}
