/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The rule being added or edited in the drawer, before it is saved: what the fields hold, what is wrong with them,
 * what the placeholder of an embed is called, and the body the server is sent.
 *
 * A stored rule's kind is fixed when it is added, so an edited draft keeps the kind it came with. The one thing the
 * page checks itself is that the first address is filled; the server checks every address against the grammar of the
 * rule's kind, and that none is taken by another rule.
 */
import { MAX_PATTERNS, type CategoryOption, type Kind, type Rule, type UncoveredHost } from './model.ts';
import { nameOf, startingCategory } from './rule-view.ts';

/** How an added rule came to be: by hand, or from a host the storefront reported. */
export type AddedOrigin = 'hand' | 'observed';

export interface Draft {
    /** The stored rule's id; null for a rule not yet added. */
    readonly id: number | null;
    readonly kind: Kind;
    readonly label: string;
    readonly patterns: readonly string[];
    readonly category: string;
    readonly placeholder: boolean;
    readonly placeholderTitle: string;
    readonly origin: AddedOrigin;
    /** The host the rule was started from; null when it was not. */
    readonly host: string | null;
}

/** The draft of a rule added by hand: a script, one empty address, the starting category. */
export const blankDraft = (categories: readonly CategoryOption[]): Draft => ({
    id: null,
    kind: 'script',
    label: '',
    patterns: [''],
    category: startingCategory(categories, null),
    placeholder: true,
    placeholderTitle: '',
    origin: 'hand',
    host: null,
});

/** The draft of a rule for a host that sets trackers without one: its suggested name, the host as the address. */
export const hostDraft = (host: UncoveredHost, categories: readonly CategoryOption[]): Draft => ({
    ...blankDraft(categories),
    label: host.suggestedName,
    patterns: [host.host],
    category: startingCategory(categories, host.suggestedCategory),
    origin: 'observed',
    host: host.host,
});

/** The draft of a stored rule. */
export const draftOf = (rule: Rule): Draft => ({
    id: rule.id,
    kind: rule.kind,
    label: rule.label,
    patterns: rule.patterns,
    category: rule.category,
    placeholder: rule.placeholder,
    placeholderTitle: rule.placeholderTitle,
    origin: 'hand',
    host: null,
});

export const withLabel = (draft: Draft, label: string): Draft => ({ ...draft, label });
export const withKind = (draft: Draft, kind: Kind): Draft => ({ ...draft, kind });
export const withCategory = (draft: Draft, category: string): Draft => ({ ...draft, category });
export const withPlaceholder = (draft: Draft, placeholder: boolean): Draft => ({ ...draft, placeholder });
export const withPlaceholderTitle = (draft: Draft, placeholderTitle: string): Draft => ({ ...draft, placeholderTitle });

/** The draft with one address replaced. */
export const withPattern = (draft: Draft, index: number, value: string): Draft => ({
    ...draft,
    patterns: draft.patterns.map((pattern, position) => (position === index ? value : pattern)),
});

/** Whether another address may be added: a rule holds a few. */
export const canAddPattern = (draft: Draft): boolean => draft.patterns.length < MAX_PATTERNS;

/** The draft with one more, empty address. */
export const withAnotherPattern = (draft: Draft): Draft =>
    canAddPattern(draft) ? { ...draft, patterns: [...draft.patterns, ''] } : draft;

/** Whether an address may be removed: one stays. */
export const canRemovePattern = (draft: Draft): boolean => draft.patterns.length > 1;

/** The draft without one address; the last one is never removed. */
export const withoutPattern = (draft: Draft, index: number): Draft =>
    canRemovePattern(draft) ? { ...draft, patterns: draft.patterns.filter((_, position) => position !== index) } : draft;

/** What is wrong with a draft the page itself can see: the first address is empty. */
export type Problem = 'address';

export const problemOf = (draft: Draft): Problem | null => ((draft.patterns[0] ?? '').trim() === '' ? 'address' : null);

/**
 * An address as it is sent: an address of a script or an embed without the space around it, an inline fragment as
 * typed, since its space may belong to it.
 */
const sentPattern = (kind: Kind, pattern: string): string => (kind === 'inline' ? pattern : pattern.trim());

/** The addresses of a draft as they are sent: the empty ones left out. */
export const sentPatterns = (draft: Draft): readonly string[] =>
    draft.patterns.filter((pattern) => pattern.trim() !== '').map((pattern) => sentPattern(draft.kind, pattern));

/** What a held-back embed is called in the placeholder: its title, else the rule's name; null when neither is typed. */
export function placeholderName(draft: Draft): string | null {
    const title = draft.placeholderTitle.trim();
    if (title !== '') {
        return title;
    }
    const name = draft.label.trim();
    return name === '' ? null : name;
}

/** The body a save sends. */
export interface SaveBody {
    readonly id?: number;
    readonly kind: Kind;
    readonly name: string;
    readonly patterns: readonly string[];
    readonly category: string;
    readonly placeholder: boolean;
    readonly title: string;
    readonly origin: AddedOrigin;
}

export function bodyOf(draft: Draft): SaveBody {
    const body = {
        kind: draft.kind,
        name: draft.label.trim(),
        patterns: sentPatterns(draft),
        category: draft.category,
        placeholder: draft.placeholder,
        title: draft.placeholderTitle.trim(),
        origin: draft.origin,
    };
    return draft.id === null ? body : { ...body, id: draft.id };
}

/** The name a saved or deleted rule is called in what the page says of it. */
export const savedName = (draft: Draft): string => nameOf({ label: draft.label, patterns: sentPatterns(draft) });
