/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Binds one store view's check session to the step: the session lives as long as the step shows that store view,
 * takes up the run the page last saw of it when the step opened (following a running one, asking once more how a finished one stands),
 * writes every run it hears of into the page's memory of checks, and is disposed — every request and tick with it —
 * when the step goes away.
 */
import { useEffect, useMemo, useState } from 'preact/hooks';
import { useItemEndpoints, useLogger } from '@hryvinskyi/admin-setup-wizard';
import { createCheckGateway } from '../../adapters/check-gateway.ts';
import { createCheckSession, type SessionState } from '../../application/check-session.ts';
import type { CheckRun } from '../../domain/check-result.ts';
import type { ConsentPlugin } from '../shared/plugin.ts';

export interface CheckSessionBinding {
    readonly state: SessionState;
    /** Called inside the click: opens the test window at once. */
    run(): void;
    stop(): void;
}

export function useCheckSession(plugin: ConsentPlugin, store: string, storeId: number, last: CheckRun | null): CheckSessionBinding {
    const endpoints = useItemEndpoints(plugin.check);
    const logger = useLogger();
    const [taken] = useState<CheckRun | null>(last);
    const [state, setState] = useState<SessionState>(taken === null ? { kind: 'idle' } : { kind: 'run', run: taken, lost: null });
    const session = useMemo(() => createCheckSession(
        { gateway: createCheckGateway(endpoints), windows: plugin.testWindows, scheduler: plugin.scheduler, logger },
        (next) => {
            setState(next);
            if (next.kind === 'run') {
                plugin.checks.record(store, next.run);
            }
        },
    ), [endpoints, logger, plugin, store]);
    useEffect(() => {
        if (taken !== null) {
            session.resume(taken);
        }
        return () => session.dispose();
    }, [session, taken]);

    return { state, run: () => session.run(storeId), stop: () => session.stop() };
}
