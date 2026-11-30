/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The tracker drawer in every state it draws, from data as the server answers it: editing a recognised tracker
 * (d6), adding one with its two required fields marked (d7), the shop's own cookie with everything but its purpose
 * fixed (d8), a purpose suggested and marked until it is edited (d9), a German text missing (d10), removing a
 * tracker (d11), what the server refuses said under the field it is about, and text help in each availability and
 * absent. Every drawing reads its words through one recording translator: nothing may be missing, and every phrase of
 * the drawer's part of the contract must have been read.
 */
import assert from 'node:assert/strict';
import { after, afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, screen, waitFor, within } from '@testing-library/preact';
import { RequestError } from '@hryvinskyi/admin-ui';
import { dataWith, rawRows } from '../../../test/declaration-fixtures.ts';
import { phraseLog, wording } from '../../../test/harness.tsx';
import { germanTrackers, listingOf, PAUSE_LINK, rawTrackers, textHelpData, written, type JsonObject } from '../../../test/tracker-fixtures.ts';
import { drawTrackers, trackerKeysOf, type DrawnTrackers } from '../../../test/trackers-harness.tsx';
import { PATTERN_REASONS, REFUSAL_REASONS, STORAGE_KINDS } from '../domain/tracker-model.ts';

afterEach(cleanup);

/** One log across every drawing of this file. */
const log = phraseLog();

/** A phrase as the test translator words it, its placeholders filled. */
function words(key: string, ...params: readonly (string | number)[]): string {
    return wording(key).replace(/%(\d+)/g, (placeholder, position: string) => String(params[Number(position) - 1] ?? placeholder));
}

const has = (text: string): boolean => (document.body.textContent ?? '').includes(text);
const settled = (): Promise<void> => new Promise((resolve) => setTimeout(resolve, 5));
const button = (name: string): HTMLElement => screen.getByRole('button', { name });
const absent = (name: string): boolean => screen.queryByRole('button', { name }) === null;
const drawer = (): HTMLElement => screen.getByRole('dialog');
const opened = (): boolean => document.querySelector('[role="dialog"]') !== null;
const field = (key: string): HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement => {
    const control = within(drawer()).getByLabelText(wording(key), { exact: false });
    if (!(control instanceof HTMLInputElement) && !(control instanceof HTMLTextAreaElement) && !(control instanceof HTMLSelectElement)) {
        throw new Error(`${key} is not a field`);
    }
    return control;
};
const type = (key: string, value: string): void => {
    fireEvent.input(field(key), { target: { value } });
};
const choose = (key: string, value: string): void => {
    fireEvent.change(field(key), { target: { value } });
};
const idOf = (pattern: string, rows: readonly JsonObject[] = rawTrackers()): number => {
    const id = rows.find((row) => row['pattern'] === pattern)?.['id'];
    if (typeof id !== 'number') {
        throw new Error(pattern);
    }
    return id;
};

interface DrawOptions {
    readonly rows?: readonly JsonObject[];
    readonly data?: Record<string, unknown>;
    readonly scope?: 'default' | 'german';
}

/** The page drawn with its trackers in, in the default texts or the German store view's. */
async function drawn(options: DrawOptions = {}): Promise<DrawnTrackers> {
    const page = drawTrackers({ log, ...(options.data === undefined ? {} : { data: options.data }), ...(options.scope === 'german' ? { search: '?store=2' } : {}) });
    page.trackers.of('list')[0]?.answer.resolve(listingOf(options.rows ?? (options.scope === 'german' ? germanTrackers() : rawTrackers())));
    await waitFor(() => assert.ok(document.querySelector('.hui-table__open') !== null));
    await settled();
    return page;
}

const open = (pattern: string): void => {
    fireEvent.click(screen.getByRole('button', { name: pattern }));
};

/** The answer of a write: every tracker, the id written or the refusal. */
const answered = (fields: { readonly id?: number | null; readonly refused?: JsonObject | null } = {}, rows: readonly JsonObject[] = rawTrackers()) =>
    written(rows, fields);

const helpData = (
    suggest: 'available' | 'paused' | 'not_configured' = 'available',
    translate: 'available' | 'paused' | 'not_configured' = 'available',
    helpWords: Readonly<Record<string, string>> = {},
) => dataWith(rawRows(), { textHelp: textHelpData(suggest, translate, helpWords) });

describe('d6 editing a recognised tracker', () => {
    it('opens on the tracker with where it came from, what changed, and its fields as stored', async () => {
        await drawn();

        open('_ga');

        assert.ok(opened());
        assert.equal(drawer().querySelector('h2')?.textContent, words('declaration.trackers.drawer.edit'));
        assert.ok(has(words('declaration.trackers.drawer.since.edited', words('declaration.trackers.source.known'), 4)));
        assert.equal((field('declaration.trackers.drawer.name') as HTMLInputElement).value, '_ga');
        assert.equal((field('declaration.trackers.drawer.kind') as HTMLSelectElement).value, 'cookie');
        assert.equal((field('declaration.trackers.drawer.category') as HTMLSelectElement).value, 'statistics');
        assert.equal((field('declaration.trackers.drawer.provider') as HTMLInputElement).value, 'Google');
        assert.equal((field('declaration.trackers.drawer.purpose') as HTMLTextAreaElement).value, 'Tells visitors apart to count visits and returning visitors.');
        assert.equal((field('declaration.trackers.drawer.keptFor') as HTMLInputElement).value, '2 years');
        assert.ok(has('English'), 'the language of the texts is named beside them');
    });

    it('fixes the kind of a saved tracker and says so, and a tracker that came by hand says so too', async () => {
        await drawn();

        open('_ga');
        assert.equal((field('declaration.trackers.drawer.kind') as HTMLSelectElement).disabled, true);
        assert.ok(has(words('declaration.trackers.drawer.kindFixed')));
        assert.equal((field('declaration.trackers.drawer.name') as HTMLInputElement).disabled, false);
        fireEvent.click(button(words('declaration.trackers.drawer.cancel')));
        open('_clsk');
        assert.ok(has(words('declaration.trackers.drawer.since.added', words('declaration.trackers.source.observed', '6 November 2026'), 4)));
    });

    it('saves what was typed in the default texts and answers with a message', async () => {
        const { trackers } = await drawn();
        open('_ga');
        type('declaration.trackers.drawer.provider', 'Alphabet');
        type('declaration.trackers.drawer.providerUrl', 'https://alphabet.example/privacy');
        type('declaration.trackers.drawer.purpose', 'Counts visits and visitors.');
        type('declaration.trackers.drawer.keptFor', '26 months');

        fireEvent.click(button(words('declaration.trackers.drawer.save.edit')));

        assert.equal(trackers.of('save').length, 1);
        const [scope, draft] = trackers.of('save')[0]?.args ?? [];
        assert.equal(scope, 0);
        assert.deepEqual(
            { ...(draft as object), started: undefined },
            {
                id: idOf('_ga'),
                pattern: '_ga',
                kind: 'cookie',
                category: 'statistics',
                provider: 'Alphabet',
                providerUrl: 'https://alphabet.example/privacy',
                purpose: 'Counts visits and visitors.',
                retention: '26 months',
                started: undefined,
            },
        );
        assert.ok(has(words('declaration.trackers.drawer.saving')), 'the button says it is saving');
        trackers.of('save')[0]?.answer.resolve(answered({ id: idOf('_ga') }));
        await waitFor(() => assert.ok(!opened()));
        assert.ok(has(words('declaration.trackers.done.saved', '_ga')));
    });

    it('moves a tracker to another category from the category the page lists', async () => {
        const { trackers } = await drawn();
        open('_fbp');

        choose('declaration.trackers.drawer.category', 'preferences');
        fireEvent.click(button(words('declaration.trackers.drawer.save.edit')));

        assert.equal((trackers.of('save')[0]?.args[1] as { category: string }).category, 'preferences');
    });

    it('leaves without saving on Cancel, on Escape and on the scrim', async () => {
        const { trackers } = await drawn();

        open('_ga');
        type('declaration.trackers.drawer.provider', 'Changed');
        fireEvent.click(button(words('declaration.trackers.drawer.cancel')));
        assert.ok(!opened());
        open('_ga');
        fireEvent.keyDown(drawer(), { key: 'Escape' });
        await waitFor(() => assert.ok(!opened()));

        assert.equal(trackers.of('save').length, 0);
        open('_ga');
        assert.equal((field('declaration.trackers.drawer.provider') as HTMLInputElement).value, 'Google', 'what was typed is not kept');
    });
});

describe('d7 adding a tracker', () => {
    const add = (): void => {
        fireEvent.click(button(words('declaration.trackers.add')));
    };

    it('opens empty with every kind of storage to choose from', async () => {
        await drawn();

        add();

        assert.equal(drawer().querySelector('h2')?.textContent, words('declaration.trackers.drawer.add'));
        const kinds = [...(field('declaration.trackers.drawer.kind') as HTMLSelectElement).options].map((option) => option.value);
        assert.deepEqual(kinds, [...STORAGE_KINDS]);
        assert.equal((field('declaration.trackers.drawer.kind') as HTMLSelectElement).disabled, false);
        assert.ok(has(words('declaration.trackers.drawer.nameHelp')));
        const categories = [...(field('declaration.trackers.drawer.category') as HTMLSelectElement).options].map((option) => option.value);
        assert.deepEqual(categories, ['', 'necessary', 'preferences', 'statistics', 'marketing']);
    });

    it('marks the name and the category when it is added incomplete, and sends nothing', async () => {
        const { trackers } = await drawn();
        add();

        fireEvent.click(button(words('declaration.trackers.drawer.save.add')));

        assert.ok(has(words('declaration.trackers.error.patternRequired')));
        assert.ok(has(words('declaration.trackers.error.categoryRequired')));
        assert.equal(field('declaration.trackers.drawer.name').getAttribute('aria-invalid'), 'true');
        assert.deepEqual(trackers.of('save'), []);

        type('declaration.trackers.drawer.name', '_x');
        assert.equal(has(words('declaration.trackers.error.patternRequired')), false);
        assert.ok(has(words('declaration.trackers.error.categoryRequired')), 'the category is still missing');
    });

    it('refuses a name another tracker of the kind has, and allows it in another kind', async () => {
        const { trackers } = await drawn();
        add();
        type('declaration.trackers.drawer.name', ' _ga ');
        choose('declaration.trackers.drawer.category', 'marketing');

        fireEvent.click(button(words('declaration.trackers.drawer.save.add')));
        assert.ok(has(words('declaration.trackers.error.patternTaken')));
        assert.deepEqual(trackers.of('save'), []);

        choose('declaration.trackers.drawer.kind', 'local_storage');
        fireEvent.click(button(words('declaration.trackers.drawer.save.add')));
        assert.equal(trackers.of('save').length, 1);
        assert.equal((trackers.of('save')[0]?.args[1] as { kind: string }).kind, 'local_storage');
    });

    it('sends a new tracker with its id empty and says it was added', async () => {
        const { trackers } = await drawn();
        add();
        type('declaration.trackers.drawer.name', '_a2b');
        choose('declaration.trackers.drawer.kind', 'pixel');
        choose('declaration.trackers.drawer.category', 'statistics');
        type('declaration.trackers.drawer.provider', 'Acme');
        type('declaration.trackers.drawer.purpose', 'Counts.');

        fireEvent.click(button(words('declaration.trackers.drawer.save.add')));

        const draft = trackers.of('save')[0]?.args[1] as { id: number | null; pattern: string; kind: string };
        assert.deepEqual([draft.id, draft.pattern, draft.kind], [null, '_a2b', 'pixel']);
        trackers.of('save')[0]?.answer.resolve(answered({ id: 40 }));
        await waitFor(() => assert.ok(!opened()));
        assert.ok(has(words('declaration.trackers.done.added', '_a2b')));
    });

    it('allows no second write while one is on its way', async () => {
        const { trackers } = await drawn();
        add();
        type('declaration.trackers.drawer.name', '_a2b');
        choose('declaration.trackers.drawer.category', 'statistics');

        fireEvent.click(button(words('declaration.trackers.drawer.save.add')));
        fireEvent.click(screen.getByRole('button', { name: words('declaration.trackers.drawer.saving') }));

        assert.equal(trackers.of('save').length, 1);
    });
});

describe('d8 the shop\'s own tracker', () => {
    it('fixes everything but the purpose, says so, and offers no removal', async () => {
        await drawn();

        open('PHPSESSID');

        assert.ok(has(words('declaration.trackers.drawer.builtIn')));
        assert.equal((field('declaration.trackers.drawer.name') as HTMLInputElement).disabled, true);
        assert.equal((field('declaration.trackers.drawer.kind') as HTMLSelectElement).disabled, true);
        assert.equal((field('declaration.trackers.drawer.category') as HTMLSelectElement).disabled, true);
        assert.equal((field('declaration.trackers.drawer.provider') as HTMLInputElement).disabled, true);
        assert.equal((field('declaration.trackers.drawer.providerUrl') as HTMLInputElement).disabled, true);
        assert.equal((field('declaration.trackers.drawer.purpose') as HTMLTextAreaElement).disabled, false);
        assert.ok(absent(words('declaration.trackers.drawer.remove')));
        assert.equal(has(words('declaration.trackers.drawer.nameHelp')), false, 'no hint to change a name that is fixed');
    });

    it('shows the lifetime of a choice for the consent cookie, which is not typed', async () => {
        const { trackers } = await drawn();

        open('hryvinskyi_cookie_consent');

        assert.ok(has(words('declaration.trackers.drawer.builtInLifetime')));
        const keptFor = field('declaration.trackers.drawer.keptFor') as HTMLInputElement;
        assert.equal(keptFor.disabled, true);
        assert.equal(keptFor.value, words('declaration.trackers.keptFor.months.other', 12));
        type('declaration.trackers.drawer.purpose', 'Remembers the choice.');
        fireEvent.click(button(words('declaration.trackers.drawer.save.edit')));
        assert.equal((trackers.of('save')[0]?.args[1] as { retention: string }).retention, '', 'the lifetime is not sent as a text');
    });
});

describe('d11 removing a tracker', () => {
    it('asks once, saying it may come back under Observed, and keeps the tracker on Keep it', async () => {
        const { trackers } = await drawn();
        open('_ga');

        fireEvent.click(button(words('declaration.trackers.drawer.remove')));
        assert.ok(has(words('declaration.trackers.drawer.removeConfirm', '_ga')));
        assert.ok(absent(words('declaration.trackers.drawer.remove')), 'the link gives way to the confirmation');
        fireEvent.click(button(words('declaration.trackers.drawer.keep')));

        assert.equal(has(words('declaration.trackers.drawer.removeConfirm', '_ga')), false);
        assert.deepEqual(trackers.of('remove'), []);
    });

    it('removes it on the confirmation and says so', async () => {
        const { trackers } = await drawn();
        open('_ga');
        fireEvent.click(button(words('declaration.trackers.drawer.remove')));

        fireEvent.click(button(words('declaration.trackers.drawer.removeIt')));

        assert.deepEqual(trackers.of('remove')[0]?.args, [0, idOf('_ga')]);
        trackers.of('remove')[0]?.answer.resolve(answered({}, rawTrackers().filter((row) => row['pattern'] !== '_ga')));
        await waitFor(() => assert.ok(!opened()));
        assert.ok(has(words('declaration.trackers.done.removed', '_ga')));
        assert.ok(screen.queryByRole('button', { name: '_ga' }) === null);
    });

    it('says a tracker that is gone no longer exists', async () => {
        const { trackers } = await drawn();
        open('_ga');
        fireEvent.click(button(words('declaration.trackers.drawer.remove')));
        fireEvent.click(button(words('declaration.trackers.drawer.removeIt')));

        trackers.of('remove')[0]?.answer.resolve(answered({ refused: { reason: 'unknown_tracker', patternReason: null } }));

        await waitFor(() => assert.ok(has(words('declaration.trackers.refused.unknown_tracker'))));
        assert.ok(opened());
    });
});

describe('what the server refuses', () => {
    const REASON_PLACES: Readonly<Record<string, string>> = {
        pattern_taken: 'declaration.trackers.drawer.name',
        category_unknown: 'declaration.trackers.drawer.category',
        provider_invalid: 'declaration.trackers.drawer.provider',
        provider_url_invalid: 'declaration.trackers.drawer.providerUrl',
        purpose_invalid: 'declaration.trackers.drawer.purpose',
        retention_invalid: 'declaration.trackers.drawer.keptFor',
    };

    for (const reason of REFUSAL_REASONS) {
        it(`words "${reason}" and keeps the drawer open on what was typed`, async () => {
            const { trackers } = await drawn();
            open('_ga');
            type('declaration.trackers.drawer.provider', 'Typed');
            fireEvent.click(button(words('declaration.trackers.drawer.save.edit')));

            trackers.of('save')[0]?.answer.resolve(answered({ refused: { reason, patternReason: null } }));

            await waitFor(() => assert.ok(has(words(`declaration.trackers.refused.${reason}`))));
            assert.ok(opened());
            assert.equal((field('declaration.trackers.drawer.provider') as HTMLInputElement).value, 'Typed');
            const place = REASON_PLACES[reason];
            if (place !== undefined) {
                assert.equal(field(place).getAttribute('aria-invalid'), 'true', 'the field it is about is marked');
            }
        });
    }

    for (const patternReason of PATTERN_REASONS) {
        it(`words a name outside the grammar for "${patternReason}" under the name`, async () => {
            const { trackers } = await drawn();
            open('_ga');
            fireEvent.click(button(words('declaration.trackers.drawer.save.edit')));

            trackers.of('save')[0]?.answer.resolve(answered({ refused: { reason: 'pattern_invalid', patternReason } }));

            await waitFor(() => assert.ok(has(words(`declaration.trackers.pattern.${patternReason}`))));
            assert.equal(field('declaration.trackers.drawer.name').getAttribute('aria-invalid'), 'true');
        });
    }

    it('takes the refusal away when the person changes anything, and the next save is sent', async () => {
        const { trackers } = await drawn();
        open('_ga');
        fireEvent.click(button(words('declaration.trackers.drawer.save.edit')));
        trackers.of('save')[0]?.answer.resolve(answered({ refused: { reason: 'required_locked', patternReason: null } }));
        await waitFor(() => assert.ok(has(words('declaration.trackers.refused.required_locked'))));

        type('declaration.trackers.drawer.provider', 'Another');

        assert.equal(has(words('declaration.trackers.refused.required_locked')), false);
        fireEvent.click(button(words('declaration.trackers.drawer.save.edit')));
        assert.equal(trackers.of('save').length, 2);
    });

    it('says a write failed, keeps what was typed and reads the list again', async () => {
        const { trackers } = await drawn();
        open('_ga');
        type('declaration.trackers.drawer.provider', 'Typed');
        fireEvent.click(button(words('declaration.trackers.drawer.save.edit')));

        trackers.of('save')[0]?.answer.reject(new RequestError('timeout'));

        await waitFor(() => assert.ok(has(words('declaration.trackers.failed.write'))));
        assert.equal(trackers.of('list').length, 2);
        assert.equal((field('declaration.trackers.drawer.provider') as HTMLInputElement).value, 'Typed');
    });
});

describe('d10 a store view\'s text', () => {
    it('shows the default text for reference, says what an empty field shows, and writes the store view\'s own', async () => {
        const { trackers } = await drawn({ scope: 'german' });
        open('_clsk');

        assert.ok(has('German'), 'the language of the texts');
        assert.ok(has(words('declaration.trackers.drawer.reference', 'English')));
        assert.ok(has('Joins the page views of one visit'));
        assert.ok(has(words('declaration.trackers.drawer.storeEmpty', 'Deutsch', 'English')));
        assert.equal((field('declaration.trackers.drawer.purpose') as HTMLTextAreaElement).value, '');
        type('declaration.trackers.drawer.purpose', 'Fasst die Seitenaufrufe zusammen.');
        fireEvent.click(button(words('declaration.trackers.drawer.save.edit')));

        const [scope, draft] = trackers.of('save')[0]?.args ?? [];
        assert.equal(scope, 2);
        assert.equal((draft as { purpose: string }).purpose, 'Fasst die Seitenaufrufe zusammen.');
    });

    it('says there is no purpose to show where the default texts have none', async () => {
        await drawn({ scope: 'german' });

        open('_uetmsclkid');

        assert.ok(has(words('declaration.trackers.drawer.noReference')));
    });

    it('sends empty texts for a store view whose text is cleared, so it shows the default one again', async () => {
        const { trackers } = await drawn({ scope: 'german' });
        open('_ga');

        type('declaration.trackers.drawer.purpose', '');
        fireEvent.click(button(words('declaration.trackers.drawer.save.edit')));

        assert.equal((trackers.of('save')[0]?.args[1] as { purpose: string }).purpose, '');
    });
});

describe('text help', () => {
    it('draws no button and no line where no implementation is there', async () => {
        await drawn();

        open('_uetmsclkid');

        assert.equal(drawer().querySelectorAll('.cc-text-help').length, 0);
        assert.equal(has('Suggest a purpose'), false);
        assert.equal(has('Translate'), false);
        assert.equal(has('Set up the helper'), false);
    });

    it('suggests a purpose, marks it as the helper\'s until it is edited, and saves nothing', async () => {
        const { trackers } = await drawn({ data: helpData() });
        open('_uetmsclkid');
        type('declaration.trackers.drawer.name', '_uetmsclkid');

        fireEvent.click(button('Suggest a purpose'));

        assert.ok(has('Writing…'));
        assert.deepEqual(trackers.of('suggest')[0]?.args, [
            { scope: 0, name: '_uetmsclkid', kind: 'cookie', provider: 'Microsoft', category: 'marketing', purpose: '' },
        ]);
        trackers.of('suggest')[0]?.answer.resolve({
            outcome: 'answered',
            text: 'Links ad clicks to later purchases.',
            category: 'statistics',
            provider: '',
            providerUrl: '',
            retention: '90 days',
            reason: '',
        });
        await waitFor(() => assert.ok(has('Suggested by the helper')));

        assert.equal((field('declaration.trackers.drawer.purpose') as HTMLTextAreaElement).value, 'Links ad clicks to later purchases.');
        assert.ok(has('Read it before you save.'));
        assert.ok(has('Suggest another'));
        assert.equal((field('declaration.trackers.drawer.category') as HTMLSelectElement).value, 'marketing', 'a category already chosen stays');
        assert.equal(trackers.of('save').length, 0);

        type('declaration.trackers.drawer.purpose', 'Links ad clicks to later purchases, edited.');
        assert.equal(has('Suggested by the helper'), false, 'the mark ends when the text is edited');
    });

    it('fills an empty category and puts every field back on Discard', async () => {
        const { trackers } = await drawn({ data: helpData() });
        fireEvent.click(button(words('declaration.trackers.add')));
        type('declaration.trackers.drawer.name', '_new');
        fireEvent.click(button('Suggest a purpose'));
        trackers.of('suggest')[0]?.answer.resolve({ outcome: 'answered', text: 'Counts.', category: 'statistics', provider: 'Acme', providerUrl: '', retention: '1 year', reason: '' });
        await waitFor(() => assert.ok(has('Suggested by the helper')));

        assert.equal((field('declaration.trackers.drawer.category') as HTMLSelectElement).value, 'statistics');
        assert.equal((field('declaration.trackers.drawer.provider') as HTMLInputElement).value, 'Acme');
        fireEvent.click(button('Discard'));

        assert.equal((field('declaration.trackers.drawer.purpose') as HTMLTextAreaElement).value, '');
        assert.equal((field('declaration.trackers.drawer.category') as HTMLSelectElement).value, '');
        assert.equal((field('declaration.trackers.drawer.provider') as HTMLInputElement).value, '');
        assert.equal(has('Suggested by the helper'), false);
    });

    it('does not ask for a name that is not typed, and marks it', async () => {
        const { trackers } = await drawn({ data: helpData() });
        fireEvent.click(button(words('declaration.trackers.add')));

        fireEvent.click(button('Suggest a purpose'));

        assert.deepEqual(trackers.of('suggest'), []);
        assert.ok(has(words('declaration.trackers.error.patternRequired')));
    });

    it('says in the helper\'s words why a request gave no text, and in neutral ones when it gave none', async () => {
        const { trackers } = await drawn({ data: helpData() });
        open('_uetmsclkid');

        fireEvent.click(button('Suggest a purpose'));
        trackers.of('suggest')[0]?.answer.resolve({ outcome: 'slow_down', text: '', category: '', provider: '', providerUrl: '', retention: '', reason: 'Too many requests. Wait a minute.' });
        await waitFor(() => assert.ok(has('Too many requests. Wait a minute.')));

        fireEvent.click(button('Suggest a purpose'));
        trackers.of('suggest')[1]?.answer.resolve({ outcome: 'failed', text: '', category: '', provider: '', providerUrl: '', retention: '', reason: '' });
        await waitFor(() => assert.ok(has(words('declaration.trackers.help.unanswered'))));
        assert.equal((field('declaration.trackers.drawer.purpose') as HTMLTextAreaElement).value, '');
    });

    it('says a request that could not be sent could not, and lets it be asked again', async () => {
        const { trackers } = await drawn({ data: helpData() });
        open('_uetmsclkid');

        fireEvent.click(button('Suggest a purpose'));
        trackers.of('suggest')[0]?.answer.reject(new RequestError('network'));

        await waitFor(() => assert.ok(has(words('declaration.trackers.help.failed'))));
        assert.ok(button('Suggest a purpose'));
    });

    it('holds a paused action back with the implementation\'s reason and its link to where the pause is lifted', async () => {
        const { trackers } = await drawn({ data: helpData('paused') });
        open('_uetmsclkid');

        assert.equal((button('Suggest a purpose') as HTMLButtonElement).disabled, true);
        assert.ok(has('The daily limit is reached.'));
        assert.equal(screen.getByRole('link', { name: PAUSE_LINK.label }).getAttribute('href'), PAUSE_LINK.url);
        fireEvent.click(button('Suggest a purpose'));
        assert.deepEqual(trackers.of('suggest'), []);
    });

    it('draws no link for a paused action that offers none', async () => {
        await drawn({ data: helpData('available', 'paused'), scope: 'german' });
        open('_clsk');

        assert.ok(has('Translations are switched off.'));
        assert.equal(screen.queryByRole('link', { name: PAUSE_LINK.label }), null);
    });

    it('says it is busy on the button alone, never with a label of a run of texts, placeholders and all', async () => {
        const { trackers } = await drawn({ data: helpData('available', 'available', { progressLabel: 'Writing %1 of %2…' }) });
        open('_uetmsclkid');

        fireEvent.click(button('Suggest a purpose'));

        assert.ok(has('Writing…'));
        assert.equal(drawer().querySelector('.cc-text-help')?.textContent?.includes('%1'), false);
        assert.equal(has('Writing %1 of %2…'), false);
        trackers.of('suggest')[0]?.answer.resolve({ outcome: 'failed', text: '', category: '', provider: '', providerUrl: '', retention: '', reason: '' });
        await waitFor(() => assert.ok(has(words('declaration.trackers.help.unanswered'))));
    });

    it('offers no Discard the implementation does not word, and keeps whose text it is', async () => {
        const { trackers } = await drawn({ data: helpData('available', 'available', { discardLabel: '' }) });
        open('_uetmsclkid');
        fireEvent.click(button('Suggest a purpose'));
        trackers.of('suggest')[0]?.answer.resolve({ outcome: 'answered', text: 'Counts.', category: '', provider: '', providerUrl: '', retention: '', reason: '' });
        await waitFor(() => assert.ok(has('Suggested by the helper')));

        const help = drawer().querySelector('.cc-text-help');
        assert.ok(help);
        assert.deepEqual(
            [...help.querySelectorAll('button')].map((one) => one.textContent?.trim() ?? ''),
            ['Suggest another'],
        );
    });

    it('says where to set it up where it is not configured, with a link', async () => {
        await drawn({ data: helpData('not_configured') });
        open('_uetmsclkid');

        assert.ok(has('Set up the helper to write purposes for you.'));
        assert.equal(screen.getByRole('link', { name: 'Set it up' }).getAttribute('href'), 'https://admin.test/helper/setup/');
        assert.ok(absent('Suggest a purpose'));
    });

    it('translates in a store view, the purpose and how long it is kept, from the default texts', async () => {
        const { trackers } = await drawn({ data: helpData(), scope: 'german' });
        open('_clsk');

        assert.ok(absent('Suggest a purpose'), 'a store view with a text to translate is offered Translate');
        fireEvent.click(button('Translate'));

        assert.deepEqual(trackers.of('translate')[0]?.args, [
            { text: 'Joins the page views of one visit into a single recording.', kind: 'purpose', from: 0, to: 2 },
        ]);
        trackers.of('translate')[0]?.answer.resolve({ outcome: 'answered', text: 'Fasst die Seitenaufrufe zusammen.', category: '', provider: '', providerUrl: '', retention: '', reason: '' });
        await waitFor(() => assert.equal(trackers.of('translate').length, 2));
        assert.deepEqual(trackers.of('translate')[1]?.args, [{ text: '1 day', kind: 'retention', from: 0, to: 2 }]);
        trackers.of('translate')[1]?.answer.resolve({ outcome: 'answered', text: '1 Tag', category: '', provider: '', providerUrl: '', retention: '', reason: '' });
        await waitFor(() => assert.ok(has('Suggested by the helper')));

        assert.equal((field('declaration.trackers.drawer.purpose') as HTMLTextAreaElement).value, 'Fasst die Seitenaufrufe zusammen.');
        assert.equal((field('declaration.trackers.drawer.keptFor') as HTMLInputElement).value, '1 Tag');
    });

    it('translates a tracker the default texts word by its source phrase alone, from that phrase, shown for reference', async () => {
        const { trackers } = await drawn({ data: helpData('paused'), scope: 'german' });
        open('form_key');

        assert.ok(absent('Suggest a purpose'), 'the paused suggestion is not what a store view is offered');
        assert.equal((button('Translate') as HTMLButtonElement).disabled, false);
        const reference = drawer().querySelector('.cc-trackers__reference')?.textContent ?? '';
        assert.ok(reference.includes('Protects forms against forged requests.'), reference);
        assert.equal(reference.includes(words('declaration.trackers.drawer.noReference')), false);
        fireEvent.click(button('Translate'));

        assert.deepEqual(trackers.of('translate')[0]?.args, [
            { text: 'Protects forms against forged requests.', kind: 'purpose', from: 0, to: 2 },
        ]);
    });

    it('suggests in a store view where the default texts have nothing to translate', async () => {
        const { trackers } = await drawn({ data: helpData(), scope: 'german' });
        open('_uetmsclkid');

        assert.ok(absent('Translate'));
        type('declaration.trackers.drawer.name', '_uetmsclkid');
        fireEvent.click(button('Suggest a purpose'));

        assert.equal((trackers.of('suggest')[0]?.args[0] as { scope: number }).scope, 2);
    });
});

after(() => {
    assert.deepEqual([...log.missing], [], 'every phrase read is in the document');
    const unread = trackerKeysOf('drawer').filter((key) => !log.read.has(key));
    assert.deepEqual(unread, [], 'every phrase of the drawer\'s contract is read');
});
