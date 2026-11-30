/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The warning beside "Show the banner to visitors": switching the banner on while no store view's check finished, or
 * while a store view's last finished check failed. Switching the banner on fixes neither; the warning only says so
 * and leads to the check.
 */
import { hasFailure, type CheckRun } from './check-result.ts';
import { foundLeak } from './check-standing.ts';
import { switchesOn, type LiveState } from './live-switch.ts';

export type SwitchOnWarning = 'not_run' | 'leak' | 'failed';

/** The warning for the choice and each store view's last finished check; null when there is nothing to warn of. */
export function switchOnWarning(state: LiveState, lastFinished: readonly CheckRun[]): SwitchOnWarning | null {
    if (!switchesOn(state)) {
        return null;
    }
    if (lastFinished.length === 0) {
        return 'not_run';
    }
    if (lastFinished.some(foundLeak)) {
        return 'leak';
    }
    return lastFinished.some(hasFailure) ? 'failed' : null;
}

export const SWITCH_ON_WARNINGS = {
    not_run: 'cookie_consent.switch_on.warning.not_run',
    leak: 'cookie_consent.switch_on.warning.leak',
    failed: 'cookie_consent.switch_on.warning.failed',
} as const satisfies Record<SwitchOnWarning, string>;
