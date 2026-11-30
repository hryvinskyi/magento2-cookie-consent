/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The shop's trackers as a draft item: read from the item's slice, edited through the trackers' own rules
 * (`domain/tracker-draft.ts`), saved through the item's `save` endpoint. The endpoint moves the declared trackers,
 * declares the known entries added and the waiting names classified, in that order, and answers the slice as stored
 * now with one outcome per row it was sent. A refused row keeps its change pending, and the review row shows why.
 */
import {
    at,
    bool,
    defineDraftItem,
    filledText,
    finite,
    items,
    optional,
    record,
    requireDraftItemId,
    text,
    type ItemRowRefusal,
    type JsonObject,
    type RegisteredDraftItem,
    type Translator,
} from '@hryvinskyi/admin-setup-wizard';
import {
    discardTrackers,
    editTrackers,
    isTrackersPending,
    rebaseTrackers,
    trackerChanges,
    trackerProblems,
    trackersFrom,
    type DeclaredTracker,
    type KnownTracker,
    type TrackerEdit,
    type TrackersSlice,
    type TrackersState,
    type TrackerSuggestion,
    type WaitingTracker,
} from '../domain/tracker-draft.ts';
import { readOutcome, type OutcomeFields } from './row-outcomes.ts';
import { TRACKERS_ROW, trackerIssues, trackerRefusal, trackerReviewRows } from './trackers-wording.ts';

export const TRACKERS_ITEM = requireDraftItemId('trackers');

type Fields = Readonly<Record<string, unknown>>;

const nullableText = (fields: Fields, key: string, path: string): string | null => optional(fields, key, path, text) ?? null;

function readDeclared(value: unknown, path: string): DeclaredTracker {
    const fields = record(value, path);
    return {
        id: finite(fields['id'], at(path, 'id')),
        name: filledText(fields['name'], at(path, 'name')),
        kind: filledText(fields['kind'], at(path, 'kind')),
        provider: text(fields['provider'], at(path, 'provider')),
        purpose: text(fields['purpose'], at(path, 'purpose')),
        keptFor: text(fields['keptFor'], at(path, 'keptFor')),
        category: text(fields['category'], at(path, 'category')),
        origin: filledText(fields['origin'], at(path, 'origin')),
        locked: bool(fields['locked'], at(path, 'locked')),
        followsLifetime: optional(fields, 'followsLifetime', path, bool) ?? false,
    };
}

function readKnown(value: unknown, path: string): KnownTracker {
    const fields = record(value, path);
    return {
        key: filledText(fields['key'], at(path, 'key')),
        name: filledText(fields['name'], at(path, 'name')),
        kind: filledText(fields['kind'], at(path, 'kind')),
        provider: text(fields['provider'], at(path, 'provider')),
        purpose: text(fields['purpose'], at(path, 'purpose')),
        keptFor: text(fields['keptFor'], at(path, 'keptFor')),
        category: filledText(fields['category'], at(path, 'category')),
    };
}

function readSuggestion(value: unknown, path: string): TrackerSuggestion {
    const fields = record(value, path);
    return {
        category: text(fields['category'], at(path, 'category')),
        purpose: text(fields['purpose'], at(path, 'purpose')),
        provider: text(fields['provider'], at(path, 'provider')),
        keptFor: text(fields['keptFor'], at(path, 'keptFor')),
        pattern: text(fields['pattern'], at(path, 'pattern')),
    };
}

function readWaiting(value: unknown, path: string): WaitingTracker {
    const fields = record(value, path);
    return {
        id: finite(fields['id'], at(path, 'id')),
        name: filledText(fields['name'], at(path, 'name')),
        kind: filledText(fields['kind'], at(path, 'kind')),
        seenOn: nullableText(fields, 'seenOn', path),
        initiator: nullableText(fields, 'initiator', path),
        suggestion: optional(fields, 'suggestion', path, readSuggestion) ?? null,
    };
}

/** The trackers as stored, from the item's slice or the endpoint's answer. */
export function readTrackersSlice(value: unknown, path: string): TrackersSlice {
    const fields = record(value, path);
    return {
        declared: items(fields['declared'], at(path, 'declared'), readDeclared),
        known: items(fields['known'], at(path, 'known'), readKnown),
        waiting: items(fields['waiting'], at(path, 'waiting'), readWaiting),
        waitingTotal: finite(fields['waitingTotal'], at(path, 'waitingTotal')),
    };
}

export interface IdOutcome extends OutcomeFields {
    readonly id: number;
}

export interface KeyOutcome extends OutcomeFields {
    readonly key: string;
}

export interface TrackerOutcomes {
    readonly declared: readonly IdOutcome[];
    readonly known: readonly KeyOutcome[];
    readonly classify: readonly IdOutcome[];
}

export interface TrackersAnswer {
    readonly slice: TrackersSlice;
    readonly outcomes: TrackerOutcomes;
}

const readIdOutcome = (value: unknown, path: string): IdOutcome => {
    const fields = record(value, path);
    return { id: finite(fields['id'], at(path, 'id')), ...readOutcome(fields, path) };
};

const readKeyOutcome = (value: unknown, path: string): KeyOutcome => {
    const fields = record(value, path);
    return { key: filledText(fields['key'], at(path, 'key')), ...readOutcome(fields, path) };
};

/** The endpoint's answer: the slice as stored now, and one outcome per row of each list it was sent. */
export function readTrackersAnswer(value: unknown): TrackersAnswer {
    const fields = record(value, '$');
    const path = at('$', 'outcomes');
    const outcomes = record(fields['outcomes'], path);
    return {
        slice: readTrackersSlice(value, '$'),
        outcomes: {
            declared: items(outcomes['declared'], at(path, 'declared'), readIdOutcome),
            known: items(outcomes['known'], at(path, 'known'), readKeyOutcome),
            classify: items(outcomes['classify'], at(path, 'classify'), readIdOutcome),
        },
    };
}

/** The first row the answer refused, named as the person knows it, with its reason. */
function firstRefusal(sent: TrackersState, outcomes: TrackerOutcomes): { readonly name: string; readonly reason: string } | null {
    const nameOfDeclared = (id: number): string => sent.stored.declared.find((item) => item.id === id)?.name ?? String(id);
    const nameOfKnown = (key: string): string => sent.stored.known.find((item) => item.key === key)?.name ?? key;
    const nameOfWaiting = (id: number): string => sent.stored.waiting.find((item) => item.id === id)?.name ?? String(id);
    const refusals = [
        ...outcomes.declared.map((item) => ({ name: nameOfDeclared(item.id), reason: item.reason })),
        ...outcomes.known.map((item) => ({ name: nameOfKnown(item.key), reason: item.reason })),
        ...outcomes.classify.map((item) => ({ name: nameOfWaiting(item.id), reason: item.reason })),
    ];
    const refused = refusals.find((item) => item.reason !== null);
    return refused === undefined || refused.reason === null ? null : { name: refused.name, reason: refused.reason };
}

export function createTrackersItem(translator: Translator): RegisteredDraftItem<TrackersState, TrackerEdit> {
    return defineDraftItem<TrackersState, TrackerEdit, TrackersAnswer>({
        id: TRACKERS_ITEM,
        saveOrder: 'normal',
        read: (slice: JsonObject, path: string): TrackersState => trackersFrom(readTrackersSlice(slice, path)),
        edit: editTrackers,
        isPending: isTrackersPending,
        reviewRows: (state) => trackerReviewRows(state, translator),
        discard: discardTrackers,
        discardRow: (state, row) => (row === TRACKERS_ROW ? discardTrackers(state) : state),
        issues: (state) => trackerIssues(trackerProblems(state), translator),
        save: async (state, transport, signal) => readTrackersAnswer(
            await transport.post('save', trackerChanges(state), signal),
        ),
        rebase: (current, sent, answer) => {
            const refusal = firstRefusal(sent, answer.outcomes);
            const refused = new Map<string, ItemRowRefusal>(refusal === null
                ? []
                : [[TRACKERS_ROW, { reason: refusal.reason, message: trackerRefusal(refusal.name, refusal.reason, translator) }]]);
            return { state: rebaseTrackers(current, answer.slice), refused };
        },
    });
}
