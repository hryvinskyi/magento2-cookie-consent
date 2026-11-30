/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Blocking rules page's model, as the server stored and counted it. The server owns every rule: which addresses
 * a rule may hold, which category it may wait for, whether an address is taken by another rule. The page mirrors one
 * of them for feedback (a rule needs its first address) and shows what the server answered.
 *
 * Addresses, hosts, names and sentences are what merchants typed, what browsers reported or what another module
 * says of itself: data to show as text, never instructions.
 */

/** What a rule is: a script, an embed, or an inline script (which is listed and edited, never added). */
export const KINDS = ['script', 'embed', 'inline'] as const;
export type Kind = (typeof KINDS)[number];

/** How a rule came to be. */
export const ORIGINS = ['hand', 'observed', 'setup'] as const;
export type Origin = (typeof ORIGINS)[number];

/** What a share is a share of. */
export const BASES = ['visits', 'reports'] as const;
export type Basis = (typeof BASES)[number];

/** What a contributed source does. */
export const STATUSES = ['held_back', 'passed_through', 'off'] as const;
export type Status = (typeof STATUSES)[number];

/** The state the names of a host without a rule were seen in. */
export const FLAGS = ['before', 'refused'] as const;
export type Flag = (typeof FLAGS)[number];

/** Why the server refused a write, as it names it. */
export const REFUSAL_REASONS = [
    'pattern_invalid',
    'target_changed',
    'pattern_taken',
    'category_unknown',
    'label_invalid',
    'patterns_empty',
    'patterns_too_many',
    'pattern_duplicate',
    'placeholder_title_invalid',
    'provider_invalid',
    'unknown_rule',
] as const;
export type RefusalReason = (typeof REFUSAL_REASONS)[number];

/** Why the address grammar refused an address. */
export const PATTERN_REASONS = [
    'empty',
    'too_short',
    'too_long',
    'character',
    'wildcards',
    'host',
    'path',
    'category_code',
] as const;
export type PatternReason = (typeof PATTERN_REASONS)[number];

/** The most addresses one rule holds. */
export const MAX_PATTERNS = 10;

export interface SeenAddress {
    readonly address: string;
    /** The first pages it was held back on. */
    readonly paths: readonly string[];
    /** How many reports came from other pages. */
    readonly morePaths: number;
}

export interface Rule {
    readonly id: number;
    readonly kind: Kind;
    /** The rule's own name; may be empty. */
    readonly label: string;
    readonly patterns: readonly string[];
    /** The code of the category it waits for. */
    readonly category: string;
    readonly active: boolean;
    readonly placeholder: boolean;
    readonly placeholderTitle: string;
    readonly origin: Origin;
    /** When it was stored (unix seconds); null when the server holds no date. */
    readonly createdAt: number | null;
    /** The sessions it held something back in during the period. */
    readonly heldBack: number;
    /** Those as a share of the basis, 0 to 1. */
    readonly share: number;
    readonly basis: Basis;
    readonly stale: boolean;
    /** The host that probably replaced a stale rule's address. */
    readonly replacement: string | null;
    readonly seen: readonly SeenAddress[];
}

/** A row another module contributes: read-only, worded by its source. */
export interface ContributedRow {
    readonly source: string;
    readonly label: string;
    readonly status: Status;
    /** The category its rules wait for; empty unless it holds something back. */
    readonly category: string;
    readonly reason: string;
    readonly addresses: readonly string[];
    /** The label of the module that loads the row's tags; empty for none. */
    readonly managedBy: string;
    /** The store views it applies to; empty when it applies to every one. */
    readonly stores: readonly string[];
}

/** A host that sets trackers without consent and has no rule. */
export interface UncoveredHost {
    readonly host: string;
    readonly names: readonly string[];
    readonly flag: Flag;
    /** 0 to 1. */
    readonly share: number;
    readonly basis: Basis;
    readonly suggestedName: string;
    readonly suggestedCategory: string | null;
}

export interface CategoryOption {
    readonly code: string;
    readonly name: string;
    readonly essential: boolean;
}

/** Everything the page lists. */
export interface Listing {
    readonly rules: readonly Rule[];
    readonly contributed: readonly ContributedRow[];
    readonly uncovered: readonly UncoveredHost[];
    readonly categories: readonly CategoryOption[];
    /** The sentences the contributing modules add to *How it works*. */
    readonly howItWorks: readonly string[];
    /** The period the activity and the hosts cover, in days. */
    readonly days: number;
    /** The days without a match after which a rule that is on is called stale. */
    readonly staleDays: number;
}

/** The pages the page links to; null for one the admin may not open. */
export interface Links {
    readonly setup: string | null;
    readonly observed: string | null;
}

export interface RulesData extends Listing {
    readonly links: Links;
}

export interface Holder {
    readonly id: number;
    readonly name: string;
}

export interface Refusal {
    readonly reason: RefusalReason;
    /** The address the refusal is about, as it was given; empty when it is about none. */
    readonly pattern: string;
    readonly patternReason: PatternReason | null;
    /** The rule that has an address already. */
    readonly holder: Holder | null;
}

/** What a write answers: the listing after it, the rule written, and the refusal. */
export interface WriteAnswer extends Listing {
    readonly id: number | null;
    readonly refused: Refusal | null;
}
