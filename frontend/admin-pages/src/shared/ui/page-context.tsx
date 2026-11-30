/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What a page's components read: its wording, its formatting and the clock. The page's composition root provides it
 * once; a test provides its own. Read through `usePage()`, which fails loudly outside a provider: a component drawn
 * without its wording is a wiring fault.
 */
import { createContext, type ComponentChildren, type JSX } from 'preact';
import { useContext } from 'preact/hooks';
import type { Translator } from '@hryvinskyi/admin-ui';
import type { Format } from '../format.ts';

/** Now, in unix seconds. */
export interface Clock {
    now(): number;
}

export interface Page {
    readonly translator: Translator;
    readonly format: Format;
    readonly clock: Clock;
}

const PageContext = createContext<Page | null>(null);

export function PageProvider({ page, children }: { readonly page: Page; readonly children: ComponentChildren }): JSX.Element {
    return <PageContext.Provider value={page}>{children}</PageContext.Provider>;
}

/** A page component was drawn outside a `PageProvider`. */
export class MissingPageError extends Error {
    constructor() {
        super('A page component was drawn outside its PageProvider.');
        this.name = 'MissingPageError';
    }
}

export function usePage(): Page {
    const page = useContext(PageContext);
    if (page === null) {
        throw new MissingPageError();
    }
    return page;
}
