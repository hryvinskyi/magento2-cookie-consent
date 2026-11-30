/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The texts the text help suggested, remembered per scope and field for as long as the page lives, so a field keeps
 * the suggestion's attribution line while it still holds the suggested text — whichever step was visited in between —
 * and loses it once the merchant edits the text.
 */

export interface SuggestionMarks {
    /** Remembers that `text` was suggested for the field at the scope. */
    mark(scope: string, field: string, text: string): void;
    /** The text suggested for the field at the scope; null when none was. */
    suggested(scope: string, field: string): string | null;
    /** Calls the listener after every new mark; returns the unsubscribe. */
    subscribe(listener: () => void): () => void;
}

export function createSuggestionMarks(): SuggestionMarks {
    const marks = new Map<string, string>();
    const listeners = new Set<() => void>();
    const name = (scope: string, field: string): string => `${scope}\u0000${field}`;
    return {
        mark: (scope, field, text) => {
            marks.set(name(scope, field), text);
            listeners.forEach((listener) => listener());
        },
        suggested: (scope, field) => marks.get(name(scope, field)) ?? null,
        subscribe: (listener) => {
            listeners.add(listener);
            return () => {
                listeners.delete(listener);
            };
        },
    };
}

/** Whether a field still holds the text suggested for it. */
export const isSuggested = (marks: SuggestionMarks, scope: string, field: string, value: string): boolean =>
    marks.suggested(scope, field) === value && value !== '';
