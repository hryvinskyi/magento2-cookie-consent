/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Overview shows, and how it changes: the store view and period picked, the choices of that pair (loading,
 * loaded or failed), and the status card with the attention list.
 *
 * The status and the attention list do not depend on the numbers, so they stay when the numbers fail; a status that
 * fails to reload keeps the last one it had and says so. Every event has its own handler in an exhaustive map.
 */
import type { RequestFailure } from '@hryvinskyi/admin-ui';
import type { Choices, OverviewData, Period, StatusAnswer } from '../domain/model.ts';

interface Remotes<T> {
    loading: Record<never, never>;
    loaded: { readonly value: T };
    failed: { readonly failure: RequestFailure };
}

export type RemoteKind = keyof Remotes<unknown>;

/** Data the page asked for: on its way, in, or refused. */
export type Remote<T, K extends RemoteKind = RemoteKind> = { [P in K]: { readonly kind: P } & Remotes<T>[P] }[K];

export interface OverviewState {
    /** null for every store view together. */
    readonly store: number | null;
    readonly period: Period;
    readonly choices: Remote<Choices>;
    readonly status: StatusAnswer;
    /** Why the status of the store view picked could not be loaded; null when it was. */
    readonly statusFailure: RequestFailure | null;
}

interface OverviewEvents {
    periodChosen: { readonly period: Period };
    storeChosen: { readonly store: number | null };
    choicesRequested: Record<never, never>;
    choicesLoaded: { readonly choices: Choices };
    choicesFailed: { readonly failure: RequestFailure };
    statusLoaded: { readonly answer: StatusAnswer };
    statusFailed: { readonly failure: RequestFailure };
}

export type OverviewEvent<K extends keyof OverviewEvents = keyof OverviewEvents> =
    { [P in K]: { readonly type: P } & OverviewEvents[P] }[K];

const handlers: { [K in keyof OverviewEvents]: (state: OverviewState, event: OverviewEvent<K>) => OverviewState } = {
    periodChosen: (state, event) => ({ ...state, period: event.period, choices: { kind: 'loading' } }),
    storeChosen: (state, event) => ({ ...state, store: event.store, choices: { kind: 'loading' } }),
    choicesRequested: (state) => ({ ...state, choices: { kind: 'loading' } }),
    choicesLoaded: (state, event) => ({ ...state, choices: { kind: 'loaded', value: event.choices } }),
    choicesFailed: (state, event) => ({ ...state, choices: { kind: 'failed', failure: event.failure } }),
    statusLoaded: (state, event) => ({ ...state, status: event.answer, statusFailure: null }),
    statusFailed: (state, event) => ({ ...state, statusFailure: event.failure }),
};

export function reduceOverview<K extends keyof OverviewEvents>(state: OverviewState, event: OverviewEvent<K>): OverviewState {
    return handlers[event.type](state, event);
}

/** The reducer the page's hook holds: every event of the page. */
export const overviewReducer = (state: OverviewState, event: OverviewEvent): OverviewState => reduceOverview(state, event);

/** The page as printed: every store view, the last 7 days, the numbers already in. */
export function initialOverview(data: OverviewData): OverviewState {
    return {
        store: data.choices.storeId,
        period: data.choices.days,
        choices: { kind: 'loaded', value: data.choices },
        status: { status: data.status, attention: data.attention },
        statusFailure: null,
    };
}
