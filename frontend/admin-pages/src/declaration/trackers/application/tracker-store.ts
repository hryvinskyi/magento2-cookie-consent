/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The state the change strip and the Trackers tab share, and the requests that move it. The strip sits above the
 * tabs and the tab's panel is drawn only while its tab is open, so neither can hold the state: it lives here, and
 * each reads it through `useTrackers`.
 *
 * - The page tells the store the scope and revision it shows (`sync`): a new scope reloads the trackers, a new
 *   revision reloads what changed since it. A newer read aborts the one before it, so a slow answer never replaces
 *   the latest one.
 * - One write is on its way at a time. A refused write keeps the drawer open on the draft; a write that failed
 *   reloads the list, since one that timed out may have been stored all the same.
 * - A draft that is missing its name or category is not sent: the drawer shows what is wrong.
 * - Text help fills the draft only; nothing is stored until the draft is saved. A translation asks for the
 *   purpose and, where the default texts say how long it is kept, that too, and stops at the first answer that gives
 *   no text.
 * - *Ask everyone again* waits for its confirmation, raises from the revision the page showed, and answers the
 *   revision that holds now, which the caller hands to the page.
 *
 * `dispose` aborts every request when the page goes away.
 */
import type { Logger } from '@hryvinskyi/admin-ui';
import { createLatestRequest, settle, type LatestRequest, type Outcome } from '../../../shared/latest-request.ts';
import type { HelpAction } from '../../../shared/domain/text-help.ts';
import type { DeclarationEndpoints } from '../../adapters/declaration-endpoints.ts';
import type { Revision } from '../../domain/model.ts';
import type { TrackerEndpoints } from '../adapters/tracker-endpoints.ts';
import { canSend, problemsOf, referenceOf, type TrackerDraft } from '../domain/tracker-draft.ts';
import type { Filter } from '../domain/tracker-listing.ts';
import { actionFor } from '../domain/help-action.ts';
import type { HelpAnswer, TrackerListing, TrackerRow, TrackerWriteAnswer } from '../domain/tracker-model.ts';
import {
    initialTrackers,
    trackersReducer,
    type DraftChange,
    type Intent,
    type OpenDrawer,
    type Start,
    type TrackersEvent,
    type TrackersState,
} from './tracker-state.ts';

export interface TrackerStore {
    state(): TrackersState;
    /** Calls the listener with every new state; returns the way to stop. */
    subscribe(listener: (state: TrackersState) => void): () => void;
    /** Takes the scope and revision the page shows; loads what is not loaded for them. */
    sync(scope: number, revision: number): void;
    retry(): void;
    chooseFilter(filter: Filter): void;
    /** Shows exactly this chip's trackers, the search emptied. */
    showFilter(filter: Filter): void;
    typeQuery(query: string): void;
    toggleGroup(code: string): void;
    clearView(): void;
    open(id: number): void;
    add(): void;
    close(): void;
    change(change: DraftChange): void;
    save(): void;
    askRemoval(): void;
    keepTracker(): void;
    remove(): void;
    /** Asks text help for the drawer's purpose: a suggestion in the default texts, a translation in a store view. */
    help(): void;
    discardHelp(): void;
    askRaise(): void;
    cancelRaise(): void;
    /** Raises the revision from the one seen; answers the revision after it, or null when it failed. */
    raise(seen: number): Promise<Revision | null>;
    dismiss(): void;
    dispose(): void;
}

export interface TrackerPorts {
    readonly endpoints: TrackerEndpoints;
    readonly raise: DeclarationEndpoints['raise'];
    readonly logger: Logger;
}

const rowsOf = (state: TrackersState): readonly TrackerRow[] => (state.listing.kind === 'loaded' ? state.listing.value.trackers : []);

const openDrawer = (state: TrackersState): OpenDrawer | null => (state.drawer.kind === 'open' ? state.drawer : null);

export function createTrackerStore(ports: TrackerPorts, start: Start): TrackerStore {
    let state = initialTrackers(start);
    let requested: { readonly scope: number; readonly revision: number } | null = null;
    const listeners = new Set<(next: TrackersState) => void>();
    const report = (error: unknown): void => ports.logger.error('A Trackers request failed.', error);
    const requests: { readonly [name in 'read' | 'write' | 'help' | 'raise']: LatestRequest } = {
        read: createLatestRequest(report),
        write: createLatestRequest(report),
        help: createLatestRequest(report),
        raise: createLatestRequest(report),
    };

    const dispatch = (event: TrackersEvent): void => {
        state = trackersReducer(state, event);
        listeners.forEach((listener) => listener(state));
    };

    const load = (): void => {
        const { scope } = state;
        void requests.read.run((signal) => ports.endpoints.list(scope, signal)).then((outcome) => settle(outcome, {
            done: (listing: TrackerListing) => dispatch({ type: 'listingLoaded', listing }),
            failed: (failure) => dispatch({ type: 'listingFailed', failure }),
        }));
    };

    const write = (intent: Intent, send: (signal: AbortSignal) => Promise<TrackerWriteAnswer>): void => {
        dispatch({ type: 'writeStarted' });
        void requests.write.run(send).then((outcome) => settle(outcome, {
            done: (answer) => dispatch({ type: 'written', answer, intent }),
            failed: (failure) => {
                dispatch({ type: 'writeFailed', failure });
                load();
            },
        }));
    };

    /** Asks text help for the drawer's purpose and, in a translation, how long it is kept. */
    const ask = (drawer: OpenDrawer, action: HelpAction): Promise<Outcome<HelpAnswer>> => {
        const { scope } = state;
        const row = rowsOf(state).find((candidate) => candidate.id === drawer.draft.id) ?? null;
        const reference = referenceOf(row);
        if (action === 'suggest') {
            return requests.help.run((signal) => ports.endpoints.suggest({
                scope,
                name: drawer.draft.pattern.trim(),
                kind: drawer.draft.kind,
                provider: drawer.draft.provider.trim(),
                category: drawer.draft.category,
                purpose: scope === 0 ? drawer.draft.purpose.trim() : reference.purpose,
            }, signal));
        }
        return requests.help.run(async (signal) => {
            const purpose = await ports.endpoints.translate({ text: reference.purpose, kind: 'purpose', from: 0, to: scope }, signal);
            if (purpose.outcome !== 'answered' || row === null || row.followsLifetime || reference.retention === '') {
                return purpose;
            }
            const retention = await ports.endpoints.translate({ text: reference.retention, kind: 'retention', from: 0, to: scope }, signal);
            return retention.outcome === 'answered' ? { ...purpose, retention: retention.text } : retention;
        });
    };

    const store: TrackerStore = {
        state: () => state,
        subscribe(listener): () => void {
            listeners.add(listener);
            return () => {
                listeners.delete(listener);
            };
        },
        sync(scope, revision): void {
            if (requested?.scope === scope && requested.revision === revision) {
                return;
            }
            requested = { scope, revision };
            if (scope !== state.scope) {
                dispatch({ type: 'scopeSet', scope });
            }
            load();
        },
        retry(): void {
            dispatch({ type: 'listingRequested' });
            load();
        },
        chooseFilter: (filter): void => dispatch({ type: 'filterChosen', filter }),
        showFilter: (filter): void => dispatch({ type: 'filterShown', filter }),
        typeQuery: (query): void => dispatch({ type: 'queryTyped', query }),
        toggleGroup: (code): void => dispatch({ type: 'groupToggled', code }),
        clearView: (): void => dispatch({ type: 'viewCleared' }),
        open: (id): void => dispatch({ type: 'drawerOpened', id }),
        add: (): void => dispatch({ type: 'addOpened' }),
        close: (): void => dispatch({ type: 'drawerClosed' }),
        change: (change): void => dispatch({ type: 'draftChanged', change }),
        save(): void {
            const drawer = openDrawer(state);
            if (drawer === null || state.busy) {
                return;
            }
            const draft: TrackerDraft = drawer.draft;
            if (!canSend(problemsOf(draft, rowsOf(state)))) {
                dispatch({ type: 'saveTried' });
                return;
            }
            const { scope } = state;
            write(
                { kind: draft.id === null ? 'add' : 'edit', pattern: draft.pattern.trim() },
                (signal) => ports.endpoints.save(scope, draft, signal),
            );
        },
        askRemoval: (): void => dispatch({ type: 'removalAsked' }),
        keepTracker: (): void => dispatch({ type: 'removalKept' }),
        remove(): void {
            const drawer = openDrawer(state);
            if (drawer === null || state.busy || !drawer.confirmingRemoval || drawer.draft.id === null) {
                return;
            }
            const { scope } = state;
            const id = drawer.draft.id;
            write({ kind: 'remove', pattern: drawer.draft.pattern }, (signal) => ports.endpoints.remove(scope, id, signal));
        },
        help(): void {
            const drawer = openDrawer(state);
            if (drawer === null || drawer.help.kind === 'busy') {
                return;
            }
            const row = rowsOf(state).find((candidate) => candidate.id === drawer.draft.id) ?? null;
            const action = actionFor(state.scope, referenceOf(row).purpose);
            if (action === 'suggest' && drawer.draft.pattern.trim() === '') {
                dispatch({ type: 'saveTried' });
                return;
            }
            dispatch({ type: 'helpStarted', action });
            void ask(drawer, action).then((outcome) => settle(outcome, {
                done: (answer) => dispatch({ type: 'helpAnswered', action, answer }),
                failed: (failure) => dispatch({ type: 'helpFailed', failure }),
            }));
        },
        discardHelp: (): void => dispatch({ type: 'helpDiscarded' }),
        askRaise: (): void => dispatch({ type: 'raiseAsked' }),
        cancelRaise: (): void => dispatch({ type: 'raiseCancelled' }),
        async raise(seen): Promise<Revision | null> {
            if (state.raise === 'raising') {
                return null;
            }
            dispatch({ type: 'raiseStarted' });
            const outcome = await requests.raise.run((signal) => ports.raise(seen, signal));
            let revision: Revision | null = null;
            settle(outcome, {
                done: (answer) => {
                    revision = answer.revision;
                    dispatch({ type: 'raiseDone', revision: answer.revision.current });
                },
                failed: (failure) => dispatch({ type: 'raiseFailed', failure }),
            });
            return revision;
        },
        dismiss: (): void => dispatch({ type: 'outcomeDismissed' }),
        dispose(): void {
            Object.values(requests).forEach((request) => request.cancel());
            listeners.clear();
        },
    };
    return store;
}
