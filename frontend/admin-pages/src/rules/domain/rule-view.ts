/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What a row of the list says, as plain facts the components word: the name it is shown under, how many rules are
 * on, what it held back, where it was seen, and the categories a rule may wait for.
 */
import type { Basis, CategoryOption, ContributedRow, Listing, Rule } from './model.ts';

/** The name a rule is shown under: its own name, else its first address. */
export function nameOf(rule: Pick<Rule, 'label' | 'patterns'>): string {
    const label = rule.label.trim();
    return label === '' ? (rule.patterns[0] ?? '') : label;
}

/** Whether another module loads the row's tags: the row then says so and is left out of the counts. */
export const isManaged = (row: ContributedRow): boolean => row.managedBy !== '';

/** Whether a contributed row does anything. */
export const isLive = (row: ContributedRow): boolean => row.status !== 'off';

export interface Counts {
    readonly on: number;
    readonly off: number;
}

/** How many rules are on and off: the merchant's own and the contributed rows that no other module manages. */
export function countsOf(listing: Pick<Listing, 'rules' | 'contributed'>): Counts {
    const own = listing.rules.filter((rule) => rule.active).length;
    const contributed = listing.contributed.filter((row) => !isManaged(row));
    const live = contributed.filter(isLive).length;
    return {
        on: own + live,
        off: listing.rules.length - own + contributed.length - live,
    };
}

/** A share (0 to 1) as the whole percent it is shown as, and whether it is under one percent. */
export function percentOf(share: number): { readonly percent: number; readonly under: boolean } {
    const percent = Math.round(Math.min(1, Math.max(0, share)) * 100);
    return percent === 0 && share > 0 ? { percent: 1, under: true } : { percent, under: false };
}

interface HitLines {
    none: Record<never, never>;
    justNow: Record<never, never>;
    held: { readonly share: number; readonly basis: Basis };
    off: { readonly seenOn: string | null };
}

export type HitKind = keyof HitLines;

/** What a rule's line says about what it held back. */
export type Hit<K extends HitKind = HitKind> = { [P in K]: { readonly kind: P } & HitLines[P] }[K];

/** The page a rule was last seen holding something back on, else the address; null when none was seen. */
export function seenOn(rule: Pick<Rule, 'seen'>): string | null {
    const first = rule.seen[0];
    return first === undefined ? null : (first.paths[0] ?? first.address);
}

/** The hit line of a rule: that it is off, what it held back, or that it was just added. */
export function hitOf(rule: Rule, justAdded: boolean): Hit {
    if (!rule.active) {
        return { kind: 'off', seenOn: seenOn(rule) };
    }
    if (rule.heldBack > 0) {
        return { kind: 'held', share: rule.share, basis: rule.basis };
    }
    return justAdded ? { kind: 'justNow' } : { kind: 'none' };
}

/** The categories a rule may wait for: the ones that are not essential, and the one the rule waits for now. */
export function categoryChoices(categories: readonly CategoryOption[], current: string): readonly CategoryOption[] {
    return categories.filter((category) => !category.essential || category.code === current);
}

/** The name of a category; its code when no category has the code. */
export function categoryName(categories: readonly CategoryOption[], code: string): string {
    return categories.find((category) => category.code === code)?.name ?? code;
}

/** The category an added rule starts with: the one suggested if it may be chosen, else the first one that may. */
export function startingCategory(categories: readonly CategoryOption[], suggested: string | null): string {
    const choices = categories.filter((category) => !category.essential);
    return choices.find((category) => category.code === suggested)?.code ?? choices[0]?.code ?? '';
}
