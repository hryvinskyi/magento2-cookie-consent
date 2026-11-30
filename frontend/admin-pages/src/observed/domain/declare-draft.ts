/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the drawer holds while a person fills it in, and the declaration it becomes.
 *
 * A recognised name starts from the catalogue's suggestion — its category (when the shop has that category), its
 * pattern, provider, purpose and how long it is kept; any other name starts empty. The blocking rule starts ticked
 * wherever it is offered. A category is required: the page mirrors that rule so the field says so at once, and the
 * server checks it again with every other rule of a tracker.
 */
import { blockOffered } from './observed-view.ts';
import type { Category, ObservedRow } from './model.ts';

export interface DeclareDraft {
    readonly category: string;
    /** The pattern to declare the name by; empty to declare exactly the observed name. */
    readonly pattern: string;
    readonly provider: string;
    readonly providerUrl: string;
    readonly purpose: string;
    readonly retention: string;
    /** Whether to hold back the host that wrote the name; only sent where it is offered. */
    readonly block: boolean;
}

/** What a person may change in the drawer: the pattern and the provider's privacy page come from the catalogue. */
export type DraftPatch = Partial<Pick<DeclareDraft, 'category' | 'provider' | 'purpose' | 'retention' | 'block'>>;

/** What a declaration sends. */
export interface DeclareCommand {
    readonly id: number;
    readonly category: string;
    readonly pattern: string;
    readonly provider: string;
    readonly providerUrl: string;
    readonly purpose: string;
    readonly retention: string;
    readonly holdBackHost: boolean;
}

export type DraftProblem = 'category';

export type CommandResult =
    | { readonly ok: true; readonly command: DeclareCommand }
    | { readonly ok: false; readonly problems: readonly DraftProblem[] };

/** The drawer's first state for a row. */
export function draftFor(row: ObservedRow, categories: readonly Category[]): DeclareDraft {
    const suggestion = row.suggestion;
    const category = suggestion !== null && categories.some((known) => known.code === suggestion.category)
        ? suggestion.category
        : '';
    return {
        category,
        pattern: suggestion?.pattern ?? '',
        provider: suggestion?.provider ?? '',
        providerUrl: suggestion?.providerUrl ?? '',
        purpose: suggestion?.purpose ?? '',
        retention: suggestion?.retention ?? '',
        block: blockOffered(row),
    };
}

/** What is missing from a draft before it can be declared. */
export const problemsOf = (draft: DeclareDraft): readonly DraftProblem[] => (draft.category === '' ? ['category'] : []);

/** The declaration a draft becomes, or what keeps it from becoming one. */
export function commandOf(row: ObservedRow, draft: DeclareDraft): CommandResult {
    const problems = problemsOf(draft);
    if (problems.length > 0) {
        return { ok: false, problems };
    }
    return {
        ok: true,
        command: {
            id: row.id,
            category: draft.category,
            pattern: draft.pattern.trim(),
            provider: draft.provider.trim(),
            providerUrl: draft.providerUrl.trim(),
            purpose: draft.purpose.trim(),
            retention: draft.retention.trim(),
            holdBackHost: blockOffered(row) && draft.block,
        },
    };
}

/** Whether *Kept for* still holds the catalogue's value: the drawer then says where it comes from. */
export const keptForFromCatalogue = (row: ObservedRow, draft: DeclareDraft): boolean =>
    row.suggestion !== null && row.suggestion.retention !== '' && draft.retention === row.suggestion.retention;

/** The pattern the drawer declares the name by when it is not the name itself; empty otherwise. */
export const declaredAs = (row: ObservedRow, draft: DeclareDraft): string => {
    const pattern = draft.pattern.trim();
    return pattern === '' || pattern === row.name ? '' : pattern;
};
