/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** Binds the shared Trackers state to a component: it draws again with every new state of the store. */
import { useEffect, useState } from 'preact/hooks';
import type { TrackerStore } from './tracker-store.ts';
import type { TrackersState } from './tracker-state.ts';

export function useTrackers(store: TrackerStore): TrackersState {
    const [state, setState] = useState<TrackersState>(store.state());
    useEffect(() => {
        setState(store.state());
        return store.subscribe(setState);
    }, [store]);
    return state;
}
