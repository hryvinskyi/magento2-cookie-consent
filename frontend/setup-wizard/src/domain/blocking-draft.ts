/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The shop's own blocking rules as the wizard edits them: the stored rules, each of which can be switched on or off
 * and moved to another category, and the new rules added by hand or from a suggestion.
 *
 * - A new rule is named by its key: its kind, a colon and its first address trimmed and lower-cased — the server
 *   derives the same key, so a rule sent again is found instead of added twice. Two new rules with one key, or a new
 *   rule whose key an own rule of the same kind already covers, cannot be added.
 * - A new rule is on, holds back an embed behind a placeholder, and keeps the provider of the suggestion it came
 *   from. A rule without an address can be held, but not saved as it stands.
 *
 * Pure: no request, no wording.
 */
import { failure, success, type Result } from './result.ts';

/** `script`, `embed` or `inline`, as the server names what a rule is matched against. */
export type RuleKind = string;

/** The two kinds a new rule may be of. */
export type NewRuleKind = 'script' | 'embed';

export interface OwnRule {
    readonly id: number;
    readonly title: string;
    readonly kind: RuleKind;
    readonly addresses: readonly string[];
    readonly category: string;
    readonly active: boolean;
    /** A held-back embed shows a placeholder in its place. */
    readonly placeholder: boolean;
    readonly provider: string;
    /** `hand`, `observed`, `setup`. */
    readonly origin: string;
    /** ISO 8601, UTC; null when unknown. */
    readonly createdAt: string | null;
}

export interface SuggestedRule {
    /** `provider:<name lower-cased>`. */
    readonly key: string;
    readonly title: string;
    readonly kind: RuleKind;
    readonly category: string;
    readonly provider: string;
    /** Why it is suggested: a code the step words. */
    readonly reason: string;
}

export interface NewRule {
    readonly key: string;
    readonly title: string;
    readonly kind: NewRuleKind;
    readonly addresses: readonly string[];
    readonly category: string;
    readonly active: boolean;
    readonly placeholder: boolean;
    /** Who serves what it holds back; null when the person added it by hand. */
    readonly provider: string | null;
    /** The key of the suggestion it was added from; null when added by hand. */
    readonly suggestion: string | null;
}

export interface BlockingSlice {
    /** In id order. */
    readonly own: readonly OwnRule[];
    readonly suggested: readonly SuggestedRule[];
}

export interface BlockingState {
    readonly stored: BlockingSlice;
    /** The own rules with the edits, in the stored order. */
    readonly own: readonly OwnRule[];
    readonly added: readonly NewRule[];
}

/** What the "New rule" form holds. */
export interface RuleDraft {
    readonly title: string;
    readonly kind: NewRuleKind;
    readonly address: string;
    readonly category: string;
    /** The suggestion it starts from; left out when typed by hand. */
    readonly suggestion?: SuggestedRule | undefined;
}

export type BlockingRefusal = 'unknown_rule' | 'taken' | 'not_new';

/** Names a row: `own:<id>` for an own rule, `new:<key>` for a new one. */
export const ownRef = (id: number): string => `own:${id}`;
export const newRef = (key: string): string => `new:${key}`;

export interface BlockingEdits {
    toggle: { readonly rule: string };
    setCategory: { readonly rule: string; readonly category: string };
    add: { readonly draft: RuleDraft };
    removeNew: { readonly key: string };
}

export type BlockingEdit<K extends keyof BlockingEdits = keyof BlockingEdits> = {
    [P in K]: { readonly type: P } & BlockingEdits[P];
}[K];

/** The key the server finds a new rule by: its kind and its first address, trimmed and lower-cased. */
export const ruleKey = (kind: RuleKind, addresses: readonly string[]): string =>
    `${kind}:${(addresses[0] ?? '').trim().toLowerCase()}`;

export const blockingFrom = (stored: BlockingSlice): BlockingState => ({ stored, own: stored.own, added: [] });

/** The new rule a draft makes: its name is the address when none is typed. */
export function newRule(draft: RuleDraft): NewRule {
    const address = draft.address.trim();
    const addresses = address === '' ? [] : [address];
    return {
        key: ruleKey(draft.kind, addresses),
        title: draft.title.trim() === '' ? address : draft.title.trim(),
        kind: draft.kind,
        addresses,
        category: draft.category,
        active: true,
        placeholder: draft.kind === 'embed',
        provider: draft.suggestion?.provider ?? null,
        suggestion: draft.suggestion?.key ?? null,
    };
}

/** What the "New rule" form starts from: empty, or the suggestion's name and category. */
export const draftFrom = (suggestion: SuggestedRule | null, fallbackCategory: string): RuleDraft => (suggestion === null
    ? { title: '', kind: 'script', address: '', category: fallbackCategory }
    : { title: suggestion.title, kind: 'script', address: '', category: suggestion.category, suggestion });

const coversKey = (rule: OwnRule, kind: RuleKind, key: string): boolean =>
    rule.kind === kind && rule.addresses.some((address) => ruleKey(kind, [address]) === key);

/** The two values a row's controls change. */
interface RowValues {
    readonly active: boolean;
    readonly category: string;
}

const sameValues = (a: RowValues, b: RowValues): boolean => a.active === b.active && a.category === b.category;

/** Whether the reference names a row. */
const exists = (state: BlockingState, ref: string): boolean => state.own.some((rule) => ownRef(rule.id) === ref)
    || state.added.some((rule) => newRef(rule.key) === ref);

/** The state with one row changed by `change`, whichever kind of row it is. */
function changeRow(
    state: BlockingState,
    ref: string,
    change: (values: RowValues) => RowValues,
): Result<BlockingState, BlockingRefusal> {
    if (!exists(state, ref)) {
        return failure('unknown_rule');
    }
    return success({
        ...state,
        own: state.own.map((rule) => (ownRef(rule.id) === ref ? { ...rule, ...change(rule) } : rule)),
        added: state.added.map((rule) => (newRef(rule.key) === ref ? { ...rule, ...change(rule) } : rule)),
    });
}

type EditHandler<K extends keyof BlockingEdits> = (
    state: BlockingState,
    edit: BlockingEdit<K>,
) => Result<BlockingState, BlockingRefusal>;

const EDITS: { readonly [K in keyof BlockingEdits]: EditHandler<K> } = {
    toggle: (state, edit) => changeRow(state, edit.rule, (rule) => ({ active: !rule.active, category: rule.category })),
    setCategory: (state, edit) => changeRow(state, edit.rule, (rule) => ({ active: rule.active, category: edit.category })),
    add: (state, edit) => {
        const rule = newRule(edit.draft);
        const taken = state.added.some((item) => item.key === rule.key)
            || state.own.some((item) => coversKey(item, rule.kind, rule.key));
        return taken ? failure('taken') : success({ ...state, added: [...state.added, rule] });
    },
    removeNew: (state, edit) => (state.added.some((rule) => rule.key === edit.key)
        ? success({ ...state, added: state.added.filter((rule) => rule.key !== edit.key) })
        : failure('not_new')),
};

export function editBlocking<K extends keyof BlockingEdits>(
    state: BlockingState,
    edit: BlockingEdit<K>,
): Result<BlockingState, BlockingRefusal> {
    const handler: EditHandler<K> = EDITS[edit.type];
    return handler(state, edit);
}

const storedRule = (state: BlockingState, id: number): OwnRule | undefined =>
    state.stored.own.find((rule) => rule.id === id);

const changed = (before: OwnRule | undefined, after: OwnRule): boolean => before === undefined || !sameValues(before, after);

/** The own rules the draft changes, in the stored order. */
export const changedOwn = (state: BlockingState): readonly OwnRule[] =>
    state.own.filter((rule) => changed(storedRule(state, rule.id), rule));

export const isBlockingPending = (state: BlockingState): boolean =>
    changedOwn(state).length > 0 || state.added.length > 0;

export const discardBlocking = (state: BlockingState): BlockingState => blockingFrom(state.stored);

/** A rule as the save endpoint takes it. */
export type RuleChange =
    | {
        readonly id: number;
        readonly title: string;
        readonly kind: RuleKind;
        readonly addresses: readonly string[];
        readonly category: string;
        readonly active: boolean;
        readonly placeholder: boolean;
    }
    | {
        readonly key: string;
        readonly title: string;
        readonly kind: RuleKind;
        readonly addresses: readonly string[];
        readonly category: string;
        readonly active: boolean;
        readonly placeholder: boolean;
        readonly provider?: string;
    };

/** The save endpoint's body: every changed own rule as a whole, then every new rule. */
export function ruleChanges(state: BlockingState): readonly RuleChange[] {
    return [
        ...changedOwn(state).map((rule): RuleChange => ({
            id: rule.id,
            title: rule.title,
            kind: rule.kind,
            addresses: rule.addresses,
            category: rule.category,
            active: rule.active,
            placeholder: rule.placeholder,
        })),
        ...state.added.map((rule): RuleChange => ({
            key: rule.key,
            title: rule.title,
            kind: rule.kind,
            addresses: rule.addresses,
            category: rule.category,
            active: rule.active,
            placeholder: rule.placeholder,
            ...(rule.provider === null ? {} : { provider: rule.provider }),
        })),
    ];
}

/** The suggestions no new rule was added from yet. */
export const openSuggestions = (state: BlockingState): readonly SuggestedRule[] =>
    state.stored.suggested.filter((suggestion) => !state.added.some((rule) => rule.suggestion === suggestion.key));

export interface RuleCount {
    readonly on: number;
    readonly off: number;
}

const countOf = (rules: readonly { readonly active: boolean }[]): RuleCount => ({
    on: rules.filter((rule) => rule.active).length,
    off: rules.filter((rule) => !rule.active).length,
});

/** The own rules before and after the save, while anything is pending. */
export interface BlockingReview {
    readonly before: RuleCount;
    readonly after: RuleCount;
}

export const blockingReview = (state: BlockingState): BlockingReview | null => (isBlockingPending(state)
    ? { before: countOf(state.stored.own), after: countOf([...state.own, ...state.added]) }
    : null);

/** Why a new rule cannot be saved as it stands; the server checks every value again. */
export interface BlockingProblem {
    readonly kind: 'address_missing';
    readonly rule: NewRule;
}

export const blockingProblems = (state: BlockingState): readonly BlockingProblem[] => state.added
    .filter((rule) => rule.addresses.length === 0)
    .map((rule) => ({ kind: 'address_missing', rule }));

/** One rule's outcome, as the save endpoint answers it. */
export interface RuleOutcome {
    readonly id: number | null;
    readonly key: string | null;
    readonly outcome: 'saved' | 'already' | 'refused';
    readonly reason: string | null;
}

/**
 * The draft over what the server stores now. An own rule keeps an edit the answer refused, and one made since `sent`;
 * a new rule the answer stored is gone from the new rules — the stored rule it became keeps a switch or category
 * changed since `sent` — and a refused new rule stays.
 */
export function rebaseBlocking(
    current: BlockingState,
    sent: BlockingState,
    stored: BlockingSlice,
    outcomes: readonly RuleOutcome[],
): BlockingState {
    const refused = new Set(outcomes.filter((item) => item.outcome === 'refused').map((item) => item.id));
    const storedAs = new Map<string, number>();
    for (const item of outcomes) {
        if (item.outcome !== 'refused' && item.key !== null && item.id !== null) {
            storedAs.set(item.key, item.id);
        }
    }
    const sentOwn = new Map(sent.own.map((rule) => [rule.id, rule]));
    const sentNew = new Map(sent.added.map((rule) => [rule.key, rule]));
    /** A new rule the answer stored, changed since it was sent: its stored rule takes the change. */
    const laterById = new Map<number, NewRule>();
    for (const rule of current.added) {
        const id = storedAs.get(rule.key);
        const was = sentNew.get(rule.key);
        if (id !== undefined && was !== undefined && !sameValues(was, rule)) {
            laterById.set(id, rule);
        }
    }
    const own = stored.own.map((rule): OwnRule => {
        const later = laterById.get(rule.id);
        const mine = later ?? current.own.find((item) => item.id === rule.id);
        const was = sentOwn.get(rule.id);
        const keep = mine !== undefined
            && (later !== undefined || refused.has(rule.id) || was === undefined || !sameValues(was, mine));
        return keep ? { ...rule, active: mine.active, category: mine.category } : rule;
    });
    return { stored, own, added: current.added.filter((rule) => !storedAs.has(rule.key)) };
}
