/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Records page's components read besides the page's wording: record times in the admin's locale and time
 * zone, the store views by id, the addresses of the two downloads and the clipboard. The page's composition root
 * provides it once; a test provides its own. Read through `useRecordsEnv()`, which fails loudly outside a provider.
 */
import { createContext, type ComponentChildren, type JSX } from 'preact';
import { useContext } from 'preact/hooks';
import type { RecordTime } from '../adapters/record-time.ts';
import type { RecordsAddresses } from '../adapters/records-endpoints.ts';
import type { StoreView } from '../domain/model.ts';
import type { Clipboard } from '../application/ports.ts';

export interface RecordsEnv {
    readonly time: RecordTime;
    readonly stores: ReadonlyMap<number, StoreView>;
    readonly addresses: RecordsAddresses;
    readonly clipboard: Clipboard;
}

const RecordsContext = createContext<RecordsEnv | null>(null);

export function RecordsEnvProvider({ env, children }: { readonly env: RecordsEnv; readonly children: ComponentChildren }): JSX.Element {
    return <RecordsContext.Provider value={env}>{children}</RecordsContext.Provider>;
}

/** A Records component was drawn outside a `RecordsEnvProvider`. */
export class MissingRecordsEnvError extends Error {
    constructor() {
        super('A Records page component was drawn outside its RecordsEnvProvider.');
        this.name = 'MissingRecordsEnvError';
    }
}

export function useRecordsEnv(): RecordsEnv {
    const env = useContext(RecordsContext);
    if (env === null) {
        throw new MissingRecordsEnvError();
    }
    return env;
}
