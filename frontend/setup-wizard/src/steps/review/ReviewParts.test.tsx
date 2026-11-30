/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/preact';
import { fixture, withField } from '../../test/contract.ts';
import { wireRun } from '../../test/check-runs.ts';
import { ok } from '../../test/check-fakes.ts';
import {
    addressOf,
    createRuntime,
    finishedLive,
    LIVE_SAVE,
    REVISION_SAVE,
    REVIEW_STEP,
    routedNetwork,
    StepPage,
    type RuntimeOptions,
} from '../../test/harness.tsx';
import { RULES_STEP, SCOPE_STEP } from '../step-ids.ts';

afterEach(() => cleanup());

const output = (id: string): string => screen.getByTestId(id).textContent;
const showBanner = (): HTMLElement => screen.getByRole('radio', { name: /Show the banner to visitors/ });
const keepOff = (): HTMLInputElement => screen.getByRole<HTMLInputElement>('radio', { name: /Keep the banner off/ });
const warning = (): string | null | undefined => document.querySelector('[data-role="switch-on-warning"]')?.textContent;

/** The check slice with the newest finished run of each store view. */
const checks = (first: unknown, second: unknown): unknown =>
    withField(withField(fixture('items', 'check', 'state'), ['runs', 0, 'run'], first), ['runs', 1, 'run'], second);

function review(options: RuntimeOptions = {}, step = REVIEW_STEP): void {
    render(<StepPage runtime={createRuntime({ review: true, ...options })} step={step} />);
}

describe('switching the banner on in the review', () => {
    it('choosing "Show the banner to visitors" makes the button "Save and switch on" and adds the banner\'s row', async () => {
        review();
        assert.equal(output('save-label'), 'frame');
        assert.equal(output('review'), '');
        assert.equal(keepOff().checked, true);
        fireEvent.click(showBanner());
        await waitFor(() => assert.equal(output('save-label'), 'Save and switch on'));
        assert.equal(output('review'), 'live:Off → Shown to visitors');
        fireEvent.click(keepOff());
        await waitFor(() => assert.equal(output('save-label'), 'frame'));
        assert.equal(output('review'), '');
    });

    it('a first save that finishes setup lists the banner as staying off, under the frame\'s own label', () => {
        review({ live: fixture('items', 'live', 'state') });
        assert.equal(output('review'), 'live:Off → Stays off');
        assert.equal(output('save-label'), 'frame');
    });

    it('warns that the check has not run, and leads to it', async () => {
        review({ check: checks(null, null) });
        fireEvent.click(showBanner());
        await waitFor(() => assert.equal(warning(), 'The storefront check in step 8 has not been run.Go to Check'));
        fireEvent.click(screen.getByRole('button', { name: 'Go to Check' }));
        await waitFor(() => assert.equal(output('current'), 'check'));
    });

    it('warns that the last check found optional cookies set without consent', async () => {
        review({ check: checks(null, wireRun('failed')) });
        assert.equal(warning(), undefined, 'nothing to warn of while the banner stays off');
        fireEvent.click(showBanner());
        await waitFor(() => assert.match(warning() ?? '', /^The storefront check found optional cookies set without consent\./));
    });

    it('says nothing more once every last check passed', async () => {
        review({ check: checks(wireRun('passed'), null) });
        fireEvent.click(showBanner());
        await waitFor(() => assert.equal(output('save-label'), 'Save and switch on'));
        assert.equal(warning(), undefined);
    });

    it('names the websites and store views below that keep their own setting', () => {
        const live = withField(finishedLive(), ['scopes'], [
            { id: 'website:1', name: 'Main Website', own: false, value: false },
            { id: 'store:1', name: 'English', own: true, value: true },
            { id: 'store:2', name: 'Deutsch', own: false, value: false },
            { id: 'website:2', name: 'Wholesale', own: true, value: false },
            { id: 'store:3', name: 'Trade', own: false, value: false },
        ]);
        review({ live, secondWebsite: true });
        assert.deepEqual(
            [...document.querySelectorAll('[data-role="keeps-own"]')].map((line) => line.textContent),
            ['English keeps its own setting: on', 'Wholesale keeps its own setting: off'],
        );
    });

    it('saves the switch after everything else, then says the banner is live with what was saved and where to look next', async () => {
        const network = routedNetwork({
            [REVISION_SAVE]: [ok(fixture('items', 'revision', 'save', 'answer'))],
            [LIVE_SAVE]: [ok(fixture('items', 'live', 'switchOn', 'answer'))],
        });
        review({ network }, RULES_STEP);
        fireEvent.click(screen.getByRole('button', { name: 'Ask everyone again' }));
        fireEvent.click(screen.getByTestId(`visit-${REVIEW_STEP}`));
        fireEvent.click(await screen.findByRole('radio', { name: /Show the banner to visitors/ }));
        await waitFor(() => assert.equal(output('save-label'), 'Save and switch on'));
        assert.equal(output('badges'), 'off:Banner off', 'the badge says what is stored, not what is chosen');
        fireEvent.click(screen.getByTestId('save'));
        await waitFor(() => assert.ok(screen.getByTestId('saved')));
        assert.deepEqual(network.sent.map((request) => [addressOf(request.url), request.body]), [
            [REVISION_SAVE, fixture('items', 'revision', 'save', 'body')],
            [LIVE_SAVE, fixture('items', 'live', 'switchOn', 'body')],
        ]);
        assert.equal(output('saved-title'), 'Saved. The banner is live.');
        assert.equal(output('saved-text'), 'From the next page view every visitor is asked.');
        assert.equal(
            output('saved-facts'),
            'Revision=5|Banner=Shown to visitors|Applies to=Default Config',
        );
        assert.equal(output('saved-links'), [
            'Next: Three places to look once the banner is running.',
            'Add the cookie declaration to your policy page [Open Declaration] https://admin.test/admin/cookieconsent/declaration/index/key/0a1b2c/',
            'Watch what the storefront reports [Open Observed] https://admin.test/admin/cookieconsent/observed/index/key/0a1b2c/',
            'See how visitors choose [Open Overview] https://admin.test/admin/cookieconsent/overview/index/key/0a1b2c/',
        ].join('|'));
        assert.equal(output('badges'), 'on:Banner on');
    });

    it('holds the switch back while something saved before it was not stored', async () => {
        const network = routedNetwork({ [REVISION_SAVE]: [{ status: 500, body: {} }] });
        review({ network }, RULES_STEP);
        fireEvent.click(screen.getByRole('button', { name: 'Ask everyone again' }));
        fireEvent.click(screen.getByTestId(`visit-${REVIEW_STEP}`));
        fireEvent.click(await screen.findByRole('radio', { name: /Show the banner to visitors/ }));
        fireEvent.click(screen.getByTestId('save'));
        await waitFor(() => assert.match(output('outcomes'), /live=held/));
        assert.deepEqual(network.sent.map((request) => addressOf(request.url)), [REVISION_SAVE]);
        assert.equal(output('badges'), 'off:Banner off');
    });

    it('a save that keeps the banner off says it stays off, and lists only the pages that are there', async () => {
        const data = withField(fixture('extensionData', 'cookie_consent'), ['links', 'declaration'], null);
        const network = routedNetwork({ [LIVE_SAVE]: [ok(fixture('items', 'live', 'keepOff', 'answer'))] });
        review({ network, data, live: fixture('items', 'live', 'state') });
        fireEvent.click(screen.getByTestId('save'));
        await waitFor(() => assert.ok(screen.getByTestId('saved')));
        assert.equal(output('saved-title'), 'Saved. The banner stays off.');
        assert.equal(output('saved-text'), 'Visitors see nothing new until you switch the banner on.');
        assert.equal(output('saved-facts'), 'Revision=4|Banner=Off|Applies to=Default Config');
        assert.match(output('saved-links'), /^Next: Two places to look once the banner is running\.\|Watch what/);
    });

    it('on a store view, keeping the banner off is saved for that store view alone and the panel names it', async () => {
        const live = fixture('items', 'live', 'keepOffStoreView', 'state');
        const network = routedNetwork({ [LIVE_SAVE]: [ok(fixture('items', 'live', 'keepOffStoreView', 'answer'))] });
        review({ network, live, initialScope: 'store:2' });
        assert.equal(document.querySelector('[data-role="switch-on-reach"]')?.textContent, 'For Deutsch.');
        assert.equal(
            screen.getByRole<HTMLInputElement>('radio', { name: /Show the banner to visitors/ }).checked,
            true,
            'the card shows what the store view reads',
        );
        assert.equal(output('badges'), 'on:Banner on', 'the header reads the store view');
        fireEvent.click(keepOff());
        await waitFor(() => assert.equal(output('review'), 'live:Shown to visitors → Off'));
        assert.equal(document.querySelector('[data-role="keeps-own"]'), null);
        fireEvent.click(screen.getByTestId('save'));
        await waitFor(() => assert.ok(screen.getByTestId('saved')));
        assert.deepEqual(network.sent.map((request) => [addressOf(request.url), request.body]), [
            [LIVE_SAVE, fixture('items', 'live', 'keepOffStoreView', 'body')],
        ]);
        assert.equal(output('saved-title'), 'Saved. The banner stays off.');
        assert.equal(output('saved-facts'), 'Revision=4|Banner=Off|Applies to=Deutsch');
        assert.equal(output('badges'), 'off:Banner off', 'the store view now reads off, while its website stays on');
    });

    it('on a website, the card names the website and its store views that keep their own setting', () => {
        const live = withField(finishedLive(), ['scopes'], [
            { id: 'website:1', name: 'Main Website', own: false, value: false },
            { id: 'store:1', name: 'English', own: false, value: false },
            { id: 'store:2', name: 'Deutsch', own: true, value: true },
        ]);
        review({ live, initialScope: 'website:1' });
        assert.equal(document.querySelector('[data-role="switch-on-reach"]')?.textContent, 'For Main Website.');
        assert.deepEqual(
            [...document.querySelectorAll('[data-role="keeps-own"]')].map((line) => line.textContent),
            ['Deutsch keeps its own setting: on'],
        );
    });
});

describe('the banner badge on the scope cards', () => {
    it('shows each card\'s banner as stored: a scope its own value, or the one it inherits', () => {
        const live = withField(finishedLive(), ['scopes'], [
            { id: 'website:1', name: 'Main Website', own: false, value: false },
            { id: 'store:1', name: 'English', own: false, value: false },
            { id: 'store:2', name: 'Deutsch', own: true, value: true },
            { id: 'website:2', name: 'Wholesale', own: true, value: true },
            { id: 'store:3', name: 'Trade', own: false, value: true },
        ]);
        render(<StepPage runtime={createRuntime({ live, secondWebsite: true })} step={SCOPE_STEP} />);
        /** The badge on a card or a store view row: the one inside the label of the scope's radio button. */
        const badge = (name: string): string => {
            const label = screen.getByRole('radio', { name }).closest('label');
            assert.ok(label instanceof HTMLElement);
            return [...label.querySelectorAll('.hui-badge')].map((one) => one.textContent).find((text) => text.startsWith('Banner')) ?? '';
        };
        assert.deepEqual(
            ['Default', 'Main Website', 'English', 'Deutsch', 'Wholesale', 'Trade'].map(badge),
            ['Banner off', 'Banner off', 'Banner off', 'Banner on', 'Banner on', 'Banner on'],
            'English reads its website\'s off, Deutsch its own on, Trade its website\'s on',
        );
    });
});
