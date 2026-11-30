<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Magento\Framework\Serialize\SerializerInterface;

/**
 * Maps runs to the rows of the check run table and back
 *
 * A run's model, signal setting, position, pages, reports, server inspection and error are kept as one JSON
 * document in the observations column; the results as another. What is read back is read again through the report
 * reader and the same caps, so a row edited by hand cannot hand a run a shape it would refuse from the agent. The
 * stage column holds the stage the run waits for, `finish` past the last step, for whoever reads the table.
 *
 * @phpstan-import-type CheckRunRow from CheckRunRowsInterface
 * @phpstan-import-type CheckServerPage from CheckRun
 * @phpstan-import-type CheckResult from CheckRun
 * @phpstan-import-type CheckFacts from CheckRun
 */
class CheckRunStore implements CheckRunStoreInterface
{
    /** Every field a report can carry besides the stage, the page and an error */
    private const REPORT_FIELDS = [
        'cookies', 'local', 'session', 'scripts', 'frames', 'banner', 'notice', 'nav', 'survivors', 'gated', 'consent',
        'receipt',
    ];

    /** The results of a run that has none yet: an empty JSON object */
    private const NO_RESULTS = '{}';

    /**
     * @param CheckRunRowsInterface $rows
     * @param CheckRunFactoryInterface $runFactory
     * @param ReportReader $reader
     * @param CheckPlan $plan
     * @param SerializerInterface $serializer plain JSON
     */
    public function __construct(
        private readonly CheckRunRowsInterface $rows,
        private readonly CheckRunFactoryInterface $runFactory,
        private readonly ReportReader $reader,
        private readonly CheckPlan $plan,
        private readonly SerializerInterface $serializer
    ) {
    }

    /**
     * @inheritDoc
     */
    public function add(CheckRun $run, int $now): CheckRun
    {
        return $this->rows->transactional(function () use ($run, $now): CheckRun {
            $this->rows->stopRunning($run->getStoreId(), $now);
            $run->identify($this->rows->insert($this->toRow($run)));

            return $run;
        });
    }

    /**
     * @inheritDoc
     */
    public function find(int $runId): ?CheckRun
    {
        $row = $this->rows->byId($runId, false);

        return $row === null ? null : $this->toRun($row);
    }

    /**
     * @inheritDoc
     */
    public function update(int $runId, callable $change): ?CheckRun
    {
        return $this->rows->transactional(
            fn (): ?CheckRun => $this->changed($this->rows->byId($runId, true), $change)
        );
    }

    /**
     * @inheritDoc
     */
    public function updateByToken(string $tokenHash, callable $change): ?CheckRun
    {
        return $this->rows->transactional(
            fn (): ?CheckRun => $this->changed($this->rows->byTokenHash($tokenHash, true), $change)
        );
    }

    /**
     * @inheritDoc
     */
    public function latestFinished(int $storeId): ?CheckRun
    {
        $row = $this->rows->latestFinished($storeId);

        return $row === null ? null : $this->toRun($row);
    }

    /**
     * @inheritDoc
     */
    public function prune(int $before): int
    {
        return $this->rows->prune($before);
    }

    /**
     * Apply a change to the run of a locked row and write it back
     *
     * @param CheckRunRow|null $row
     * @param callable(CheckRun):void $change
     * @return CheckRun|null
     */
    private function changed(?array $row, callable $change): ?CheckRun
    {
        if ($row === null) {
            return null;
        }
        $run = $this->toRun($row);
        $change($run);
        $this->rows->write($row['run_id'], $this->toRow($run));

        return $run;
    }

    /**
     * The row of a run, without its id
     *
     * @param CheckRun $run
     * @return array<string, int|string|null>
     */
    private function toRow(CheckRun $run): array
    {
        return [
            'store_id' => $run->getStoreId(),
            'admin_user_id' => $run->getAdminUserId(),
            'token_hash' => $run->getTokenHash(),
            'status' => $run->getStoredOutcome()->value,
            'stage' => $this->plan->stepAt($run, $run->getPosition())['stage'] ?? CheckLoop::FINISH,
            'fingerprint' => $run->getFingerprint(),
            'observations' => $this->json([
                'model' => $run->getModel(),
                'signal' => $run->respectsSignal(),
                'position' => $run->getPosition(),
                'pages' => $run->getPages(),
                'reports' => $run->getReports(),
                'server' => $run->getServerPages(),
                'error' => $run->getError(),
            ]),
            'results' => $run->getResults() === [] ? self::NO_RESULTS : $this->json($run->getResults()),
            'created_at' => $run->getCreatedAt(),
            'reported_at' => $run->getReportedAt(),
            'finished_at' => $run->getFinishedAt(),
        ];
    }

    /**
     * The run of a row
     *
     * @param CheckRunRow $row
     * @return CheckRun
     */
    private function toRun(array $row): CheckRun
    {
        $data = $this->decoded($row['observations']);
        $reports = [];
        foreach ($this->items($data['reports'] ?? null) as $report) {
            $reports[] = $this->reader->read($report, self::REPORT_FIELDS);
        }
        $pages = array_values(array_filter(array_map(
            fn (mixed $page): string => $this->reader->path($page),
            is_array($data['pages'] ?? null) ? array_values($data['pages']) : []
        )));

        return $this->runFactory->restore(
            $row['run_id'],
            $row['store_id'],
            $row['admin_user_id'],
            $row['token_hash'],
            $row['fingerprint'],
            is_string($data['model'] ?? null) ? $data['model'] : '',
            ($data['signal'] ?? false) === true,
            array_slice($pages, 0, CheckRun::PAGE_LIMIT),
            $row['created_at'],
            CheckOutcome::tryFrom($row['status']) ?? CheckOutcome::Stopped,
            is_int($data['position'] ?? null) ? max(0, $data['position']) : 0,
            array_slice($reports, 0, CheckRun::REPORT_LIMIT),
            array_map(fn (array $page): array => $this->serverPage($page), $this->items($data['server'] ?? null)),
            $this->results($this->decoded($row['results'])),
            is_string($data['error'] ?? null) ? $data['error'] : '',
            $row['reported_at'],
            $row['finished_at']
        );
    }

    /**
     * A stored server inspection of one page
     *
     * @param array<mixed> $page
     * @return CheckServerPage
     */
    private function serverPage(array $page): array
    {
        $cookies = [];
        foreach ($this->items($page['cookies'] ?? null) as $cookie) {
            if (is_string($cookie['name'] ?? null) && $cookie['name'] !== '') {
                $cookies[] = ['name' => $cookie['name'], 'http_only' => ($cookie['http_only'] ?? false) === true];
            }
        }

        return [
            'page' => $this->reader->path($page['page'] ?? null),
            'reached' => ($page['reached'] ?? false) === true,
            'reason' => is_string($page['reason'] ?? null) ? $page['reason'] : '',
            'status' => is_int($page['status'] ?? null) ? $page['status'] : 0,
            'redirect' => is_string($page['redirect'] ?? null) ? $page['redirect'] : '',
            'runtime' => ($page['runtime'] ?? false) === true,
            'settings' => ($page['settings'] ?? false) === true,
            'cookies' => $cookies,
            'scripts' => is_int($page['scripts'] ?? null) ? $page['scripts'] : 0,
            'embeds' => is_int($page['embeds'] ?? null) ? $page['embeds'] : 0,
        ];
    }

    /**
     * Stored results by check code
     *
     * @param array<mixed> $stored
     * @return array<string, CheckResult>
     */
    private function results(array $stored): array
    {
        $results = [];
        foreach ($stored as $code => $result) {
            if (!is_string($code) || !is_array($result)) {
                continue;
            }
            $results[$code] = [
                'status' => is_string($result['status'] ?? null) ? $result['status'] : ResultStatus::NotRun->value,
                'reason' => is_string($result['reason'] ?? null) ? $result['reason'] : '',
                'facts' => $this->facts($result['facts'] ?? null),
                'fix' => is_string($result['fix'] ?? null) ? $result['fix'] : '',
            ];
        }

        return $results;
    }

    /**
     * Stored facts: text, numbers, flags and lists of text
     *
     * @param mixed $stored
     * @return CheckFacts
     */
    private function facts(mixed $stored): array
    {
        $facts = [];
        foreach (is_array($stored) ? $stored : [] as $name => $value) {
            if (!is_string($name)) {
                continue;
            }
            if (is_array($value)) {
                $facts[$name] = array_values(array_filter($value, 'is_string'));
                continue;
            }
            if (is_string($value) || is_int($value) || is_bool($value)) {
                $facts[$name] = $value;
            }
        }

        return $facts;
    }

    /**
     * The objects of a stored list
     *
     * @param mixed $value
     * @return list<array<mixed>>
     */
    private function items(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }

    /**
     * A stored JSON object; empty when it is none
     *
     * @param string $json
     * @return array<mixed>
     */
    private function decoded(string $json): array
    {
        if ($json === '') {
            return [];
        }
        try {
            $decoded = $this->serializer->unserialize($json);
        } catch (\InvalidArgumentException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * A value as JSON
     *
     * @param array<mixed> $value
     * @return string
     */
    private function json(array $value): string
    {
        $json = $this->serializer->serialize($value);
        if (!is_string($json)) {
            throw new \InvalidArgumentException('A storefront check run cannot be serialised.');
        }

        return $json;
    }
}
