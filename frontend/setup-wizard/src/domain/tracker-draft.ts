/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The shop's trackers as the wizard edits them, in three kinds:
 *
 * - **declared**: the trackers the shop declares. Their category can be changed, except for a locked one, which the
 *   tracker rules keep in the essential category.
 * - **known**: entries of the built-in catalogue no tracker declares yet. Adding one declares it, as the catalogue
 *   describes it, when everything is saved.
 * - **waiting**: names visitors' browsers met that nothing declares. Classifying one — a category and a purpose, and
 *   optionally who sets it and how long it is kept — declares it when everything is saved; until then it waits.
 *   A catalogue suggestion pre-fills a waiting name's classification without classifying it.
 *
 * Every edit is a value or a key, so a draft rebased on the server's answer keeps exactly the edits that still differ
 * from what is stored. Pure: no request, no wording.
 */
import { failure, success, type Result } from './result.ts';

export interface DeclaredTracker {
    readonly id: number;
    readonly name: string;
    /** The storage kind (`cookie`, `local_storage` …). */
    readonly kind: string;
    readonly provider: string;
    readonly purpose: string;
    readonly keptFor: string;
    readonly category: string;
    /** `built_in`, `hand`, `known`, `observed`. */
    readonly origin: string;
    /** The tracker rules keep it in the essential category: its category cannot be changed. */
    readonly locked: boolean;
    /** How long it is kept is the consent lifetime setting rather than a text (the consent cookie itself). */
    readonly followsLifetime: boolean;
}

export interface KnownTracker {
    /** `kind:pattern`. */
    readonly key: string;
    readonly name: string;
    readonly kind: string;
    readonly provider: string;
    readonly purpose: string;
    readonly keptFor: string;
    readonly category: string;
}

export interface TrackerSuggestion {
    readonly category: string;
    readonly purpose: string;
    readonly provider: string;
    readonly keptFor: string;
    /** The pattern the tracker is declared under. */
    readonly pattern: string;
}

export interface WaitingTracker {
    readonly id: number;
    readonly name: string;
    readonly kind: string;
    /** The page path it was first met on; null when the report carried none. */
    readonly seenOn: string | null;
    /** The host of the script that wrote it; null when unknown. */
    readonly initiator: string | null;
    readonly suggestion: TrackerSuggestion | null;
}

/** The trackers as stored, as the server sends them. */
export interface TrackersSlice {
    readonly declared: readonly DeclaredTracker[];
    readonly known: readonly KnownTracker[];
    /** Newest first, capped by the server. */
    readonly waiting: readonly WaitingTracker[];
    /** Every waiting name, including those past the cap. */
    readonly waitingTotal: number;
}

/** What declaring a waiting name says about it. */
export interface Classification {
    readonly category: string;
    readonly purpose: string;
    readonly provider: string;
    readonly keptFor: string;
}

export interface TrackersState {
    readonly stored: TrackersSlice;
    /** Declared trackers moved to another category, by id. */
    readonly moved: ReadonlyMap<number, string>;
    /** Known entries to declare, by key, in the catalogue's order. */
    readonly added: readonly string[];
    /** Waiting names to declare, by id. */
    readonly classified: ReadonlyMap<number, Classification>;
}

export type TrackerRefusal = 'unknown_tracker' | 'locked' | 'unknown_entry' | 'not_waiting';

export interface TrackerEdits {
    setCategory: { readonly id: number; readonly category: string };
    addKnown: { readonly key: string };
    addAllKnown: Record<never, never>;
    /** A field left out keeps the one the name holds now: its classification's, else its suggestion's. */
    classify: {
        readonly id: number;
        readonly category: string;
        readonly purpose: string;
        readonly provider?: string;
        readonly keptFor?: string;
    };
    unclassify: { readonly id: number };
}

export type TrackerEdit<K extends keyof TrackerEdits = keyof TrackerEdits> = {
    [P in K]: { readonly type: P } & TrackerEdits[P];
}[K];

const NO_CLASSIFICATION: Classification = Object.freeze({ category: '', purpose: '', provider: '', keptFor: '' });

export const trackersFrom = (stored: TrackersSlice): TrackersState => ({
    stored,
    moved: new Map(),
    added: [],
    classified: new Map(),
});

/** What a waiting name's classification starts from: its suggestion, or nothing. */
export function prefill(waiting: WaitingTracker): Classification {
    const suggestion = waiting.suggestion;
    return suggestion === null
        ? NO_CLASSIFICATION
        : {
            category: suggestion.category,
            purpose: suggestion.purpose,
            provider: suggestion.provider,
            keptFor: suggestion.keptFor,
        };
}

/** Whether a classification says exactly what the name's suggestion says. */
export function followsSuggestion(waiting: WaitingTracker, classification: Classification): boolean {
    const suggested = prefill(waiting);
    return waiting.suggestion !== null
        && suggested.category === classification.category
        && suggested.purpose === classification.purpose
        && suggested.provider === classification.provider
        && suggested.keptFor === classification.keptFor;
}

/** The category a declared tracker has in the draft. */
export const categoryOf = (state: TrackersState, tracker: DeclaredTracker): string =>
    state.moved.get(tracker.id) ?? tracker.category;

type EditHandler<K extends keyof TrackerEdits> = (
    state: TrackersState,
    edit: TrackerEdit<K>,
) => Result<TrackersState, TrackerRefusal>;

const EDITS: { readonly [K in keyof TrackerEdits]: EditHandler<K> } = {
    setCategory: (state, edit) => {
        const tracker = state.stored.declared.find((item) => item.id === edit.id);
        if (tracker === undefined) {
            return failure('unknown_tracker');
        }
        if (tracker.locked) {
            return failure('locked');
        }
        const moved = new Map(state.moved);
        if (edit.category === tracker.category) {
            moved.delete(tracker.id);
        } else {
            moved.set(tracker.id, edit.category);
        }
        return success({ ...state, moved });
    },
    addKnown: (state, edit) => {
        if (!state.stored.known.some((entry) => entry.key === edit.key)) {
            return failure('unknown_entry');
        }
        const keys = new Set([...state.added, edit.key]);
        return success({ ...state, added: state.stored.known.map((entry) => entry.key).filter((key) => keys.has(key)) });
    },
    addAllKnown: (state) => success({ ...state, added: state.stored.known.map((entry) => entry.key) }),
    classify: (state, edit) => {
        const waiting = state.stored.waiting.find((item) => item.id === edit.id);
        if (waiting === undefined) {
            return failure('not_waiting');
        }
        const now = state.classified.get(waiting.id) ?? prefill(waiting);
        const classified = new Map(state.classified);
        classified.set(waiting.id, {
            category: edit.category,
            purpose: edit.purpose,
            provider: edit.provider ?? now.provider,
            keptFor: edit.keptFor ?? now.keptFor,
        });
        return success({ ...state, classified });
    },
    unclassify: (state, edit) => {
        if (!state.stored.waiting.some((item) => item.id === edit.id)) {
            return failure('not_waiting');
        }
        const classified = new Map(state.classified);
        classified.delete(edit.id);
        return success({ ...state, classified });
    },
};

export function editTrackers<K extends keyof TrackerEdits>(
    state: TrackersState,
    edit: TrackerEdit<K>,
): Result<TrackersState, TrackerRefusal> {
    const handler: EditHandler<K> = EDITS[edit.type];
    return handler(state, edit);
}

export const isTrackersPending = (state: TrackersState): boolean =>
    state.moved.size > 0 || state.added.length > 0 || state.classified.size > 0;

export const discardTrackers = (state: TrackersState): TrackersState => trackersFrom(state.stored);

/** The save endpoint's body: every move, every addition and every classification, each list in the slice's order. */
export interface TrackerChanges {
    readonly declared: readonly { readonly id: number; readonly category: string }[];
    readonly known: readonly string[];
    readonly classify: readonly ({ readonly id: number } & Classification)[];
}

export function trackerChanges(state: TrackersState): TrackerChanges {
    return {
        declared: state.stored.declared
            .filter((tracker) => state.moved.has(tracker.id))
            .map((tracker) => ({ id: tracker.id, category: categoryOf(state, tracker) })),
        known: state.added,
        classify: state.stored.waiting.flatMap((waiting) => {
            const classification = state.classified.get(waiting.id);
            return classification === undefined ? [] : [{ id: waiting.id, ...classification }];
        }),
    };
}

/** Waiting names that still need a category: not classified, or classified without one. */
export const needingCategory = (state: TrackersState): readonly WaitingTracker[] =>
    state.stored.waiting.filter((waiting) => (state.classified.get(waiting.id)?.category ?? '') === '');

/** How many trackers the declaration holds once everything is saved. */
export const declaredAfter = (state: TrackersState): number =>
    state.stored.declared.length + state.added.length + state.classified.size;

/** Why a classification cannot be saved as it stands; the server checks every value again. */
export type TrackerProblem =
    | { readonly kind: 'category_missing'; readonly waiting: WaitingTracker }
    | { readonly kind: 'purpose_missing'; readonly waiting: WaitingTracker };

export function trackerProblems(state: TrackersState): readonly TrackerProblem[] {
    return state.stored.waiting.flatMap((waiting): TrackerProblem[] => {
        const classification = state.classified.get(waiting.id);
        if (classification === undefined) {
            return [];
        }
        return [
            ...(classification.category === '' ? [{ kind: 'category_missing' as const, waiting }] : []),
            ...(classification.purpose.trim() === '' ? [{ kind: 'purpose_missing' as const, waiting }] : []),
        ];
    });
}

/** What the review says about the trackers, while anything is pending. */
export interface TrackersReview {
    readonly before: number;
    readonly after: number;
    /** Declared trackers moved to another category. */
    readonly moved: number;
    /** Waiting names still without a category. */
    readonly withoutCategory: number;
}

export function trackersReview(state: TrackersState): TrackersReview | null {
    return isTrackersPending(state)
        ? {
            before: state.stored.declared.length,
            after: declaredAfter(state),
            moved: state.moved.size,
            withoutCategory: needingCategory(state).length,
        }
        : null;
}

/** Declared trackers per category code, as the draft stands: moved ones under their new category. */
export function trackersPerCategory(state: TrackersState): ReadonlyMap<string, number> {
    const known = new Map(state.stored.known.map((entry) => [entry.key, entry.category]));
    const codes = [
        ...state.stored.declared.map((tracker) => categoryOf(state, tracker)),
        ...state.added.map((key) => known.get(key) ?? ''),
        ...[...state.classified.values()].map((classification) => classification.category),
    ].filter((code) => code !== '');
    const counts = new Map<string, number>();
    for (const code of codes) {
        counts.set(code, (counts.get(code) ?? 0) + 1);
    }
    return counts;
}

/**
 * The draft over what the server stores now: an edit stays only while it still applies and differs from the stored
 * value — a refused one, and one made since the save was sent, stay pending; a stored one is gone.
 */
export function rebaseTrackers(current: TrackersState, stored: TrackersSlice): TrackersState {
    const declared = new Map(stored.declared.map((tracker) => [tracker.id, tracker]));
    const known = new Set(stored.known.map((entry) => entry.key));
    const waiting = new Set(stored.waiting.map((item) => item.id));
    return {
        stored,
        moved: new Map([...current.moved].filter(([id, category]) => {
            const tracker = declared.get(id);
            return tracker !== undefined && !tracker.locked && tracker.category !== category;
        })),
        added: current.added.filter((key) => known.has(key)),
        classified: new Map([...current.classified].filter(([id]) => waiting.has(id))),
    };
}
