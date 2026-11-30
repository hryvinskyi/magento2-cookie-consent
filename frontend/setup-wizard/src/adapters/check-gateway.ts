/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The storefront check's endpoints, reached through the check item's addresses of the current session: each call is
 * a POST with a JSON body, carries the wizard's deadline and the caller's signal, and parses the answer.
 */
import type { ItemEndpoints } from '@hryvinskyi/admin-setup-wizard';
import { readCheckRun, readStartAnswer } from '../data/check-data.ts';
import type { CheckGateway } from '../application/check-session.ts';

export function createCheckGateway(endpoints: ItemEndpoints): CheckGateway {
    return {
        start: async (storeId, signal) => readStartAnswer(await endpoints.post('start', { store_id: storeId }, { signal })),
        inspect: async (runId, signal) => {
            await endpoints.post('inspect', { run_id: runId }, { signal });
        },
        status: async (runId, signal) => readCheckRun(await endpoints.post('status', { run_id: runId }, { signal }), '$'),
        stop: async (runId, signal) => readCheckRun(await endpoints.post('stop', { run_id: runId }, { signal }), '$'),
    };
}
