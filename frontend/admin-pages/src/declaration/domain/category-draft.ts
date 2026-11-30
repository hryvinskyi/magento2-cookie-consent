/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The name and description of a category being edited, in the scope the page shows, before they are saved.
 *
 * In the default texts a category has a name, and a merchant's own category a description too (a shipped one falls
 * back to its phrase); a store view may leave both empty and then shows the default texts. Past the limits the
 * server refuses the text; a description past the hint is allowed and only said to be long. Lengths are counted by
 * code point, as the server counts them. The server checks it all again when the text is saved.
 */
import { DEFAULT_SCOPE, type CategoryRow, type Limits } from './model.ts';

export interface Draft {
    /** The category's code; empty for a new one, whose code comes from its name. */
    readonly code: string;
    readonly isNew: boolean;
    readonly name: string;
    readonly description: string;
    /** Whether the category has a description phrase to fall back to. */
    readonly hasDescriptionPhrase: boolean;
}

export type NameProblem = 'required' | 'tooLong';
export type DescriptionProblem = 'required' | 'long' | 'tooLong';

export interface DraftProblems {
    readonly name: NameProblem | null;
    readonly description: DescriptionProblem | null;
}

/** The draft of a stored category: the scope's own text, or for the default texts the text or phrase shown. */
export function draftOf(row: CategoryRow, scope: number): Draft {
    const own = scope === DEFAULT_SCOPE ? row.defaultText : row.storeText;
    const name = own?.name ?? '';
    const description = own?.description ?? '';
    return {
        code: row.code,
        isNew: false,
        name: scope === DEFAULT_SCOPE && name === '' ? row.namePhrase : name,
        description: scope === DEFAULT_SCOPE && description === '' ? row.descriptionPhrase : description,
        hasDescriptionPhrase: row.descriptionPhrase !== '',
    };
}

/** The draft of a category not yet added. */
export const newDraft = (): Draft => ({ code: '', isNew: true, name: '', description: '', hasDescriptionPhrase: false });

const length = (text: string): number => Array.from(text.trim()).length;

function nameProblem(draft: Draft, needsTexts: boolean, limits: Limits): NameProblem | null {
    if (length(draft.name) === 0) {
        return needsTexts ? 'required' : null;
    }
    return length(draft.name) > limits.name ? 'tooLong' : null;
}

function descriptionProblem(draft: Draft, needsTexts: boolean, limits: Limits): DescriptionProblem | null {
    const count = length(draft.description);
    if (count === 0) {
        return needsTexts && !draft.hasDescriptionPhrase ? 'required' : null;
    }
    if (count > limits.description) {
        return 'tooLong';
    }
    return count > limits.descriptionHint ? 'long' : null;
}

/** What is wrong with the draft in the scope, field by field. */
export function problemsOf(draft: Draft, scope: number, limits: Limits): DraftProblems {
    const needsTexts = scope === DEFAULT_SCOPE || draft.isNew;
    return { name: nameProblem(draft, needsTexts, limits), description: descriptionProblem(draft, needsTexts, limits) };
}

/** Whether the draft may be sent: nothing but a long description is wrong with it. */
export const canSend = (problems: DraftProblems): boolean =>
    problems.name === null && (problems.description === null || problems.description === 'long');
