/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Binds the Overview's state to its endpoints. Picking a period reloads the numbers; picking a store view reloads
 * the numbers and the status. Each read is the newest of its kind: a new pick aborts the read before it, so a slow
 * answer for an earlier pick never replaces the answer for the latest one. Leaving the page aborts both.
 */
import { useEffect, useMemo, useReducer } from 'preact/hooks';
import type { Logger } from '@hryvinskyi/admin-ui';
import { createLatestRequest, settle } from '../../shared/latest-request.ts';
import type { OverviewEndpoints } from '../adapters/overview-endpoints.ts';
import type { OverviewData, Period } from '../domain/model.ts';
import { initialOverview, overviewReducer, type OverviewState } from './overview-state.ts';

export interface OverviewControls {
    readonly state: OverviewState;
    choosePeriod(period: Period): void;
    chooseStore(store: number | null): void;
    retryChoices(): void;
    retryStatus(): void;
}

export function useOverview(endpoints: OverviewEndpoints, data: OverviewData, logger: Logger): OverviewControls {
    const [state, dispatch] = useReducer(overviewReducer, data, initialOverview);
    const requests = useMemo(() => {
        const report = (error: unknown): void => logger.error('An Overview request failed.', error);
        return { choices: createLatestRequest(report), status: createLatestRequest(report) };
    }, [logger]);
    useEffect(() => () => {
        requests.choices.cancel();
        requests.status.cancel();
    }, [requests]);

    return useMemo(() => {
        const loadChoices = (period: Period, store: number | null): void => {
            void requests.choices.run((signal) => endpoints.choices(period, store, signal)).then((outcome) => settle(outcome, {
                done: (choices) => dispatch({ type: 'choicesLoaded', choices }),
                failed: (failure) => dispatch({ type: 'choicesFailed', failure }),
            }));
        };
        const loadStatus = (store: number | null): void => {
            void requests.status.run((signal) => endpoints.status(store, signal)).then((outcome) => settle(outcome, {
                done: (answer) => dispatch({ type: 'statusLoaded', answer }),
                failed: (failure) => dispatch({ type: 'statusFailed', failure }),
            }));
        };
        return {
            state,
            choosePeriod(period: Period): void {
                dispatch({ type: 'periodChosen', period });
                loadChoices(period, state.store);
            },
            chooseStore(store: number | null): void {
                dispatch({ type: 'storeChosen', store });
                loadChoices(state.period, store);
                loadStatus(store);
            },
            retryChoices(): void {
                dispatch({ type: 'choicesRequested' });
                loadChoices(state.period, state.store);
            },
            retryStatus(): void {
                loadStatus(state.store);
            },
        };
    }, [state, endpoints, requests]);
}
