/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { RequestError } from '@hryvinskyi/admin-ui';
import type { RaiseAnswer } from '../../domain/model.ts';
import { scripted } from '../../../test/declaration-harness.tsx';
import { changesOf, germanTrackers, listingOf, rawTrackers, written, withRow } from '../../../test/tracker-fixtures.ts';
import { scriptedTrackers } from '../../../test/trackers-harness.tsx';
import { createTrackerStore, type TrackerStore } from './tracker-store.ts';
import type { OpenDrawer, TrackersState } from './tracker-state.ts';

const settled = (): Promise<void> => new Promise((resolve) => setTimeout(resolve, 0));

function build(): { readonly store: TrackerStore; readonly trackers: ReturnType<typeof scriptedTrackers>; readonly categories: ReturnType<typeof scripted>; readonly logged: unknown[] } {
    const trackers = scriptedTrackers();
    const categories = scripted();
    const logged: unknown[] = [];
    const store = createTrackerStore(
        { endpoints: trackers.endpoints, raise: categories.endpoints.raise, logger: { error: (_message, detail) => void logged.push(detail) } },
        { scope: 0, filter: 'all', tracker: null },
    );
    return { store, trackers, categories, logged };
}

const drawerOf = (store: TrackerStore): OpenDrawer => {
    const { drawer } = store.state();
    if (drawer.kind !== 'open') {
        throw new Error('The drawer is closed.');
    }
    return drawer;
};

const loadedRows = (state: TrackersState): number => (state.listing.kind === 'loaded' ? state.listing.value.trackers.length : -1);

/** A store whose default texts are in, with the drawer opened on a tracker. */
async function opened(pattern: string): Promise<ReturnType<typeof build>> {
    const built = build();
    built.store.sync(0, 4);
    built.trackers.of('list')[0]?.answer.resolve(listingOf(rawTrackers()));
    await settled();
    const row = listingOf(rawTrackers()).trackers.find((candidate) => candidate.pattern === pattern);
    built.store.open(row?.id ?? 0);
    return built;
}

describe('the shared Trackers state reads what the page shows', () => {
    it('reads the scope once whatever the number of components that ask', async () => {
        const { store, trackers } = build();

        store.sync(0, 4);
        store.sync(0, 4);
        trackers.of('list')[0]?.answer.resolve(listingOf(rawTrackers()));
        await settled();

        assert.equal(trackers.of('list').length, 1);
        assert.deepEqual(trackers.of('list')[0]?.args, [0]);
        assert.equal(loadedRows(store.state()), 19);
    });

    it('reads another scope afresh, and a slow answer for the one before never replaces it', async () => {
        const { store, trackers } = build();
        store.sync(0, 4);
        store.sync(2, 4);

        trackers.of('list')[1]?.answer.resolve(listingOf(germanTrackers()));
        trackers.of('list')[0]?.answer.resolve(listingOf(rawTrackers().slice(0, 2)));
        await settled();

        assert.equal(store.state().scope, 2);
        assert.equal(loadedRows(store.state()), 19);
        assert.equal(trackers.of('list')[0]?.signal.aborted, true, 'the newer read aborts the one before');
    });

    it('reads the changes again when the revision moves, keeping the list in place while it does', async () => {
        const { store, trackers } = build();
        store.sync(0, 4);
        trackers.of('list')[0]?.answer.resolve(listingOf(rawTrackers()));
        await settled();

        store.sync(0, 5);

        assert.equal(trackers.of('list').length, 2);
        assert.equal(loadedRows(store.state()), 19, 'no loading state in between');
        trackers.of('list')[1]?.answer.resolve(listingOf(rawTrackers(), { changes: changesOf({ revision: 5, added: 0, edited: 0 }) }));
        await settled();
        const { listing } = store.state();
        assert.equal(listing.kind === 'loaded' ? listing.value.changes.revision : null, 5);
    });

    it('says a read failed and reads again on retry', async () => {
        const { store, trackers, logged } = build();
        store.sync(0, 4);

        trackers.of('list')[0]?.answer.reject(new RequestError('network'));
        await settled();
        assert.equal(store.state().listing.kind, 'failed');
        assert.equal(logged.length, 1, 'the details are logged, not shown');

        store.retry();
        assert.equal(store.state().listing.kind, 'loading');
        assert.equal(trackers.of('list').length, 2);
    });

    it('tells a subscriber of every new state until it stops', async () => {
        const { store, trackers } = build();
        const seen: string[] = [];
        const stop = store.subscribe((state) => seen.push(state.listing.kind));

        store.sync(0, 4);
        trackers.of('list')[0]?.answer.resolve(listingOf(rawTrackers()));
        await settled();
        stop();
        store.typeQuery('google');

        assert.deepEqual(seen, ['loaded']);
        assert.equal(store.state().query, 'google');
    });

    it('stops every request when the page goes away', async () => {
        const { store, trackers } = build();
        store.sync(0, 4);

        store.dispose();

        assert.equal(trackers.of('list')[0]?.signal.aborted, true);
    });
});

describe('saving a tracker', () => {
    it('does not send a draft that has no name or no category, and shows what is wrong with it', async () => {
        const { store, trackers } = await opened('_ga');
        store.add();

        store.save();

        assert.deepEqual(trackers.of('save'), []);
        assert.equal(drawerOf(store).tried, true);
    });

    it('sends an added tracker with its scope and keeps one write on its way at a time', async () => {
        const { store, trackers } = await opened('_ga');
        store.add();
        store.change({ pattern: '_x', category: 'statistics', purpose: 'Counts.' });

        store.save();
        store.save();

        assert.equal(trackers.of('save').length, 1);
        assert.equal(store.state().busy, true);
        const [scope, draft] = trackers.of('save')[0]?.args ?? [];
        assert.equal(scope, 0);
        assert.equal((draft as { pattern: string }).pattern, '_x');
        trackers.of('save')[0]?.answer.resolve(written(rawTrackers(), { id: 20 }));
        await settled();
        assert.equal(store.state().busy, false);
        assert.deepEqual(store.state().outcome, { kind: 'added', pattern: '_x' });
        assert.equal(store.state().drawer.kind, 'closed');
    });

    it('keeps the drawer open on a refusal, and reads the list again when the write failed', async () => {
        const { store, trackers } = await opened('_ga');
        store.change({ pattern: '_race' });
        store.save();

        trackers.of('save')[0]?.answer.resolve(written(rawTrackers(), { refused: { reason: 'pattern_taken', patternReason: null } }));
        await settled();
        assert.equal(drawerOf(store).refusal?.reason, 'pattern_taken');

        store.save();
        trackers.of('save')[1]?.answer.reject(new RequestError('timeout'));
        await settled();
        assert.equal(store.state().outcome?.kind, 'writeFailed');
        assert.equal(trackers.of('list').length, 2, 'a write that timed out may have been stored all the same');
    });

    it('removes a tracker only after its confirmation', async () => {
        const { store, trackers } = await opened('_ga');

        store.remove();
        assert.deepEqual(trackers.of('remove'), [], 'not confirmed');

        store.askRemoval();
        store.remove();
        assert.equal(trackers.of('remove').length, 1);
        assert.deepEqual(trackers.of('remove')[0]?.args, [0, 10]);
        trackers.of('remove')[0]?.answer.resolve(written(rawTrackers().slice(1)));
        await settled();
        assert.deepEqual(store.state().outcome, { kind: 'removed', pattern: '_ga' });
        assert.equal(loadedRows(store.state()), 18);
    });
});

describe('text help from the drawer', () => {
    it('suggests for the default texts with what the drawer holds, and fills the draft', async () => {
        const { store, trackers } = await opened('_uetmsclkid');

        store.help();

        assert.equal(drawerOf(store).help.kind, 'busy');
        assert.deepEqual(trackers.of('suggest')[0]?.args, [
            { scope: 0, name: '_uetmsclkid', kind: 'cookie', provider: 'Microsoft', category: 'marketing', purpose: '' },
        ]);
        trackers.of('suggest')[0]?.answer.resolve({ outcome: 'answered', text: 'Links ad clicks.', category: '', provider: '', providerUrl: '', retention: '', reason: '' });
        await settled();
        assert.equal(drawerOf(store).draft.purpose, 'Links ad clicks.');
        assert.equal(drawerOf(store).help.kind, 'applied');
        assert.equal(trackers.of('save').length, 0, 'a suggestion is a draft: nothing is saved');
    });

    it('does not ask again while it works, and never suggests for a name that is not typed', async () => {
        const { store, trackers } = await opened('_uetmsclkid');
        store.help();
        store.help();
        assert.equal(trackers.of('suggest').length, 1);

        const fresh = build();
        fresh.store.sync(0, 4);
        fresh.trackers.of('list')[0]?.answer.resolve(listingOf(rawTrackers()));
        await settled();
        fresh.store.add();
        fresh.store.help();
        assert.deepEqual(fresh.trackers.of('suggest'), []);
        assert.equal(drawerOf(fresh.store).tried, true);
    });

    it('translates the default text into a store view, and how long it is kept after it', async () => {
        const built = build();
        built.store.sync(2, 4);
        built.trackers.of('list')[0]?.answer.resolve(listingOf(germanTrackers().map((row) => (row['pattern'] === '_clsk' ? { ...row } : row))));
        await settled();
        const clsk = listingOf(germanTrackers()).trackers.find((row) => row.pattern === '_ga');
        built.store.open(clsk?.id ?? 0);

        built.store.help();

        assert.deepEqual(built.trackers.of('translate')[0]?.args, [
            { text: 'Tells visitors apart to count visits and returning visitors.', kind: 'purpose', from: 0, to: 2 },
        ]);
        built.trackers.of('translate')[0]?.answer.resolve({ outcome: 'answered', text: 'Übersetzt.', category: '', provider: '', providerUrl: '', retention: '', reason: '' });
        await settled();
        assert.deepEqual(built.trackers.of('translate')[1]?.args, [{ text: '2 years', kind: 'retention', from: 0, to: 2 }]);
        built.trackers.of('translate')[1]?.answer.resolve({ outcome: 'answered', text: '2 Jahre', category: '', provider: '', providerUrl: '', retention: '', reason: '' });
        await settled();
        assert.equal(drawerOf(built.store).draft.purpose, 'Übersetzt.');
        assert.equal(drawerOf(built.store).draft.retention, '2 Jahre');
    });

    it('stops a translation at the first answer that gives no text', async () => {
        const built = build();
        built.store.sync(2, 4);
        built.trackers.of('list')[0]?.answer.resolve(listingOf(germanTrackers()));
        await settled();
        built.store.open(listingOf(germanTrackers()).trackers.find((row) => row.pattern === '_ga')?.id ?? 0);

        built.store.help();
        built.trackers.of('translate')[0]?.answer.resolve({ outcome: 'paused', text: '', category: '', provider: '', providerUrl: '', retention: '', reason: 'Limit reached.' });
        await settled();

        assert.equal(built.trackers.of('translate').length, 1, 'the second text is not asked for');
        assert.deepEqual(drawerOf(built.store).help, { kind: 'unanswered', outcome: 'paused', reason: 'Limit reached.' });
    });

    it('suggests in a store view for a tracker the default texts show no purpose for, and says a request failed', async () => {
        const built = build();
        built.store.sync(2, 4);
        const unworded = { defaultText: null, reference: { purpose: '', retention: '' } };
        built.trackers.of('list')[0]?.answer.resolve(listingOf(withRow(germanTrackers(), '_clsk', unworded)));
        await settled();
        built.store.open(listingOf(germanTrackers()).trackers.find((row) => row.pattern === '_clsk')?.id ?? 0);

        built.store.help();
        assert.equal(built.trackers.of('suggest')[0]?.args[0] !== undefined, true);
        built.trackers.of('suggest')[0]?.answer.reject(new RequestError('network'));
        await settled();

        assert.equal(drawerOf(built.store).help.kind, 'failed');
    });
});

describe('asking every visitor again', () => {
    const answer = (current: number): RaiseAnswer => ({ revision: { current, since: null }, raised: true });

    it('raises from the revision the page showed and hands the revision after it back', async () => {
        const { store, categories } = build();
        store.askRaise();

        const raising = store.raise(4);
        assert.equal(store.state().raise, 'raising');
        assert.deepEqual(categories.of('raise')[0]?.args, [4]);
        categories.of('raise')[0]?.answer.resolve(answer(5));

        assert.deepEqual(await raising, { current: 5, since: null });
        assert.equal(store.state().raise, 'idle');
        assert.deepEqual(store.state().outcome, { kind: 'raised', revision: 5 });
    });

    it('does not raise twice at once, and says when it failed', async () => {
        const { store, categories } = build();

        const first = store.raise(4);
        assert.equal(await store.raise(4), null);
        categories.of('raise')[0]?.answer.reject(new RequestError('network'));

        assert.equal(await first, null);
        assert.equal(store.state().outcome?.kind, 'raiseFailed');
        assert.equal(categories.of('raise').length, 1);
    });
});
