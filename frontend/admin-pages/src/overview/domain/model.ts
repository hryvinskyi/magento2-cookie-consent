/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Overview's model, as the server counted and worded it. Every number here is the server's: the page shows the
 * counts and shares it was given and works out only how to word and draw them.
 */

/** The periods the page offers, in days. */
export const PERIODS = [7, 30, 90] as const;
export type Period = (typeof PERIODS)[number];

/**
 * What the figures of a period are counted against: asked visits when visits were counted the whole period,
 * decisions with a choice otherwise (then there is no "No choice").
 */
export const BASES = ['visits', 'decisions'] as const;
export type Basis = (typeof BASES)[number];

export interface Split {
    readonly total: number;
    readonly acceptAll: number;
    readonly custom: number;
    readonly rejectAll: number;
    /** Always 0 under the decisions basis. */
    readonly noChoice: number;
    readonly acceptAllShare: number;
    readonly customShare: number;
    readonly rejectAllShare: number;
    readonly noChoiceShare: number;
    readonly privacySignal: number;
    readonly privacySignalShare: number;
    readonly hasNumbers: boolean;
}

export interface CategoryShare {
    readonly code: string;
    /** In the reader's language. */
    readonly name: string;
    readonly granted: number;
    readonly share: number;
}

/** One bar of the chart: a day, or an ISO week cut to the period. */
export interface Bucket {
    /** `YYYY-MM-DD`, a UTC day. */
    readonly day: string;
    readonly lastDay: string;
    readonly split: Split;
}

export interface StoreChoices {
    readonly storeId: number;
    readonly split: Split;
}

export interface Choices {
    readonly days: Period;
    readonly from: string;
    readonly to: string;
    /** null for every store view together. */
    readonly storeId: number | null;
    readonly basis: Basis;
    /** When visit counting was switched on (unix seconds); null while it is off or unknown. */
    readonly countingSince: number | null;
    readonly hasNumbers: boolean;
    readonly split: Split;
    /** The decisions with a choice the category shares are counted against. */
    readonly categoryBase: number;
    readonly categories: readonly CategoryShare[];
    readonly buckets: readonly Bucket[];
    /** One row per store view with numbers; empty when one store view was asked about. */
    readonly stores: readonly StoreChoices[];
}

export interface Fact {
    readonly code: string;
    /** Worded and translated by the module that contributes it. */
    readonly label: string;
    readonly value: string;
}

export interface Status {
    readonly live: boolean;
    readonly liveStoreViews: number;
    /** Unix seconds; null while off or unknown. */
    readonly switchedOnAt: number | null;
    readonly setUp: boolean;
    readonly setupFinishedAt: number | null;
    readonly revision: number;
    readonly revisionSince: number | null;
    readonly facts: readonly Fact[];
}

export const SEVERITIES = ['error', 'warning', 'info'] as const;
export type Severity = (typeof SEVERITIES)[number];

export interface AttentionItem {
    readonly code: string;
    readonly severity: Severity;
    /** Worded and translated by the module that contributes it. */
    readonly title: string;
    readonly detail: string;
    readonly action: { readonly label: string; readonly url: string };
}

export interface StoreView {
    readonly id: number;
    readonly name: string;
    readonly website: string;
    readonly locale: string;
}

/** The pages the Overview links to; null for one the admin may not open. */
export interface Links {
    readonly setup: string | null;
    readonly observed: string | null;
    readonly records: string | null;
    readonly settings: string | null;
}

/** The status card and the attention list, which the status endpoint answers together. */
export interface StatusAnswer {
    readonly status: Status;
    readonly attention: readonly AttentionItem[];
}

/** The page's first state, printed with it. */
export interface OverviewData extends StatusAnswer {
    readonly stores: readonly StoreView[];
    readonly links: Links;
    readonly choices: Choices;
}
