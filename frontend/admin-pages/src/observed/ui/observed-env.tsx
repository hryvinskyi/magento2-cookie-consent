/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Observed page's components read besides the page's wording: its dates, the store views and the
 * categories by their codes, the pages it links to, what the admin may do, and text help. The page's composition root
 * provides it once; a test provides its own. Read through `useObservedEnv()`, which fails loudly outside a provider.
 */
import { createContext, type ComponentChildren, type JSX } from 'preact';
import { useContext } from 'preact/hooks';
import type { ObservedTime } from '../adapters/observed-time.ts';
import type { TextHelp } from '../../shared/domain/text-help.ts';
import type { Category, Links } from '../domain/model.ts';

export interface ObservedEnv {
    readonly time: ObservedTime;
    /** Store view names by id. */
    readonly stores: ReadonlyMap<number, string>;
    readonly categories: readonly Category[];
    /** Category names by code. */
    readonly categoryNames: ReadonlyMap<string, string>;
    readonly links: Links;
    readonly permissions: { readonly startCollecting: boolean; readonly raise: boolean };
    readonly textHelp: TextHelp;
    /** The rows one read of the list holds. */
    readonly pageSize: number;
    /** The Declaration's address that opens a tracker; null when the admin may not open the Declaration. */
    readonly trackerUrl: (trackerId: number) => string | null;
}

const ObservedContext = createContext<ObservedEnv | null>(null);

export function ObservedEnvProvider({ env, children }: { readonly env: ObservedEnv; readonly children: ComponentChildren }): JSX.Element {
    return <ObservedContext.Provider value={env}>{children}</ObservedContext.Provider>;
}

/** An Observed component was drawn outside an `ObservedEnvProvider`. */
export class MissingObservedEnvError extends Error {
    constructor() {
        super('An Observed page component was drawn outside its ObservedEnvProvider.');
        this.name = 'MissingObservedEnvError';
    }
}

export function useObservedEnv(): ObservedEnv {
    const env = useContext(ObservedContext);
    if (env === null) {
        throw new MissingObservedEnvError();
    }
    return env;
}

/** The name of a category code; the code itself for a category the page does not know. */
export const categoryName = (env: ObservedEnv, code: string): string => env.categoryNames.get(code) ?? code;
