/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The consent revision as a draft item: the revision now and since when, and whether the merchant asks every visitor
 * again. Asking again is the one edit (`raise`, taken back with `undo`).
 *
 * Saving sends the revision the merchant saw (`{seen}`); the endpoint raises it only while it is still that one, so
 * a save repeated after a timeout sends the same body and raises nothing twice, and a categories save that raised it
 * already leaves this save nothing to raise. The answer is the item's new state.
 */
import {
    at,
    bool,
    DEFAULT_SCOPE,
    defineDraftItem,
    finite,
    optional,
    record,
    requireDraftItemId,
    success,
    text,
    type ItemReviewRow,
    type JsonObject,
    type RegisteredDraftItem,
    type Translator,
} from '@hryvinskyi/admin-setup-wizard';
import { RULES_STEP } from '../steps/step-ids.ts';

export const REVISION_ITEM = requireDraftItemId('revision');
export const REVISION_ROW = 'revision';

export interface RevisionState {
    readonly current: number;
    /** When the current revision began, as the server wrote it (ISO 8601); null when it does not know. */
    readonly since: string | null;
    /** Every visitor is asked again once saved. */
    readonly raise: boolean;
}

export type RevisionEdit = 'raise' | 'undo';

export interface RevisionAnswer {
    readonly current: number;
    readonly since: string | null;
    readonly raised: boolean;
}

function readStored(value: unknown, path: string): { readonly current: number; readonly since: string | null } {
    const fields = record(value, path);
    return {
        current: finite(fields['current'], at(path, 'current')),
        since: optional(fields, 'since', path, text) ?? null,
    };
}

/** The endpoint's answer: the revision now, and whether this request raised it. */
export function readRevisionAnswer(value: unknown): RevisionAnswer {
    const fields = record(value, '$');
    return { ...readStored(value, '$'), raised: bool(fields['raised'], at('$', 'raised')) };
}

/** The body of the save: the revision the merchant saw. */
export const revisionBody = (state: RevisionState): { readonly seen: number } => ({ seen: state.current });

export function createRevisionItem(translator: Translator): RegisteredDraftItem<RevisionState, RevisionEdit> {
    const rows = (state: RevisionState): readonly ItemReviewRow[] => (state.raise
        ? [{
            key: REVISION_ROW,
            step: RULES_STEP,
            label: translator.t('cookie_consent.review.revision'),
            current: translator.n(state.current),
            next: translator.t('cookie_consent.review.revision.raised', translator.n(state.current + 1)),
            scope: DEFAULT_SCOPE,
        }]
        : []);
    const settled = (state: RevisionState): RevisionState => ({ ...state, raise: false });
    return defineDraftItem<RevisionState, RevisionEdit, RevisionAnswer>({
        id: REVISION_ITEM,
        read: (slice: JsonObject, path: string): RevisionState => ({ ...readStored(slice, path), raise: false }),
        edit: (state, edit) => success({ ...state, raise: edit === 'raise' }),
        isPending: (state) => state.raise,
        reviewRows: rows,
        discard: settled,
        discardRow: (state, row) => (row === REVISION_ROW ? settled(state) : state),
        save: async (state, transport, signal) => readRevisionAnswer(
            await transport.post('save', revisionBody(state), signal),
        ),
        rebase: (current, sent, answer) => ({
            state: { current: answer.current, since: answer.since, raise: current.raise && !sent.raise },
            refused: new Map(),
        }),
    });
}
