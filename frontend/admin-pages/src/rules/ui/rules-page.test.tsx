/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Blocking rules page in every state it draws, from data as the server prints and answers it: the rules with
 * what they held back in both bases and every origin, a stale one, an off one, an inline script rule, the rows other
 * modules contribute (one managed by another module, one for a store view), the hosts without a rule and how it all
 * works; the category and the switch of a row saved at once and put back with the message when that fails; the drawer
 * that adds a rule (by hand, from a host, an address missing), edits one (the kind locked, what it held back, why it
 * stopped matching) and deletes one after a confirmation; every refusal of the server worded; loading and could-not-
 * load. Every drawing reads its words through one recording translator: nothing may be missing, and every phrase the
 * contract lists must have been read.
 */
import assert from 'node:assert/strict';
import { after, afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, screen, waitFor, within } from '@testing-library/preact';
import { RequestError } from '@hryvinskyi/admin-ui';
import { BASES, FLAGS, PATTERN_REASONS, REFUSAL_REASONS } from '../domain/model.ts';
import { phraseLog, wording } from '../../test/harness.tsx';
import {
    contractData,
    dataOf,
    dataWith,
    listing,
    rawRows,
    refusal,
    ruleWith,
    rulesWith,
    rulesWithout,
    written,
    type JsonObject,
} from '../test/rules-fixtures.ts';
import { drawRules, rulesKeys, scripted, type Scripted } from '../test/rules-harness.tsx';

afterEach(cleanup);

/** One log across every drawing of this file. */
const log = phraseLog();

/** A phrase as the test translator words it, its placeholders filled. */
function words(key: string, ...params: readonly (string | number)[]): string {
    return params.reduce<string>((text, param, index) => text.replace(`%${index + 1}`, String(param)), wording(key));
}

const has = (text: string): boolean => (document.body.textContent ?? '').includes(text);
const element = (selector: string, within_: ParentNode = document): HTMLElement => {
    const found = within_.querySelector(selector);
    if (!(found instanceof HTMLElement)) {
        throw new Error(`Nothing matches ${selector}`);
    }
    return found;
};
const ruleRow = (id: number): HTMLElement => element(`.cc-rules__row[data-rule="${id}"]`);
const contributedRow = (source: string): HTMLElement => element(`.cc-rules__row[data-source="${source}"]`);
const ruleRows = (): HTMLElement[] => [...document.querySelectorAll<HTMLElement>('.cc-rules__list > .cc-rules__row')];
const metaOf = (row: HTMLElement): string => element('.cc-rules__meta', row).textContent ?? '';
const sub = (): string => element('.hui-card__subtitle').textContent ?? '';
const dialogOpen = (): boolean => document.querySelector('[role="dialog"]') !== null;
const drawer = (): HTMLElement => screen.getByRole('dialog');
const press = (name: string): void => {
    fireEvent.click(screen.getByRole('button', { name }));
};
const pressIn = (scope: HTMLElement, name: string): void => {
    fireEvent.click(within(scope).getByRole('button', { name }));
};
const switchOf = (id: number): HTMLElement => within(ruleRow(id)).getByRole('switch');
const categoryOf = (id: number): HTMLSelectElement => {
    const control = element('select', ruleRow(id));
    if (!(control instanceof HTMLSelectElement)) {
        throw new Error('The category is a select');
    }
    return control;
};
const field = (label: string): HTMLInputElement => {
    const control = within(drawer()).getByLabelText(label);
    if (!(control instanceof HTMLInputElement)) {
        throw new Error(`${label} is not an input`);
    }
    return control;
};
const type = (label: string, value: string): void => {
    fireEvent.input(field(label), { target: { value } });
};
const address = (position: number): HTMLInputElement => field(words('rules.drawer.address', position));
const chooseCategory = (value: string): void => {
    fireEvent.change(within(drawer()).getByLabelText(wording('rules.drawer.waitsFor')), { target: { value } });
};
const addButton = (): HTMLElement => screen.getByRole('button', { name: wording('rules.add') });
const openRule = (id: number): void => {
    fireEvent.click(element('.cc-rules__name', ruleRow(id)));
};

function draw(data: unknown = contractData(), calls: Scripted = scripted()): Scripted {
    drawRules(data, { log, endpoints: calls.endpoints });
    return calls;
}

/** The stored rule an add of "Example Snippets" leaves, as the server lists it. */
const addedRule = (fields: JsonObject = {}): JsonObject => ({
    id: 12,
    kind: 'script',
    label: 'Example Snippets',
    patterns: ['snippets.example.net'],
    category: 'statistics',
    active: true,
    placeholder: true,
    placeholderTitle: '',
    origin: 'observed',
    createdAt: 1_794_668_300,
    heldBack: 0,
    share: 0,
    basis: 'visits',
    stale: false,
    replacement: null,
    seen: [],
    ...fields,
});

describe('the list', () => {
    it('b1 five rules and two hosts without one: each rule with its kind, addresses, what it held back and where it came from', () => {
        draw();

        assert.deepEqual(ruleRows().filter((row) => row.dataset['rule'] !== undefined).map((row) => row.dataset['rule']), ['3', '5', '6', '8', '9']);
        const analytics = ruleRow(3);
        assert.equal(element('.cc-rules__name', analytics).textContent, 'Analytics script');
        assert.ok((analytics.textContent ?? '').includes(wording('rules.kind.script')));
        assert.equal(element('.cc-rules__match', analytics).textContent, 'static.example.net/js/analytics.js');
        assert.equal(metaOf(analytics), `${words('rules.hit.visits', '31%', 7)} · ${words('rules.source.setup', '3 March 2026')}`);

        const video = ruleRow(5);
        assert.equal(element('.cc-rules__match', video).textContent, 'video.example.net/embed · www.video.example.net/embed');
        assert.ok((video.textContent ?? '').includes(wording('rules.badge.placeholder')));
        assert.equal(metaOf(video), `${words('rules.hit.reports', '6%', 7)} · ${words('rules.source.observed', '12 September 2026')}`);

        assert.equal(metaOf(ruleRow(6)), `${words('rules.hit.offSeen', '/contact')} · ${words('rules.source.hand', '3 March 2026')}`);
        cleanup();
        draw(dataWith({ rules: rulesWith(6, { seen: [] }) }));
        assert.equal(metaOf(ruleRow(6)), `${wording('rules.hit.off')} · ${words('rules.source.hand', '3 March 2026')}`);
        cleanup();
        draw();
        assert.equal(metaOf(ruleRow(8)), words('rules.source.hand', '3 March 2026'), 'a rule that held nothing back says where it came from');
        assert.ok((ruleRow(8).textContent ?? '').includes(words('rules.badge.stale', 30)));
        assert.equal(ruleRow(3).querySelector('.hui-badge--warn'), null, 'only a rule that stopped matching is badged');

        const inline = ruleRow(9);
        assert.equal(element('.cc-rules__name', inline).textContent, 'window.exampleLayer = [');
        assert.ok((inline.textContent ?? '').includes(wording('rules.kind.inline')));
        assert.equal(inline.textContent?.includes(wording('rules.badge.placeholder')), false, 'an inline script has no placeholder');
        assert.equal(element('.cc-rules__match', inline).textContent, 'window.exampleLayer = [ · exampleLayer.push(');

        assert.equal(sub(), words('rules.sub.mixed', 5, 2));
        assert.equal(within(ruleRow(3)).getByRole('switch').getAttribute('aria-checked'), 'true');
        assert.equal(switchOf(6).getAttribute('aria-checked'), 'false');
        assert.equal(categoryOf(3).value, 'statistics');
        assert.deepEqual([...categoryOf(3).options].map((option) => option.value), ['preferences', 'statistics', 'marketing']);
        assert.equal(categoryOf(3).getAttribute('aria-label'), words('rules.row.waitsFor', 'Analytics script'));
    });

    it('the rows another module contributes follow, read-only, in the words of their sources', () => {
        draw();

        const chat = contributedRow('chat');
        assert.equal(element('.cc-rules__label', chat).textContent, 'Example chat');
        assert.equal(element('.cc-rules__match', chat).textContent, 'chat.example.net/widget.js');
        assert.equal(metaOf(chat), `${words('rules.contributed.heldBack', 'Preferences')} Its widget waits until preferences are allowed. ${words('rules.contributed.stores', 'German')}`);
        assert.equal(chat.querySelector('select, [role="switch"], button'), null, 'nothing to change here');
        const beta = contributedRow('beta');
        assert.equal(metaOf(beta), `${wording('rules.contributed.off')} Switched off in its own settings.`);
        assert.equal(beta.querySelector('.cc-rules__match'), null, 'no addresses, none drawn');
        const managed = contributedRow('tag_manager');
        assert.equal(metaOf(managed), `${wording('rules.contributed.passedThrough')} Its tags get the choice through the consent signal and are not held back here.`);
        assert.ok(element('.hui-badge--fixed', managed).textContent?.includes('Example data layer'));
        assert.equal(chat.querySelector('.hui-badge--fixed'), null, 'only a managed row carries the badge');
        assert.deepEqual(ruleRows().slice(-3).map((row) => row.dataset['source']), ['tag_manager', 'chat', 'beta']);
    });

    it('the row another module manages stays out of the counts, and its note joins how it works', () => {
        draw(dataWith({ contributed: rawRows('contributed').slice(0, 1) }));

        assert.equal(sub(), words('rules.sub.mixed', 4, 1), 'four rules on, the one that is off; the managed row is not counted');
        const how = element('.cc-rules__how-body').textContent ?? '';
        assert.ok(how.includes(wording('rules.how.script')) && how.includes(wording('rules.how.embed')));
        assert.ok(how.includes('Example data layer passes the choice to the tags it loads'));
    });

    it('how it works lists the two sentences of the core, then each source\'s, then each managing module\'s note, each once', () => {
        draw();

        const lines = [...document.querySelectorAll('.cc-rules__how-body > div')].map((line) => line.textContent);
        assert.deepEqual(lines, [
            wording('rules.how.script'),
            wording('rules.how.embed'),
            'Example chat starts as soon as preferences are allowed.',
            'Example data layer passes the choice to the tags it loads, so they are not held back here.',
        ]);
    });

    it('says only that the rules are on when none is off, and that nothing is held back when there is nothing', () => {
        draw(dataWith({ rules: rulesWith(6, { active: true }), contributed: [] }));
        assert.equal(sub(), words('rules.sub.on', 5));
        cleanup();

        draw(dataWith({ rules: [], contributed: rawRows('contributed').slice(0, 1) }));
        assert.equal(sub(), wording('rules.sub.none'));
    });

    it('offers the essential category only to a rule that waits for it already', () => {
        draw(dataOf([ruleWith(3, { category: 'necessary' }), ruleWith(5, {})]));

        assert.deepEqual([...categoryOf(3).options].map((option) => option.value), ['necessary', 'preferences', 'statistics', 'marketing']);
        assert.deepEqual([...categoryOf(5).options].map((option) => option.value), ['preferences', 'statistics', 'marketing']);
    });

    it('b2 everything covered: no host sets a tracker without a rule', () => {
        draw(dataWith({ uncovered: [] }));

        assert.ok(has(words('rules.uncovered.none', 7)));
        assert.equal(document.querySelector('.cc-rules__host'), null);
        assert.equal(document.querySelector('.cc-rules__count'), null);
        assert.equal(has(wording('rules.uncovered.source')), false);
    });

    it('b3 no rules: where to start, and the side panel still names the hosts', () => {
        draw(dataWith({ rules: [], contributed: [] }));

        assert.ok(has(wording('rules.empty.title')) && has(wording('rules.empty.text')));
        assert.equal(sub(), wording('rules.sub.none'));
        assert.equal(document.querySelectorAll('.cc-rules__host').length, 2);
        assert.equal(document.querySelector('.cc-rules__list'), null);
    });

    it('rules by other modules alone are listed without the empty state', () => {
        draw(dataWith({ rules: [] }));

        assert.equal(has(wording('rules.empty.title')), false);
        assert.equal(ruleRows().length, 3);
    });

    it('b12 draws the card and the side panels in the kit\'s columns, which put the panels under the card on a narrow page', () => {
        draw();

        const columns = element('.hui-columns');
        assert.ok(columns.querySelector('.hui-columns__main .hui-card'));
        assert.ok(columns.querySelector('.hui-columns__aside .cc-rules__uncovered'));
        assert.ok(columns.querySelector('.hui-columns__aside .cc-rules__how'));
    });

    it('shows addresses, names and hosts as text, never as markup', () => {
        const hostile = '<img src=x onerror=alert(1)>';
        draw(dataWith({
            rules: [ruleWith(3, { label: hostile, patterns: [`${hostile}.example.net`] })],
            uncovered: [{ ...rawRows('uncovered')[0], host: `${hostile}.example.org`, names: [hostile] }],
        }));

        assert.equal(document.querySelector('img'), null);
        assert.equal(element('.cc-rules__name', ruleRow(3)).textContent, hostile);
        assert.ok(has(`${hostile}.example.org`));
    });
});

describe('the links', () => {
    it('run the storefront check opens the setup wizard, and the hosts panel names Observed with its link', () => {
        draw();

        const check = screen.getByRole('link', { name: wording('rules.check') });
        assert.equal(check.getAttribute('href'), 'https://admin.test/admin/hryvinskyi_setup_wizard/wizard/index/id/cookie_consent/key/k/');
        const observed = screen.getByRole('link', { name: wording('rules.uncovered.observed') });
        assert.equal(observed.getAttribute('href'), 'https://admin.test/admin/cookieconsent/observed/index/key/k/');
        assert.ok(has(wording('rules.uncovered.source')));
    });

    it('are left out for an admin who may not open the pages', () => {
        draw(dataWith({ links: { setup: null, observed: null } }));

        assert.equal(screen.queryByRole('link', { name: wording('rules.check') }), null);
        assert.equal(screen.queryByRole('link', { name: wording('rules.uncovered.observed') }), null);
        assert.ok(has(wording('rules.uncovered.source')), 'the line still says where the hosts come from');
    });
});

describe('the hosts without a rule', () => {
    it('name what each sets, when, and on how many visits or reports, and count them', () => {
        draw();

        assert.equal(element('.cc-rules__count').textContent, '2');
        const [snippets, pixel] = [...document.querySelectorAll<HTMLElement>('.cc-rules__host')];
        assert.equal(element('.cc-rules__host-name', snippets).textContent, 'snippets.example.net');
        assert.equal(element('.cc-rules__host-sets', snippets).textContent, words('rules.uncovered.before.visits', '_sn_user_* and _sn_session_*', '31%'));
        assert.equal(element('.cc-rules__host-sets', pixel).textContent, words('rules.uncovered.refused.reports', '_px_id', '14%'));
    });

    it('word each state a host sets its names in, on each basis of its share', () => {
        for (const flag of FLAGS) {
            for (const basis of BASES) {
                cleanup();
                draw(dataWith({ uncovered: [{ ...rawRows('uncovered')[0], flag, basis }] }));

                assert.ok((element('.cc-rules__host-sets').textContent ?? '').startsWith(`rules.uncovered.${flag}.${basis} `), `${flag} ${basis}`);
            }
        }
    });

    it('count the names of a host past the third', () => {
        const names = ['_a', '_b', '_c', '_d', '_e'];
        draw(dataWith({ uncovered: [{ ...rawRows('uncovered')[0], names }] }));

        const sets = element('.cc-rules__host-sets').textContent ?? '';
        assert.ok(sets.startsWith(`rules.uncovered.before.visits _a, _b, _c and ${wording('rules.uncovered.more.other').replace('%1', '2')}`.replace(' %2 %3', '')));
        assert.ok(sets.includes('31%'));
    });

    it('count the one name that is left over in the singular', () => {
        draw(dataWith({ uncovered: [{ ...rawRows('uncovered')[0], names: ['_a', '_b', '_c', '_d'] }] }));

        const sets = element('.cc-rules__host-sets').textContent ?? '';
        assert.ok(sets.startsWith(`rules.uncovered.before.visits _a, _b, _c and ${wording('rules.uncovered.more.one').replace('%1', '1')}`.replace(' %2 %3', '')));
        assert.ok(sets.includes('31%'));
    });

    it('say a share under one percent so', () => {
        draw(dataWith({ uncovered: [{ ...rawRows('uncovered')[0], share: 0.002 }] }));

        assert.ok(has(words('rules.share.under', '1%')));
    });
});

describe('the category and the switch of a row', () => {
    it('save at once: the row shows the change while it is sent, and the answer is the list after it', async () => {
        const calls = draw();

        fireEvent.click(switchOf(3));

        assert.equal(switchOf(3).getAttribute('aria-checked'), 'false', 'the row shows the change at once');
        assert.deepEqual(calls.of('toggle').map((call) => call.args), [[3, false]]);
        assert.equal(sub(), words('rules.sub.mixed', 4, 3));
        assert.equal(switchOf(3).hasAttribute('disabled'), true, 'the row waits for its answer');
        assert.equal(categoryOf(5).hasAttribute('disabled'), true, 'and so does every other row: one write at a time');
        calls.of('toggle')[0]?.answer.resolve(written(dataWith({ rules: rulesWith(3, { active: false }) })));
        await waitFor(() => assert.equal(switchOf(3).hasAttribute('disabled'), false));
        assert.equal(switchOf(3).getAttribute('aria-checked'), 'false');
        assert.equal(document.querySelector('.cc-rules__problem'), null);
    });

    it('a second change asked while one is on its way is not sent', () => {
        const calls = draw();

        fireEvent.click(switchOf(3));
        fireEvent.click(switchOf(5));
        fireEvent.change(categoryOf(5), { target: { value: 'statistics' } });

        assert.equal(calls.calls.length, 1);
    });

    it('the category is saved at once and shown at once', async () => {
        const calls = draw();

        fireEvent.change(categoryOf(3), { target: { value: 'marketing' } });

        assert.equal(categoryOf(3).value, 'marketing');
        assert.deepEqual(calls.of('category').map((call) => call.args), [[3, 'marketing']]);
        calls.of('category')[0]?.answer.resolve(written(dataWith({ rules: rulesWith(3, { category: 'marketing' }) })));
        await waitFor(() => assert.equal(categoryOf(3).hasAttribute('disabled'), false));
        assert.equal(categoryOf(3).value, 'marketing');
    });

    it('a change that could not be sent puts the row back with the message and reads the list again', async () => {
        const calls = draw();

        fireEvent.click(switchOf(3));
        calls.of('toggle')[0]?.answer.reject(new RequestError('network'));

        await waitFor(() => assert.ok(has(wording('rules.failed.write'))));
        assert.equal(switchOf(3).getAttribute('aria-checked'), 'true', 'the row is back');
        assert.ok(ruleRow(3).querySelector('.cc-rules__problem'), 'the message is under the row');
        assert.equal(calls.of('list').length, 1, 'a write that timed out may have been stored: the list is read again');
        calls.of('list')[0]?.answer.resolve(listing());
        await waitFor(() => assert.equal(switchOf(3).hasAttribute('disabled'), false));
        press(wording('rules.dismiss'));
        assert.equal(document.querySelector('.cc-rules__problem'), null);
    });

    it('says an expired session and a role that may not, in those words', async () => {
        const calls = draw();

        fireEvent.click(switchOf(3));
        calls.of('toggle')[0]?.answer.reject(new RequestError('expired'));
        await waitFor(() => assert.ok(has(wording('page.failure.expired'))));
        calls.of('list')[0]?.answer.resolve(listing());
        await waitFor(() => assert.equal(switchOf(3).hasAttribute('disabled'), false));

        fireEvent.click(switchOf(3));
        calls.of('toggle')[1]?.answer.reject(new RequestError('forbidden'));
        await waitFor(() => assert.ok(has(wording('page.failure.forbidden'))));
    });

    it('a change the server refuses shows the list as it is stored, with the refusal under the row', async () => {
        const calls = draw();

        fireEvent.change(categoryOf(3), { target: { value: 'marketing' } });
        calls.of('category')[0]?.answer.resolve(written(contractData(), { refused: refusal('category_unknown') }));

        await waitFor(() => assert.ok(has(wording('rules.refused.category_unknown'))));
        assert.equal(categoryOf(3).value, 'statistics', 'the category the server holds');
    });

    it('b11 the list that cannot be read after a failed change says the storefront keeps the rules as saved, and Try again reads it', async () => {
        const calls = draw();

        fireEvent.click(switchOf(3));
        calls.of('toggle')[0]?.answer.reject(new RequestError('network'));
        await waitFor(() => assert.equal(calls.of('list').length, 1));
        calls.of('list')[0]?.answer.reject(new RequestError('timeout'));

        await waitFor(() => assert.ok(has(wording('rules.failed.title'))));
        assert.ok(has(wording('rules.failed.text')));
        assert.equal(sub(), wording('rules.sub.failed'));
        assert.ok(has(wording('rules.uncovered.wait')), 'the hosts are not available either');
        assert.equal(addButton().hasAttribute('disabled'), true);
        assert.equal(document.querySelector('.cc-rules__row'), null);

        press(wording('rules.retry'));

        assert.ok(document.querySelector('ul[aria-busy="true"]') !== null, 'b10 the rows are replaced by placeholders while they load');
        assert.equal(sub(), wording('rules.sub.loading'));
        assert.ok(has(wording('rules.sub.loading')), 'and the hosts panel says it loads');
        assert.equal(addButton().hasAttribute('disabled'), true);
        calls.of('list')[1]?.answer.resolve(listing());
        await waitFor(() => assert.equal(ruleRows().length > 3, true));
        assert.equal(sub(), words('rules.sub.mixed', 5, 2));
    });

    it('a failure that asks for no retry shows no Try again', async () => {
        const calls = draw();

        fireEvent.click(switchOf(3));
        calls.of('toggle')[0]?.answer.reject(new RequestError('expired'));
        await waitFor(() => assert.equal(calls.of('list').length, 1));
        calls.of('list')[0]?.answer.reject(new RequestError('expired'));

        await waitFor(() => assert.ok(has(wording('rules.failed.title'))));
        assert.equal(screen.queryByRole('button', { name: wording('rules.retry') }), null);
        assert.ok(has(wording('page.failure.expired')));
    });
});

describe('the drawer: adding', () => {
    it('b6 started from a host: the name, the host as the address and the suggested category are in, the source line says which host', async () => {
        const calls = draw();

        fireEvent.click(screen.getAllByRole('button', { name: wording('rules.uncovered.add') })[0] ?? document.body);

        assert.ok(dialogOpen());
        assert.ok(has(words('rules.drawer.add')));
        assert.ok(has(words('rules.drawer.fromHost', 'snippets.example.net')));
        assert.equal(field(wording('rules.drawer.name')).value, 'Example Snippets');
        assert.equal(address(1).value, 'snippets.example.net');
        const category = within(drawer()).getByLabelText(wording('rules.drawer.waitsFor'));
        assert.ok(category instanceof HTMLSelectElement);
        assert.equal(category.value, 'statistics');
        assert.equal(within(drawer()).queryByRole('button', { name: wording('rules.drawer.deleteLink') }), null, 'a rule not yet added is not deleted');

        press(wording('rules.drawer.addSave'));
        assert.deepEqual(calls.of('save').map((call) => call.args), [[{
            kind: 'script',
            name: 'Example Snippets',
            patterns: ['snippets.example.net'],
            category: 'statistics',
            placeholder: true,
            title: '',
            origin: 'observed',
        }]]);
        assert.ok(has(wording('rules.drawer.saving')), 'the button says it is saving');

        calls.of('save')[0]?.answer.resolve(written(
            dataWith({ rules: [...rawRows('rules'), addedRule()], uncovered: rawRows('uncovered').slice(1) }),
            { id: 12 },
        ));
        await waitFor(() => assert.equal(dialogOpen(), false));
        assert.ok(has(words('rules.done.added', 'Example Snippets', 'snippets.example.net', 'Statistics')));
        assert.equal(document.querySelectorAll('.cc-rules__host').length, 1, 'the host that got a rule is no longer listed');
        assert.ok(metaOf(ruleRow(12)).startsWith(wording('rules.hit.justNow')), 'a rule this visit added says so');
        assert.equal(sub(), words('rules.sub.mixed', 6, 2));
    });

    it('b7 an address missing: the one required field says so, and nothing is sent until it is filled', () => {
        const calls = draw();

        press(wording('rules.add'));
        press(wording('rules.drawer.addSave'));

        assert.ok(has(wording('rules.drawer.addressRequired')));
        assert.equal(address(1).getAttribute('aria-invalid'), 'true');
        assert.equal(calls.calls.length, 0);
        type(words('rules.drawer.address', 1), '  ');
        press(wording('rules.drawer.addSave'));
        assert.equal(calls.calls.length, 0, 'spaces are no address');
        type(words('rules.drawer.address', 1), 'cdn.example.net');
        assert.equal(has(wording('rules.drawer.addressRequired')), false);
        press(wording('rules.drawer.addSave'));
        assert.equal(calls.of('save').length, 1);
    });

    it('a rule added by hand starts as a script waiting for the first category it may, with one empty address', () => {
        draw();

        press(wording('rules.add'));

        assert.equal(field(wording('rules.drawer.name')).value, '');
        assert.equal(address(1).value, '');
        assert.equal((within(drawer()).getByLabelText(wording('rules.drawer.waitsFor')) as HTMLSelectElement).value, 'preferences');
        assert.equal(within(drawer()).getByRole('button', { name: wording('rules.kind.script') }).getAttribute('aria-pressed'), 'true');
        assert.equal(within(drawer()).queryByRole('switch'), null, 'a script has no placeholder');
    });

    it('the addresses: one field each with its remove button, one always stays, another is added, ten at most, and the help words the grammar', () => {
        const calls = draw();

        press(wording('rules.add'));
        assert.equal(within(drawer()).queryByRole('button', { name: words('rules.drawer.removeAddress', 1) }), null, 'the only address stays');
        type(words('rules.drawer.address', 1), 'a.example.net');
        pressIn(drawer(), wording('rules.drawer.anotherAddress'));
        type(words('rules.drawer.address', 2), '*.example.org/js');
        pressIn(drawer(), wording('rules.drawer.anotherAddress'));
        type(words('rules.drawer.address', 3), 'c.example.net');
        assert.equal(address(3).value, 'c.example.net');
        assert.ok(has(wording('rules.drawer.help.script')));

        pressIn(drawer(), words('rules.drawer.removeAddress', 2));
        assert.equal(address(2).value, 'c.example.net');
        assert.equal(within(drawer()).queryByLabelText(words('rules.drawer.address', 3)), null);

        for (let more = 0; more < 8; more += 1) {
            pressIn(drawer(), wording('rules.drawer.anotherAddress'));
        }
        assert.equal(within(drawer()).queryByRole('button', { name: wording('rules.drawer.anotherAddress') }), null, 'ten at most');
        for (let position = 10; position > 2; position -= 1) {
            pressIn(drawer(), words('rules.drawer.removeAddress', position));
        }
        press(wording('rules.drawer.addSave'));
        assert.deepEqual((calls.of('save')[0]?.args[0] as { patterns: string[] }).patterns, ['a.example.net', 'c.example.net']);
    });

    it('the kind switch: an embed adds the placeholder, what it is, and a picture drawn from the title, else the name, with the category', () => {
        const calls = draw();

        press(wording('rules.add'));
        pressIn(drawer(), wording('rules.kind.embed'));

        assert.ok(has(wording('rules.drawer.help.embed')));
        const toggle = within(drawer()).getByRole('switch');
        assert.equal(toggle.getAttribute('aria-checked'), 'true');
        const preview = (): string => element('.cc-rules__preview', drawer()).textContent ?? '';
        assert.ok(preview().includes(wording('rules.drawer.preview.fallback')), 'no title and no name: the fallback');
        assert.ok(preview().includes(words('rules.drawer.preview.text', 'Preferences')));
        assert.ok(preview().includes(words('rules.drawer.preview.allow', 'Preferences')));
        assert.ok(preview().includes(wording('rules.drawer.preview.settings')));

        type(wording('rules.drawer.name'), 'Video');
        assert.ok(preview().includes('Video'), 'the name when there is no title');
        type(wording('rules.drawer.placeholderTitle'), 'Example video');
        assert.ok(preview().includes('Example video') && !preview().includes('VideoExample'), 'the title wins');
        chooseCategory('marketing');
        assert.ok(preview().includes(words('rules.drawer.preview.text', 'Marketing')));
        assert.ok(preview().includes(words('rules.drawer.preview.allow', 'Marketing')));

        fireEvent.click(toggle);
        assert.equal(document.querySelector('.cc-rules__preview'), null, 'no placeholder, no picture and no title field');
        assert.equal(within(drawer()).queryByLabelText(wording('rules.drawer.placeholderTitle')), null);
        fireEvent.click(within(drawer()).getByRole('switch'));
        type(words('rules.drawer.address', 1), 'video.example.net/embed');
        press(wording('rules.drawer.addSave'));
        assert.deepEqual(calls.of('save')[0]?.args[0], {
            kind: 'embed',
            name: 'Video',
            patterns: ['video.example.net/embed'],
            category: 'marketing',
            placeholder: true,
            title: 'Example video',
            origin: 'hand',
        });

        cleanup();
        draw();
        press(wording('rules.add'));
        pressIn(drawer(), wording('rules.kind.embed'));
        pressIn(drawer(), wording('rules.kind.script'));
        assert.ok(has(wording('rules.drawer.help.script')));
        assert.equal(within(drawer()).queryByRole('switch'), null);
    });

    it('the drawer closes on Cancel without sending anything', () => {
        const calls = draw();

        press(wording('rules.add'));
        pressIn(drawer(), wording('rules.drawer.cancel'));

        assert.equal(dialogOpen(), false);
        assert.equal(calls.calls.length, 0);
    });

    it('cannot be left while its save is on its way, and says so in the button', async () => {
        const calls = draw();

        press(wording('rules.add'));
        type(words('rules.drawer.address', 1), 'a.example.net');
        press(wording('rules.drawer.addSave'));
        pressIn(drawer(), wording('rules.drawer.cancel'));

        assert.ok(dialogOpen());
        calls.of('save')[0]?.answer.resolve(written(contractData(), { refused: refusal('patterns_empty') }));
        await waitFor(() => assert.ok(has(wording('rules.refused.patterns_empty'))));
        assert.ok(dialogOpen(), 'a refusal leaves the drawer open');
        pressIn(drawer(), wording('rules.drawer.cancel'));
        assert.equal(dialogOpen(), false);
    });
});

describe('the drawer: editing', () => {
    it('b4 a script rule: every field, the kind locked, and what it held back with the pages it was seen on', () => {
        draw();

        openRule(3);

        assert.ok(has(wording('rules.drawer.edit')));
        assert.equal(element('.cc-rules__drawer-meta', drawer()).textContent, words('rules.source.setup', '3 March 2026'));
        assert.equal(field(wording('rules.drawer.name')).value, 'Analytics script');
        assert.equal(address(1).value, 'static.example.net/js/analytics.js');
        assert.equal(within(drawer()).queryByRole('group', { name: wording('rules.drawer.kind') }), null, 'the kind is no choice any more');
        assert.ok(element('.hui-badge--fixed', drawer()).textContent?.includes(wording('rules.kind.script')));
        assert.ok(has(wording('rules.drawer.kindLocked')));
        const seen = element('.cc-rules__seen', drawer());
        assert.ok((seen.textContent ?? '').includes(words('rules.drawer.seen', 7)));
        assert.ok((seen.textContent ?? '').includes('https://static.example.net/js/analytics.js'));
        assert.ok((seen.textContent ?? '').includes('/'));
        assert.equal(drawer().querySelector('.hui-notice[data-tone="warning"]'), null);
    });

    it('b5 an embed rule: two addresses and the placeholder, the picture following the title and the category', () => {
        draw();

        openRule(5);

        assert.equal(address(1).value, 'video.example.net/embed');
        assert.equal(address(2).value, 'www.video.example.net/embed');
        assert.equal(within(drawer()).getByRole('switch').getAttribute('aria-checked'), 'true');
        assert.equal(field(wording('rules.drawer.placeholderTitle')).value, 'Example video');
        const preview = element('.cc-rules__preview', drawer()).textContent ?? '';
        assert.ok(preview.includes('Example video') && preview.includes(words('rules.drawer.preview.allow', 'Marketing')));
        const seen = element('.cc-rules__seen', drawer()).textContent ?? '';
        assert.ok(seen.includes(words('rules.drawer.morePages.other', 4, '/journal/how-we-wax-canvas, /bags/field-satchel.html and /about')));
        assert.ok(seen.includes('https://video.example.net/embed/def456') && seen.includes('/care'));
        chooseCategory('statistics');
        assert.ok((element('.cc-rules__preview', drawer()).textContent ?? '').includes(words('rules.drawer.preview.text', 'Statistics')));
    });

    it('a single page and a count of pages without names are worded as such', () => {
        draw(dataWith({
            rules: [ruleWith(5, { seen: [
                { address: 'https://a.example.net/x', paths: [], morePaths: 1 },
                { address: 'https://b.example.net/x', paths: [], morePaths: 3 },
                { address: 'https://c.example.net/x', paths: [], morePaths: 0 },
                { address: 'https://d.example.net/x', paths: ['/only'], morePaths: 1 },
            ] })],
        }));

        openRule(5);

        const seen = element('.cc-rules__seen', drawer()).textContent ?? '';
        assert.ok(seen.includes(words('rules.drawer.pages.one', 1)) && seen.includes(words('rules.drawer.pages.other', 3)));
        assert.ok(seen.includes(words('rules.drawer.morePages.one', 1, '/only')));
    });

    it('b8 a rule that stopped matching: why that may be, and the host that probably replaced it', () => {
        draw();

        openRule(8);

        const notice = element('.hui-notice[data-tone="warning"]', drawer());
        assert.equal(notice.textContent, words('rules.drawer.staleReplaced', 30, 'snippets.example.net'));
        assert.equal(drawer().querySelector('.cc-rules__seen'), null, 'nothing was held back, nothing is listed');
    });

    it('a stale rule with no host to point to says only that the script may be gone or loaded from another address', () => {
        draw(dataWith({ rules: rulesWith(8, { replacement: null }) }));

        openRule(8);

        assert.equal(element('.hui-notice[data-tone="warning"]', drawer()).textContent, words('rules.drawer.stale', 30));
    });

    it('an inline script rule: the kind locked and the fragments as text fragments, the help for text', () => {
        const calls = draw();

        openRule(9);

        assert.ok(has(wording('rules.drawer.help.inline')));
        assert.ok(element('.hui-badge--fixed', drawer()).textContent?.includes(wording('rules.kind.inline')));
        assert.equal(field(words('rules.drawer.fragment', 1)).value, 'window.exampleLayer = [');
        assert.equal(field(words('rules.drawer.fragment', 2)).value, 'exampleLayer.push(');
        assert.equal(within(drawer()).queryByRole('switch'), null);
        pressIn(drawer(), words('rules.drawer.removeFragment', 2));
        assert.equal(within(drawer()).queryByLabelText(words('rules.drawer.fragment', 2)), null);
        pressIn(drawer(), wording('rules.drawer.anotherFragment'));
        assert.equal(field(words('rules.drawer.fragment', 2)).value, '');
        pressIn(drawer(), words('rules.drawer.removeFragment', 2));
        pressIn(drawer(), wording('rules.drawer.save'));
        const sent = calls.of('save')[0]?.args[0] as { id: number; kind: string; patterns: string[] };
        assert.deepEqual([sent.id, sent.kind, sent.patterns], [9, 'inline', ['window.exampleLayer = [']]);
    });

    it('a fragment is required for an inline script in its own words', () => {
        draw();

        openRule(9);
        type(words('rules.drawer.fragment', 1), '');
        pressIn(drawer(), wording('rules.drawer.save'));

        assert.ok(has(wording('rules.drawer.fragmentRequired')));
        assert.equal(has(wording('rules.drawer.addressRequired')), false);
    });

    it('saves an edit and says what the rule waits for from the next page view', async () => {
        const calls = draw();

        openRule(3);
        type(wording('rules.drawer.name'), 'Analytics v2');
        type(words('rules.drawer.address', 1), 'static.example.net/js/v2.js');
        chooseCategory('marketing');
        pressIn(drawer(), wording('rules.drawer.save'));

        assert.deepEqual(calls.of('save')[0]?.args[0], {
            id: 3,
            kind: 'script',
            name: 'Analytics v2',
            patterns: ['static.example.net/js/v2.js'],
            category: 'marketing',
            placeholder: true,
            title: '',
            origin: 'hand',
        });
        calls.of('save')[0]?.answer.resolve(written(
            dataWith({ rules: rulesWith(3, { label: 'Analytics v2', patterns: ['static.example.net/js/v2.js'], category: 'marketing' }) }),
            { id: 3 },
        ));
        await waitFor(() => assert.equal(dialogOpen(), false));
        assert.ok(has(words('rules.done.saved', 'Analytics v2', 'static.example.net/js/v2.js', 'Marketing')));
        assert.equal(element('.cc-rules__name', ruleRow(3)).textContent, 'Analytics v2');
        assert.equal(metaOf(ruleRow(3)).includes(wording('rules.hit.justNow')), false, 'a rule that was only changed is not new');
        press(wording('rules.dismiss'));
        assert.equal(has(wording('rules.done.saved')), false);
    });

    it('says an edited inline script waits for what contains its fragments', async () => {
        const calls = draw();

        openRule(9);
        pressIn(drawer(), wording('rules.drawer.save'));
        calls.of('save')[0]?.answer.resolve(written(contractData(), { id: 9 }));

        await waitFor(() => assert.equal(dialogOpen(), false));
        assert.ok(has(words('rules.done.savedInline', 'window.exampleLayer = [', 'window.exampleLayer = [ and exampleLayer.push(', 'Marketing')));
    });

    it('a rule without a name is called by its first address in what the page says of it', async () => {
        const calls = draw();

        press(wording('rules.add'));
        type(words('rules.drawer.address', 1), 'cdn.example.net');
        press(wording('rules.drawer.addSave'));
        calls.of('save')[0]?.answer.resolve(written(contractData(), { id: 3 }));

        await waitFor(() => assert.equal(dialogOpen(), false));
        assert.ok(has(words('rules.done.added', 'cdn.example.net', 'cdn.example.net', 'Preferences')));
    });
});

describe('the drawer: refusals', () => {
    async function refuseSave(refused: JsonObject): Promise<void> {
        const calls = draw();
        press(wording('rules.add'));
        type(words('rules.drawer.address', 1), 'taken.example.net');
        press(wording('rules.drawer.addSave'));
        calls.of('save')[0]?.answer.resolve(written(contractData(), { refused }));
        await waitFor(() => assert.equal(has(wording('rules.drawer.saving')), false));
    }

    it('an address another rule has is refused naming the address and that rule, and the field is marked', async () => {
        await refuseSave(refusal('pattern_taken', { pattern: 'taken.example.net', holder: { id: 3, name: 'Analytics script' } }));

        assert.ok(element('[role="alert"]', drawer()).textContent?.includes(words('rules.refused.pattern_taken_by', 'taken.example.net', 'Analytics script')));
        assert.equal(address(1).getAttribute('aria-invalid'), 'true');
        assert.ok(dialogOpen());
    });

    it('an address that is taken by a rule that is gone is refused without a name', async () => {
        await refuseSave(refusal('pattern_taken', { pattern: 'taken.example.net' }));

        assert.ok(has(wording('rules.refused.pattern_taken')));
    });

    it('every reason the server refuses for has its words', async () => {
        for (const reason of REFUSAL_REASONS) {
            cleanup();
            await refuseSave(refusal(reason));
            assert.ok(has(wording(`rules.refused.${reason}`)), reason);
        }
    });

    it('every reason the address grammar refuses for has its words, and marks the address', async () => {
        for (const patternReason of PATTERN_REASONS) {
            cleanup();
            await refuseSave(refusal('pattern_invalid', { pattern: 'taken.example.net', patternReason }));
            assert.ok(has(wording(`rules.pattern.${patternReason}`)), patternReason);
            assert.equal(address(1).getAttribute('aria-invalid'), 'true');
        }
    });

    it('a refusal that is about no address marks none', async () => {
        await refuseSave(refusal('category_unknown'));

        assert.notEqual(address(1).getAttribute('aria-invalid'), 'true');
    });

    it('a save that could not be sent keeps the drawer, says so, and sends nothing else', async () => {
        const calls = draw();

        press(wording('rules.add'));
        type(words('rules.drawer.address', 1), 'a.example.net');
        press(wording('rules.drawer.addSave'));
        calls.of('save')[0]?.answer.reject(new RequestError('network'));

        await waitFor(() => assert.ok(has(wording('rules.drawer.failed'))));
        assert.ok(dialogOpen());
        assert.equal(address(1).value, 'a.example.net', 'what was typed is kept');
        assert.equal(calls.of('list').length, 0);
        press(wording('rules.drawer.addSave'));
        assert.equal(calls.of('save').length, 2, 'it can be sent again');
    });

    it('an expired session says so in the drawer', async () => {
        const calls = draw();

        press(wording('rules.add'));
        type(words('rules.drawer.address', 1), 'a.example.net');
        press(wording('rules.drawer.addSave'));
        calls.of('save')[0]?.answer.reject(new RequestError('expired'));

        await waitFor(() => assert.ok(has(wording('page.failure.expired'))));
    });
});

describe('deleting a rule', () => {
    it('b9 asks once, with what follows, and Keep it goes back', () => {
        const calls = draw();

        openRule(6);
        pressIn(drawer(), wording('rules.drawer.deleteLink'));

        assert.ok(has(wording('rules.drawer.deleteAsk')));
        assert.equal(within(drawer()).queryByRole('button', { name: wording('rules.drawer.deleteLink') }), null, 'the link gives way to the confirmation');
        pressIn(drawer(), wording('rules.drawer.deleteKeep'));
        assert.equal(has(wording('rules.drawer.deleteAsk')), false);
        assert.ok(within(drawer()).getByRole('button', { name: wording('rules.drawer.deleteLink') }));
        assert.equal(calls.calls.length, 0);
    });

    it('sends the delete once confirmed, closes the drawer and says the rule was deleted', async () => {
        const calls = draw();

        openRule(6);
        pressIn(drawer(), wording('rules.drawer.deleteLink'));
        pressIn(drawer(), wording('rules.drawer.deleteConfirm'));

        assert.deepEqual(calls.of('delete').map((call) => call.args), [[6]]);
        calls.of('delete')[0]?.answer.resolve(written(dataWith({ rules: rulesWithout(6) })));
        await waitFor(() => assert.equal(dialogOpen(), false));
        assert.ok(has(words('rules.done.deleted', 'Map')));
        assert.equal(document.querySelector('.cc-rules__row[data-rule="6"]'), null);
        assert.equal(sub(), words('rules.sub.mixed', 5, 1));
    });

    it('a rule that was gone already is refused as unknown and the drawer stays', async () => {
        const calls = draw();

        openRule(6);
        pressIn(drawer(), wording('rules.drawer.deleteLink'));
        pressIn(drawer(), wording('rules.drawer.deleteConfirm'));
        calls.of('delete')[0]?.answer.resolve(written(dataWith({ rules: rulesWithout(6) }), { refused: refusal('unknown_rule') }));

        await waitFor(() => assert.ok(has(wording('rules.refused.unknown_rule'))));
        assert.ok(dialogOpen());
        assert.equal(has(words('rules.done.deleted', 'Map')), false);
    });

    it('a delete that could not be sent says so and asks again', async () => {
        const calls = draw();

        openRule(6);
        pressIn(drawer(), wording('rules.drawer.deleteLink'));
        pressIn(drawer(), wording('rules.drawer.deleteConfirm'));
        calls.of('delete')[0]?.answer.reject(new RequestError('network'));

        await waitFor(() => assert.ok(has(wording('rules.drawer.failed'))));
        assert.ok(dialogOpen());
        assert.equal(has(wording('rules.drawer.deleteAsk')), false, 'the confirmation is asked again, not assumed');
    });
});

after(() => {
    assert.deepEqual([...log.missing], [], 'every phrase the page reads is in its contract');
    const unread = rulesKeys().filter((key) => !log.read.has(key));
    assert.deepEqual(unread, [], 'every phrase of the contract is read by some state');
});
