/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Binds the Blocking rules page's state to its endpoints.
 *
 * - The category and the switch of a row change at once and are sent at once; a failed write puts the row back, says
 *   why under it, and re-reads the list, since a write that timed out may have been stored all the same; when that
 *   read fails too, the page does not know what is stored and says so, with *Try again*.
 * - Saving or deleting in the drawer sends once and waits: a refusal or a failure stays in the drawer, which stays
 *   open; a save or delete that went through closes it. Each write's answer is the list after it, so what the page
 *   shows (the hosts without a rule among it) is what the server holds.
 * - One write is on its way at a time; a change asked while one is, is not sent.
 * - *Try again* reads the list again; a newer read aborts the one before it.
 *
 * Leaving the page aborts every request.
 */
import { useEffect, useMemo, useReducer, useRef } from 'preact/hooks';
import type { Logger } from '@hryvinskyi/admin-ui';
import { createLatestRequest, settle } from '../../shared/latest-request.ts';
import type { RulesEndpoints } from '../adapters/rules-endpoints.ts';
import type { RulesData, Rule, UncoveredHost, WriteAnswer } from '../domain/model.ts';
import {
    blankDraft,
    bodyOf,
    draftOf,
    hostDraft,
    problemOf,
    type Draft,
} from '../domain/rule-draft.ts';
import { nameOf } from '../domain/rule-view.ts';
import {
    initialRules,
    listingIn,
    rulesReducer,
    type InlineChange,
    type Intent,
    type RulesState,
    type Writing,
} from './rules-state.ts';

export interface RulesControls {
    readonly state: RulesState;
    retry(): void;
    openRule(rule: Rule): void;
    openNew(): void;
    openForHost(host: UncoveredHost): void;
    changeDraft(draft: Draft): void;
    closeDrawer(): void;
    /** Save: sends the draft, or shows what is wrong with it. */
    save(): void;
    askDelete(): void;
    keepRule(): void;
    deleteRule(): void;
    toggle(rule: Rule, on: boolean): void;
    changeCategory(rule: Rule, category: string): void;
    dismissToast(): void;
    dismissProblem(): void;
}

export function useRules(endpoints: RulesEndpoints, data: RulesData, logger: Logger): RulesControls {
    const [state, dispatch] = useReducer(rulesReducer, data, initialRules);
    // Set the moment a write starts, before the next render shows it: a second press in between is not sent.
    const sending = useRef(false);
    const requests = useMemo(() => {
        const report = (error: unknown): void => logger.error('A Blocking rules request failed.', error);
        return { read: createLatestRequest(report), write: createLatestRequest(report) };
    }, [logger]);
    useEffect(() => () => {
        requests.read.cancel();
        requests.write.cancel();
    }, [requests]);

    return useMemo(() => {
        const refresh = (): void => {
            void requests.read.run((signal) => endpoints.list(signal)).then((outcome) => settle(outcome, {
                done: (listing) => dispatch({ type: 'listingRefreshed', listing }),
                failed: (failure) => dispatch({ type: 'listingFailed', failure }),
            }));
        };
        const send = (intent: Intent, work: (signal: AbortSignal) => Promise<WriteAnswer>): void => {
            sending.current = true;
            void requests.write.run(work).then((outcome) => {
                sending.current = false;
                settle(outcome, {
                    done: (answer) => dispatch({ type: 'written', answer, intent }),
                    failed: (failure) => {
                        dispatch({ type: 'writeFailed', failure, intent });
                        if (intent.kind === 'toggle' || intent.kind === 'category') {
                            refresh();
                        }
                    },
                });
            });
        };
        const startInline = (rule: Rule, change: InlineChange, kind: 'toggle' | 'category'): boolean => {
            const listing = listingIn(state);
            if (sending.current || listing === null) {
                return false;
            }
            const writing: Writing = { kind, id: rule.id, previous: listing };
            dispatch({ type: 'inlineChanged', id: rule.id, change, writing });
            return true;
        };
        return {
            state,
            retry(): void {
                dispatch({ type: 'listingRequested' });
                void requests.read.run((signal) => endpoints.list(signal)).then((outcome) => settle(outcome, {
                    done: (listing) => dispatch({ type: 'listingLoaded', listing }),
                    failed: (failure) => dispatch({ type: 'listingFailed', failure }),
                }));
            },
            openRule: (rule: Rule): void => dispatch({ type: 'drawerOpened', draft: draftOf(rule) }),
            openNew(): void {
                const listing = listingIn(state);
                if (listing !== null) {
                    dispatch({ type: 'drawerOpened', draft: blankDraft(listing.categories) });
                }
            },
            openForHost(host: UncoveredHost): void {
                const listing = listingIn(state);
                if (listing !== null) {
                    dispatch({ type: 'drawerOpened', draft: hostDraft(host, listing.categories) });
                }
            },
            changeDraft: (draft: Draft): void => dispatch({ type: 'draftChanged', draft }),
            closeDrawer: (): void => dispatch({ type: 'drawerClosed' }),
            save(): void {
                const drawer = state.drawer;
                if (drawer === null || sending.current) {
                    return;
                }
                if (problemOf(drawer.draft) !== null) {
                    dispatch({ type: 'saveTried' });
                    return;
                }
                dispatch({ type: 'writeStarted', writing: { kind: 'save' } });
                send({ kind: 'save', draft: drawer.draft }, (signal) => endpoints.save(bodyOf(drawer.draft), signal));
            },
            askDelete: (): void => dispatch({ type: 'deleteAsked' }),
            keepRule: (): void => dispatch({ type: 'deleteKept' }),
            deleteRule(): void {
                const drawer = state.drawer;
                const listing = listingIn(state);
                const id = drawer?.draft.id ?? null;
                if (drawer === null || listing === null || id === null || sending.current) {
                    return;
                }
                const rule = listing.rules.find((candidate) => candidate.id === id);
                const name = rule === undefined ? nameOf({ label: drawer.draft.label, patterns: drawer.draft.patterns }) : nameOf(rule);
                dispatch({ type: 'writeStarted', writing: { kind: 'delete' } });
                send({ kind: 'delete', id, name }, (signal) => endpoints.remove(id, signal));
            },
            toggle(rule: Rule, on: boolean): void {
                if (startInline(rule, { active: on }, 'toggle')) {
                    send({ kind: 'toggle', id: rule.id }, (signal) => endpoints.toggle(rule.id, on, signal));
                }
            },
            changeCategory(rule: Rule, category: string): void {
                if (startInline(rule, { category }, 'category')) {
                    send({ kind: 'category', id: rule.id }, (signal) => endpoints.changeCategory(rule.id, category, signal));
                }
            },
            dismissToast: (): void => dispatch({ type: 'toastDismissed' }),
            dismissProblem: (): void => dispatch({ type: 'rowProblemDismissed' }),
        };
    }, [state, endpoints, requests]);
}
