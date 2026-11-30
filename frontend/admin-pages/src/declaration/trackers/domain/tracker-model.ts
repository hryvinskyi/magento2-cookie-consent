/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Trackers tab's model, as the server stored and counted it. The server owns every rule: which names are valid,
 * which fields a built-in tracker keeps, what counts as a change. The tab mirrors a few of them for feedback and
 * shows what the server answered.
 *
 * A scope is whose texts the tab shows: `0` for the default texts, else a store view's id.
 */

/** The scope of the default texts. */
export const DEFAULT_SCOPE = 0;

/** Where a tracker stores; every kind the server knows. */
export const STORAGE_KINDS = ['cookie', 'local_storage', 'session_storage', 'indexed_db', 'pixel'] as const;
export type StorageKind = (typeof STORAGE_KINDS)[number];

/** How a tracker reached the declaration. */
export const SOURCES = ['hand', 'known', 'observed'] as const;
export type Source = (typeof SOURCES)[number];

/** A tracker's net change since the revision visitors last agreed to; a removed tracker is no row. */
export const CHANGES = ['added', 'edited'] as const;
export type Change = (typeof CHANGES)[number];

export interface TrackerText {
    readonly purpose: string;
    readonly retention: string;
}

export interface TrackerRow {
    readonly id: number;
    readonly pattern: string;
    readonly kind: StorageKind;
    readonly category: string;
    readonly provider: string;
    readonly providerUrl: string;
    /** Whether the platform cannot work without it: its name, category and provider are fixed. */
    readonly required: boolean;
    readonly source: Source;
    /** When it was declared (unix seconds). */
    readonly createdAt: number;
    /** The default text as typed; null when none is. */
    readonly defaultText: TrackerText | null;
    /** The store view's own text as typed; null when none is, and always for the default texts. */
    readonly storeText: TrackerText | null;
    /** What the scope shows where its own text leaves a field empty. */
    readonly fallback: TrackerText;
    /**
     * What the default texts show, field by field: the default text, else the source phrase itself. A store view's
     * text is written beside it and translated from it.
     */
    readonly reference: TrackerText;
    /** Whether the scope shows the purpose in its own language. */
    readonly ownText: boolean;
    /** Whether a person still needs to write a purpose for the scope. */
    readonly needsText: boolean;
    readonly change: Change | null;
    /** Whether how long it is kept is the consent lifetime, not a text. */
    readonly followsLifetime: boolean;
}

export interface TrackerChanges {
    /** The revision the changes were made under. */
    readonly revision: number;
    readonly added: number;
    readonly edited: number;
    readonly removed: number;
    /** When the first of them happened (unix seconds); null when nothing changed. */
    readonly since: number | null;
}

export interface TrackerListing {
    readonly trackers: readonly TrackerRow[];
    readonly changes: TrackerChanges;
    /** How long a visitor's choice lasts, in days. */
    readonly lifetimeDays: number;
}

/** Every reason the server refuses a tracker write for. */
export const REFUSAL_REASONS = [
    'pattern_invalid',
    'kind_changed',
    'origin_changed',
    'required_changed',
    'pattern_taken',
    'category_unknown',
    'required_locked',
    'origin_invalid',
    'confidence_invalid',
    'provider_invalid',
    'provider_url_invalid',
    'text_store',
    'purpose_invalid',
    'retention_invalid',
    'unknown_tracker',
] as const;
export type RefusalReason = (typeof REFUSAL_REASONS)[number];

/** Why a name is outside the grammar. */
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

export interface TrackerRefusal {
    readonly reason: RefusalReason;
    readonly patternReason: PatternReason | null;
}

/** What a tracker write answers: the scope's trackers after it, the id written, or the refusal. */
export interface TrackerWriteAnswer extends TrackerListing {
    readonly id: number | null;
    readonly refused: TrackerRefusal | null;
}

/** How a request for text help ended. */
export const HELP_OUTCOMES = [
    'answered',
    'not_configured',
    'paused',
    'no_answer',
    'slow_down',
    'refused',
    'unusable',
    'failed',
] as const;
export type HelpOutcome = (typeof HELP_OUTCOMES)[number];

/** What text help answered; every field but the outcome is empty when it gave nothing of it. */
export interface HelpAnswer {
    readonly outcome: HelpOutcome;
    readonly text: string;
    readonly category: string;
    readonly provider: string;
    readonly providerUrl: string;
    readonly retention: string;
    readonly reason: string;
}

/** What the drawer asks text help to suggest a purpose for. */
export interface SuggestRequest {
    readonly scope: number;
    readonly name: string;
    readonly kind: StorageKind;
    readonly provider: string;
    readonly category: string;
    readonly purpose: string;
}

/** The kinds of text a translation is asked for. */
export type TranslatedKind = 'purpose' | 'retention';

/** What the drawer asks text help to translate from the default texts into a store view. */
export interface TranslateRequest {
    readonly text: string;
    readonly kind: TranslatedKind;
    readonly from: number;
    readonly to: number;
}
