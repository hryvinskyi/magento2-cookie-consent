/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** What the Trackers tab's components are handed besides the page's frame: the shared state and what the document says. */
import type { StoreView, TextHelp } from '../../domain/model.ts';
import type { TrackerStore } from '../application/tracker-store.ts';

export interface TrackersEnv {
    readonly store: TrackerStore;
    readonly textHelp: TextHelp;
    readonly stores: readonly StoreView[];
    /** The default texts' locale. */
    readonly defaultLocale: string;
    /** The store view the address asked the page to show; null for none. */
    readonly startScope: number | null;
}
