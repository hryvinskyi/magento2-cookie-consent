/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Declaration shows, and how it changes: the scope whose texts it shows, that scope's categories (loading,
 * loaded or failed), the revision, the tab, the category being edited with its draft, the change waiting for its
 * confirmation, whether a write is on its way, and what the last change came to.
 *
 * Moving a category reorders the list at once; the order the server holds is kept beside it, so a save that fails
 * puts the list back. Each move counts, and only the answer to the newest move may replace the list: an answer to an
 * older one, overtaken by another move, leaves the list as the person left it. Every event has its own handler in
 * an exhaustive map.
 */
import type { RequestFailure } from '@hryvinskyi/admin-ui';
import { draftOf, newDraft, type Draft } from '../domain/category-draft.ts';
import { inOrder, moved, orderOf, type Step } from '../domain/category-order.ts';
import type { CategoryRow, DeclarationData, Listing, Refusal, Revision, WriteAnswer } from '../domain/model.ts';

interface Remotes<T> {
    loading: Record<never, never>;
    loaded: { readonly value: T };
    failed: { readonly failure: RequestFailure };
}

export type RemoteKind = keyof Remotes<unknown>;

/** Data the page asked for: on its way, in, or refused. */
export type Remote<T, K extends RemoteKind = RemoteKind> = { [P in K]: { readonly kind: P } & Remotes<T>[P] }[K];

export const TABS = ['trackers', 'categories'] as const;
export type TabName = (typeof TABS)[number];

export interface Editing {
    readonly draft: Draft;
    /** Done was pressed: the draft's problems are shown. */
    readonly tried: boolean;
}

interface Confirmations {
    offer: { readonly code: string; readonly offered: boolean };
    add: Record<never, never>;
    delete: { readonly code: string };
}

export type ConfirmationKind = keyof Confirmations;

/** A change that asks every visitor again, waiting for the person to confirm it. */
export type Confirmation<K extends ConfirmationKind = ConfirmationKind> =
    { [P in K]: { readonly kind: P } & Confirmations[P] }[K];

interface Intents {
    offer: { readonly code: string; readonly offered: boolean };
    add: Record<never, never>;
    delete: { readonly code: string; readonly offered: boolean };
    texts: { readonly code: string };
}

/** What a write was sent to do. */
export type Intent<K extends keyof Intents = keyof Intents> = { [P in K]: { readonly kind: P } & Intents[P] }[K];

interface Outcomes {
    offered: { readonly code: string; readonly offered: boolean; readonly revision: number };
    added: { readonly code: string; readonly revision: number };
    deleted: { readonly raised: boolean; readonly revision: number };
    texts: { readonly code: string };
    refused: { readonly code: string | null; readonly refusal: Refusal };
    writeFailed: { readonly failure: RequestFailure };
    orderFailed: { readonly failure: RequestFailure };
}

export type OutcomeKind = keyof Outcomes;

/** What the last change came to, as the page says it. */
export type Outcome<K extends OutcomeKind = OutcomeKind> = { [P in K]: { readonly kind: P } & Outcomes[P] }[K];

export interface DeclarationState {
    /** 0 for the default texts, else a store view's id. */
    readonly scope: number;
    readonly categories: Remote<readonly CategoryRow[]>;
    readonly revision: Revision;
    readonly tab: TabName;
    /** The category the Trackers tab is filtered to; null for every category. */
    readonly trackerFilter: string | null;
    /** How many trackers the Trackers tab lists, once it has said; null while the page's first count stands. */
    readonly trackerCount: number | null;
    readonly editing: Editing | null;
    readonly confirm: Confirmation | null;
    /** A write is on its way: nothing else may be written until it is answered. */
    readonly busy: boolean;
    readonly outcome: Outcome | null;
    /** The order the server holds. */
    readonly savedOrder: readonly string[];
    /** How many moves the person made; the answer to an older move does not replace the list. */
    readonly moves: number;
}

interface DeclarationEvents {
    scopeChosen: { readonly scope: number };
    listingRequested: Record<never, never>;
    listingLoaded: { readonly listing: Listing };
    listingFailed: { readonly failure: RequestFailure };
    tabChosen: { readonly tab: TabName };
    trackersShown: { readonly code: string | null };
    editStarted: { readonly code: string };
    addStarted: Record<never, never>;
    draftChanged: { readonly name?: string; readonly description?: string };
    editTried: Record<never, never>;
    editClosed: Record<never, never>;
    confirmAsked: { readonly confirmation: Confirmation };
    confirmCancelled: Record<never, never>;
    refusedHere: { readonly code: string; readonly refusal: Refusal };
    writeStarted: Record<never, never>;
    written: { readonly answer: WriteAnswer; readonly intent: Intent };
    writeFailed: { readonly failure: RequestFailure };
    moved: { readonly code: string; readonly step: Step };
    orderAnswered: { readonly answer: WriteAnswer; readonly move: number };
    orderFailed: { readonly failure: RequestFailure; readonly move: number };
    revisionChanged: { readonly revision: Revision };
    trackersCounted: { readonly count: number };
    outcomeDismissed: Record<never, never>;
}

export type DeclarationEvent<K extends keyof DeclarationEvents = keyof DeclarationEvents> =
    { [P in K]: { readonly type: P } & DeclarationEvents[P] }[K];

const rowsOf = (state: DeclarationState): readonly CategoryRow[] =>
    state.categories.kind === 'loaded' ? state.categories.value : [];

const loaded = (rows: readonly CategoryRow[]): Remote<readonly CategoryRow[]> => ({ kind: 'loaded', value: rows });

/** The state with the server's list and revision in place. */
const withListing = (state: DeclarationState, listing: Listing): DeclarationState => ({
    ...state,
    categories: loaded(listing.categories),
    revision: listing.revision,
    savedOrder: orderOf(listing.categories),
});

/** What a write that was not refused came to. */
const outcomes: { [K in keyof Intents]: (intent: Intent<K>, answer: WriteAnswer) => Outcome } = {
    offer: (intent, answer) => ({ kind: 'offered', code: intent.code, offered: intent.offered, revision: answer.revision.current }),
    add: (_intent, answer) => ({ kind: 'added', code: answer.code ?? '', revision: answer.revision.current }),
    delete: (intent, answer) => ({ kind: 'deleted', raised: intent.offered, revision: answer.revision.current }),
    texts: (intent) => ({ kind: 'texts', code: intent.code }),
};

function outcomeOf<K extends keyof Intents>(intent: Intent<K>, answer: WriteAnswer): Outcome {
    return outcomes[intent.kind](intent, answer);
}

/** Whether a write leaves the editor open: a refusal does, so the person can fix what was refused. */
const keepsEditing = (answer: WriteAnswer, intent: Intent): boolean => answer.refused !== null || intent.kind === 'offer';

const handlers: { [K in keyof DeclarationEvents]: (state: DeclarationState, event: DeclarationEvent<K>) => DeclarationState } = {
    scopeChosen: (state, event) => ({
        ...state,
        scope: event.scope,
        categories: { kind: 'loading' },
        editing: null,
        confirm: null,
        outcome: null,
    }),
    listingRequested: (state) => ({ ...state, categories: { kind: 'loading' } }),
    listingLoaded: (state, event) => withListing(state, event.listing),
    listingFailed: (state, event) => ({ ...state, categories: { kind: 'failed', failure: event.failure } }),
    tabChosen: (state, event) => ({ ...state, tab: event.tab, trackerFilter: event.tab === 'trackers' ? state.trackerFilter : null }),
    trackersShown: (state, event) => ({ ...state, tab: 'trackers', trackerFilter: event.code }),
    editStarted: (state, event) => {
        const row = rowsOf(state).find((candidate) => candidate.code === event.code);
        return row === undefined
            ? state
            : { ...state, editing: { draft: draftOf(row, state.scope), tried: false }, confirm: null, outcome: null };
    },
    addStarted: (state) => ({ ...state, editing: { draft: newDraft(), tried: false }, confirm: null, outcome: null }),
    draftChanged: (state, event) => (state.editing === null ? state : {
        ...state,
        editing: {
            ...state.editing,
            draft: {
                ...state.editing.draft,
                name: event.name ?? state.editing.draft.name,
                description: event.description ?? state.editing.draft.description,
            },
        },
    }),
    editTried: (state) => (state.editing === null ? state : { ...state, editing: { ...state.editing, tried: true } }),
    editClosed: (state) => ({ ...state, editing: null, confirm: null }),
    confirmAsked: (state, event) => ({ ...state, confirm: event.confirmation, outcome: null }),
    confirmCancelled: (state) => ({ ...state, confirm: null }),
    refusedHere: (state, event) => ({ ...state, confirm: null, outcome: { kind: 'refused', code: event.code, refusal: event.refusal } }),
    writeStarted: (state) => ({ ...state, busy: true, confirm: null, outcome: null }),
    written: (state, event) => ({
        ...withListing(state, event.answer),
        busy: false,
        editing: keepsEditing(event.answer, event.intent) ? state.editing : null,
        outcome: event.answer.refused === null
            ? outcomeOf(event.intent, event.answer)
            : { kind: 'refused', code: event.answer.code ?? codeOf(event.intent), refusal: event.answer.refused },
    }),
    writeFailed: (state, event) => ({ ...state, busy: false, outcome: { kind: 'writeFailed', failure: event.failure } }),
    moved: (state, event) => {
        const rows = rowsOf(state);
        const next = moved(rows, event.code, event.step);
        return next === rows ? state : { ...state, categories: loaded(next), moves: state.moves + 1, outcome: null };
    },
    orderAnswered: (state, event) => {
        if (event.move !== state.moves) {
            return { ...state, savedOrder: orderOf(event.answer.categories) };
        }
        return event.answer.refused === null
            ? withListing(state, event.answer)
            : {
                ...withListing(state, event.answer),
                outcome: { kind: 'refused', code: null, refusal: event.answer.refused },
            };
    },
    orderFailed: (state, event) => (event.move !== state.moves ? state : {
        ...state,
        categories: loaded(inOrder(rowsOf(state), state.savedOrder)),
        outcome: { kind: 'orderFailed', failure: event.failure },
    }),
    revisionChanged: (state, event) => ({ ...state, revision: event.revision }),
    trackersCounted: (state, event) => (state.trackerCount === event.count ? state : { ...state, trackerCount: event.count }),
    outcomeDismissed: (state) => ({ ...state, outcome: null }),
};

/** The code a write was about; null for a new category. */
function codeOf(intent: Intent): string | null {
    return 'code' in intent ? intent.code : null;
}

export function reduceDeclaration<K extends keyof DeclarationEvents>(
    state: DeclarationState,
    event: DeclarationEvent<K>,
): DeclarationState {
    return handlers[event.type](state, event);
}

/** The reducer the page's hook holds: every event of the page. */
export const declarationReducer = (state: DeclarationState, event: DeclarationEvent): DeclarationState =>
    reduceDeclaration(state, event);

/** The page as printed: the default texts, their categories already in. */
export function initialDeclaration(data: DeclarationData, tab: TabName): DeclarationState {
    return {
        scope: 0,
        categories: loaded(data.categories),
        revision: data.revision,
        tab,
        trackerFilter: null,
        trackerCount: null,
        editing: null,
        confirm: null,
        busy: false,
        outcome: null,
        savedOrder: orderOf(data.categories),
        moves: 0,
    };
}
