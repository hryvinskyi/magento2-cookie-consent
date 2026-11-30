/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/preact';
import { readStartAnswer } from '../../data/check-data.ts';
import { fixture, withField } from '../../test/contract.ts';
import { wireRun } from '../../test/check-runs.ts';
import { fakeClock, fakeOpener, ok, settle } from '../../test/check-fakes.ts';
import {
    addressOf,
    CHECK_INSPECT,
    CHECK_START,
    CHECK_STATUS,
    createRuntime,
    REVISION_SAVE,
    REVIEW_STEP,
    routedNetwork,
    StepPage,
    type RuntimeOptions,
} from '../../test/harness.tsx';
import { CHECK_STEP, RULES_STEP } from '../step-ids.ts';

afterEach(() => cleanup());

const start = (): { status: number; body: unknown } => ok(fixture('items', 'check', 'start', 'answer'));
const line = (): string | null | undefined => document.querySelector('[data-role="check-line"]')?.textContent;
const strip = (): string | null | undefined => document.querySelector('[data-role="check-strip"]')?.getAttribute('data-strip');
const row = (code: string): HTMLElement => {
    const found = document.querySelector<HTMLElement>(`[data-check="${code}"]`);
    assert.ok(found !== null, `no row ${code}`);
    return found;
};
const states = (): readonly (string | null)[] =>
    [...document.querySelectorAll('[data-check]')].map((item) => item.getAttribute('data-state'));
const output = (id: string): string => screen.getByTestId(id).textContent;

/** The check slice with one store view's newest finished run. */
const sliceWith = (run: unknown): unknown => withField(fixture('items', 'check', 'state'), ['runs', 0, 'run'], run);

function page(options: RuntimeOptions, step = CHECK_STEP): void {
    render(<StepPage runtime={createRuntime(options)} step={step} />);
}

describe('the Check step', () => {
    it('opens the test window inside the click, points it at the run and follows the run until it finishes', async () => {
        const windows = fakeOpener();
        const clock = fakeClock();
        const network = routedNetwork({
            [CHECK_START]: [start()],
            [CHECK_INSPECT]: [ok({ ok: true })],
            [CHECK_STATUS]: [ok(wireRun('running')), ok(wireRun('passed'))],
        });
        page({ network, testWindows: windows, scheduler: clock, review: true });
        assert.equal(line(), 'Not run yet');
        assert.equal(document.querySelector('[data-role="check-store"]')?.textContent, 'Checks the store view English.');
        fireEvent.click(screen.getByRole('button', { name: 'Run the check' }));
        assert.equal(windows.opened.length, 1, 'opened before anything was asked of the server');
        await waitFor(() => assert.equal(line(), 'Running · step 1 of 12'));
        assert.deepEqual(windows.opened[0]?.visited, [readStartAnswer(fixture('items', 'check', 'start', 'answer')).address]);
        await settle();
        assert.deepEqual(network.sent.map((request) => [addressOf(request.url), request.body]), [
            [CHECK_START, { store_id: 1 }],
            [CHECK_INSPECT, { run_id: 7 }],
        ]);
        assert.deepEqual(states(), ['checking', 'waiting', 'waiting', 'waiting', 'waiting', 'waiting']);
        assert.ok(screen.getByRole('button', { name: 'Stop' }));

        clock.advance(1000);
        await waitFor(() => assert.equal(line(), 'Running · step 4 of 12'));
        assert.deepEqual(states(), ['passed', 'checking', 'waiting', 'waiting', 'waiting', 'waiting']);
        clock.advance(1000);
        await waitFor(() => assert.match(line() ?? '', /^Finished .+ · 6 passed$/));
        assert.equal(strip(), 'passed');
        assert.equal(clock.pending(), 0, 'nothing more is asked once the run ended');
        assert.ok(screen.getByRole('button', { name: 'Run again' }));
        fireEvent.click(screen.getByTestId('continue'));
        await waitFor(() => assert.match(output('summaries'), /check=6 of 6 passed/));
    });

    it('stops asking for the status when the step goes away', async () => {
        const clock = fakeClock();
        const network = routedNetwork({ [CHECK_START]: [start()], [CHECK_INSPECT]: [ok({ ok: true })] });
        page({ network, testWindows: fakeOpener(), scheduler: clock });
        fireEvent.click(screen.getByRole('button', { name: 'Run the check' }));
        await waitFor(() => assert.equal(line(), 'Running · step 1 of 12'));
        assert.equal(clock.pending(), 1);
        cleanup();
        assert.equal(clock.pending(), 0);
        clock.advance(5000);
        await settle();
        assert.deepEqual(network.sent.map((request) => addressOf(request.url)), [CHECK_START, CHECK_INSPECT]);
    });

    it('a "before" failure names the cookies, the pages and the host nothing holds back, and leads to the blocking rules', async () => {
        const failed = wireRun('failed');
        const network = routedNetwork({ [CHECK_STATUS]: [ok(failed)] });
        page({ network, check: sliceWith(failed), testWindows: fakeOpener(), scheduler: fakeClock() });
        assert.equal(strip(), 'leak');
        assert.ok(screen.getByText('Optional cookies are set without consent. Fix the failed checks before you switch the banner on.'));
        assert.deepEqual(states(), ['passed', 'failed', 'failed', 'passed', 'passed', 'passed']);
        assert.equal(
            within(row('before')).getByText(/was set before a choice/).textContent,
            '_track_id was set before a choice on /. Nothing holds back tags.example.net. _track_id is not declared.',
        );
        assert.equal(within(row('before')).getByText('Failed').textContent, 'Failed');
        assert.equal(within(row('reject')).queryByRole('button', { name: 'Open blocking rules' }), null, 'no fix code, no button');
        assert.match(line() ?? '', /^Finished .+ · 4 passed, 2 failed$/);
        assert.equal(output('attention'), 'true');
        await settle();
        assert.deepEqual(network.sent.map((request) => [addressOf(request.url), request.body]), [[CHECK_STATUS, { run_id: 7 }]], 'asked once how it stands');
        fireEvent.click(within(row('before')).getByRole('button', { name: 'Open blocking rules' }));
        await waitFor(() => assert.equal(output('current'), 'blocking'));
    });

    it('a finished run the server says is outdated shows the warning strip', async () => {
        const network = routedNetwork({ [CHECK_STATUS]: [ok(wireRun('stale'))] });
        page({ network, check: sliceWith(wireRun('passed')), testWindows: fakeOpener(), scheduler: fakeClock() });
        assert.equal(strip(), 'passed');
        await waitFor(() => assert.equal(strip(), 'stale'));
        assert.ok(screen.getByText('Settings changed since this check. Run it again to be sure.'));
    });

    it('counts the unsaved changes, saves them with "Save them now", and marks the earlier run as outdated', async () => {
        const passed = wireRun('passed');
        const network = routedNetwork({
            [CHECK_STATUS]: [ok(passed)],
            [REVISION_SAVE]: [ok(fixture('items', 'revision', 'save', 'answer'))],
        });
        page({ network, check: sliceWith(passed), testWindows: fakeOpener(), scheduler: fakeClock() }, RULES_STEP);
        fireEvent.click(screen.getByRole('button', { name: 'Ask everyone again' }));
        fireEvent.click(screen.getByTestId('visit-check'));
        await waitFor(() => assert.ok(screen.getByText(
            '1 unsaved change is not part of the check: the check visits the storefront as it is stored.',
        )));
        await settle();
        assert.equal(strip(), 'passed');
        fireEvent.click(screen.getByRole('button', { name: 'Save them now' }));
        await waitFor(() => assert.ok(screen.getByText('Saved. The check now visits the storefront with these settings.')));
        assert.equal(strip(), 'stale');
        assert.deepEqual(network.sent.map((request) => addressOf(request.url)), [CHECK_STATUS, REVISION_SAVE]);
    });

    it('sends the person to the review first while saving would switch the banner on', async () => {
        page({ review: true, testWindows: fakeOpener(), scheduler: fakeClock() }, RULES_STEP);
        fireEvent.click(screen.getByRole('button', { name: 'Ask everyone again' }));
        fireEvent.click(screen.getByTestId(`visit-${REVIEW_STEP}`));
        fireEvent.click(await screen.findByRole('radio', { name: /Show the banner to visitors/ }));
        fireEvent.click(screen.getByTestId('visit-check'));
        await waitFor(() => assert.ok(screen.getByText(/Go to Review and save with ‘Keep the banner off’ first\./)));
        assert.equal(screen.queryByRole('button', { name: 'Save them now' }), null);
        fireEvent.click(screen.getByRole('button', { name: 'Go to Review' }));
        await waitFor(() => assert.equal(output('current'), 'review'));
    });

    it('says in place that the browser blocked the test window, and asks nothing of the server', async () => {
        const windows = fakeOpener();
        windows.refuse = true;
        const network = routedNetwork({});
        page({ network, testWindows: windows, scheduler: fakeClock() });
        fireEvent.click(screen.getByRole('button', { name: 'Run the check' }));
        await waitFor(() => assert.ok(screen.getByText(
            'Your browser blocked the test window. Allow pop-ups for this page and run the check again.',
        )));
        assert.deepEqual(network.sent, []);
    });

    it('cannot run while test mode is off, and says where to switch it on', () => {
        const data = withField(fixture('extensionData', 'cookie_consent'), ['check', 'testMode'], false);
        page({ data, testWindows: fakeOpener(), scheduler: fakeClock() });
        assert.ok(screen.getByText(/^Test mode is off, so the check cannot run\./));
        assert.equal(
            document.querySelector('[data-role="open-advanced"]')?.getAttribute('href'),
            'https://admin.test/admin/admin/system_config/edit/section/hryvinskyi_cookie_consent/'
                + '#hryvinskyi_cookie_consent_general-link',
        );
        assert.equal(screen.getByRole<HTMLButtonElement>('button', { name: 'Run the check' }).disabled, true);
        assert.equal(document.querySelector('[data-role="test-address"]'), null);
    });

    it('leads to Test Mode at the default scope with its group open while the wizard works on a store view', () => {
        const data = withField(fixture('extensionData', 'cookie_consent'), ['check', 'testMode'], false);
        page({ data, testWindows: fakeOpener(), scheduler: fakeClock(), initialScope: 'store:2' });
        const expected = 'https://admin.test/admin/admin/system_config/edit/section/hryvinskyi_cookie_consent/'
            + '#hryvinskyi_cookie_consent_general-link';
        const links = [...document.querySelectorAll('a')]
            .filter((link) => link.textContent === 'Open Advanced settings')
            .map((link) => link.getAttribute('href'));
        assert.ok(links.length >= 2, 'the notice and the side panel both link to the advanced settings');
        assert.deepEqual(new Set(links), new Set([expected]));
    });

    it('a start the server refuses for test mode says so and closes the window', async () => {
        const windows = fakeOpener();
        const network = routedNetwork({ [CHECK_START]: [{ status: 400, body: { error: 'test_mode_off' } }] });
        page({ network, testWindows: windows, scheduler: fakeClock() });
        fireEvent.click(screen.getByRole('button', { name: 'Run the check' }));
        await waitFor(() => assert.ok(screen.getByText(/^Test mode is off, so the check cannot run\./)));
        assert.equal(windows.opened[0]?.closed, true);
    });

    it('cannot run for an admin who may not run the check', () => {
        page({ check: withField(fixture('items', 'check', 'state'), ['allowed'], false), testWindows: fakeOpener(), scheduler: fakeClock() });
        assert.ok(screen.getByText('Your role may not run the storefront check.'));
        assert.equal(screen.getByRole<HTMLButtonElement>('button', { name: 'Run the check' }).disabled, true);
    });

    it('shows the test address of the store view the scope stands for, with a link to the storefront', () => {
        page({ initialScope: 'store:2', testWindows: fakeOpener(), scheduler: fakeClock() });
        assert.equal(document.querySelector('[data-role="test-address"]')?.textContent, 'https://www.example.com/de/?consent_test=1');
        assert.equal(screen.getByRole('link', { name: /Open the storefront/ }).getAttribute('href'), 'https://www.example.com/de/?consent_test=1');
        assert.equal(document.querySelector('[data-role="check-store"]')?.textContent, 'Checks the store view Deutsch.');
    });
});
