/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Binds the Observed page's state to its endpoints.
 *
 * - The list: a tab, the filter or the search asks again, aborting the read before it, so a slow answer for an
 *   earlier filter never replaces the newest; the search waits until the person stops typing for a moment. *Show
 *   more* asks for the rows after the ones listed.
 * - Writes: one at a time. A write is marked on its way before its request starts, so a second press — even within
 *   the same frame — does nothing; a write is never repeated by itself.
 * - Text help answers for the row it was asked about only; opening another row or closing the drawer cancels it.
 *
 * Leaving the page aborts everything in flight and the search's wait.
 */
import { useEffect, useMemo, useReducer, useRef } from 'preact/hooks';
import type { Logger, RequestFailure } from '@hryvinskyi/admin-ui';
import { createLatestRequest, settle } from '../../shared/latest-request.ts';
import { commandOf, type DraftPatch } from '../domain/declare-draft.ts';
import { ACT_REASONS, type ActReason, type ObservedData, type ObservedRow, type Status } from '../domain/model.ts';
import { rowOf } from '../domain/observed-view.ts';
import type { ListQuery, ObservedEndpoints, Scheduler } from './ports.ts';
import { initialObserved, observedReducer, type FailedAct, type ObservedState, type WriteKind } from './observed-state.ts';

/** How long the search waits after the last key before it asks, in milliseconds. */
export const SEARCH_WAIT_MS = 300;

export interface ObservedControls {
    readonly state: ObservedState;
    changeTab(tab: Status): void;
    toggleFlagged(): void;
    typeSearch(text: string): void;
    clearFilters(): void;
    retryList(): void;
    showMore(): void;
    openRow(id: number): void;
    closeDrawer(): void;
    editDraft(patch: DraftPatch): void;
    declare(): void;
    ignoreOne(): void;
    suggest(): void;
    discardSuggestion(): void;
    select(selection: ReadonlySet<string>): void;
    chooseBulkCategory(category: string): void;
    declareSelected(): void;
    ignoreSelected(): void;
    clearSelection(): void;
    startCollecting(): void;
    restore(row: ObservedRow): void;
    askUndo(row: ObservedRow): void;
    cancelUndo(): void;
    confirmUndo(row: ObservedRow): void;
    review(row: ObservedRow): void;
    askRaise(): void;
    cancelRaise(): void;
    confirmRaise(): void;
    dismissNotice(): void;
}

export interface ObservedPorts {
    readonly endpoints: ObservedEndpoints;
    readonly scheduler: Scheduler;
    readonly logger: Logger;
}

const isActReason = (raw: string): raw is ActReason => ACT_REASONS.some((reason) => reason === raw);

/** The server's reason for refusing an act, when it is one the page words. */
const actReasonOf = (failure: RequestFailure): ActReason | null =>
    failure.kind === 'rejected' && failure.reason !== null && isActReason(failure.reason) ? failure.reason : null;

export function useObserved(data: ObservedData, ports: ObservedPorts): ObservedControls {
    const { endpoints, scheduler, logger } = ports;
    const [state, dispatch] = useReducer(observedReducer, data, initialObserved);
    const writing = useRef<WriteKind | null>(null);
    const searchWait = useRef<(() => void) | null>(null);
    const requests = useMemo(() => {
        const report = (error: unknown): void => logger.error('An Observed page request failed.', error);
        return {
            list: createLatestRequest(report),
            more: createLatestRequest(report),
            write: createLatestRequest(report),
            help: createLatestRequest(report),
            raise: createLatestRequest(report),
        };
    }, [logger]);

    useEffect(() => () => {
        searchWait.current?.();
        requests.list.cancel();
        requests.more.cancel();
        requests.write.cancel();
        requests.help.cancel();
        requests.raise.cancel();
    }, [requests]);

    return useMemo(() => {
        const load = (query: Omit<ListQuery, 'offset'>): void => {
            searchWait.current?.();
            searchWait.current = null;
            requests.more.cancel();
            dispatch({ type: 'listRequested' });
            void requests.list.run((signal) => endpoints.list({ ...query, offset: 0 }, signal)).then((outcome) => settle(outcome, {
                done: (answer) => dispatch({ type: 'listLoaded', answer }),
                failed: (failure) => dispatch({ type: 'listFailed', failure }),
            }));
        };
        const current = (): Omit<ListQuery, 'offset'> => ({ tab: state.tab, search: state.search, flagged: state.flagged });
        /** Marks a write on its way; false when another one is. */
        const begin = (write: WriteKind): boolean => {
            if (writing.current !== null || state.writing !== null) {
                return false;
            }
            writing.current = write;
            return true;
        };
        const finish = (): void => {
            writing.current = null;
        };
        const listed = (): readonly ObservedRow[] => (state.listing.kind === 'loaded' ? state.listing.value.rows : []);
        const failAct = (act: FailedAct) => (failure: RequestFailure): void => {
            finish();
            const reason = actReasonOf(failure);
            dispatch(reason === null ? { type: 'actFailed', act, failure } : { type: 'actRefused', reason });
        };
        const drawerRow = (): ObservedRow | null =>
            state.drawer.kind === 'open' ? rowOf(listed(), state.drawer.id) : null;

        return {
            state,
            changeTab(tab: Status): void {
                requests.help.cancel();
                dispatch({ type: 'tabChanged', tab });
                load({ tab, search: '', flagged: false });
            },
            toggleFlagged(): void {
                requests.help.cancel();
                dispatch({ type: 'flaggedToggled' });
                load({ ...current(), flagged: !state.flagged });
            },
            typeSearch(text: string): void {
                dispatch({ type: 'searchTyped', text });
                searchWait.current?.();
                searchWait.current = scheduler.after(SEARCH_WAIT_MS, () => load({ ...current(), search: text }));
            },
            clearFilters(): void {
                dispatch({ type: 'filtersCleared' });
                load({ tab: state.tab, search: '', flagged: false });
            },
            retryList: (): void => load(current()),
            showMore(): void {
                if (state.listing.kind !== 'loaded' || !state.listing.value.more || state.loadingMore) {
                    return;
                }
                const offset = state.listing.value.rows.length;
                dispatch({ type: 'moreRequested' });
                void requests.more.run((signal) => endpoints.list({ ...current(), offset }, signal)).then((outcome) => settle(outcome, {
                    done: (answer) => dispatch({ type: 'moreLoaded', answer }),
                    failed: (failure) => dispatch({ type: 'moreFailed', failure }),
                }));
            },
            openRow(id: number): void {
                requests.help.cancel();
                dispatch({ type: 'rowOpened', id });
            },
            closeDrawer(): void {
                requests.help.cancel();
                dispatch({ type: 'drawerClosed' });
            },
            editDraft: (patch: DraftPatch): void => dispatch({ type: 'draftEdited', patch }),
            declare(): void {
                const row = drawerRow();
                if (row === null || state.drawer.kind !== 'open') {
                    return;
                }
                const result = commandOf(row, state.drawer.draft);
                if (!result.ok) {
                    dispatch({ type: 'declareTried' });
                    return;
                }
                if (!begin('declare')) {
                    return;
                }
                requests.help.cancel();
                dispatch({ type: 'writeStarted', write: 'declare' });
                void requests.write.run((signal) => endpoints.declare(result.command, signal)).then((outcome) => settle(outcome, {
                    done: (answer) => {
                        finish();
                        dispatch({ type: 'declared', outcome: answer.outcome, counts: answer.counts });
                    },
                    failed: (failure) => {
                        finish();
                        dispatch({ type: 'drawerFailed', write: 'declare', failure });
                    },
                }));
            },
            ignoreOne(): void {
                const row = drawerRow();
                if (row === null || !begin('ignoreOne')) {
                    return;
                }
                requests.help.cancel();
                dispatch({ type: 'writeStarted', write: 'ignoreOne' });
                void requests.write.run((signal) => endpoints.ignore([row.id], signal)).then((outcome) => settle(outcome, {
                    done: (counts) => {
                        finish();
                        dispatch({ type: 'ignoredOne', id: row.id, counts });
                    },
                    failed: (failure) => {
                        finish();
                        dispatch({ type: 'drawerFailed', write: 'ignoreOne', failure });
                    },
                }));
            },
            suggest(): void {
                const row = drawerRow();
                if (row === null || state.drawer.kind !== 'open' || state.drawer.help.kind === 'busy') {
                    return;
                }
                const draft = state.drawer.draft;
                const request = {
                    name: row.name,
                    kind: row.kind,
                    provider: draft.provider.trim(),
                    host: row.host,
                    category: draft.category,
                    purpose: draft.purpose.trim(),
                };
                dispatch({ type: 'helpStarted' });
                void requests.help.run((signal) => endpoints.suggest(request, signal)).then((outcome) => settle(outcome, {
                    done: (answer) => dispatch({ type: 'helpAnswered', id: row.id, answer }),
                    failed: (failure) => dispatch({ type: 'helpFailed', id: row.id, failure }),
                }));
            },
            discardSuggestion: (): void => dispatch({ type: 'helpDiscarded' }),
            select: (selection: ReadonlySet<string>): void => dispatch({ type: 'selectionChanged', selection }),
            chooseBulkCategory: (category: string): void => dispatch({ type: 'bulkCategoryChosen', category }),
            declareSelected(): void {
                const ids = listed().filter((row) => state.selection.has(String(row.id))).map((row) => row.id);
                const category = state.bulkCategory;
                if (ids.length === 0 || category === '' || !begin('declareMany')) {
                    return;
                }
                dispatch({ type: 'writeStarted', write: 'declareMany' });
                void requests.write.run((signal) => endpoints.declareMany(ids, category, signal)).then((outcome) => settle(outcome, {
                    done: (answer) => {
                        finish();
                        dispatch({ type: 'declaredMany', outcomes: answer.outcomes, counts: answer.counts, category });
                    },
                    failed: failAct('declareMany'),
                }));
            },
            ignoreSelected(): void {
                const ids = listed().filter((row) => state.selection.has(String(row.id))).map((row) => row.id);
                if (ids.length === 0 || !begin('ignoreMany')) {
                    return;
                }
                dispatch({ type: 'writeStarted', write: 'ignoreMany' });
                void requests.write.run((signal) => endpoints.ignore(ids, signal)).then((outcome) => settle(outcome, {
                    done: (counts) => {
                        finish();
                        dispatch({ type: 'ignoredMany', ids: new Set(ids), counts });
                    },
                    failed: failAct('ignoreMany'),
                }));
            },
            clearSelection: (): void => dispatch({ type: 'selectionChanged', selection: new Set<string>() }),
            startCollecting(): void {
                if (!begin('start')) {
                    return;
                }
                dispatch({ type: 'writeStarted', write: 'start' });
                void requests.write.run((signal) => endpoints.startCollecting(signal)).then((outcome) => settle(outcome, {
                    done: (answer) => {
                        finish();
                        dispatch({ type: 'started', collection: answer.collection, offWebsites: answer.offWebsites });
                        if (answer.collection.on) {
                            load(current());
                        }
                    },
                    failed: failAct('start'),
                }));
            },
            restore(row: ObservedRow): void {
                if (!begin('restore')) {
                    return;
                }
                dispatch({ type: 'actStarted', write: 'restore', id: row.id });
                void requests.write.run((signal) => endpoints.restore(row.id, signal)).then((outcome) => settle(outcome, {
                    done: (counts) => {
                        finish();
                        dispatch({ type: 'restored', id: row.id, counts });
                    },
                    failed: failAct('restore'),
                }));
            },
            askUndo(row: ObservedRow): void {
                if (row.tracker !== null) {
                    dispatch({ type: 'undoAsked', tracker: row.tracker.id });
                }
            },
            cancelUndo: (): void => dispatch({ type: 'undoCancelled' }),
            confirmUndo(row: ObservedRow): void {
                const tracker = row.tracker;
                if (tracker === null || state.confirmingUndo !== tracker.id || !begin('undo')) {
                    return;
                }
                dispatch({ type: 'actStarted', write: 'undo', id: row.id });
                void requests.write.run((signal) => endpoints.undo(tracker.id, signal)).then((outcome) => settle(outcome, {
                    done: (counts) => {
                        finish();
                        dispatch({ type: 'undone', id: row.id, counts });
                    },
                    failed: failAct('undo'),
                }));
            },
            review(row: ObservedRow): void {
                const tracker = row.tracker;
                if (tracker === null || !begin('review')) {
                    return;
                }
                dispatch({ type: 'actStarted', write: 'review', id: row.id });
                void requests.write.run((signal) => endpoints.review(tracker.id, signal)).then((outcome) => settle(outcome, {
                    done: (counts) => {
                        finish();
                        dispatch({ type: 'reviewed', counts });
                        load(current());
                    },
                    failed: failAct('review'),
                }));
            },
            askRaise: (): void => dispatch({ type: 'raiseAsked' }),
            cancelRaise: (): void => dispatch({ type: 'raiseCancelled' }),
            confirmRaise(): void {
                if (state.raise !== 'confirming') {
                    return;
                }
                const seen = state.revision;
                dispatch({ type: 'raiseStarted' });
                void requests.raise.run((signal) => endpoints.raise(seen, signal)).then((outcome) => settle(outcome, {
                    done: (revision) => dispatch({ type: 'raised', revision }),
                    failed: (failure) => dispatch({ type: 'raiseFailed', failure }),
                }));
            },
            dismissNotice: (): void => dispatch({ type: 'noticeDismissed' }),
        };
    }, [state, endpoints, scheduler, requests]);
}
