/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Binds the Records page's state to its endpoints.
 *
 * - The list: each filter change or page move asks again, aborting the read before it, so a slow answer for an
 *   earlier filter never replaces the newest.
 * - The drawer: finding by id and opening a row share one line of requests, the newest winning.
 * - Deleting a history is sent once, never repeated by itself; the history it took is the one the drawer showed.
 * - The export: started and cancelled on request; while its file is being built and the page is in view, the page
 *   asks every two seconds how far it has got, and stops once it is ready, cancelled or failed, or the page is hidden.
 *
 * Leaving the page aborts everything in flight.
 */
import { useEffect, useMemo, useReducer, useState } from 'preact/hooks';
import type { Logger } from '@hryvinskyi/admin-ui';
import { createLatestRequest, settle } from '../../shared/latest-request.ts';
import type { RecordsEndpoints } from '../adapters/records-endpoints.ts';
import { readConsentId } from '../domain/consent-id.ts';
import { back, cursorOf, FIRST_PAGE, forward, type CursorTrail } from '../domain/cursor-trail.ts';
import type { ConsentId, Filters, OpenedRecord, RecordsData } from '../domain/model.ts';
import { DEFAULT_FILTERS, isPreparing } from '../domain/records-view.ts';
import type { Scheduler, Visibility } from './ports.ts';
import { initialRecords, recordsReducer, type RecordsState } from './records-state.ts';

/** How often a file being built is asked about, in milliseconds. */
export const POLL_MS = 2_000;

/** The reason the server gives for an id no record has, and for a history too long to delete here. */
const NOT_FOUND = 'not_found';
const INVALID_ID = 'invalid_id';
const TOO_LONG = 'history_too_long';

export interface RecordsControls {
    readonly state: RecordsState;
    changeFilters(filters: Filters): void;
    clearFilters(): void;
    nextPage(): void;
    previousPage(): void;
    retryList(): void;
    typeFind(text: string): void;
    find(): void;
    clearFind(): void;
    openRow(id: ConsentId): void;
    closeDrawer(): void;
    askDeletion(): void;
    keepHistory(): void;
    deleteHistory(): void;
    startExport(): void;
    cancelExport(): void;
}

export interface RecordsPorts {
    readonly endpoints: RecordsEndpoints;
    readonly scheduler: Scheduler;
    readonly visibility: Visibility;
    readonly logger: Logger;
}

/** Every id of the history the drawer shows, the record opened included. */
const historyOf = (opened: OpenedRecord): ReadonlySet<ConsentId> =>
    new Set([opened.detail.record.consentId, ...opened.detail.history.map((row) => row.consentId)]);

export function useRecords(data: RecordsData, ports: RecordsPorts): RecordsControls {
    const { endpoints, scheduler, visibility, logger } = ports;
    const [state, dispatch] = useReducer(recordsReducer, data, initialRecords);
    const [visible, setVisible] = useState(() => visibility.visible());
    const requests = useMemo(() => {
        const report = (error: unknown): void => logger.error('A Records page request failed.', error);
        return {
            list: createLatestRequest(report),
            drawer: createLatestRequest(report),
            deletion: createLatestRequest(report),
            exports: createLatestRequest(report),
            poll: createLatestRequest(report),
        };
    }, [logger]);

    useEffect(() => () => {
        requests.list.cancel();
        requests.drawer.cancel();
        requests.deletion.cancel();
        requests.exports.cancel();
        requests.poll.cancel();
    }, [requests]);

    useEffect(() => visibility.subscribe(() => setVisible(visibility.visible())), [visibility]);

    const current = state.exports.current;
    const preparing = isPreparing(current);
    const exportId = current?.id ?? null;
    useEffect(() => {
        if (!preparing || !visible || exportId === null) {
            return undefined;
        }
        const stop = scheduler.after(POLL_MS, () => {
            void requests.poll.run((signal) => endpoints.exportStatus(exportId, signal)).then((outcome) => settle(outcome, {
                done: (exportState) => dispatch({ type: 'exportUpdated', exportState }),
                failed: () => dispatch({ type: 'pollFailed' }),
            }));
        });
        return () => {
            stop();
            requests.poll.cancel();
        };
    }, [preparing, visible, exportId, state.exports.polls, scheduler, endpoints, requests]);

    return useMemo(() => {
        const loadList = (filters: Filters, trail: CursorTrail): void => {
            void requests.list.run((signal) => endpoints.search(filters, cursorOf(trail), signal)).then((outcome) => settle(outcome, {
                done: (list) => dispatch({ type: 'listLoaded', list }),
                failed: (failure) => dispatch({ type: 'listFailed', failure }),
            }));
        };
        const changeFilters = (filters: Filters): void => {
            dispatch({ type: 'filtersChanged', filters });
            loadList(filters, FIRST_PAGE);
        };
        const moveTo = (trail: CursorTrail | null): void => {
            if (trail === null || state.list.kind === 'loading') {
                return;
            }
            dispatch({ type: 'pageRequested', trail });
            loadList(state.filters, trail);
        };
        const startExport = (): void => {
            dispatch({ type: 'exportRequested' });
            void requests.exports.run((signal) => endpoints.startExport(state.filters, signal)).then((outcome) => settle(outcome, {
                done: (exportState) => dispatch({ type: 'exportUpdated', exportState }),
                failed: (failure) => dispatch({ type: 'exportFailed', failure }),
            }));
        };

        return {
            state,
            changeFilters,
            clearFilters: (): void => changeFilters(DEFAULT_FILTERS),
            nextPage: (): void => moveTo(state.list.kind === 'loaded' ? forward(state.trail, state.list.value.next) : null),
            previousPage: (): void => moveTo(back(state.trail)),
            retryList(): void {
                dispatch({ type: 'listRequested' });
                loadList(state.filters, state.trail);
            },
            typeFind: (text: string): void => dispatch({ type: 'findTyped', text }),
            find(): void {
                const input = readConsentId(state.find.text);
                if (!input.ok) {
                    if (input.problem === 'format') {
                        dispatch({ type: 'findIncomplete' });
                    }
                    return;
                }
                dispatch({ type: 'findRequested' });
                void requests.drawer.run((signal) => endpoints.find(input.id, signal)).then((outcome) => settle(outcome, {
                    done: (opened) => dispatch({ type: 'recordOpened', opened }),
                    failed: (failure) => {
                        const refused = failure.kind === 'rejected' ? failure.reason : null;
                        if (refused === NOT_FOUND) {
                            dispatch({ type: 'findMissed' });
                            return;
                        }
                        dispatch(refused === INVALID_ID ? { type: 'findIncomplete' } : { type: 'findFailed', failure });
                    },
                }));
            },
            clearFind(): void {
                requests.drawer.cancel();
                dispatch({ type: 'findCleared' });
            },
            openRow(id: ConsentId): void {
                dispatch({ type: 'recordRequested', id });
                void requests.drawer.run((signal) => endpoints.detail(id, signal)).then((outcome) => settle(outcome, {
                    done: (opened) => dispatch({ type: 'recordOpened', opened }),
                    failed: (failure) => dispatch({ type: 'recordFailed', id, failure }),
                }));
            },
            closeDrawer(): void {
                requests.drawer.cancel();
                dispatch({ type: 'drawerClosed' });
            },
            askDeletion: (): void => dispatch({ type: 'deletionAsked' }),
            keepHistory: (): void => dispatch({ type: 'deletionKept' }),
            deleteHistory(): void {
                const drawer = state.drawer;
                if (drawer.kind !== 'open' || (drawer.deletion.kind !== 'confirming' && drawer.deletion.kind !== 'failed')) {
                    return;
                }
                const history = historyOf(drawer.opened);
                const id = drawer.opened.detail.record.consentId;
                dispatch({ type: 'deletionRequested' });
                void requests.deletion.run((signal) => endpoints.erase(id, signal)).then((outcome) => settle(outcome, {
                    done: (deleted) => dispatch({ type: 'historyDeleted', history, deleted }),
                    failed: (failure) => dispatch(failure.kind === 'rejected' && failure.reason === TOO_LONG
                        ? { type: 'deletionTooLong' }
                        : { type: 'deletionFailed', failure }),
                }));
            },
            startExport,
            cancelExport(): void {
                const exportState = state.exports.current;
                if (exportState === null) {
                    return;
                }
                dispatch({ type: 'exportRequested' });
                void requests.exports.run((signal) => endpoints.cancelExport(exportState.id, signal)).then((outcome) => settle(outcome, {
                    done: (cancelled) => dispatch({ type: 'exportUpdated', exportState: cancelled }),
                    failed: (failure) => dispatch({ type: 'exportFailed', failure }),
                }));
            },
        };
    }, [state, endpoints, requests]);
}
