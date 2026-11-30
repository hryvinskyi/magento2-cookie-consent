/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Declaration's Trackers tab and its change strip in every state they draw, from data as the server answers it:
 * nineteen trackers grouped by category with three changes since revision 4, none changed, the chips and the search,
 * a folded group, the German texts with the English ones in grey, the strip and asking every visitor again, loading,
 * could-not-load and the narrow table. The drawer and text help are in `tracker-drawer.test.tsx`. Every drawing reads
 * its words through one recording translator: nothing may be missing, and every phrase the tab's contract lists must
 * have been read by one test of either file.
 */
import assert from 'node:assert/strict';
import { after, afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, screen, waitFor } from '@testing-library/preact';
import { RequestError } from '@hryvinskyi/admin-ui';
import { dataWith, rawRows, withRow as withCategory } from '../../../test/declaration-fixtures.ts';
import { phraseLog, wording } from '../../../test/harness.tsx';
import {
    changesOf,
    germanTrackers,
    listingOf,
    rawTrackers,
    withRow,
    written,
} from '../../../test/tracker-fixtures.ts';
import { drawTrackers, trackerKeysOf, type DrawnTrackers } from '../../../test/trackers-harness.tsx';

afterEach(cleanup);

/** One log across every drawing of this file. */
const log = phraseLog();

/** A phrase as the test translator words it, its placeholders filled. */
function words(key: string, ...params: readonly (string | number)[]): string {
    return wording(key).replace(/%(\d+)/g, (placeholder, position: string) => String(params[Number(position) - 1] ?? placeholder));
}

/** A counted phrase: its `.other` form, the count first. */
const many = (key: string, count: number, ...params: readonly (string | number)[]): string => words(`${key}.other`, count, ...params);

const has = (text: string): boolean => (document.body.textContent ?? '').includes(text);
const settled = (): Promise<void> => new Promise((resolve) => setTimeout(resolve, 5));
const table = (): HTMLElement => screen.getByRole('table');
const rowButtons = (): string[] =>
    [...table().querySelectorAll('.hui-table__open')].map((button) => button.getAttribute('aria-label') ?? '');
const groups = (): string[] =>
    [...table().querySelectorAll('.hui-table__group-toggle')].map((toggle) => toggle.querySelector('.hui-table__group-label')?.textContent ?? '');
const groupToggle = (label: string): HTMLElement => {
    const found = [...table().querySelectorAll<HTMLElement>('.hui-table__group-toggle')].find(
        (toggle) => toggle.querySelector('.hui-table__group-label')?.textContent === label,
    );
    if (found === undefined) {
        throw new Error(`No group ${label}`);
    }
    return found;
};
const button = (name: string): HTMLElement => screen.getByRole('button', { name });
const chip = (label: string): HTMLElement => screen.getByRole('button', { name: new RegExp(`^${label}`) });
const rowOf = (pattern: string): HTMLElement => {
    const opener = table().querySelector(`[aria-label="${pattern}"]`);
    const row = opener?.closest('[role="row"]');
    if (!(row instanceof HTMLElement)) {
        throw new Error(`No row ${pattern}`);
    }
    return row;
};

/** The page drawn and its first read answered. */
async function drawn(options: Partial<Parameters<typeof drawTrackers>[0]> = {}, listing = listingOf(rawTrackers())): Promise<DrawnTrackers> {
    const page = drawTrackers({ log, ...options });
    page.trackers.of('list')[0]?.answer.resolve(listing);
    await waitFor(() => assert.ok(document.querySelector('.hui-table__open') !== null || screen.queryByRole('status') === null));
    await settled();
    return page;
}

describe('d1 the Trackers tab with three changes', () => {
    it('opens first, with every tracker grouped by category in the order visitors see them', async () => {
        const { trackers } = await drawn();

        assert.deepEqual(trackers.of('list').map((call) => call.args), [[0]]);
        assert.equal(screen.getByRole('tab', { selected: true }).textContent?.startsWith(words('declaration.tabs.trackers')), true);
        assert.deepEqual(groups(), ['Necessary', 'Preferences', 'Statistics', 'Marketing'].map((name) => name));
        assert.equal(rowButtons().length, 19);
        assert.deepEqual(rowButtons().slice(0, 3), ['PHPSESSID', 'form_key', 'private_content_version']);
    });

    it('says how many trackers each group holds and how its category is offered', async () => {
        await drawn();

        const necessary = groupToggle('Necessary');
        assert.ok((necessary.textContent ?? '').includes(many('declaration.trackers.count', 5)));
        assert.ok((necessary.textContent ?? '').includes(words('declaration.trackers.status.alwaysOn')));
        assert.ok((groupToggle('Preferences').textContent ?? '').includes(words('declaration.trackers.status.offered')));
    });

    it('says where each tracker came from, with the day for one from Observed', async () => {
        await drawn();

        assert.ok((rowOf('PHPSESSID').textContent ?? '').includes(words('declaration.trackers.source.builtIn')));
        assert.ok((rowOf('_ga').textContent ?? '').includes(words('declaration.trackers.source.known')));
        assert.ok((rowOf('_clsk').textContent ?? '').includes(words('declaration.trackers.source.observed', '6 November 2026')));
        assert.ok((rowOf('_ga').textContent ?? '').includes(words('declaration.trackers.kind.cookie')));
        assert.ok((rowOf('recently_viewed_product').textContent ?? '').includes(words('declaration.trackers.kind.local_storage')));
    });

    it('marks each tracker that changed and flags the one that has no purpose yet', async () => {
        await drawn();

        assert.ok((rowOf('_ga').textContent ?? '').includes(words('declaration.trackers.change.edited')));
        assert.ok((rowOf('_clsk').textContent ?? '').includes(words('declaration.trackers.change.added')));
        assert.equal((rowOf('store').textContent ?? '').includes(words('declaration.trackers.change.added')), false);
        assert.ok((rowOf('_uetmsclkid').textContent ?? '').includes(words('declaration.trackers.warn.noPurpose')));
        assert.equal(rowOf('_uetmsclkid').getAttribute('data-flag'), 'warning');
        assert.equal(rowOf('_ga').getAttribute('data-flag'), null);
    });

    it('shows how long a tracker is kept, and for the shop\'s own cookie the lifetime of a choice', async () => {
        await drawn();

        assert.ok((rowOf('_ga').textContent ?? '').includes('2 years'));
        assert.ok((rowOf('hryvinskyi_cookie_consent').textContent ?? '').includes(many('declaration.trackers.keptFor.months', 12)));
        cleanup();
        await drawn({}, listingOf(rawTrackers(), { lifetimeDays: 400 }));
        assert.ok((rowOf('hryvinskyi_cookie_consent').textContent ?? '').includes(many('declaration.trackers.keptFor.days', 400)));
    });

    it('counts the trackers in its tab', async () => {
        await drawn();

        assert.ok(screen.getByRole('tab', { name: new RegExp(words('declaration.tabs.trackers')) }).textContent?.includes('19'));
    });

    it('tells how a category that is not offered is, and keeps the trackers of a category the list lacks last', async () => {
        const rows = withRow(rawTrackers(), '_fbp', { category: 'dormant' });
        const categories = withCategory(rawRows(), 'marketing', { offered: false });
        await drawn({ data: dataWith(categories) }, listingOf(rows));

        assert.ok((groupToggle('Marketing').textContent ?? '').includes(words('declaration.trackers.status.notOffered')));
        assert.equal(groups().at(-1), 'dormant');
    });
});

describe('the change strip', () => {
    it('counts what changed since the revision and what it means for visitors', async () => {
        await drawn();

        const parts = `${many('declaration.trackers.strip.added', 2)} and ${words('declaration.trackers.strip.edited.one', 1)}`;
        assert.ok(has(words('declaration.trackers.strip.head.other', 3, 4)));
        assert.ok(has(words('declaration.trackers.strip.text.other', 3, parts)));
        assert.ok(has(words('declaration.trackers.strip.askAgain')));
    });

    it('names a removal too, and no kind that has no tracker', async () => {
        await drawn({}, listingOf(rawTrackers(), { changes: changesOf({ added: 0, edited: 0, removed: 2 }) }));

        assert.ok(has(many('declaration.trackers.strip.removed', 2)));
        assert.equal(has('declaration.trackers.strip.added'), false);
    });

    it('is not there when nothing changed', async () => {
        const rows = rawTrackers().map((row) => ({ ...row, change: null }));
        await drawn({}, listingOf(rows, { changes: changesOf({ added: 0, edited: 0, removed: 0, since: null }) }));

        assert.equal(has('declaration.trackers.strip'), false);
        assert.ok(screen.queryByRole('button', { name: words('declaration.trackers.strip.askAgain') }) === null);
    });

    it('opens the tab on what changed with Show them', async () => {
        await drawn();

        fireEvent.click(button(words('declaration.trackers.strip.show')));

        assert.deepEqual(rowButtons(), ['_ga', '_clsk', '_uetmsclkid']);
        assert.equal(chip(words('declaration.trackers.chips.changed')).getAttribute('aria-pressed'), 'true');
    });

    it('asks once, saying what it does, before it asks every visitor again, then shows the new revision', async () => {
        const { trackers, declaration } = await drawn();

        fireEvent.click(button(words('declaration.trackers.strip.askAgain')));
        assert.ok(has(words('declaration.trackers.raise.confirm')));
        assert.deepEqual(declaration.of('raise'), [], 'nothing is sent before the confirmation');

        fireEvent.click(button(words('declaration.trackers.strip.askAgain')));
        assert.deepEqual(declaration.of('raise')[0]?.args, [4], 'raised from the revision the page showed');
        assert.ok(has(words('declaration.trackers.raise.busy')));
        declaration.of('raise')[0]?.answer.resolve({ revision: { current: 5, since: 1_794_700_000 }, raised: true });
        await waitFor(() => assert.ok(has(words('declaration.revision.since', 5, '15 November 2026'))));

        assert.ok(has(words('declaration.trackers.done.raised', 5)));
        await waitFor(() => assert.equal(trackers.of('list').length, 2), { timeout: 500 });
        trackers.of('list')[1]?.answer.resolve(listingOf(rawTrackers().map((row) => ({ ...row, change: null })), { changes: changesOf({ revision: 5, added: 0, edited: 0, removed: 0, since: null }) }));
        await waitFor(() => assert.ok(screen.queryByRole('button', { name: words('declaration.trackers.strip.askAgain') }) === null));
    });

    it('lets go of the confirmation with Cancel and says when asking again failed', async () => {
        const { declaration } = await drawn();
        fireEvent.click(button(words('declaration.trackers.strip.askAgain')));

        fireEvent.click(button(words('declaration.trackers.raise.cancel')));
        assert.equal(has(words('declaration.trackers.raise.confirm')), false);

        fireEvent.click(button(words('declaration.trackers.strip.askAgain')));
        fireEvent.click(button(words('declaration.trackers.strip.askAgain')));
        declaration.of('raise')[0]?.answer.reject(new RequestError('network'));
        await waitFor(() => assert.ok(has(words('declaration.trackers.failed.raise'))));
        assert.ok(screen.getByRole('button', { name: words('declaration.trackers.strip.askAgain') }), 'it can be asked again');

        fireEvent.click(button(words('declaration.trackers.dismiss')));
        assert.equal(has(words('declaration.trackers.failed.raise')), false);
    });
});

describe('the strip in the singular and the plural', () => {
    it('words one change, and edited trackers, as the language counts them', async () => {
        await drawn({}, listingOf(rawTrackers(), { changes: changesOf({ added: 1, edited: 0, removed: 0 }) }));

        assert.ok(has(words('declaration.trackers.strip.head.one', 1, 4)));
        assert.ok(has(words('declaration.trackers.strip.text.one', 1, words('declaration.trackers.strip.added.one', 1))));
        cleanup();
        await drawn({}, listingOf(rawTrackers(), { changes: changesOf({ added: 0, edited: 2, removed: 1 }) }));
        assert.ok(has(many('declaration.trackers.strip.edited', 2)));
        assert.ok(has(words('declaration.trackers.strip.removed.one', 1)));
    });

    it('words how long a choice lasts in the singular', async () => {
        await drawn({}, listingOf(rawTrackers(), { lifetimeDays: 30 }));
        assert.ok((rowOf('hryvinskyi_cookie_consent').textContent ?? '').includes(words('declaration.trackers.keptFor.months.one', 1)));
        cleanup();
        await drawn({}, listingOf(rawTrackers(), { lifetimeDays: 1 }));
        assert.ok((rowOf('hryvinskyi_cookie_consent').textContent ?? '').includes(words('declaration.trackers.keptFor.days.one', 1)));
    });
});

describe('what the group and the row say of what the person typed', () => {
    it('words a tracker added by hand, and a category that has no name yet', async () => {
        const nameless = withCategory(rawRows(), 'marketing', { defaultText: null, fallback: { name: '', description: '' } });
        await drawn({ data: dataWith(nameless) }, listingOf(withRow(rawTrackers(), '_fbp', { source: 'hand' })));

        assert.ok((rowOf('_fbp').textContent ?? '').includes(words('declaration.trackers.source.hand')));
        assert.ok(groups().includes(words('declaration.trackers.untitled')));
    });
});

describe('d2 nothing changed since the revision', () => {
    it('shows no strip, no badge and, with every purpose written, no chips', async () => {
        const rows = rawTrackers().map((row) => ({
            ...row,
            change: null,
            needsText: false,
            ownText: true,
            fallback: row['pattern'] === '_uetmsclkid' ? { purpose: 'Links clicks.', retention: '90 days' } : row['fallback'],
        }));
        await drawn({}, listingOf(withRow(rows, '_uetmsclkid', { defaultText: { purpose: 'Links clicks.', retention: '90 days' } }), {
            changes: changesOf({ added: 0, edited: 0, removed: 0, since: null }),
        }));

        assert.equal(has(words('declaration.trackers.chips.changed')), false);
        assert.ok(screen.queryByRole('button', { name: new RegExp(`^${words('declaration.trackers.chips.text')}`) }) === null);
        assert.equal(has(words('declaration.trackers.change.added')), false);
        assert.equal(rowButtons().length, 19);
    });
});

describe('d3 the chips', () => {
    it('count what is in each, and leave the trackers of the one pressed, taking it back when pressed again', async () => {
        await drawn();

        assert.ok((chip(words('declaration.trackers.chips.all')).textContent ?? '').includes('19'));
        assert.ok((chip(words('declaration.trackers.chips.text')).textContent ?? '').includes('1'));
        assert.ok((chip(words('declaration.trackers.chips.changed')).textContent ?? '').includes('3'));

        fireEvent.click(chip(words('declaration.trackers.chips.text')));
        assert.deepEqual(rowButtons(), ['_uetmsclkid']);
        assert.deepEqual(groups(), ['Marketing'], 'a group that holds none is left out');

        fireEvent.click(chip(words('declaration.trackers.chips.text')));
        assert.equal(rowButtons().length, 19);
        fireEvent.click(chip(words('declaration.trackers.chips.changed')));
        assert.deepEqual(rowButtons(), ['_ga', '_clsk', '_uetmsclkid']);
        fireEvent.click(chip(words('declaration.trackers.chips.all')));
        assert.equal(rowButtons().length, 19);
    });
});

describe('d4 the search', () => {
    it('matches the name, the provider and the purpose, and leaves out the groups it empties', async () => {
        await drawn();
        const search = screen.getByLabelText(words('declaration.trackers.search.label'));

        fireEvent.input(search, { target: { value: 'google' } });
        assert.deepEqual(rowButtons(), ['_ga', '_ga_*', '_gcl_au']);
        assert.deepEqual(groups(), ['Statistics', 'Marketing']);

        fireEvent.input(search, { target: { value: 'basket' } });
        assert.deepEqual(rowButtons(), ['PHPSESSID', 'private_content_version', 'mage-cache-sessid']);
    });

    it('says no tracker matches and gives every tracker back', async () => {
        await drawn();
        fireEvent.input(screen.getByLabelText(words('declaration.trackers.search.label')), { target: { value: 'zzz' } });

        assert.ok(has(words('declaration.trackers.noMatch.title')));
        assert.ok(screen.queryByRole('table') === null);
        fireEvent.click(button(words('declaration.trackers.noMatch.action')));

        assert.equal(rowButtons().length, 19);
        assert.equal((screen.getByLabelText(words('declaration.trackers.search.label')) as HTMLInputElement).value, '');
    });
});

describe('folding', () => {
    it('hides the rows of a group on a click and shows them again', async () => {
        await drawn();

        fireEvent.click(groupToggle('Statistics'));
        assert.equal(rowButtons().includes('_ga'), false);
        assert.equal(groupToggle('Statistics').getAttribute('aria-expanded'), 'false');
        assert.equal(rowButtons().includes('_fbp'), true, 'the others stay');

        fireEvent.click(groupToggle('Statistics'));
        assert.equal(rowButtons().includes('_ga'), true);
    });
});

describe('d5 the German texts', () => {
    async function german(): Promise<DrawnTrackers> {
        const page = await drawn();
        fireEvent.change(screen.getByLabelText(words('declaration.lang.label')), { target: { value: '2' } });
        page.declaration.of('categories')[0]?.answer.resolve({
            categories: [],
            revision: { current: 4, since: null },
        });
        await waitFor(() => assert.equal(page.trackers.of('list').length, 2));
        page.trackers.of('list')[1]?.answer.resolve(listingOf(germanTrackers()));
        await waitFor(() => assert.ok(has('Unterscheidet Besucher')));
        return page;
    }

    it('reads the store view\'s trackers, shows its own texts and the English ones in grey where it has none', async () => {
        const { trackers } = await german();

        assert.deepEqual(trackers.of('list')[1]?.args, [2]);
        assert.ok((rowOf('_ga').textContent ?? '').includes('Unterscheidet Besucher'));
        const falling = rowOf('_clsk');
        assert.ok((falling.textContent ?? '').includes('Joins the page views of one visit'));
        assert.ok((falling.textContent ?? '').includes(words('declaration.trackers.warn.showsDefault', 'English')));
        assert.ok(falling.querySelector('.cc-trackers__muted') !== null, 'the text is grey');
        assert.equal(rowOf('_ga').querySelector('.cc-trackers__muted'), null);
    });

    it('lists what needs a text in the store view as the chip counts it', async () => {
        await german();

        assert.ok((chip(words('declaration.trackers.chips.text')).textContent ?? '').includes('14'));
        fireEvent.click(chip(words('declaration.trackers.chips.text')));
        assert.equal(rowButtons().includes('_ga'), false);
        assert.equal(rowButtons().includes('_uetmsclkid'), true);
    });
});

describe('d15 loading, d16 could not load', () => {
    it('shows placeholder rows while the trackers are read, with the tabs in place', () => {
        drawTrackers({ log });

        assert.equal(table().getAttribute('aria-busy'), 'true');
        assert.equal(table().querySelector('.hui-table__open'), null);
        assert.ok(screen.getAllByRole('tab').length === 2);
    });

    it('says the trackers could not be loaded and reads again on Try again', async () => {
        const { trackers } = drawTrackers({ log });
        trackers.of('list')[0]?.answer.reject(new RequestError('network'));
        await waitFor(() => assert.ok(has(words('declaration.trackers.failed.title'))));
        assert.ok(has(words('declaration.trackers.failed.text')));

        fireEvent.click(button(words('declaration.trackers.retry')));
        assert.equal(trackers.of('list').length, 2);
        trackers.of('list')[1]?.answer.resolve(listingOf(rawTrackers()));
        await waitFor(() => assert.equal(rowButtons().length, 19));
    });

    it('names the cause where trying again cannot help', async () => {
        const { trackers } = drawTrackers({ log });
        trackers.of('list')[0]?.answer.reject(new RequestError('forbidden'));

        await waitFor(() => assert.ok(has(words('page.failure.forbidden'))));
        assert.ok(screen.queryByRole('button', { name: words('declaration.trackers.retry') }) === null);
    });

    it('invites the first tracker when there is none', async () => {
        await drawn({}, listingOf([], { changes: changesOf({ added: 0, edited: 0, removed: 0, since: null }) }));

        assert.ok(has(words('declaration.trackers.empty.title')));
        assert.ok(has(words('declaration.trackers.empty.text')));
        assert.ok(screen.getByRole('button', { name: words('declaration.trackers.add') }));
    });
});

describe('d17 the table at 900 px', () => {
    it('takes the narrower width a column declares when its container is narrow', async () => {
        await drawn();

        const style = table().getAttribute('style') ?? '';
        assert.ok(style.includes('--hui-table-columns:'), 'the wide tracks');
        assert.ok(style.includes('--hui-table-columns-narrow:'), 'the narrow tracks');
        assert.notEqual(style.match(/--hui-table-columns:\s*([^;]+)/)?.[1], style.match(/--hui-table-columns-narrow:\s*([^;]+)/)?.[1]);
    });
});

describe('the category the page names', () => {
    it('narrows the list to one category from the Categories tab and offers every tracker back', async () => {
        await drawn();
        fireEvent.click(screen.getByRole('tab', { name: new RegExp(words('declaration.tabs.categories')) }));
        fireEvent.click(screen.getAllByRole('button', { name: new RegExp(many('declaration.category.trackers', 5)) })[0] ?? document.body);

        assert.deepEqual(groups(), ['Necessary']);
        assert.equal(rowButtons().length, 5);
        assert.ok(has(words('declaration.trackers.category', 'Necessary')));

        fireEvent.click(chip(words('declaration.trackers.category', 'Necessary')));
        assert.equal(rowButtons().length, 19);
    });
});

describe('an address that names what to open', () => {
    it('presets the chip', async () => {
        await drawn({ search: '?filter=changed' });

        assert.deepEqual(rowButtons(), ['_ga', '_clsk', '_uetmsclkid']);
    });

    it('reads the store view\'s texts first, never the default ones', async () => {
        const page = drawTrackers({ log, search: '?store=2' });
        await waitFor(() => assert.ok(page.trackers.of('list').length >= 1));

        assert.deepEqual(page.trackers.of('list').map((call) => call.args), [[2]]);
        page.trackers.of('list')[0]?.answer.resolve(listingOf(germanTrackers()));
        await waitFor(() => assert.ok(has('Unterscheidet Besucher')));
        assert.equal((screen.getByLabelText(words('declaration.lang.label')) as HTMLSelectElement).value, '2');
    });

    it('opens the drawer of the tracker once the trackers are in', async () => {
        const id = listingOf(rawTrackers()).trackers.find((row) => row.pattern === '_clsk')?.id ?? 0;
        await drawn({ search: `?tracker=${id}` });

        assert.equal((screen.getByLabelText(words('declaration.trackers.drawer.name')) as HTMLInputElement).value, '_clsk');
    });

    it('leaves the page as it stands for an address that names nothing it knows', async () => {
        await drawn({ search: '?tracker=999&store=77&filter=nonsense' });

        assert.ok(screen.queryByRole('dialog') === null);
        assert.equal(rowButtons().length, 19);
    });
});

describe('the tab count', () => {
    it('follows what the tab lists after a tracker is added', async () => {
        const { trackers } = await drawn();
        fireEvent.click(button(words('declaration.trackers.add')));
        fireEvent.input(screen.getByLabelText(words('declaration.trackers.drawer.name')), { target: { value: '_new' } });
        fireEvent.change(screen.getByLabelText(words('declaration.trackers.drawer.category')), { target: { value: 'statistics' } });
        fireEvent.click(button(words('declaration.trackers.drawer.save.add')));

        trackers.of('save')[0]?.answer.resolve(written([...rawTrackers(), { ...rawTrackers()[0], id: 20, pattern: '_new' }], { id: 20 }));
        await waitFor(() => assert.ok(screen.getByRole('tab', { name: new RegExp(words('declaration.tabs.trackers')) }).textContent?.includes('20')));

        assert.ok(has(words('declaration.trackers.done.added', '_new')));
    });
});

after(() => {
    assert.deepEqual([...log.missing], [], 'every phrase read is in the document');
    const unread = trackerKeysOf('tab').filter((key) => !log.read.has(key));
    assert.deepEqual(unread, [], 'every phrase of the tab\'s contract that is not the drawer\'s is read');
});
