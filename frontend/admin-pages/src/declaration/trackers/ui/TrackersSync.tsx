/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Keeps the Trackers state in step with the page: it tells the store the scope and revision the page shows, so the
 * trackers and the changes since the revision are read for them, tells the page how many trackers there are, moves
 * the page to the store view the address named, and stops the store's requests when the page goes away. It draws
 * nothing, and sits where the page always draws it, above the tabs.
 */
import { useEffect, useRef } from 'preact/hooks';
import { useTrackers } from '../application/use-trackers.ts';
import type { DeclarationFrame } from '../../ui/DeclarationPage.tsx';
import type { TrackersEnv } from './tracker-env.ts';

export interface TrackersSyncProps {
    readonly env: TrackersEnv;
    readonly frame: DeclarationFrame;
}

export function TrackersSync({ env, frame }: TrackersSyncProps): null {
    const { store } = env;
    const state = useTrackers(store);
    const moved = useRef(false);
    const waiting = env.startScope !== null && !moved.current && frame.scope !== env.startScope;

    useEffect(() => () => store.dispose(), [store]);
    useEffect(() => {
        if (waiting && env.startScope !== null) {
            moved.current = true;
            frame.chooseScope(env.startScope);
        }
    }, [waiting, env.startScope, frame]);
    useEffect(() => {
        if (!waiting) {
            store.sync(frame.scope, frame.revision.current);
        }
    }, [store, waiting, frame.scope, frame.revision.current]);
    useEffect(() => {
        if (state.listing.kind === 'loaded') {
            frame.trackersCounted(state.listing.value.trackers.length);
        }
    }, [state.listing, frame.trackersCounted]);
    return null;
}
