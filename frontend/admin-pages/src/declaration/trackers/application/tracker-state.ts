/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Trackers tab and the change strip show, and how it changes: the scope whose texts they show, that scope's
 * trackers (loading, loaded or failed), the chips and the search, the groups folded, the drawer with its draft and
 * its text help, whether a write or the raise is on its way, and what the last change came to.
 *
 * The drawer is a machine of its own: closed, or open on a draft with what is wrong with it, the refusal the server
 * answered, whether a removal waits for its confirmation, and where text help stands. A suggestion or translation
 * fills the draft's empty fields and keeps what the fields held before, so *Discard* puts them back; typing in the
 * purpose ends it. Every event has its own handler in an exhaustive map.
 */
import type { RequestFailure } from '@hryvinskyi/admin-ui';
import type { HelpAction } from '../../../shared/domain/text-help.ts';
import type { Remote } from '../../application/declaration-state.ts';
import { draftOf, newDraft, type TrackerDraft } from '../domain/tracker-draft.ts';
import type { Filter } from '../domain/tracker-listing.ts';
import type {
    HelpAnswer,
    HelpOutcome,
    TrackerListing,
    TrackerRefusal,
    TrackerWriteAnswer,
} from '../domain/tracker-model.ts';

/** The fields of a draft a person can change. */
export type DraftChange = Partial<Pick<TrackerDraft, 'pattern' | 'kind' | 'category' | 'provider' | 'providerUrl' | 'purpose' | 'retention'>>;

/** What the fields held before a suggestion or translation filled them. */
export type DraftWords = Pick<TrackerDraft, 'category' | 'provider' | 'providerUrl' | 'purpose' | 'retention'>;

interface Helps {
    idle: Record<never, never>;
    busy: { readonly action: HelpAction };
    /** An answer is in the draft, marked as text help's until the purpose is edited; `before` is what it replaced. */
    applied: { readonly action: HelpAction; readonly before: DraftWords };
    /** Text help gave no text: its reason, if it gave one. */
    unanswered: { readonly outcome: HelpOutcome; readonly reason: string };
    failed: { readonly failure: RequestFailure };
}

export type HelpKind = keyof Helps;
export type HelpState<K extends HelpKind = HelpKind> = { [P in K]: { readonly kind: P } & Helps[P] }[K];

export interface OpenDrawer {
    readonly kind: 'open';
    readonly draft: TrackerDraft;
    /** *Add to the declaration* or *Save* was pressed: the draft's problems are shown. */
    readonly tried: boolean;
    /** The server's refusal of the last save; cleared by the next change. */
    readonly refusal: TrackerRefusal | null;
    /** *Remove* was pressed: it waits for the confirmation. */
    readonly confirmingRemoval: boolean;
    readonly help: HelpState;
}

export type DrawerState = { readonly kind: 'closed' } | OpenDrawer;

/** Whether the strip's *Ask everyone again* waits for its confirmation, or is on its way. */
export type RaiseState = 'idle' | 'confirming' | 'raising';

interface Intents {
    add: { readonly pattern: string };
    edit: { readonly pattern: string };
    remove: { readonly pattern: string };
}

/** What a write was sent to do. */
export type Intent<K extends keyof Intents = keyof Intents> = { [P in K]: { readonly kind: P } & Intents[P] }[K];

interface Outcomes {
    added: { readonly pattern: string };
    saved: { readonly pattern: string };
    removed: { readonly pattern: string };
    raised: { readonly revision: number };
    writeFailed: { readonly failure: RequestFailure };
    raiseFailed: { readonly failure: RequestFailure };
}

export type OutcomeKind = keyof Outcomes;

/** What the last change came to, as the page says it. */
export type Outcome<K extends OutcomeKind = OutcomeKind> = { [P in K]: { readonly kind: P } & Outcomes[P] }[K];

export interface TrackersState {
    /** 0 for the default texts, else a store view's id. */
    readonly scope: number;
    readonly listing: Remote<TrackerListing>;
    readonly filter: Filter;
    readonly query: string;
    /** The codes of the categories whose group is folded. */
    readonly folded: readonly string[];
    readonly drawer: DrawerState;
    /** A write is on its way: nothing else may be written until it is answered. */
    readonly busy: boolean;
    readonly outcome: Outcome | null;
    readonly raise: RaiseState;
    /** The tracker a deep link asked for, opened once the listing is in. */
    readonly opening: number | null;
}

interface Events {
    scopeSet: { readonly scope: number };
    listingRequested: Record<never, never>;
    listingLoaded: { readonly listing: TrackerListing };
    listingFailed: { readonly failure: RequestFailure };
    filterChosen: { readonly filter: Filter };
    filterShown: { readonly filter: Filter };
    queryTyped: { readonly query: string };
    groupToggled: { readonly code: string };
    viewCleared: Record<never, never>;
    drawerOpened: { readonly id: number };
    addOpened: Record<never, never>;
    drawerClosed: Record<never, never>;
    draftChanged: { readonly change: DraftChange };
    saveTried: Record<never, never>;
    removalAsked: Record<never, never>;
    removalKept: Record<never, never>;
    writeStarted: Record<never, never>;
    written: { readonly answer: TrackerWriteAnswer; readonly intent: Intent };
    writeFailed: { readonly failure: RequestFailure };
    helpStarted: { readonly action: HelpAction };
    helpAnswered: { readonly action: HelpAction; readonly answer: HelpAnswer };
    helpFailed: { readonly failure: RequestFailure };
    helpDiscarded: Record<never, never>;
    raiseAsked: Record<never, never>;
    raiseCancelled: Record<never, never>;
    raiseStarted: Record<never, never>;
    raiseDone: { readonly revision: number };
    raiseFailed: { readonly failure: RequestFailure };
    outcomeDismissed: Record<never, never>;
}

export type TrackersEvent<K extends keyof Events = keyof Events> = { [P in K]: { readonly type: P } & Events[P] }[K];

const loaded = (listing: TrackerListing): Remote<TrackerListing> => ({ kind: 'loaded', value: listing });

const rowsOf = (state: TrackersState): TrackerListing['trackers'] => (state.listing.kind === 'loaded' ? state.listing.value.trackers : []);

const closed: DrawerState = { kind: 'closed' };

const opened = (draft: TrackerDraft): OpenDrawer => ({
    kind: 'open',
    draft,
    tried: false,
    refusal: null,
    confirmingRemoval: false,
    help: { kind: 'idle' },
});

/** The drawer, when it is open; the handlers of an open drawer leave a closed one as it is. */
const withDrawer = (state: TrackersState, change: (drawer: OpenDrawer) => OpenDrawer): TrackersState =>
    state.drawer.kind === 'open' ? { ...state, drawer: change(state.drawer) } : state;

const wordsOf = (draft: TrackerDraft): DraftWords => ({
    category: draft.category,
    provider: draft.provider,
    providerUrl: draft.providerUrl,
    purpose: draft.purpose,
    retention: draft.retention,
});

/** An answer's texts in a draft: the purpose is replaced, every other field only where it is empty. */
function filled(draft: TrackerDraft, answer: HelpAnswer): TrackerDraft {
    const empty = (value: string, suggested: string): string => (value === '' && suggested !== '' ? suggested : value);
    return {
        ...draft,
        purpose: answer.text === '' ? draft.purpose : answer.text,
        category: empty(draft.category, answer.category),
        provider: empty(draft.provider, answer.provider),
        providerUrl: empty(draft.providerUrl, answer.providerUrl),
        retention: empty(draft.retention, answer.retention),
    };
}

/** What a write that was not refused came to. */
const outcomes: { [K in keyof Intents]: (intent: Intent<K>) => Outcome } = {
    add: (intent) => ({ kind: 'added', pattern: intent.pattern }),
    edit: (intent) => ({ kind: 'saved', pattern: intent.pattern }),
    remove: (intent) => ({ kind: 'removed', pattern: intent.pattern }),
};

function outcomeOf<K extends keyof Intents>(intent: Intent<K>): Outcome {
    return outcomes[intent.kind](intent);
}

const withListing = (state: TrackersState, listing: TrackerListing): TrackersState => ({ ...state, listing: loaded(listing) });

const handlers: { [K in keyof Events]: (state: TrackersState, event: TrackersEvent<K>) => TrackersState } = {
    scopeSet: (state, event) => ({ ...state, scope: event.scope, listing: { kind: 'loading' }, drawer: closed, outcome: null }),
    listingRequested: (state) => ({ ...state, listing: { kind: 'loading' } }),
    listingLoaded: (state, event) => {
        const next = withListing(state, event.listing);
        const row = state.opening === null ? undefined : event.listing.trackers.find((candidate) => candidate.id === state.opening);
        return row === undefined
            ? { ...next, opening: null }
            : { ...next, opening: null, drawer: opened(draftOf(row, state.scope)) };
    },
    listingFailed: (state, event) => ({ ...state, listing: { kind: 'failed', failure: event.failure } }),
    filterChosen: (state, event) => ({ ...state, filter: state.filter === event.filter ? 'all' : event.filter }),
    filterShown: (state, event) => ({ ...state, filter: event.filter, query: '' }),
    queryTyped: (state, event) => ({ ...state, query: event.query }),
    groupToggled: (state, event) => ({
        ...state,
        folded: state.folded.includes(event.code)
            ? state.folded.filter((code) => code !== event.code)
            : [...state.folded, event.code],
    }),
    viewCleared: (state) => ({ ...state, filter: 'all', query: '' }),
    drawerOpened: (state, event) => {
        const row = rowsOf(state).find((candidate) => candidate.id === event.id);
        return row === undefined ? state : { ...state, drawer: opened(draftOf(row, state.scope)), outcome: null };
    },
    addOpened: (state) => ({ ...state, drawer: opened(newDraft()), outcome: null }),
    drawerClosed: (state) => ({ ...state, drawer: closed }),
    draftChanged: (state, event) =>
        withDrawer(state, (drawer) => ({
            ...drawer,
            draft: { ...drawer.draft, ...event.change },
            refusal: null,
            help: event.change.purpose !== undefined && drawer.help.kind === 'applied' ? { kind: 'idle' } : drawer.help,
        })),
    saveTried: (state) => withDrawer(state, (drawer) => ({ ...drawer, tried: true })),
    removalAsked: (state) => withDrawer(state, (drawer) => ({ ...drawer, confirmingRemoval: true })),
    removalKept: (state) => withDrawer(state, (drawer) => ({ ...drawer, confirmingRemoval: false })),
    writeStarted: (state) => ({ ...state, busy: true, outcome: null }),
    written: (state, event) => {
        const next = { ...withListing(state, event.answer), busy: false };
        if (event.answer.refused !== null) {
            const refused = event.answer.refused;
            return withDrawer(next, (drawer) => ({ ...drawer, refusal: refused, confirmingRemoval: false, tried: true }));
        }
        return { ...next, drawer: closed, outcome: outcomeOf(event.intent) };
    },
    writeFailed: (state, event) => ({ ...state, busy: false, outcome: { kind: 'writeFailed', failure: event.failure } }),
    helpStarted: (state, event) => withDrawer(state, (drawer) => ({ ...drawer, help: { kind: 'busy', action: event.action } })),
    helpAnswered: (state, event) =>
        withDrawer(state, (drawer) =>
            event.answer.outcome === 'answered' && event.answer.text !== ''
                ? {
                    ...drawer,
                    draft: filled(drawer.draft, event.answer),
                    help: { kind: 'applied', action: event.action, before: wordsOf(drawer.draft) },
                }
                : {
                    ...drawer,
                    help: { kind: 'unanswered', outcome: event.answer.outcome, reason: event.answer.reason },
                },
        ),
    helpFailed: (state, event) => withDrawer(state, (drawer) => ({ ...drawer, help: { kind: 'failed', failure: event.failure } })),
    helpDiscarded: (state) =>
        withDrawer(state, (drawer) =>
            drawer.help.kind === 'applied'
                ? { ...drawer, draft: { ...drawer.draft, ...drawer.help.before }, help: { kind: 'idle' } }
                : drawer,
        ),
    raiseAsked: (state) => ({ ...state, raise: 'confirming', outcome: null }),
    raiseCancelled: (state) => ({ ...state, raise: 'idle' }),
    raiseStarted: (state) => ({ ...state, raise: 'raising', outcome: null }),
    raiseDone: (state, event) => ({ ...state, raise: 'idle', outcome: { kind: 'raised', revision: event.revision } }),
    raiseFailed: (state, event) => ({ ...state, raise: 'idle', outcome: { kind: 'raiseFailed', failure: event.failure } }),
    outcomeDismissed: (state) => ({ ...state, outcome: null }),
};

export function reduceTrackers<K extends keyof Events>(state: TrackersState, event: TrackersEvent<K>): TrackersState {
    return handlers[event.type](state, event);
}

/** The reducer the store holds: every event of the tab. */
export const trackersReducer = (state: TrackersState, event: TrackersEvent): TrackersState => reduceTrackers(state, event);

/** Where the tab starts: the scope and chip a deep link named, and the tracker it asked to open. */
export interface Start {
    readonly scope: number;
    readonly filter: Filter;
    readonly tracker: number | null;
}

export const initialTrackers = (start: Start): TrackersState => ({
    scope: start.scope,
    listing: { kind: 'loading' },
    filter: start.filter,
    query: '',
    folded: [],
    drawer: closed,
    busy: false,
    outcome: null,
    raise: 'idle',
    opening: start.tracker,
});
