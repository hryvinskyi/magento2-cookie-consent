/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * One store view's storefront check, driven from the admin page: open the test window, start the run, point the
 * window at it, ask the server to look at the pages itself, and follow the run until it ends.
 *
 * - The window is opened while the person's click is still being handled — before anything is asked of the server —
 *   so a pop-up blocker lets it through. A window the browser refused, or one closed before the run could start in
 *   it, is said as blocked, and a run already started for it is stopped.
 * - Starting is sent once; it is never repeated on its own.
 * - The run's status is asked for every second while it runs, every three seconds once it has run for 20, until it
 *   ends. A status answer for anything but the newest request of the newest run is dropped, so a slow answer never
 *   overwrites a newer one. A status request that fails because the session ended or the admin may not ask stops
 *   following the run; any other failed one is asked again at the next tick.
 * - Disposing stops everything at once: no request is answered into the page and no tick follows.
 */
import { failureOf, type Logger, type RequestFailure } from '@hryvinskyi/admin-setup-wizard';
import type { CheckRun } from '../domain/check-result.ts';
import { pollDelay } from '../domain/check-standing.ts';
import type { StartAnswer } from '../data/check-data.ts';

/** The check's endpoints. Every call follows the signal; a refused one rejects with a request error. */
export interface CheckGateway {
    start(storeId: number, signal: AbortSignal): Promise<StartAnswer>;
    inspect(runId: number, signal: AbortSignal): Promise<void>;
    status(runId: number, signal: AbortSignal): Promise<CheckRun>;
    stop(runId: number, signal: AbortSignal): Promise<CheckRun>;
}

/** The test window, once opened. */
export interface TestWindow {
    navigate(address: string): void;
    close(): void;
    readonly closed: boolean;
}

export interface TestWindowOpener {
    /** Opens an empty window at once; null when the browser refused it. Called only while a click is handled. */
    open(): TestWindow | null;
}

/** The clock and the timer the session follows a run by. */
export interface Scheduler {
    /** Milliseconds, as `Date.now()` counts them. */
    now(): number;
    /** Calls `task` once after `delayMs`; returns what cancels it. */
    later(delayMs: number, task: () => void): () => void;
}

export interface CheckSessionPorts {
    readonly gateway: CheckGateway;
    readonly windows: TestWindowOpener;
    readonly scheduler: Scheduler;
    readonly logger: Logger;
}

export type SessionState =
    | { readonly kind: 'idle' }
    /** The browser refused the test window. */
    | { readonly kind: 'blocked' }
    | { readonly kind: 'starting' }
    /** Starting failed. */
    | { readonly kind: 'failed'; readonly failure: RequestFailure }
    /** A run, and why following it stopped when it did before the run ended. */
    | { readonly kind: 'run'; readonly run: CheckRun; readonly lost: RequestFailure | null };

export interface CheckSession {
    /** Start a run; does nothing while one is starting or running. */
    run(storeId: number): void;
    /** Stop the run being followed. */
    stop(): void;
    /** Take up a run started earlier: follow it while it runs, or ask once more how a finished one stands. */
    resume(run: CheckRun): void;
    dispose(): void;
}

/** Failures after which asking again cannot help. */
const FINAL_KINDS: ReadonlySet<RequestFailure['kind']> = new Set(['forbidden', 'expired']);

export function createCheckSession(ports: CheckSessionPorts, onChange: (state: SessionState) => void): CheckSession {
    const lifetime = new AbortController();
    let state: SessionState = { kind: 'idle' };
    let generation = 0;
    let request = 0;
    let startedAt = 0;
    let cancelTick: () => void = () => undefined;

    const emit = (next: SessionState): void => {
        if (!lifetime.signal.aborted) {
            state = next;
            onChange(next);
        }
    };
    const isCurrent = (gen: number): boolean => gen === generation && !lifetime.signal.aborted;
    const log = (message: string, error: unknown): void => {
        if (!lifetime.signal.aborted) {
            ports.logger.error(message, error);
        }
    };

    const follow = (gen: number, runId: number): void => {
        cancelTick();
        cancelTick = ports.scheduler.later(pollDelay(ports.scheduler.now() - startedAt), () => {
            const asked = ++request;
            ports.gateway.status(runId, lifetime.signal).then((run) => {
                if (!isCurrent(gen) || asked !== request) {
                    return;
                }
                emit({ kind: 'run', run, lost: null });
                if (run.outcome === 'running') {
                    follow(gen, runId);
                }
            }).catch((error: unknown) => {
                if (!isCurrent(gen) || asked !== request) {
                    return;
                }
                log('The storefront check\'s status could not be read', error);
                const failure = failureOf(error);
                if (FINAL_KINDS.has(failure.kind) && state.kind === 'run') {
                    emit({ kind: 'run', run: state.run, lost: failure });
                    return;
                }
                follow(gen, runId);
            });
        });
    };

    const stopRun = (runId: number, gen: number): void => {
        ports.gateway.stop(runId, lifetime.signal).then((run) => {
            if (isCurrent(gen)) {
                emit({ kind: 'run', run, lost: null });
            }
        }).catch((error: unknown) => log('The storefront check could not be stopped', error));
    };

    return {
        run: (storeId) => {
            if (state.kind === 'starting' || (state.kind === 'run' && state.run.outcome === 'running' && state.lost === null)) {
                return;
            }
            const opened = ports.windows.open();
            if (opened === null) {
                emit({ kind: 'blocked' });
                return;
            }
            const gen = ++generation;
            cancelTick();
            emit({ kind: 'starting' });
            ports.gateway.start(storeId, lifetime.signal).then((answer) => {
                if (!isCurrent(gen)) {
                    return;
                }
                if (opened.closed) {
                    emit({ kind: 'blocked' });
                    stopRun(answer.run.runId, gen);
                    return;
                }
                opened.navigate(answer.address);
                startedAt = ports.scheduler.now();
                emit({ kind: 'run', run: answer.run, lost: null });
                ports.gateway.inspect(answer.run.runId, lifetime.signal)
                    .catch((error: unknown) => log('The storefront check could not look at the pages itself', error));
                follow(gen, answer.run.runId);
            }).catch((error: unknown) => {
                if (!isCurrent(gen)) {
                    return;
                }
                log('The storefront check could not be started', error);
                opened.close();
                emit({ kind: 'failed', failure: failureOf(error) });
            });
        },
        stop: () => {
            if (state.kind !== 'run' || state.run.outcome !== 'running') {
                return;
            }
            const gen = ++generation;
            cancelTick();
            stopRun(state.run.runId, gen);
        },
        resume: (run) => {
            const gen = ++generation;
            cancelTick();
            emit({ kind: 'run', run, lost: null });
            if (run.outcome === 'running') {
                startedAt = ports.scheduler.now();
                follow(gen, run.runId);
                return;
            }
            const asked = ++request;
            ports.gateway.status(run.runId, lifetime.signal).then((answer) => {
                if (isCurrent(gen) && asked === request) {
                    emit({ kind: 'run', run: answer, lost: null });
                }
            }).catch((error: unknown) => log('The storefront check\'s last run could not be read again', error));
        },
        dispose: () => {
            generation += 1;
            cancelTick();
            lifetime.abort();
        },
    };
}
