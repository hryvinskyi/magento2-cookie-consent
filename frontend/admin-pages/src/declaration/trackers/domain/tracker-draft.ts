/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * A tracker being added or edited, in the scope the page shows, before it is saved.
 *
 * The name, kind, category, provider and the provider's privacy page are the same in every language; the purpose and
 * how long it is kept are the scope's texts. For the default texts the texts start from what is typed, else what the
 * tracker falls back to (its source phrase), so a person edits the words visitors read; a store view starts from its
 * own text only, and an empty text shows the default one. A saved tracker's kind is fixed, and a built-in one keeps
 * everything but its purpose. The server judges the draft again when it is saved: this mirrors the name and category
 * being given and the name being free, for feedback.
 */
import { DEFAULT_SCOPE, type StorageKind, type TrackerRow } from './tracker-model.ts';

export interface TrackerDraft {
    /** The saved tracker's id; null for a new one. */
    readonly id: number | null;
    readonly pattern: string;
    readonly kind: StorageKind;
    readonly category: string;
    readonly provider: string;
    readonly providerUrl: string;
    readonly purpose: string;
    readonly retention: string;
    /** The texts exactly as they were when the draft started, so a suggestion can be discarded. */
    readonly started: { readonly purpose: string; readonly retention: string };
}

/** What a field of the draft may not be changed for. */
export interface Fixed {
    /** The name, the category, the provider and its page of a built-in tracker. */
    readonly identity: boolean;
    /** The kind of a saved tracker. */
    readonly kind: boolean;
    /** How long it is kept, where it follows the consent lifetime. */
    readonly retention: boolean;
}

export type PatternProblem = 'required' | 'taken';
export type CategoryProblem = 'required';

export interface DraftProblems {
    readonly pattern: PatternProblem | null;
    readonly category: CategoryProblem | null;
}

const either = (typed: string | undefined, fallback: string): string => (typed === undefined || typed === '' ? fallback : typed);

/** The scope's own words of a stored tracker: typed text, else for the default texts what it falls back to. */
function ownWords(row: TrackerRow, scope: number): { readonly purpose: string; readonly retention: string } {
    if (scope === DEFAULT_SCOPE) {
        return {
            purpose: either(row.defaultText?.purpose, row.fallback.purpose),
            retention: either(row.defaultText?.retention, row.fallback.retention),
        };
    }
    return { purpose: row.storeText?.purpose ?? '', retention: row.storeText?.retention ?? '' };
}

/** The draft of a stored tracker. */
export function draftOf(row: TrackerRow, scope: number): TrackerDraft {
    const words = ownWords(row, scope);
    return {
        id: row.id,
        pattern: row.pattern,
        kind: row.kind,
        category: row.category,
        provider: row.provider,
        providerUrl: row.providerUrl,
        purpose: words.purpose,
        retention: row.followsLifetime ? '' : words.retention,
        started: { purpose: words.purpose, retention: row.followsLifetime ? '' : words.retention },
    };
}

/** The draft of a tracker not yet added, in the kind the person picked first. */
export const newDraft = (): TrackerDraft => ({
    id: null,
    pattern: '',
    kind: 'cookie',
    category: '',
    provider: '',
    providerUrl: '',
    purpose: '',
    retention: '',
    started: { purpose: '', retention: '' },
});

/**
 * What the default texts of a stored tracker show, which a store view's texts are written beside and translated
 * from; nothing for a tracker not yet added.
 */
export const referenceOf = (row: TrackerRow | null): { readonly purpose: string; readonly retention: string } =>
    row?.reference ?? { purpose: '', retention: '' };

/** What the tracker being edited keeps fixed. */
export const fixedOf = (row: TrackerRow | null): Fixed => ({
    identity: row?.required === true,
    kind: row !== null,
    retention: row?.followsLifetime === true,
});

/** What is wrong with the draft, field by field; the name is taken when another tracker of the kind has it. */
export function problemsOf(draft: TrackerDraft, rows: readonly TrackerRow[]): DraftProblems {
    const pattern = draft.pattern.trim();
    const taken = rows.some((row) => row.id !== draft.id && row.kind === draft.kind && row.pattern === pattern);
    return {
        pattern: pattern === '' ? 'required' : taken ? 'taken' : null,
        category: draft.category === '' ? 'required' : null,
    };
}

/** Whether the draft may be sent. */
export const canSend = (problems: DraftProblems): boolean => problems.pattern === null && problems.category === null;

/** Whether the drawer holds anything the person typed since it opened. */
export const isEdited = (draft: TrackerDraft, row: TrackerRow | null, scope: number): boolean => {
    const first = row === null ? newDraft() : draftOf(row, scope);
    return (
        draft.pattern !== first.pattern ||
        draft.kind !== first.kind ||
        draft.category !== first.category ||
        draft.provider !== first.provider ||
        draft.providerUrl !== first.providerUrl ||
        draft.purpose !== first.purpose ||
        draft.retention !== first.retention
    );
};
