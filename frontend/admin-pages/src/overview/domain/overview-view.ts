/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Overview works out on its own, so the components only render: which words fit the basis the server
 * counted against, which parts of the split are shown, which bars carry a label, what the status line says, and which
 * store view each row of the table is. No number is recomputed: shares and counts are the server's.
 *
 * Words are phrase keys, never text; the components translate them.
 */
import type { Basis, Choices, Period, Split, Status, StoreView } from './model.ts';

interface ChoicesBodies {
    numbers: Record<never, never>;
    /** Live, and nothing counted yet. */
    collecting: Record<never, never>;
    /** Off, and nothing counted in the period. */
    none: Record<never, never>;
}

export type ChoicesBodyKind = keyof ChoicesBodies;

/** What the Choices card shows under its head once the numbers are in. */
export type ChoicesBody<K extends ChoicesBodyKind = ChoicesBodyKind> = { [P in K]: { readonly kind: P } & ChoicesBodies[P] }[K];

export function choicesBody(status: Status, choices: Choices): ChoicesBody {
    if (choices.hasNumbers) {
        return { kind: 'numbers' };
    }
    return status.live ? { kind: 'collecting' } : { kind: 'none' };
}

export type ChoicePart = 'acceptAll' | 'custom' | 'rejectAll' | 'noChoice';

export interface PartValue {
    readonly part: ChoicePart;
    readonly value: number;
    readonly share: number;
}

/** The words, and the parts, that depend on what the figures are counted against. */
export interface BasisWords {
    /** The parts of the split, in the order drawn; "No choice" only when visits were counted. */
    readonly parts: readonly ChoicePart[];
    /** "N visits were asked in …" / "N decisions in …" (plural, `%1` the count, `%2` the period). */
    readonly subtitle: string;
    /** Under each part's share: "N visits" / "N decisions" (plural). */
    readonly partCount: string;
    /** The privacy signal's count (plural, `%1` the count, `%2` the period). */
    readonly privacyCount: string;
    readonly tableTotal: string;
    readonly tableSubtitle: string;
    /** "54% of visits" / "54% of decisions". */
    readonly tableOf: string;
    readonly chartHeight: string;
    /** The chart's summary, per day or per week (`%1` the period). */
    readonly chartSummary: Readonly<Record<Granularity, string>>;
    /** The hover line of a bar (`%1` the day, `%2` the total, `%3` the share that accepted all). */
    readonly barTitle: string;
}

const BASIS_WORDS = {
    visits: {
        parts: ['acceptAll', 'custom', 'rejectAll', 'noChoice'],
        subtitle: 'overview.choices.asked',
        partCount: 'overview.count.visits',
        privacyCount: 'overview.privacy.visits',
        tableTotal: 'overview.table.asked',
        tableSubtitle: 'overview.table.subVisits',
        tableOf: 'overview.table.ofVisits',
        chartHeight: 'overview.chart.heightVisits',
        chartSummary: { day: 'overview.chart.summary.visits.day', week: 'overview.chart.summary.visits.week' },
        barTitle: 'overview.chart.barVisits',
    },
    decisions: {
        parts: ['acceptAll', 'custom', 'rejectAll'],
        subtitle: 'overview.choices.decided',
        partCount: 'overview.count.decisions',
        privacyCount: 'overview.choices.decided',
        tableTotal: 'overview.table.decisions',
        tableSubtitle: 'overview.table.subDecisions',
        tableOf: 'overview.table.ofDecisions',
        chartHeight: 'overview.chart.heightDecisions',
        chartSummary: { day: 'overview.chart.summary.decisions.day', week: 'overview.chart.summary.decisions.week' },
        barTitle: 'overview.chart.barDecisions',
    },
} as const satisfies Record<Basis, BasisWords>;

export const basisWords = (basis: Basis): BasisWords => BASIS_WORDS[basis];

/** The phrase key of each part's name. */
export const PART_NAMES = {
    acceptAll: 'overview.part.acceptAll',
    custom: 'overview.part.custom',
    rejectAll: 'overview.part.rejectAll',
    noChoice: 'overview.part.noChoice',
} as const satisfies Record<ChoicePart, string>;

const PART_VALUES = {
    acceptAll: (split: Split) => ({ value: split.acceptAll, share: split.acceptAllShare }),
    custom: (split: Split) => ({ value: split.custom, share: split.customShare }),
    rejectAll: (split: Split) => ({ value: split.rejectAll, share: split.rejectAllShare }),
    noChoice: (split: Split) => ({ value: split.noChoice, share: split.noChoiceShare }),
} as const satisfies Record<ChoicePart, (split: Split) => { value: number; share: number }>;

/** The split's parts the basis shows, with the server's counts and shares. */
export function partsOf(split: Split, basis: Basis): readonly PartValue[] {
    return basisWords(basis).parts.map((part) => ({ part, ...PART_VALUES[part](split) }));
}

interface BasisLines {
    none: Record<never, never>;
    /** Visit counting is off: a link to the setting follows. */
    notCounted: Record<never, never>;
    /** Visit counting started inside the period. */
    countedSince: { readonly at: number };
}

export type BasisLineKind = keyof BasisLines;

/** The line under the numbers that says what they are counted against, when visits were not counted throughout. */
export type BasisLine<K extends BasisLineKind = BasisLineKind> = { [P in K]: { readonly kind: P } & BasisLines[P] }[K];

const BASIS_LINES = {
    visits: (): BasisLine => ({ kind: 'none' }),
    decisions: (choices: Choices): BasisLine => (choices.countingSince === null
        ? { kind: 'notCounted' }
        : { kind: 'countedSince', at: choices.countingSince }),
} as const satisfies Record<Basis, (choices: Choices) => BasisLine>;

export const basisLine = (choices: Choices): BasisLine => BASIS_LINES[choices.basis](choices);

/** The phrase key of the period's own name ("7 days") and of the period in a sentence ("the last 7 days"). */
export const PERIOD_NAMES = {
    7: { name: 'overview.period.7', within: 'overview.periodIn.7' },
    30: { name: 'overview.period.30', within: 'overview.periodIn.30' },
    90: { name: 'overview.period.90', within: 'overview.periodIn.90' },
} as const satisfies Record<Period, { name: string; within: string }>;

export type Granularity = 'day' | 'week';

/** How a bar's day is shown under it. */
export type BarLabel = 'weekday' | 'dayMonth' | 'blank';

const CHART_SHAPES = {
    7: { granularity: 'day', label: 'weekday', every: 1 },
    30: { granularity: 'day', label: 'dayMonth', every: 5 },
    90: { granularity: 'week', label: 'dayMonth', every: 2 },
} as const satisfies Record<Period, { granularity: Granularity; label: BarLabel; every: number }>;

/** A day per bar over 7 and 30 days, a week per bar over 90. */
export const granularityOf = (days: Period): Granularity => CHART_SHAPES[days].granularity;

/**
 * Which bars carry their day under them: every one over 7 days; every fifth over 30 and every second over 90,
 * counted back from the newest, so today's bar is always labelled.
 */
export function barLabels(days: Period, count: number): readonly BarLabel[] {
    const shape = CHART_SHAPES[days];
    return Array.from({ length: count }, (_, index) => ((count - 1 - index) % shape.every === 0 ? shape.label : 'blank'));
}

interface NoteParts {
    asked: { readonly count: number };
    switchedOnToday: { readonly at: number };
    switchedOn: { readonly at: number };
    notAsked: Record<never, never>;
    setupFinished: { readonly at: number };
}

export type NotePartKind = keyof NoteParts;

/** One sentence of the status card's line. */
export type NotePart<K extends NotePartKind = NotePartKind> = { [P in K]: { readonly kind: P } & NoteParts[P] }[K];

/**
 * The status line: while live, how many store views ask and when the banner went on (first, at the time of day,
 * when that was today); while off, that nobody is asked and when setup was finished. An unknown moment is left out.
 */
export function statusNote(status: Status, isToday: (at: number) => boolean): readonly NotePart[] {
    if (!status.live) {
        return status.setupFinishedAt === null
            ? [{ kind: 'notAsked' }]
            : [{ kind: 'notAsked' }, { kind: 'setupFinished', at: status.setupFinishedAt }];
    }
    const asked: NotePart = { kind: 'asked', count: status.liveStoreViews };
    if (status.switchedOnAt === null) {
        return [asked];
    }
    return isToday(status.switchedOnAt)
        ? [{ kind: 'switchedOnToday', at: status.switchedOnAt }, asked]
        : [asked, { kind: 'switchedOn', at: status.switchedOnAt }];
}

export interface StoreRow {
    readonly storeId: number;
    /** null for a store view the page was not told about. */
    readonly view: StoreView | null;
    readonly split: Split;
}

/** The table's rows, in the server's order, each with its store view. */
export function storeRows(choices: Choices, stores: readonly StoreView[]): readonly StoreRow[] {
    const byId = new Map(stores.map((view) => [view.id, view]));
    return choices.stores.map((row) => ({ storeId: row.storeId, view: byId.get(row.storeId) ?? null, split: row.split }));
}

/** The table shows only for every store view together, and only with numbers. */
export const showsStoreTable = (choices: Choices): boolean =>
    choices.storeId === null && choices.hasNumbers && choices.stores.length > 0;

/** The store view a store id names among those the page knows; null for every store view or an unknown one. */
export const storeViewOf = (storeId: number | null, stores: readonly StoreView[]): StoreView | null =>
    (storeId === null ? null : stores.find((view) => view.id === storeId) ?? null);
