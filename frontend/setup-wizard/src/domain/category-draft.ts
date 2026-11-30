/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The consent categories as the wizard edits them: the stored list and the draft over it — which categories are
 * offered, in which order, the names and descriptions typed per store view, and the new categories.
 *
 * - The essential category is always offered and always first: it is never switched off, moved, or passed.
 * - A typed text belongs to a store view; store 0 is the default text. Without a typed text, visitors read the
 *   category's built-in wording translated for their store view (shipped categories only).
 * - A new category is named by a draft key until it is saved; its code follows the name typed as its default text,
 *   and is fixed once the server stores it. It may be added without a name — the row the person then names — and
 *   is not sent until it has one that yields a code.
 * - Positions keep the stored numbers wherever the order allows, so a category that did not move is not sent.
 *
 * Pure: the server's limits and its code grammar arrive as `CategoryRules`.
 */
import { deriveCategoryCode, type CodeRefusal } from './category-code.ts';
import { failure, success, type Result } from './result.ts';

export interface CategoryText {
    readonly name: string;
    readonly description: string;
}

export const NO_TEXT: CategoryText = Object.freeze({ name: '', description: '' });

/** A category as the server stores it. */
export interface StoredCategory {
    readonly code: string;
    readonly essential: boolean;
    readonly active: boolean;
    readonly sortOrder: number;
    readonly trackers: number;
    /** Typed texts by store id; 0 is the default text. */
    readonly texts: ReadonlyMap<number, CategoryText>;
    /** What visitors of a scope read without a typed text there, by scope id. */
    readonly shown: ReadonlyMap<string, CategoryText>;
}

/** A category as the draft holds it. */
export interface DraftCategory {
    /** Names the category among the others: its code once stored, a draft key while new. */
    readonly key: string;
    /** The stored code, or the one derived from a new category's default name. */
    readonly code: Result<string, CodeRefusal>;
    readonly essential: boolean;
    readonly active: boolean;
    readonly trackers: number;
    readonly texts: ReadonlyMap<number, CategoryText>;
    readonly shown: ReadonlyMap<string, CategoryText>;
    readonly isNew: boolean;
    /** The stored position; null for a new category. */
    readonly storedOrder: number | null;
}

export interface CategoriesState {
    /** As stored, in the stored order. */
    readonly stored: readonly DraftCategory[];
    /** With the edits, in the order the person set. */
    readonly current: readonly DraftCategory[];
    /** The consent revision the server reported with the categories. */
    readonly revision: number;
    /** How many categories were added so far, for the next draft key. */
    readonly added: number;
}

/** What the server enforces, mirrored for feedback. */
export interface CategoryRules {
    /** The code grammar the server checks a new code against. */
    acceptsCode(code: string): boolean;
    /** The longest name, in characters; null when the server sent none. */
    readonly nameLimit: number | null;
    /** The longest description, in characters; null when the server sent none. */
    readonly descriptionLimit: number | null;
}

export const DEFAULT_STORE = 0;
export const NEW_KEY_PREFIX = '+';

/** The review rows of the item: the offered set and order, and one row per store view whose texts changed. */
export const CATEGORIES_ROW = 'categories';
const TEXTS_ROW_PREFIX = 'texts:';
export const textsRow = (store: number): string => `${TEXTS_ROW_PREFIX}${store}`;

/** The store view a texts row names; null for any other row. */
export function storeOfRow(row: string): number | null {
    const rest = row.startsWith(TEXTS_ROW_PREFIX) ? row.slice(TEXTS_ROW_PREFIX.length) : '';
    return /^\d+$/.test(rest) ? Number(rest) : null;
}

export type CategoryRefusal = 'unknown_category' | 'essential' | 'not_new' | 'at_edge';

export interface CategoryEdits {
    move: { readonly category: string; readonly direction: 'up' | 'down' };
    setOffered: { readonly category: string; readonly offered: boolean };
    /** A field left out keeps the text typed at the store; both empty removes it. */
    setText: {
        readonly store: number;
        readonly category: string;
        readonly name?: string;
        readonly description?: string;
    };
    removeText: { readonly store: number; readonly category: string };
    add: { readonly name: string };
    removeNew: { readonly category: string };
}

export type CategoryEdit<K extends keyof CategoryEdits = keyof CategoryEdits> = {
    [P in K]: { readonly type: P } & CategoryEdits[P];
}[K];

const sameText = (a: CategoryText | undefined, b: CategoryText | undefined): boolean =>
    (a ?? NO_TEXT).name === (b ?? NO_TEXT).name && (a ?? NO_TEXT).description === (b ?? NO_TEXT).description;

const isBlank = (text: CategoryText): boolean => text.name === '' && text.description === '';

/** Characters as the server counts them: by code point. */
export const characters = (text: string): number => [...text].length;

function fromStored(category: StoredCategory): DraftCategory {
    return {
        key: category.code,
        code: success(category.code),
        essential: category.essential,
        active: category.active,
        trackers: category.trackers,
        texts: category.texts,
        shown: category.shown,
        isNew: false,
        storedOrder: category.sortOrder,
    };
}

/** The stored categories, in the stored order, with no edit. */
export function categoriesFrom(stored: readonly StoredCategory[], revision: number): CategoriesState {
    const list = [...stored].sort((a, b) => a.sortOrder - b.sortOrder).map(fromStored);
    return { stored: list, current: list, revision, added: 0 };
}

/** The code a category is saved under; null while a new one has none that is valid. */
export const codeOf = (category: DraftCategory): string | null => (category.code.ok ? category.code.value : null);

/** The name visitors read at the default scope: the typed default text, else the built-in wording. */
export function defaultName(category: DraftCategory): string {
    const typed = category.texts.get(DEFAULT_STORE)?.name ?? '';
    return typed !== '' ? typed : category.shown.get('default')?.name ?? '';
}

/** The text visitors of a store view read when nothing is typed there: the default text, else the built-in. */
export function inheritedText(category: DraftCategory, store: number, scope: string): CategoryText {
    const typed = store === DEFAULT_STORE ? undefined : category.texts.get(DEFAULT_STORE);
    const shown = category.shown.get(scope) ?? NO_TEXT;
    return {
        name: typed !== undefined && typed.name !== '' ? typed.name : shown.name,
        description: typed !== undefined && typed.description !== '' ? typed.description : shown.description,
    };
}

/**
 * The position each category is saved at: its stored one while that still follows the one before, else ten after
 * it. Keyed by the category's key.
 */
export function positions(current: readonly DraftCategory[]): ReadonlyMap<string, number> {
    const placed = new Map<string, number>();
    let last: number | null = null;
    for (const category of current) {
        const stored = category.storedOrder;
        const position: number = stored !== null && (last === null || stored > last) ? stored : (last ?? -10) + 10;
        placed.set(category.key, position);
        last = position;
    }
    return placed;
}

/** The codes taken by every category but one. */
const takenBy = (current: readonly DraftCategory[], except: string): ReadonlySet<string> => new Set(current
    .filter((category) => category.key !== except)
    .map(codeOf)
    .filter((code): code is string => code !== null));

const replace = (state: CategoriesState, category: DraftCategory): CategoriesState => ({
    ...state,
    current: state.current.map((item) => (item.key === category.key ? category : item)),
});

/** A new category's code follows its default name. */
function withDerivedCode(state: CategoriesState, category: DraftCategory, rules: CategoryRules): DraftCategory {
    if (!category.isNew) {
        return category;
    }
    const name = category.texts.get(DEFAULT_STORE)?.name ?? '';
    return { ...category, code: deriveCategoryCode(name, takenBy(state.current, category.key), rules.acceptsCode) };
}

function find(state: CategoriesState, key: string): DraftCategory | undefined {
    return state.current.find((category) => category.key === key);
}

type EditHandler<K extends keyof CategoryEdits> = (
    state: CategoriesState,
    edit: CategoryEdit<K>,
    rules: CategoryRules,
) => Result<CategoriesState, CategoryRefusal>;

const EDITS: { readonly [K in keyof CategoryEdits]: EditHandler<K> } = {
    move: (state, edit) => {
        const index = state.current.findIndex((category) => category.key === edit.category);
        const category = state.current[index];
        if (category === undefined) {
            return failure('unknown_category');
        }
        const target = index + (edit.direction === 'up' ? -1 : 1);
        const other = state.current[target];
        if (category.essential || other === undefined) {
            return failure(category.essential ? 'essential' : 'at_edge');
        }
        if (other.essential) {
            return failure('essential');
        }
        const current = [...state.current];
        current[target] = category;
        current[index] = other;
        return success({ ...state, current });
    },
    setOffered: (state, edit) => {
        const category = find(state, edit.category);
        if (category === undefined) {
            return failure('unknown_category');
        }
        return category.essential ? failure('essential') : success(replace(state, { ...category, active: edit.offered }));
    },
    setText: (state, edit, rules) => {
        const category = find(state, edit.category);
        if (category === undefined) {
            return failure('unknown_category');
        }
        const typed = category.texts.get(edit.store) ?? NO_TEXT;
        const text = { name: edit.name ?? typed.name, description: edit.description ?? typed.description };
        const texts = new Map(category.texts);
        if (isBlank(text)) {
            texts.delete(edit.store);
        } else {
            texts.set(edit.store, text);
        }
        return success(replace(state, withDerivedCode(state, { ...category, texts }, rules)));
    },
    removeText: (state, edit, rules) => {
        const category = find(state, edit.category);
        if (category === undefined) {
            return failure('unknown_category');
        }
        const texts = new Map(category.texts);
        texts.delete(edit.store);
        return success(replace(state, withDerivedCode(state, { ...category, texts }, rules)));
    },
    add: (state, edit, rules) => {
        const name = edit.name.trim();
        const added = state.added + 1;
        const category: DraftCategory = {
            key: `${NEW_KEY_PREFIX}${added}`,
            code: deriveCategoryCode(name, takenBy(state.current, ''), rules.acceptsCode),
            essential: false,
            active: true,
            trackers: 0,
            texts: name === '' ? new Map() : new Map([[DEFAULT_STORE, { name, description: '' }]]),
            shown: new Map(),
            isNew: true,
            storedOrder: null,
        };
        return success({ ...state, current: [...state.current, category], added });
    },
    removeNew: (state, edit) => {
        const category = find(state, edit.category);
        if (category === undefined) {
            return failure('unknown_category');
        }
        return category.isNew
            ? success({ ...state, current: state.current.filter((item) => item.key !== category.key) })
            : failure('not_new');
    },
};

export function editCategories<K extends keyof CategoryEdits>(
    state: CategoriesState,
    edit: CategoryEdit<K>,
    rules: CategoryRules,
): Result<CategoriesState, CategoryRefusal> {
    const handler: EditHandler<K> = EDITS[edit.type];
    return handler(state, edit, rules);
}

const storedOf = (state: CategoriesState, key: string): DraftCategory | undefined =>
    state.stored.find((category) => category.key === key);

/** The stores whose texts differ between two versions of a category, in store order. */
function changedStores(before: DraftCategory | undefined, after: DraftCategory): readonly number[] {
    const stores = new Set([...(before?.texts.keys() ?? []), ...after.texts.keys()]);
    return [...stores]
        .filter((store) => !sameText(before?.texts.get(store), after.texts.get(store)))
        .sort((a, b) => a - b);
}

/** One category's change as the save endpoint takes it: the whole category, and the texts that changed. */
export interface CategoryChange {
    readonly code: string;
    readonly active: boolean;
    readonly sortOrder: number;
    readonly new: boolean;
    readonly texts: readonly { readonly store: number; readonly name: string; readonly description: string }[];
}

/** Every category the draft changes, in the current order; a new category without a valid code is not sent. */
export function categoryChanges(state: CategoriesState): readonly CategoryChange[] {
    const placed = positions(state.current);
    const changes: CategoryChange[] = [];
    for (const category of state.current) {
        const before = storedOf(state, category.key);
        const code = codeOf(category);
        const sortOrder = placed.get(category.key) ?? 0;
        const stores = changedStores(category.isNew ? undefined : before, category);
        const changed = category.isNew || before === undefined || before.active !== category.active
            || before.storedOrder !== sortOrder || stores.length > 0;
        if (code === null || !changed) {
            continue;
        }
        changes.push({
            code,
            active: category.active,
            sortOrder,
            new: category.isNew,
            texts: stores.map((store) => ({ store, ...(category.texts.get(store) ?? NO_TEXT) })),
        });
    }
    return changes;
}

const offeredCodes = (list: readonly DraftCategory[]): string =>
    list.filter((category) => category.active).map((category) => category.key).sort().join(',');

/** What the review says about the offered categories, when their set or order changed or one was added. */
export interface OfferedChange {
    readonly before: number;
    readonly after: number;
    /** The categories the draft keeps but does not offer. */
    readonly notOffered: readonly DraftCategory[];
    /** The set of offered categories changed: every visitor is asked again. */
    readonly askedAgain: boolean;
}

export interface TextsChange {
    readonly store: number;
    /** Names and descriptions that changed, each counted once. */
    readonly changed: number;
}

export interface CategoriesReview {
    readonly offered: OfferedChange | null;
    readonly texts: readonly TextsChange[];
}

export function categoriesReview(state: CategoriesState): CategoriesReview {
    const order = (list: readonly DraftCategory[]): string => list.map((category) => category.key).join(',');
    const offeredChanged = order(state.stored) !== order(state.current)
        || offeredCodes(state.stored) !== offeredCodes(state.current);
    const counts = new Map<number, number>();
    for (const category of state.current.filter((item) => !item.isNew)) {
        const before = storedOf(state, category.key);
        for (const store of changedStores(before, category)) {
            const was = before?.texts.get(store) ?? NO_TEXT;
            const now = category.texts.get(store) ?? NO_TEXT;
            const fields = Number(was.name !== now.name) + Number(was.description !== now.description);
            counts.set(store, (counts.get(store) ?? 0) + fields);
        }
    }
    return {
        offered: offeredChanged
            ? {
                before: state.stored.filter((category) => category.active).length,
                after: state.current.filter((category) => category.active).length,
                notOffered: state.current.filter((category) => !category.active),
                askedAgain: offeredCodes(state.stored) !== offeredCodes(state.current),
            }
            : null,
        texts: [...counts].sort(([a], [b]) => a - b).map(([store, changed]) => ({ store, changed })),
    };
}

/** The review rows the change of the category saved under `code` belongs to. */
export function rowsOfCategory(state: CategoriesState, code: string): readonly string[] {
    const category = state.current.find((item) => codeOf(item) === code);
    if (category === undefined) {
        return [];
    }
    const before = storedOf(state, category.key);
    const placedBefore = state.stored.findIndex((item) => item.key === category.key);
    const placedNow = state.current.findIndex((item) => item.key === category.key);
    const offered = category.isNew || before === undefined || before.active !== category.active
        || placedBefore !== placedNow;
    const texts = category.isNew ? [] : changedStores(before, category).map(textsRow);
    return offered ? [CATEGORIES_ROW, ...texts] : texts;
}

export const isPending = (state: CategoriesState): boolean => categoryChanges(state).length > 0
    || state.current.some((category) => category.isNew);

/** The draft without the change one review row names; an unknown row changes nothing. */
export function discardRow(state: CategoriesState, row: string): CategoriesState {
    if (row === CATEGORIES_ROW) {
        const kept = state.current.filter((category) => !category.isNew);
        const byKey = new Map(kept.map((category) => [category.key, category]));
        const current = state.stored
            .map((stored) => byKey.get(stored.key))
            .filter((category): category is DraftCategory => category !== undefined)
            .map((category) => ({ ...category, active: storedOf(state, category.key)?.active ?? category.active }));
        return { ...state, current };
    }
    const store = storeOfRow(row);
    if (store === null) {
        return state;
    }
    return {
        ...state,
        current: state.current.map((category) => {
            const before = storedOf(state, category.key);
            if (category.isNew || before === undefined) {
                return category;
            }
            const texts = new Map(category.texts);
            const was = before.texts.get(store);
            if (was === undefined) {
                texts.delete(store);
            } else {
                texts.set(store, was);
            }
            return { ...category, texts };
        }),
    };
}

export const discardAll = (state: CategoriesState): CategoriesState => ({ ...state, current: state.stored });

/** Why a category cannot be saved as it stands; the server checks every value again. */
export type CategoryProblem =
    | { readonly kind: 'name_missing'; readonly category: DraftCategory }
    | { readonly kind: 'name_too_long'; readonly category: DraftCategory; readonly store: number; readonly limit: number }
    | {
        readonly kind: 'description_too_long';
        readonly category: DraftCategory;
        readonly store: number;
        readonly limit: number;
    }
    | { readonly kind: 'code_invalid'; readonly category: DraftCategory };

export function categoryProblems(state: CategoriesState, rules: CategoryRules): readonly CategoryProblem[] {
    const problems: CategoryProblem[] = [];
    for (const category of state.current) {
        if (defaultName(category).trim() === '') {
            problems.push({ kind: 'name_missing', category });
        }
        if (category.isNew && !category.code.ok && defaultName(category).trim() !== '') {
            problems.push({ kind: 'code_invalid', category });
        }
        for (const [store, text] of category.texts) {
            if (rules.nameLimit !== null && characters(text.name) > rules.nameLimit) {
                problems.push({ kind: 'name_too_long', category, store, limit: rules.nameLimit });
            }
            if (rules.descriptionLimit !== null && characters(text.description) > rules.descriptionLimit) {
                problems.push({ kind: 'description_too_long', category, store, limit: rules.descriptionLimit });
            }
        }
    }
    return problems;
}

/** What the save endpoint answered: the stored categories, the revision, and the categories it refused. */
export interface CategoriesAnswer {
    readonly categories: readonly StoredCategory[];
    readonly revision: number;
    readonly refused: readonly { readonly code: string }[];
}

/**
 * The draft after the endpoint answered what `sent` held. The answer is what is stored now; a refused category keeps
 * every change it had, and a change made since `sent` is kept over the answer's value.
 */
export function rebaseCategories(current: CategoriesState, sent: CategoriesState, answer: CategoriesAnswer): CategoriesState {
    const refused = new Set(answer.refused.map((item) => item.code));
    const stored = categoriesFrom(answer.categories, answer.revision).stored;
    const storedByCode = new Map(stored.map((category) => [category.key, category]));
    const sentByKey = new Map(sent.current.map((category) => [category.key, category]));
    const merged: DraftCategory[] = [];
    for (const category of current.current) {
        const code = codeOf(category);
        const answered = code === null ? undefined : storedByCode.get(code);
        if (answered === undefined || (code !== null && refused.has(code))) {
            if (category.isNew || answered !== undefined) {
                merged.push(category);
            }
            continue;
        }
        const was = sentByKey.get(category.key);
        const stores = new Set([...category.texts.keys(), ...answered.texts.keys()]);
        const texts = new Map<number, CategoryText>();
        for (const store of stores) {
            const mine = category.texts.get(store);
            const kept = was !== undefined && sameText(was.texts.get(store), mine) ? answered.texts.get(store) : mine;
            if (kept !== undefined) {
                texts.set(store, kept);
            }
        }
        merged.push({
            ...answered,
            active: was !== undefined && was.active !== category.active ? category.active : answered.active,
            texts,
        });
    }
    const order = (list: readonly DraftCategory[]): string => list.map((category) => category.key).join(',');
    const sameOrder = order(current.current) === order(sent.current);
    const known = new Set(merged.map((category) => category.key));
    const fresh = stored.filter((category) => !known.has(category.key));
    const ordered = sameOrder
        ? [
            ...stored.map((item) => merged.find((category) => category.key === item.key) ?? item),
            ...merged.filter((category) => !storedByCode.has(category.key)),
        ]
        : [...merged, ...fresh];
    return { stored, current: ordered, revision: answer.revision, added: current.added };
}
