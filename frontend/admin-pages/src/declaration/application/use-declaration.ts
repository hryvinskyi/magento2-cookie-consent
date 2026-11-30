/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Binds the Declaration's state to its endpoints.
 *
 * - Picking a scope reloads its categories; a newer pick aborts the read before it, so a slow answer for an earlier
 *   pick never replaces the latest one.
 * - A change that asks every visitor again — offering a category or not, adding one, deleting an offered one — waits
 *   for the person's confirmation before it is sent. One write is on its way at a time; a failed one reloads the list,
 *   since a write that timed out may have been stored all the same.
 * - A move reorders the list at once and is saved after a short pause, so a few quick moves are one save; a failed
 *   save puts the order back.
 * - A delete of a category that trackers or rules still name is refused here, with the counts the list holds, and
 *   never sent: the server would refuse it the same way.
 *
 * Leaving the page aborts every request and the pending save of the order.
 */
import { useEffect, useMemo, useReducer, useRef } from 'preact/hooks';
import type { Logger } from '@hryvinskyi/admin-ui';
import { createLatestRequest, settle } from '../../shared/latest-request.ts';
import type { DeclarationEndpoints } from '../adapters/declaration-endpoints.ts';
import { canSend, problemsOf } from '../domain/category-draft.ts';
import { orderOf, type Step } from '../domain/category-order.ts';
import type { CategoryRow, DeclarationData, Revision, WriteAnswer } from '../domain/model.ts';
import {
    declarationReducer,
    initialDeclaration,
    type Confirmation,
    type ConfirmationKind,
    type DeclarationState,
    type Intent,
    type TabName,
} from './declaration-state.ts';

/** How long the page waits after a move before it saves the order, in milliseconds. */
export const ORDER_DELAY_MS = 600;

export interface DeclarationControls {
    readonly state: DeclarationState;
    chooseScope(scope: number): void;
    retry(): void;
    chooseTab(tab: TabName): void;
    showTrackers(code: string | null): void;
    startEdit(code: string): void;
    startAdd(): void;
    changeDraft(change: { readonly name?: string; readonly description?: string }): void;
    closeEdit(): void;
    /** Done: save the draft, or show what is wrong with it; a new category asks for confirmation first. */
    finishEdit(): void;
    askOffered(code: string, offered: boolean): void;
    askDelete(code: string): void;
    confirm(): void;
    cancelConfirm(): void;
    move(code: string, step: Step): void;
    dismiss(): void;
    /** Takes a revision another part of the page learnt, so the header shows it. */
    revisionChanged(revision: Revision): void;
    /** Takes the number of trackers the Trackers tab lists, so the tab shows it. */
    trackersCounted(count: number): void;
}

export interface DeclarationOptions {
    readonly orderDelayMs?: number | undefined;
    readonly firstTab: TabName;
}

const rowOf = (state: DeclarationState, code: string): CategoryRow | undefined =>
    state.categories.kind === 'loaded' ? state.categories.value.find((row) => row.code === code) : undefined;

export function useDeclaration(
    endpoints: DeclarationEndpoints,
    data: DeclarationData,
    logger: Logger,
    options: DeclarationOptions,
): DeclarationControls {
    const [state, dispatch] = useReducer(declarationReducer, data, (first) => initialDeclaration(first, options.firstTab));
    const latest = useRef(state);
    latest.current = state;
    const orderTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
    const delay = options.orderDelayMs ?? ORDER_DELAY_MS;
    const requests = useMemo(() => {
        const report = (error: unknown): void => logger.error('A Declaration request failed.', error);
        return { read: createLatestRequest(report), write: createLatestRequest(report), order: createLatestRequest(report) };
    }, [logger]);
    useEffect(() => () => {
        if (orderTimer.current !== null) {
            clearTimeout(orderTimer.current);
        }
        requests.read.cancel();
        requests.write.cancel();
        requests.order.cancel();
    }, [requests]);

    return useMemo(() => {
        const load = (scope: number): void => {
            void requests.read.run((signal) => endpoints.categories(scope, signal)).then((outcome) => settle(outcome, {
                done: (listing) => dispatch({ type: 'listingLoaded', listing }),
                failed: (failure) => dispatch({ type: 'listingFailed', failure }),
            }));
        };
        const write = (intent: Intent, send: (signal: AbortSignal) => Promise<WriteAnswer>): void => {
            const scope = latest.current.scope;
            dispatch({ type: 'writeStarted' });
            void requests.write.run(send).then((outcome) => settle(outcome, {
                done: (answer) => dispatch({ type: 'written', answer, intent }),
                failed: (failure) => {
                    dispatch({ type: 'writeFailed', failure });
                    load(scope);
                },
            }));
        };
        const saveOrder = (): void => {
            orderTimer.current = null;
            const { scope, moves } = latest.current;
            const codes = latest.current.categories.kind === 'loaded' ? orderOf(latest.current.categories.value) : [];
            void requests.order.run((signal) => endpoints.reorder(scope, codes, signal)).then((outcome) => settle(outcome, {
                done: (answer) => dispatch({ type: 'orderAnswered', answer, move: moves }),
                failed: (failure) => dispatch({ type: 'orderFailed', failure, move: moves }),
            }));
        };
        const sends: { [K in ConfirmationKind]: (confirmation: Confirmation<K>, current: DeclarationState) => void } = {
            offer: (confirmation, current) => write(
                { kind: 'offer', code: confirmation.code, offered: confirmation.offered },
                (signal) => endpoints.offered(current.scope, confirmation.code, confirmation.offered, signal),
            ),
            add: (_confirmation, current) => {
                if (current.editing !== null) {
                    const { name, description } = current.editing.draft;
                    write({ kind: 'add' }, (signal) => endpoints.add(current.scope, name, description, signal));
                }
            },
            delete: (confirmation, current) => write(
                { kind: 'delete', code: confirmation.code, offered: rowOf(current, confirmation.code)?.offered ?? false },
                (signal) => endpoints.remove(current.scope, confirmation.code, signal),
            ),
        };
        const send = <K extends ConfirmationKind>(confirmation: Confirmation<K>, current: DeclarationState): void =>
            sends[confirmation.kind](confirmation, current);
        return {
            state,
            chooseScope(scope: number): void {
                dispatch({ type: 'scopeChosen', scope });
                load(scope);
            },
            retry(): void {
                dispatch({ type: 'listingRequested' });
                load(state.scope);
            },
            chooseTab: (tab: TabName): void => dispatch({ type: 'tabChosen', tab }),
            showTrackers: (code: string | null): void => dispatch({ type: 'trackersShown', code }),
            startEdit: (code: string): void => dispatch({ type: 'editStarted', code }),
            startAdd: (): void => dispatch({ type: 'addStarted' }),
            changeDraft: (change): void => dispatch({ type: 'draftChanged', ...change }),
            closeEdit: (): void => dispatch({ type: 'editClosed' }),
            finishEdit(): void {
                const editing = state.editing;
                if (editing === null || state.busy) {
                    return;
                }
                if (!canSend(problemsOf(editing.draft, state.scope, data.limits))) {
                    dispatch({ type: 'editTried' });
                    return;
                }
                if (editing.draft.isNew) {
                    dispatch({ type: 'confirmAsked', confirmation: { kind: 'add' } });
                    return;
                }
                const { code, name, description } = editing.draft;
                write({ kind: 'texts', code }, (signal) => endpoints.texts(state.scope, code, name, description, signal));
            },
            askOffered: (code: string, offered: boolean): void =>
                dispatch({ type: 'confirmAsked', confirmation: { kind: 'offer', code, offered } }),
            askDelete(code: string): void {
                const row = rowOf(state, code);
                if (row !== undefined && row.trackers + row.rules > 0) {
                    dispatch({ type: 'refusedHere', code, refusal: { reason: 'in_use', trackers: row.trackers, rules: row.rules } });
                    return;
                }
                dispatch({ type: 'confirmAsked', confirmation: { kind: 'delete', code } });
            },
            confirm(): void {
                if (!state.busy && state.confirm !== null) {
                    send(state.confirm, state);
                }
            },
            cancelConfirm: (): void => dispatch({ type: 'confirmCancelled' }),
            move(code: string, step: Step): void {
                dispatch({ type: 'moved', code, step });
                if (orderTimer.current !== null) {
                    clearTimeout(orderTimer.current);
                }
                orderTimer.current = setTimeout(saveOrder, delay);
            },
            dismiss: (): void => dispatch({ type: 'outcomeDismissed' }),
            revisionChanged: (revision: Revision): void => dispatch({ type: 'revisionChanged', revision }),
            trackersCounted: (count: number): void => dispatch({ type: 'trackersCounted', count }),
        };
    }, [state, endpoints, requests, data.limits, delay]);
}
