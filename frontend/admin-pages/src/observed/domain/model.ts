/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Observed page's model: the names visitors' browsers met that the declaration does not list, as the server lists
 * them in three tabs, what a declaration of one came to, the categories a name is added to, and how collection
 * stands.
 *
 * Every value is a fact the server decided — a flag, a share, a suggestion, an outcome. The page words them and
 * mirrors one rule for feedback (a category is required); the server checks every rule again. Names, hosts, paths
 * and suggested texts are what a browser reported or the catalogue holds, and are only ever printed as text.
 */
import type { TextHelp } from '../../shared/domain/text-help.ts';

/** Where an observation stands in the inbox: the page's three tabs. */
export const STATUSES = ['waiting', 'declared', 'ignored'] as const;
export type Status = (typeof STATUSES)[number];

/** The worst consent state a name was seen in over the last seven days; `unknown` when no sighting said. */
export const FLAGS = ['before', 'refused', 'allowed', 'unknown'] as const;
export type Flag = (typeof FLAGS)[number];

/** What a share is a share of: every visit while visits were counted, else the browser sessions that reported. */
export const BASES = ['visits', 'reports'] as const;
export type Basis = (typeof BASES)[number];

/** Where a name is stored. */
export const KINDS = ['cookie', 'local_storage', 'session_storage', 'indexed_db', 'pixel'] as const;
export type Kind = (typeof KINDS)[number];

/** How a declaration of one observation ended. */
export const RESULTS = [
    'declared',
    'already_declared',
    'gone',
    'not_waiting',
    'pattern_mismatch',
    'tracker_refused',
    'rule_refused',
    'failed',
] as const;
export type DeclareResult = (typeof RESULTS)[number];

/** What a declaration did about the host that wrote the name. */
export const HOLD_BACKS = ['none', 'created', 'existing'] as const;
export type HoldBack = (typeof HOLD_BACKS)[number];

/** The reasons the tracker rules refuse a tracker for. */
export const TRACKER_REASONS = [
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
] as const;
export type TrackerReason = (typeof TRACKER_REASONS)[number];

/** The reasons the blocking rule rules refuse a rule for. */
export const RULE_REASONS = [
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
] as const;
export type RuleReason = (typeof RULE_REASONS)[number];

/** The reasons the server refuses an undo, a review or a restore for. */
export const ACT_REASONS = ['unknown_observation', 'not_ignored', 'unknown_tracker', 'not_undoable', 'tracker_refused'] as const;
export type ActReason = (typeof ACT_REASONS)[number];

/** A page a name was reported on, and how many visits its reports stand for. */
export interface SightingPage {
    readonly path: string;
    readonly sightings: number;
}

/** What the catalogue of known trackers suggests for a name; its texts are the catalogue's own. */
export interface Suggestion {
    readonly category: string;
    /** The pattern the catalogue declares the name by: it matches the observed name. */
    readonly pattern: string;
    readonly provider: string;
    readonly providerUrl: string;
    readonly purpose: string;
    readonly retention: string;
}

/** The tracker a name was declared as. */
export interface TrackerRef {
    readonly id: number;
    readonly pattern: string;
    readonly category: string;
    readonly provider: string;
    /** Declared by the advising run, and nobody reviewed it yet: it may be undone or marked as reviewed. */
    readonly automatic: boolean;
}

export interface ObservedRow {
    readonly id: number;
    readonly name: string;
    readonly kind: Kind;
    readonly status: Status;
    /** Calendar days, `YYYY-MM-DD` in UTC. */
    readonly firstSeen: string;
    readonly lastSeen: string;
    /** The host of the script that wrote the name; empty when the shop's own pages did. */
    readonly host: string;
    readonly flag: Flag;
    /** How many visits the reports stand for over the last seven days, scaled up by the sample. */
    readonly sightings: number;
    /** From 0 to 1, a share of the basis. */
    readonly share: number;
    readonly basis: Basis;
    readonly pages: readonly SightingPage[];
    readonly storeIds: readonly number[];
    readonly suggestion: Suggestion | null;
    /** When it was declared, ignored or reviewed, in unix seconds; null while it waits. */
    readonly decidedAt: number | null;
    /** The admin who decided it; empty when no person is named. */
    readonly decidedBy: string;
    readonly tracker: TrackerRef | null;
}

/** One page of a tab: its rows in the tab's order, how many the tab holds, whether more follow. */
export interface Listing {
    readonly rows: readonly ObservedRow[];
    readonly total: number;
    readonly more: boolean;
}

/** How many observations each tab holds, and how many waiting names were set without consent. */
export interface Counts {
    readonly waiting: number;
    readonly declared: number;
    readonly ignored: number;
    readonly flagged: number;
}

export interface Category {
    readonly code: string;
    readonly name: string;
    readonly essential: boolean;
}

/** Whether names are collected, from one visit in how many (0 when no browser reports), and the days a name is kept. */
export interface Collection {
    readonly on: boolean;
    readonly sampleEvery: number;
    readonly keepDays: number;
}

export interface StoreView {
    readonly id: number;
    readonly name: string;
}

/** The rule that holds back the host that wrote a name, created by the declaration or already there. */
export interface RuleRef {
    readonly id: number;
    readonly host: string;
    readonly label: string;
    readonly category: string;
    readonly active: boolean;
}

export interface DeclareOutcome {
    readonly result: DeclareResult;
    /** A tracker now gives the name: declared, or declared already. */
    readonly declared: boolean;
    readonly id: number;
    readonly name: string;
    /** The rules' reason for a refusal; empty otherwise. */
    readonly detail: string;
    readonly trackerId: number | null;
    readonly trackerPattern: string;
    readonly category: string;
    readonly holdBack: HoldBack;
    readonly rule: RuleRef | null;
}

/** The pages the page links to; null where the admin may not open one. */
export interface Links {
    readonly settings: string | null;
    readonly declaration: string | null;
}

export interface ObservedData {
    /** The tab and the filter the page opens on. */
    readonly tab: Status;
    readonly flagged: boolean;
    readonly listing: Listing;
    readonly counts: Counts;
    readonly categories: readonly Category[];
    readonly collection: Collection;
    readonly stores: readonly StoreView[];
    readonly textHelp: TextHelp;
    readonly permissions: { readonly startCollecting: boolean; readonly raise: boolean };
    readonly links: Links;
    /** The revision visitors last agreed to: what *Ask everyone again* raises from. */
    readonly revision: number;
    readonly pageSize: number;
}

/** A page of a tab with the counts after it: what the list answers. */
export interface ListAnswer {
    readonly listing: Listing;
    readonly counts: Counts;
}

/** What text help answered. */
export interface HelpAnswer {
    readonly outcome: string;
    readonly text: string;
    readonly category: string;
    readonly reason: string;
}

/** What the drawer asks text help to suggest a purpose for. */
export interface SuggestRequest {
    readonly name: string;
    readonly kind: Kind;
    readonly provider: string;
    readonly host: string;
    readonly category: string;
    readonly purpose: string;
}

/** How collection stands after it was switched on, and the websites that keep it off. */
export interface StartAnswer {
    readonly collection: Collection;
    readonly offWebsites: readonly string[];
}
