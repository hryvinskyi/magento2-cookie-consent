/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Declaration's frame and its Categories tab in every state they draw, from data as the server prints and
 * answers it: the four shipped categories, editing with the preview following each keystroke, a delete refused with
 * *Show them*, loading and could-not-load, a store view's texts. A change that asks every visitor again waits for a
 * confirmation; a move is saved after it and put back when the save fails; a failed write reloads the list. Every
 * drawing reads its words through one recording translator: nothing may be missing, and every phrase the contract
 * lists must have been read.
 */
import assert from 'node:assert/strict';
import { after, afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, screen, waitFor, within } from '@testing-library/preact';
import { RequestError } from '@hryvinskyi/admin-ui';
import { REFUSAL_REASONS } from '../domain/model.ts';
import {
    contractData,
    dataWith,
    germanRows,
    listing,
    ordered,
    ownRow,
    rawRows,
    withRow,
    written,
} from '../../test/declaration-fixtures.ts';
import { declarationKeys, drawDeclaration, scripted, type Scripted } from '../../test/declaration-harness.tsx';
import { phraseLog, wording } from '../../test/harness.tsx';

afterEach(cleanup);

/** One log across every drawing of this file. */
const log = phraseLog();

/** A phrase as the test translator words it, its placeholders filled. */
function words(key: string, ...params: readonly (string | number)[]): string {
    return params.reduce<string>((text, param, index) => text.replace(`%${index + 1}`, String(param)), wording(key));
}

const has = (text: string): boolean => (document.body.textContent ?? '').includes(text);
/** Whether a phrase is shown, whatever fills its placeholders. */
const hasKey = (key: string): boolean => has(`${key} `);
const button = (name: string): HTMLElement => screen.getByRole('button', { name });
const press = (name: string): void => {
    fireEvent.click(button(name));
};
const itemOf = (code: string): HTMLElement => {
    const item = document.querySelector(`.cc-declaration__cat[data-code="${code}"]`);
    if (!(item instanceof HTMLElement)) {
        throw new Error(`No category ${code} is listed`);
    }
    return item;
};
const listed = (): string[] =>
    [...document.querySelectorAll('.cc-declaration__list > .cc-declaration__cat')].map((item) => item.getAttribute('data-code') ?? '');
const previewNames = (): string[] =>
    [...document.querySelectorAll('.cc-declaration__preview-name')].map((name) => name.firstChild?.textContent ?? '');
const field = (label: string): HTMLInputElement | HTMLTextAreaElement => {
    const control = screen.getByLabelText(wording(label));
    if (!(control instanceof HTMLInputElement) && !(control instanceof HTMLTextAreaElement)) {
        throw new Error(`${label} is not a text field`);
    }
    return control;
};
const type = (label: string, value: string): void => {
    fireEvent.input(field(label), { target: { value } });
};
const settled = (): Promise<void> => new Promise((resolve) => setTimeout(resolve, 5));

function draw(data: unknown = contractData(), calls: Scripted = scripted()): Scripted {
    drawDeclaration(data, { log, endpoints: calls.endpoints });
    return calls;
}

const offeredSwitch = (name: string): HTMLElement => screen.getByRole('switch', { name: words('declaration.category.offer', name) });

describe('the Declaration', () => {
    it('d12 the four shipped categories: in order, the essential one fixed, counts, the preview and the frame', () => {
        draw();

        assert.deepEqual(listed(), ['necessary', 'preferences', 'statistics', 'marketing']);
        const necessary = within(itemOf('necessary'));
        assert.equal(necessary.queryAllByRole('button', { name: /moveUp|moveDown/ }).length, 0, 'the essential one has no arrows');
        assert.ok(necessary.getByText(wording('declaration.category.alwaysOn')));
        assert.equal(necessary.queryByRole('switch'), null);
        assert.equal(button(words('declaration.category.moveUp', 'Preferences')).hasAttribute('disabled'), true);
        assert.equal(button(words('declaration.category.moveDown', 'Marketing')).hasAttribute('disabled'), true);
        assert.equal(button(words('declaration.category.moveUp', 'Statistics')).hasAttribute('disabled'), false);
        assert.ok(within(itemOf('statistics')).getByRole('button', { name: words('declaration.category.trackers.other', 6) }));
        assert.equal(offeredSwitch('Marketing').getAttribute('aria-checked'), 'true');

        assert.deepEqual(previewNames(), ['Necessary', 'Preferences', 'Statistics', 'Marketing']);
        assert.ok(has(words('declaration.preview.count', 5)));
        assert.ok(has(words('declaration.preview.alwaysOn')));
        assert.ok(has(words('declaration.preview.note')));
        assert.ok(has(words('declaration.preview.title')));

        assert.ok(has(words('declaration.revision.since', 4, '2 November 2026')));
        const storefront = screen.getByRole('link', { name: wording('declaration.storefront') });
        assert.equal(storefront.getAttribute('href'), 'https://shop.test/privacy-policy');
        assert.ok(has(words('declaration.lang.defaultLine', 'English')));
        const scope = screen.getByLabelText(wording('declaration.lang.label'));
        assert.ok(scope instanceof HTMLSelectElement);
        assert.deepEqual([...scope.options].map((option) => option.textContent), [
            words('declaration.lang.default', 'English'),
            words('declaration.lang.store', 'English'),
            words('declaration.lang.store', 'Deutsch'),
        ]);
        const tabs = screen.getAllByRole('tab');
        assert.deepEqual(tabs.map((tab) => tab.textContent), [`${wording('declaration.tabs.trackers')}19`, `${wording('declaration.tabs.categories')}4`]);
        assert.equal(screen.getByRole('tab', { selected: true }).textContent?.startsWith(wording('declaration.tabs.categories')), true);
        assert.ok(screen.getByRole('tablist', { name: wording('declaration.tabs.label') }));
    });

    it('d13 editing: the preview follows each keystroke, Done saves the texts, an emptied default name is refused', async () => {
        const calls = draw();

        fireEvent.click(within(itemOf('statistics')).getByRole('button', { name: wording('declaration.category.edit') }));
        assert.equal(field('declaration.category.name').value, 'Statistics');
        assert.ok(has(words('declaration.category.code', 'statistics')));
        type('declaration.category.name', 'Analytics');
        type('declaration.category.description', 'Counts visits.');
        assert.deepEqual(previewNames(), ['Necessary', 'Preferences', 'Analytics', 'Marketing'], 'the preview reads the draft');
        assert.ok(has('Counts visits.'));
        assert.equal(calls.calls.length, 0, 'nothing is sent while typing');

        type('declaration.category.description', 'x'.repeat(201));
        assert.ok(has(words('declaration.category.descriptionLong', 200)));
        type('declaration.category.description', 'x'.repeat(1001));
        assert.ok(has(words('declaration.category.descriptionTooLong', 1000)));
        type('declaration.category.description', 'Counts visits.');

        type('declaration.category.name', ' ');
        press(wording('declaration.category.done'));
        assert.ok(hasKey('declaration.category.nameRequired'));
        type('declaration.category.name', 'n'.repeat(101));
        assert.ok(has(words('declaration.category.nameTooLong', 100)));
        assert.equal(calls.calls.length, 0, 'a draft with a problem is not sent');

        type('declaration.category.name', 'Analytics');
        press(wording('declaration.category.done'));
        assert.deepEqual(calls.of('texts')[0]?.args, [0, 'statistics', 'Analytics', 'Counts visits.']);
        await waitFor(() => assert.ok(has(wording('declaration.category.saving'))));
        calls.of('texts')[0]?.answer.resolve(written(
            withRow(rawRows(), 'statistics', { defaultText: { name: 'Analytics', description: 'Counts visits.' } }),
            { code: 'statistics', revision: 4 },
        ));
        await waitFor(() => assert.ok(has(words('declaration.done.texts', 'Analytics'))));
        assert.equal(document.querySelector('.cc-declaration__editor'), null, 'the editor closes');
        press(wording('declaration.dismiss'));
        assert.equal(has(words('declaration.done.texts', 'Analytics')), false);
    });

    it('d14 a category that trackers or rules use cannot be deleted: the counts, and Show them opens its trackers', () => {
        const rows = [...rawRows(), ownRow('support', 'Support chat', 1, 0), ownRow('loyalty', 'Loyalty', 2, 1), ownRow('partners', 'Partners', 0, 3)];
        const frames: (string | null)[] = [];
        drawDeclaration(dataWith(rows), {
            log,
            slots: { trackers: (frame) => { frames.push(frame.trackerFilter); return <p>trackers of {frame.trackerFilter}</p>; } },
        });
        fireEvent.click(screen.getByRole('tab', { name: /declaration\.tabs\.categories/ }));

        fireEvent.click(within(itemOf('support')).getByRole('button', { name: wording('declaration.category.edit') }));
        press(wording('declaration.category.delete'));
        assert.ok(has(words('declaration.category.inUse', words('declaration.category.trackers.one', 1))));
        press(wording('declaration.category.showThem'));
        assert.equal(screen.getByRole('tab', { selected: true }).textContent?.startsWith(wording('declaration.tabs.trackers')), true);
        assert.ok(has('trackers of support'));
        assert.equal(frames.at(-1), 'support');

        fireEvent.click(screen.getByRole('tab', { name: /declaration\.tabs\.categories/ }));
        fireEvent.click(within(itemOf('loyalty')).getByRole('button', { name: wording('declaration.category.edit') }));
        press(wording('declaration.category.delete'));
        assert.ok(has(words('declaration.category.rules.one', 1)));
        assert.ok(has(words('declaration.category.trackers.other', 2)));
        assert.ok(hasKey('declaration.category.inUse'));

        fireEvent.click(within(itemOf('partners')).getByRole('button', { name: wording('declaration.category.edit') }));
        press(wording('declaration.category.delete'));
        assert.ok(has(words('declaration.category.rules.other', 3)));
        assert.equal(
            within(itemOf('partners')).queryByRole('button', { name: wording('declaration.category.showThem') }),
            null,
            'rules alone have no trackers to show',
        );
    });

    it('the trackers tab comes first when its slot is filled, and the strip slot is handed the frame', () => {
        drawDeclaration(contractData(), {
            log,
            slots: { trackers: () => <p>the trackers</p>, strip: (frame) => <p>strip under revision {frame.revision.current}</p> },
        });

        assert.ok(has('the trackers'));
        assert.ok(has('strip under revision 4'));
    });

    it('switching a category asks for a confirmation first, then asks every visitor again', async () => {
        const calls = draw();

        fireEvent.click(offeredSwitch('Marketing'));
        assert.equal(calls.calls.length, 0, 'nothing is sent before the confirmation');
        assert.ok(has(words('declaration.confirm.offerOff', 'Marketing')));
        press(wording('declaration.confirm.cancel'));
        assert.equal(has(words('declaration.confirm.offerOff', 'Marketing')), false);

        fireEvent.click(offeredSwitch('Marketing'));
        press(wording('declaration.confirm.askAgain'));
        assert.deepEqual(calls.of('offered')[0]?.args, [0, 'marketing', false]);
        calls.of('offered')[0]?.answer.resolve(written(withRow(rawRows(), 'marketing', { offered: false }), { code: 'marketing', revision: 5 }));
        await waitFor(() => assert.ok(has(words('declaration.done.notOffered', 'Marketing', 5))));
        assert.ok(has(words('declaration.revision.since', 5, '2 November 2026')), 'the header shows the new revision');
        assert.equal(offeredSwitch('Marketing').getAttribute('aria-checked'), 'false');
        assert.deepEqual(previewNames(), ['Necessary', 'Preferences', 'Statistics'], 'a category not offered leaves the preview');

        fireEvent.click(offeredSwitch('Marketing'));
        assert.ok(has(words('declaration.confirm.offerOn', 'Marketing')));
        press(wording('declaration.confirm.askAgain'));
        calls.of('offered')[1]?.answer.resolve(written(rawRows(), { code: 'marketing', revision: 6 }));
        await waitFor(() => assert.ok(has(words('declaration.done.offered', 'Marketing', 6))));
    });

    it('a failed write says so and reloads the list, which may hold the change all the same', async () => {
        const calls = draw();

        fireEvent.click(offeredSwitch('Statistics'));
        press(wording('declaration.confirm.askAgain'));
        calls.of('offered')[0]?.answer.reject(new RequestError('timeout'));
        await waitFor(() => assert.ok(has(words('declaration.failed.write'))));
        assert.deepEqual(calls.of('categories')[0]?.args, [0]);
        calls.of('categories')[0]?.answer.resolve(listing(withRow(rawRows(), 'statistics', { offered: false }), 5));
        await waitFor(() => assert.equal(offeredSwitch('Statistics').getAttribute('aria-checked'), 'false'));

        fireEvent.click(offeredSwitch('Statistics'));
        press(wording('declaration.confirm.askAgain'));
        calls.of('offered')[1]?.answer.reject(new RequestError('expired'));
        await waitFor(() => assert.ok(has(words('page.failure.expired'))));
        fireEvent.click(offeredSwitch('Statistics'));
        press(wording('declaration.confirm.askAgain'));
        calls.of('offered')[2]?.answer.reject(new RequestError('forbidden'));
        await waitFor(() => assert.ok(has(words('page.failure.forbidden'))));
    });

    it('a move reorders at once and saves after it; quick moves are one save; a failed save puts the order back', async () => {
        const calls = draw();

        press(words('declaration.category.moveUp', 'Marketing'));
        press(words('declaration.category.moveUp', 'Marketing'));
        assert.deepEqual(listed(), ['necessary', 'marketing', 'preferences', 'statistics']);
        assert.deepEqual(previewNames(), ['Necessary', 'Marketing', 'Preferences', 'Statistics'], 'the preview follows the order');
        await waitFor(() => assert.equal(calls.of('reorder').length, 1));
        assert.deepEqual(calls.of('reorder')[0]?.args, [0, ['necessary', 'marketing', 'preferences', 'statistics']]);
        calls.of('reorder')[0]?.answer.resolve(written(ordered(rawRows(), ['necessary', 'marketing', 'preferences', 'statistics'])));
        await settled();

        press(words('declaration.category.moveDown', 'Preferences'));
        await waitFor(() => assert.equal(calls.of('reorder').length, 2));
        calls.of('reorder')[1]?.answer.reject(new RequestError('network'));
        await waitFor(() => assert.ok(has(words('declaration.failed.order'))));
        assert.deepEqual(listed(), ['necessary', 'marketing', 'preferences', 'statistics'], 'back in the saved order');
    });

    it('an answer to an older move does not undo a newer one', async () => {
        const calls = draw();

        press(words('declaration.category.moveUp', 'Marketing'));
        await waitFor(() => assert.equal(calls.of('reorder').length, 1));
        press(words('declaration.category.moveDown', 'Preferences'));
        calls.of('reorder')[0]?.answer.resolve(written(ordered(rawRows(), ['necessary', 'preferences', 'marketing', 'statistics'])));
        await settled();

        assert.deepEqual(listed(), ['necessary', 'marketing', 'preferences', 'statistics']);
    });

    it('adding a category: a new row in edit mode with the code it will get, a confirmation, then the stored row', async () => {
        const calls = draw();

        press(wording('declaration.categories.add'));
        assert.equal(button(wording('declaration.categories.add')).hasAttribute('disabled'), true, 'one at a time');
        type('declaration.category.name', 'Support chat');
        assert.ok(has(words('declaration.category.newCode', 'support_chat')));
        assert.deepEqual(previewNames().at(-1), 'Support chat', 'the preview shows it last');
        press(wording('declaration.category.done'));
        assert.ok(hasKey('declaration.category.descriptionRequired'));
        type('declaration.category.description', 'Keeps the chat open.');
        press(wording('declaration.category.done'));
        assert.ok(has(words('declaration.confirm.add', 'Support chat')));
        assert.equal(calls.calls.length, 0);
        press(wording('declaration.confirm.askAgain'));
        assert.deepEqual(calls.of('add')[0]?.args, [0, 'Support chat', 'Keeps the chat open.']);
        calls.of('add')[0]?.answer.resolve(written([...rawRows(), ownRow('support_chat', 'Support chat')], { code: 'support_chat', revision: 5 }));
        await waitFor(() => assert.ok(has(words('declaration.done.added', 'Support chat', 5))));
        assert.deepEqual(listed(), ['necessary', 'preferences', 'statistics', 'marketing', 'support_chat']);

        press(wording('declaration.categories.add'));
        press(wording('declaration.confirm.cancel'));
        assert.equal(document.querySelector('.cc-declaration__cat[data-code=""]'), null);
    });

    it('deleting asks once; an offered category asks everyone again, one not offered does not', async () => {
        const rows = [...rawRows(), ownRow('support', 'Support chat'), { ...ownRow('loyalty', 'Loyalty'), offered: false }];
        const calls = draw(dataWith(rows));

        fireEvent.click(within(itemOf('support')).getByRole('button', { name: wording('declaration.category.edit') }));
        assert.ok(within(itemOf('support')).getByRole('button', { name: wording('declaration.category.close') }));
        press(wording('declaration.category.delete'));
        assert.ok(has(words('declaration.confirm.deleteOffered', 'Support chat')));
        press(wording('declaration.confirm.deleteIt'));
        assert.deepEqual(calls.of('delete')[0]?.args, [0, 'support']);
        calls.of('delete')[0]?.answer.resolve(written(rows.filter((row) => row['code'] !== 'support'), { code: 'support', revision: 5 }));
        await waitFor(() => assert.ok(has(words('declaration.done.deletedAsked', 5))));

        fireEvent.click(within(itemOf('loyalty')).getByRole('button', { name: wording('declaration.category.edit') }));
        press(wording('declaration.category.delete'));
        assert.ok(has(words('declaration.confirm.deleteNotOffered', 'Loyalty')));
        press(wording('declaration.confirm.deleteIt'));
        calls.of('delete')[1]?.answer.resolve(written(rawRows(), { code: 'loyalty', revision: 5 }));
        await waitFor(() => assert.ok(has(words('declaration.done.deleted'))));
    });

    it('every reason the server refuses a write for is worded beside the category', async () => {
        const calls = draw();

        for (const [index, reason] of REFUSAL_REASONS.entries()) {
            fireEvent.click(offeredSwitch('Statistics'));
            press(wording('declaration.confirm.askAgain'));
            calls.of('offered')[index]?.answer.resolve(written(rawRows(), { code: 'statistics', refused: { reason, trackers: 0, rules: 0 } }));
            await waitFor(() => assert.ok(within(itemOf('statistics')).getByText(wording(`declaration.refused.${reason}`))));
        }
    });

    it('d15 and d16 a store view loads, fails with Try again, then shows its own texts and its fallbacks', async () => {
        const calls = draw();
        const scope = screen.getByLabelText(wording('declaration.lang.label'));

        fireEvent.change(scope, { target: { value: '2' } });
        assert.ok(screen.getByLabelText(wording('declaration.loading')));
        assert.deepEqual(calls.of('categories')[0]?.args, [2]);
        assert.ok(has(words('declaration.lang.storeLine', 'Deutsch', 'de_DE', 'English')));
        assert.equal(screen.getByRole('link', { name: wording('declaration.storefront') }).getAttribute('href'), 'https://shop.test/de/');
        calls.of('categories')[0]?.answer.reject(new RequestError('network'));
        await waitFor(() => assert.ok(has(words('declaration.failed.title'))));
        assert.ok(has(words('declaration.failed.text')));

        press(wording('declaration.retry'));
        assert.deepEqual(calls.of('categories')[1]?.args, [2]);
        calls.of('categories')[1]?.answer.resolve(parseListingWithoutDate());
        await waitFor(() => assert.ok(has('Statistik')));
        assert.ok(has(words('declaration.revision.number', 4)), 'a revision without a date shows its number only');
        assert.ok(within(itemOf('marketing')).getByText(words('declaration.category.showsDefault', 'English')));
        assert.equal(within(itemOf('statistics')).queryByText(words('declaration.category.showsDefault', 'English')), null);
        assert.deepEqual(previewNames(), ['Notwendig', 'Präferenzen', 'Statistik', 'Marketing']);

        fireEvent.click(within(itemOf('marketing')).getByRole('button', { name: wording('declaration.category.edit') }));
        assert.equal(field('declaration.category.name').value, '', 'a store view edits its own text only');
        assert.ok(has(words('declaration.category.storeEmpty', 'Deutsch')));
        press(wording('declaration.category.done'));
        assert.deepEqual(calls.of('texts')[0]?.args, [2, 'marketing', '', ''], 'empty fields fall back to the default text');
    });

    it('d18 the preview follows the list in the page, so it drops under it when the card is narrow', () => {
        draw();

        const cats = document.querySelector('.cc-declaration__cats');
        assert.ok(cats instanceof HTMLElement);
        assert.deepEqual([...cats.children].map((child) => child.className), ['cc-declaration__list', 'cc-declaration__preview']);
    });
});

/** The German store view's listing, under a revision the history holds no date for. */
function parseListingWithoutDate(): ReturnType<typeof listing> {
    const { categories } = listing(germanRows());
    return { categories, revision: { current: 4, since: null } };
}

after(() => {
    assert.deepEqual([...log.missing], [], 'every phrase read is in the document');
    const unread = declarationKeys().filter((key) => !log.read.has(key));
    assert.deepEqual(unread, [], 'every phrase of the contract is read');
});
