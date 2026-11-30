<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * One storefront check: a test visit in a window the admin opened, driven by the server one report at a time
 *
 * The run keeps the token's hash and never the token. It knows the pages it visits (at most three, the first one the
 * home page), the consent model and privacy signal setting the store had when it started, where in the loop it
 * stands, every report it took, what the server's own fetches found, and once it ends the six results.
 *
 * Its moves refuse what its state does not allow: a report reaches only a running run, only for the stage it waits
 * for, and only up to the report limit. A running run that hears nothing for two minutes after its last report, or
 * for ten minutes after it was created when no report came at all, reads as timed out.
 *
 * Created by the generated factory, from the storage or for a new run.
 *
 * @phpstan-type CheckCounts array{scripts: array<string, int>, embeds: array<string, int>}
 * @phpstan-type CheckObservation array{
 *     stage: string,
 *     page: string,
 *     cookies: list<string>,
 *     local: list<string>,
 *     session: list<string>,
 *     scripts: list<string>,
 *     frames: list<string>,
 *     banner: bool,
 *     notice: bool,
 *     nav: string,
 *     survivors: list<string>,
 *     gated: array{before: CheckCounts, after: CheckCounts},
 *     consent: array{id: string, method: string, revision: int},
 *     receipt: bool,
 *     error: string
 * }
 * @phpstan-type CheckServerCookie array{name: string, http_only: bool}
 * @phpstan-type CheckServerPage array{
 *     page: string,
 *     reached: bool,
 *     reason: string,
 *     status: int,
 *     redirect: string,
 *     runtime: bool,
 *     settings: bool,
 *     cookies: list<CheckServerCookie>,
 *     scripts: int,
 *     embeds: int
 * }
 * @phpstan-type CheckFacts array<string, string|int|bool|list<string>>
 * @phpstan-type CheckResult array{status: string, reason: string, facts: CheckFacts, fix: string}
 */
class CheckRun
{
    /** How many reports a run takes */
    public const REPORT_LIMIT = 40;

    /** How many pages a run visits */
    public const PAGE_LIMIT = 3;

    /** Seconds a running run waits for the next report */
    public const REPORT_TIMEOUT = 120;

    /** Seconds a running run waits for its first report */
    public const START_TIMEOUT = 600;

    /**
     * @param int $storeId
     * @param int $adminUserId
     * @param string $tokenHash the token's SHA-256, 32 raw bytes
     * @param string $fingerprint the store's settings fingerprint when the run started
     * @param string $model the store's consent model when the run started
     * @param bool $signal whether the store respected the privacy signal when the run started
     * @param list<string> $pages the paths the run visits, the home page first
     * @param int $createdAt unix seconds
     * @param CheckOutcome $outcome
     * @param int $position the index of the step the run waits for
     * @param list<CheckObservation> $reports
     * @param list<CheckServerPage> $server
     * @param array<string,CheckResult> $results by check code, empty until the run ends
     * @param string $error the code of the error the agent reported, or empty
     * @param int|null $reportedAt unix seconds of the last report taken
     * @param int|null $finishedAt unix seconds of the end
     * @param int|null $id null until stored
     */
    public function __construct(
        private readonly int $storeId,
        private readonly int $adminUserId,
        private readonly string $tokenHash,
        private readonly string $fingerprint,
        private readonly string $model,
        private readonly bool $signal,
        private array $pages,
        private readonly int $createdAt,
        private CheckOutcome $outcome = CheckOutcome::Running,
        private int $position = 0,
        private array $reports = [],
        private array $server = [],
        private array $results = [],
        private string $error = '',
        private ?int $reportedAt = null,
        private ?int $finishedAt = null,
        private ?int $id = null
    ) {
        if ($pages === [] || count($pages) > self::PAGE_LIMIT) {
            throw new \InvalidArgumentException('A storefront check run visits one to three pages.');
        }
    }

    /**
     * The id, null until stored
     *
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Take the id the storage gave the run; once
     *
     * @param int $id
     * @return void
     */
    public function identify(int $id): void
    {
        if ($this->id !== null && $this->id !== $id) {
            throw new \LogicException('A storefront check run keeps the id it was stored under.');
        }
        $this->id = $id;
    }

    /**
     * The store view the run checks
     *
     * @return int
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }

    /**
     * The admin user who started the run
     *
     * @return int
     */
    public function getAdminUserId(): int
    {
        return $this->adminUserId;
    }

    /**
     * The token's SHA-256, 32 raw bytes
     *
     * @return string
     */
    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    /**
     * The store's settings fingerprint when the run started
     *
     * @return string
     */
    public function getFingerprint(): string
    {
        return $this->fingerprint;
    }

    /**
     * The store's consent model when the run started
     *
     * @return string
     */
    public function getModel(): string
    {
        return $this->model;
    }

    /**
     * Whether the store respected the privacy signal when the run started
     *
     * @return bool
     */
    public function respectsSignal(): bool
    {
        return $this->signal;
    }

    /**
     * The paths the run visits, the home page first
     *
     * @return list<string>
     */
    public function getPages(): array
    {
        return $this->pages;
    }

    /**
     * The outcome as stored, whatever the clock says
     *
     * @return CheckOutcome
     */
    public function getStoredOutcome(): CheckOutcome
    {
        return $this->outcome;
    }

    /**
     * The outcome at a moment: a running run that waited too long reads as timed out
     *
     * @param int $now unix seconds
     * @return CheckOutcome
     */
    public function outcomeAt(int $now): CheckOutcome
    {
        if ($this->outcome !== CheckOutcome::Running) {
            return $this->outcome;
        }
        $deadline = $this->reportedAt === null
            ? $this->createdAt + self::START_TIMEOUT
            : $this->reportedAt + self::REPORT_TIMEOUT;

        return $now > $deadline ? CheckOutcome::TimedOut : CheckOutcome::Running;
    }

    /**
     * Whether the run takes a report at a moment
     *
     * @param int $now unix seconds
     * @return bool
     */
    public function isOpenAt(int $now): bool
    {
        return $this->outcomeAt($now) === CheckOutcome::Running && count($this->reports) < self::REPORT_LIMIT;
    }

    /**
     * The index of the step the run waits for
     *
     * @return int
     */
    public function getPosition(): int
    {
        return $this->position;
    }

    /**
     * Every report taken, in order
     *
     * @return list<CheckObservation>
     */
    public function getReports(): array
    {
        return $this->reports;
    }

    /**
     * The reports of one stage, in order
     *
     * @param string $stage
     * @return list<CheckObservation>
     */
    public function reportsOf(string $stage): array
    {
        return array_values(array_filter(
            $this->reports,
            static fn (array $report): bool => $report['stage'] === $stage
        ));
    }

    /**
     * What the server's own fetches found, one entry per page fetched
     *
     * @return list<CheckServerPage>
     */
    public function getServerPages(): array
    {
        return $this->server;
    }

    /**
     * The six results by check code; empty until the run ends
     *
     * @return array<string, CheckResult>
     */
    public function getResults(): array
    {
        return $this->results;
    }

    /**
     * The code of the error the agent reported, or empty
     *
     * @return string
     */
    public function getError(): string
    {
        return $this->error;
    }

    /**
     * When the run started, unix seconds
     *
     * @return int
     */
    public function getCreatedAt(): int
    {
        return $this->createdAt;
    }

    /**
     * When the last report was taken, unix seconds; null before the first
     *
     * @return int|null
     */
    public function getReportedAt(): ?int
    {
        return $this->reportedAt;
    }

    /**
     * When the run ended, unix seconds; null while it runs
     *
     * @return int|null
     */
    public function getFinishedAt(): ?int
    {
        return $this->finishedAt;
    }

    /**
     * Take a report of the stage the run waits for
     *
     * @param string $expected the stage of the step the run waits for; empty when no step is left
     * @param CheckObservation $report
     * @param int $now unix seconds
     * @return void
     * @throws CheckMoveRefusedException the run no longer runs, the report is one too many, or of another stage
     */
    public function receive(string $expected, array $report, int $now): void
    {
        if ($this->outcomeAt($now) !== CheckOutcome::Running) {
            throw new CheckMoveRefusedException(CheckMoveRefusedException::CLOSED);
        }
        if (count($this->reports) >= self::REPORT_LIMIT) {
            throw new CheckMoveRefusedException(CheckMoveRefusedException::LIMIT);
        }
        if ($expected === '' || $report['stage'] !== $expected) {
            throw new CheckMoveRefusedException(CheckMoveRefusedException::OUT_OF_ORDER);
        }
        $this->reports[] = $report;
        $this->reportedAt = $now;
    }

    /**
     * Move on to the next step
     *
     * @return void
     */
    public function advance(): void
    {
        $this->position++;
    }

    /**
     * Visit one more page, right after the home page; nothing when the run visits it already or visits three
     *
     * @param string $path
     * @return void
     */
    public function addPage(string $path): void
    {
        if ($path === '' || in_array($path, $this->pages, true) || count($this->pages) >= self::PAGE_LIMIT) {
            return;
        }
        array_splice($this->pages, 1, 0, [$path]);
    }

    /**
     * Keep what the server's own fetches found
     *
     * @param list<CheckServerPage> $server
     * @return void
     */
    public function inspected(array $server): void
    {
        $this->server = $server;
    }

    /**
     * End the run with its results
     *
     * @param array<string,CheckResult> $results
     * @param int $now unix seconds
     * @return void
     * @throws CheckMoveRefusedException the run no longer runs
     */
    public function finish(array $results, int $now): void
    {
        if ($this->outcomeAt($now) !== CheckOutcome::Running) {
            throw new CheckMoveRefusedException(CheckMoveRefusedException::CLOSED);
        }
        $this->outcome = CheckOutcome::Finished;
        $this->results = $results;
        $this->finishedAt = $now;
    }

    /**
     * Stop a running run, keeping the results of what it saw; a run that ended already stays as it ended
     *
     * @param array<string,CheckResult> $results
     * @param int $now unix seconds
     * @param string $error the code of the error the agent reported, or empty when a person stopped it
     * @return void
     */
    public function stop(array $results, int $now, string $error = ''): void
    {
        if ($this->outcome !== CheckOutcome::Running) {
            return;
        }
        $this->outcome = CheckOutcome::Stopped;
        $this->results = $results;
        $this->error = $error;
        $this->finishedAt = $now;
    }

    /**
     * Replace the results of a run that ended, when what they were judged on grew
     *
     * @param array<string,CheckResult> $results
     * @return void
     */
    public function rejudge(array $results): void
    {
        if ($this->outcome === CheckOutcome::Running) {
            throw new \LogicException('A running storefront check run has no results to judge again.');
        }
        $this->results = $results;
    }
}
