/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the page knows of each store view's check, for the life of the page: the latest run it saw, the latest one
 * that finished, and whether the wizard saved something after that one. The Check step writes into it; the step's
 * summary and attention, and the Review's switch-on warning, read it, so they follow a run that ended while the
 * person was elsewhere. Until the page sees a run of a store view, that store view's newest finished run is the one
 * the page started with.
 *
 * Nothing here is module state: the plug-in's registration makes one memory per page.
 */
import type { CheckRun } from '../domain/check-result.ts';

export interface CheckEntry {
    /** What the step shows: the latest run seen, running or ended; null when there is none. */
    readonly latest: CheckRun | null;
    /** The latest run that finished; null when none did. */
    readonly finished: CheckRun | null;
    /** The wizard saved something after `finished` started. */
    readonly savedSince: boolean;
}

export interface CheckMemory {
    /** The store view's entry; `seed` is its newest finished run as the page started with it. */
    entry(store: string, seed: CheckRun | null): CheckEntry;
    /** Every store view's latest finished run, the page's start counting for the ones it has not seen run. */
    lastFinished(seeds: ReadonlyMap<string, CheckRun | null>): readonly CheckRun[];
    /** A run the page saw, as the server answered it last. */
    record(store: string, run: CheckRun): void;
    /** The wizard started a save: every finished run may no longer describe the storefront. */
    noteSave(): void;
    /** Calls the listener after every change; returns the unsubscribe. */
    subscribe(listener: () => void): () => void;
}

const seeded = (seed: CheckRun | null): CheckEntry => ({ latest: seed, finished: seed, savedSince: false });

export function createCheckMemory(): CheckMemory {
    const entries = new Map<string, CheckEntry>();
    const listeners = new Set<() => void>();
    let saves = 0;
    const announce = (): void => listeners.forEach((listener) => listener());

    return {
        entry: (store, seed) => {
            const entry = entries.get(store);
            if (entry !== undefined) {
                return entry;
            }
            return { ...seeded(seed), savedSince: saves > 0 && seed !== null };
        },
        lastFinished: (seeds) => {
            const stores = new Set([...seeds.keys(), ...entries.keys()]);
            return [...stores].flatMap((store) => {
                const finished = (entries.get(store) ?? seeded(seeds.get(store) ?? null)).finished;
                return finished === null ? [] : [finished];
            });
        },
        record: (store, run) => {
            const before = entries.get(store) ?? seeded(null);
            entries.set(store, run.outcome === 'finished'
                ? { latest: run, finished: run, savedSince: before.finished?.runId === run.runId && before.savedSince }
                : { ...before, latest: run });
            announce();
        },
        noteSave: () => {
            saves += 1;
            entries.forEach((entry, store) => entries.set(store, { ...entry, savedSince: entry.finished !== null }));
            announce();
        },
        subscribe: (listener) => {
            listeners.add(listener);
            return () => {
                listeners.delete(listener);
            };
        },
    };
}
