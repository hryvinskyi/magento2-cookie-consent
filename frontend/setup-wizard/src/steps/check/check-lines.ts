/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Check step's short lines, as phrase keys and parameters: the line under the card's title for where the store
 * view's check stands, and the sentence for a request of the check that failed — the server's refusal when it gave
 * a reason the step knows, else what the kind of failure means.
 */
import type { RequestFailure } from '@hryvinskyi/admin-setup-wizard';
import { tally, type CheckRun, type RunOutcome } from '../../domain/check-result.ts';

export interface Line {
    readonly key: string;
    readonly params: readonly (string | number)[];
}

const KEY = 'cookie_consent.check';

type OutcomeLine = (run: CheckRun, time: string) => Line;

const BY_OUTCOME: { readonly [K in RunOutcome]: OutcomeLine } = {
    running: (run) => ({ key: `${KEY}.card.running`, params: [run.step, run.steps] }),
    finished: (run, time) => {
        const { passed, failed } = tally(run);
        return failed > 0
            ? { key: `${KEY}.card.finished_failed`, params: [time, passed, failed] }
            : { key: `${KEY}.card.finished`, params: [time, passed] };
    },
    stopped: (run) => ({ key: `${KEY}.card.stopped`, params: [tally(run).passed] }),
    timed_out: (run) => ({ key: `${KEY}.card.timed_out`, params: [tally(run).passed] }),
};

/**
 * The line under the card's title: no run yet, the window being opened, the run's step, or how it ended (`time` is
 * when it finished, written the admin's way).
 */
export function cardLine(run: CheckRun | null, starting: boolean, time: string): Line {
    if (starting) {
        return { key: `${KEY}.card.starting`, params: [] };
    }
    return run === null ? { key: `${KEY}.card.not_run`, params: [] } : BY_OUTCOME[run.outcome](run, time);
}

/** The server's refusals of a check request that the step words. */
const REASONS: Readonly<Record<string, string>> = {
    test_mode_off: `${KEY}.test_mode_off`,
    unknown_store: `${KEY}.unknown_store`,
};

const KINDS: Readonly<Partial<Record<RequestFailure['kind'], string>>> = {
    forbidden: `${KEY}.not_allowed`,
    expired: `${KEY}.expired`,
};

/** The sentence for a failed request of the check. */
export function failureKey(failure: RequestFailure): string {
    const byReason = failure.reason === null ? undefined : REASONS[failure.reason];
    return byReason ?? KINDS[failure.kind] ?? `${KEY}.unreachable`;
}

/** Whether a failure is the server saying test mode is off, which the Advanced settings link fixes. */
export const isTestModeOff = (failure: RequestFailure): boolean => failure.reason === 'test_mode_off';
