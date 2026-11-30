/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The shop's own blocking rules as a draft item: read from the item's slice, edited through the rules' own draft
 * (`domain/blocking-draft.ts`), saved through the item's `save` endpoint. The endpoint changes the own rules it is
 * sent by id and creates the new ones by key — a key it already holds answers "already" with the rule's id, so a
 * save sent again creates nothing twice — and answers the slice as stored now with one outcome per rule. A refused
 * rule stays pending, and the review row shows why.
 *
 * The contributed rows of the Blocking step are not part of this item: they edit settings, which the wizard saves
 * and reviews as settings.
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
    blockingFrom,
    blockingProblems,
    discardBlocking,
    editBlocking,
    isBlockingPending,
    rebaseBlocking,
    ruleChanges,
    type BlockingEdit,
    type BlockingSlice,
    type BlockingState,
    type OwnRule,
    type RuleOutcome,
    type SuggestedRule,
} from '../domain/blocking-draft.ts';
import { BLOCKING_ROW, blockingIssues, blockingRefusal, blockingReviewRows } from './blocking-wording.ts';
import { readOutcome } from './row-outcomes.ts';

export const BLOCKING_ITEM = requireDraftItemId('blocking');

function readOwn(value: unknown, path: string): OwnRule {
    const fields = record(value, path);
    return {
        id: finite(fields['id'], at(path, 'id')),
        title: text(fields['title'], at(path, 'title')),
        kind: filledText(fields['kind'], at(path, 'kind')),
        addresses: items(fields['addresses'], at(path, 'addresses'), text),
        category: text(fields['category'], at(path, 'category')),
        active: bool(fields['active'], at(path, 'active')),
        placeholder: bool(fields['placeholder'], at(path, 'placeholder')),
        provider: text(fields['provider'], at(path, 'provider')),
        origin: filledText(fields['origin'], at(path, 'origin')),
        createdAt: optional(fields, 'createdAt', path, text) ?? null,
    };
}

function readSuggested(value: unknown, path: string): SuggestedRule {
    const fields = record(value, path);
    return {
        key: filledText(fields['key'], at(path, 'key')),
        title: filledText(fields['title'], at(path, 'title')),
        kind: filledText(fields['kind'], at(path, 'kind')),
        category: text(fields['category'], at(path, 'category')),
        provider: text(fields['provider'], at(path, 'provider')),
        reason: filledText(fields['reason'], at(path, 'reason')),
    };
}

/** The rules as stored, from the item's slice or the endpoint's answer. */
export function readBlockingSlice(value: unknown, path: string): BlockingSlice {
    const fields = record(value, path);
    return {
        own: items(fields['own'], at(path, 'own'), readOwn),
        suggested: items(fields['suggested'], at(path, 'suggested'), readSuggested),
    };
}

export interface BlockingAnswer {
    readonly slice: BlockingSlice;
    readonly outcomes: readonly RuleOutcome[];
}

function readRuleOutcome(value: unknown, path: string): RuleOutcome {
    const fields = record(value, path);
    return {
        id: optional(fields, 'id', path, finite) ?? null,
        key: optional(fields, 'key', path, filledText) ?? null,
        ...readOutcome(fields, path),
    };
}

/** The endpoint's answer: the slice as stored now, and one outcome per rule it was sent, in the order sent. */
export function readBlockingAnswer(value: unknown): BlockingAnswer {
    const fields = record(value, '$');
    const path = at('$', 'outcomes');
    return {
        slice: readBlockingSlice(value, '$'),
        outcomes: items(record(fields['outcomes'], path)['rules'], at(path, 'rules'), readRuleOutcome),
    };
}

/** The name the person knows a refused rule by: its name as sent, else its address. */
function nameOf(sent: BlockingState, outcome: RuleOutcome): string {
    const own = outcome.id === null ? undefined : sent.own.find((rule) => rule.id === outcome.id);
    const added = outcome.key === null ? undefined : sent.added.find((rule) => rule.key === outcome.key);
    return own?.title ?? added?.title ?? outcome.key ?? String(outcome.id ?? '');
}

export function createBlockingItem(translator: Translator): RegisteredDraftItem<BlockingState, BlockingEdit> {
    return defineDraftItem<BlockingState, BlockingEdit, BlockingAnswer>({
        id: BLOCKING_ITEM,
        saveOrder: 'normal',
        read: (slice: JsonObject, path: string): BlockingState => blockingFrom(readBlockingSlice(slice, path)),
        edit: editBlocking,
        isPending: isBlockingPending,
        reviewRows: (state) => blockingReviewRows(state, translator),
        discard: discardBlocking,
        discardRow: (state, row) => (row === BLOCKING_ROW ? discardBlocking(state) : state),
        issues: (state) => blockingIssues(blockingProblems(state), translator),
        save: async (state, transport, signal) => readBlockingAnswer(
            await transport.post('save', { rules: ruleChanges(state) }, signal),
        ),
        rebase: (current, sent, answer) => {
            const refused = answer.outcomes.find((outcome) => outcome.outcome === 'refused');
            const refusals = new Map<string, ItemRowRefusal>(refused === undefined || refused.reason === null
                ? []
                : [[BLOCKING_ROW, {
                    reason: refused.reason,
                    message: blockingRefusal(nameOf(sent, refused), refused.reason, translator),
                }]]);
            return { state: rebaseBlocking(current, sent, answer.slice, answer.outcomes), refused: refusals };
        },
    });
}
