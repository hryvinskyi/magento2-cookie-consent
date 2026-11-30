/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { RequestError } from '@hryvinskyi/admin-setup-wizard';
import { readStartAnswer, type StartAnswer } from '../data/check-data.ts';
import type { CheckRun } from '../domain/check-result.ts';
import { fixture } from '../test/contract.ts';
import { checkRun, runWith } from '../test/check-runs.ts';
import { fakeClock, fakeOpener, settle, type FakeClock, type FakeOpener } from '../test/check-fakes.ts';
import { createCheckSession, type CheckGateway, type CheckSession, type SessionState } from './check-session.ts';

type Call = readonly [string, number];

interface Pending<T> {
    resolve(value: T): void;
    reject(error: unknown): void;
}

/** What each call of the gateway answers. */
interface Answers {
    readonly start: StartAnswer;
    readonly inspect: void;
    readonly status: CheckRun;
    readonly stop: CheckRun;
}

type Kind = keyof Answers;

type Queues = { readonly [K in Kind]: Pending<Answers[K]>[] };

/** A gateway whose every call waits until the test answers it. */
interface HeldGateway extends CheckGateway {
    readonly calls: Call[];
    readonly signals: AbortSignal[];
    answer<K extends Kind>(kind: K, value: Answers[K]): void;
    fail(kind: Kind, error: unknown): void;
    waiting(kind: Kind): number;
}

function heldGateway(): HeldGateway {
    const calls: Call[] = [];
    const signals: AbortSignal[] = [];
    const queues: Queues = { start: [], inspect: [], status: [], stop: [] };
    const hold = <K extends Kind>(kind: K, argument: number, signal: AbortSignal): Promise<Answers[K]> => {
        calls.push([kind, argument]);
        signals.push(signal);
        return new Promise<Answers[K]>((resolve, reject) => {
            const queue: Pending<Answers[K]>[] = queues[kind];
            queue.push({ resolve, reject });
        });
    };
    const next = <K extends Kind>(kind: K): Pending<Answers[K]> => {
        const queue: Pending<Answers[K]>[] = queues[kind];
        const pending = queue.shift();
        assert.ok(pending !== undefined, `no ${kind} call waits`);
        return pending;
    };
    return {
        calls,
        signals,
        start: (storeId, signal) => hold('start', storeId, signal),
        inspect: (runId, signal) => hold('inspect', runId, signal),
        status: (runId, signal) => hold('status', runId, signal),
        stop: (runId, signal) => hold('stop', runId, signal),
        answer: (kind, value) => next(kind).resolve(value),
        fail: (kind, error) => next(kind).reject(error),
        waiting: (kind) => queues[kind].length,
    };
}

interface Rig {
    readonly session: CheckSession;
    readonly gateway: HeldGateway;
    readonly windows: FakeOpener;
    readonly clock: FakeClock;
    readonly states: SessionState[];
    readonly logged: string[];
}

function rig(): Rig {
    const gateway = heldGateway();
    const windows = fakeOpener();
    const clock = fakeClock();
    const states: SessionState[] = [];
    const logged: string[] = [];
    const session = createCheckSession(
        { gateway, windows, scheduler: clock, logger: { error: (message: string) => logged.push(message) } },
        (state) => states.push(state),
    );
    return { session, gateway, windows, clock, states, logged };
}

const start = (): StartAnswer => readStartAnswer(fixture('items', 'check', 'start', 'answer'));
const kinds = (states: readonly SessionState[]): readonly string[] =>
    states.map((state) => (state.kind === 'run' ? `run:${state.run.outcome}${state.lost === null ? '' : `:lost:${state.lost.kind}`}` : state.kind));

/** A rig whose run has started and is followed. */
async function started(): Promise<Rig> {
    const running = rig();
    running.session.run(1);
    running.gateway.answer('start', start());
    await settle();
    return running;
}

describe('a storefront check session', () => {
    it('opens the window before it asks anything, then starts, points the window at the run and asks the server to look', async () => {
        const { session, gateway, windows, states } = rig();
        session.run(1);
        assert.equal(windows.opened.length, 1, 'opened while the click is handled');
        assert.deepEqual(gateway.calls, [['start', 1]]);
        assert.deepEqual(kinds(states), ['starting']);
        gateway.answer('start', start());
        await settle();
        assert.deepEqual(windows.opened[0]?.visited, [start().address]);
        assert.deepEqual(gateway.calls, [['start', 1], ['inspect', 7]]);
        assert.deepEqual(kinds(states), ['starting', 'run:running']);
    });

    it('asks for the status every second, every three after 20 seconds, and stops once the run ends', async () => {
        const { gateway, clock, states } = await started();
        for (let tick = 0; tick < 20; tick += 1) {
            clock.advance(1000);
            gateway.answer('status', checkRun('running'));
            await settle();
        }
        assert.deepEqual(clock.delays.slice(0, 20), Array.from({ length: 20 }, () => 1000));
        assert.equal(clock.delays.at(-1), 3000, 'the answer at 20 seconds waits three for the next');
        clock.advance(3000);
        gateway.answer('status', checkRun('passed'));
        await settle();
        assert.equal(clock.pending(), 0, 'no tick after the end');
        assert.equal(kinds(states).at(-1), 'run:finished');
    });

    it('drops a status answer that arrives after the run was stopped', async () => {
        const { session, gateway, clock, states } = await started();
        clock.advance(1000);
        assert.equal(gateway.waiting('status'), 1);
        session.stop();
        gateway.answer('stop', checkRun('stopped'));
        await settle();
        gateway.answer('status', checkRun('running'));
        await settle();
        assert.equal(kinds(states).at(-1), 'run:stopped');
        assert.equal(clock.pending(), 0);
    });

    it('says so when the browser refuses the window, and starts nothing', () => {
        const { session, gateway, windows, states } = rig();
        windows.refuse = true;
        session.run(1);
        assert.deepEqual(kinds(states), ['blocked']);
        assert.deepEqual(gateway.calls, []);
    });

    it('stops a run whose window was closed before it could start in it', async () => {
        const { session, gateway, windows, states } = rig();
        session.run(1);
        const opened = windows.opened[0];
        assert.ok(opened !== undefined);
        opened.closed = true;
        gateway.answer('start', start());
        await settle();
        assert.deepEqual(gateway.calls, [['start', 1], ['stop', 7]]);
        assert.deepEqual(opened.visited, []);
        assert.equal(kinds(states).at(-1), 'blocked');
    });

    it('a start that fails closes the window, says why, and is not sent again', async () => {
        const { session, gateway, windows, states, clock } = rig();
        session.run(1);
        gateway.fail('start', new RequestError('rejected', 'test_mode_off'));
        await settle();
        clock.advance(60_000);
        assert.equal(windows.opened[0]?.closed, true);
        const last = states.at(-1);
        assert.deepEqual(last, { kind: 'failed', failure: { kind: 'rejected', reason: 'test_mode_off' } });
        assert.deepEqual(gateway.calls, [['start', 1]]);
    });

    it('stops following once the session ended, and asks again at the next tick after any other failure', async () => {
        const { gateway, clock, states } = await started();
        clock.advance(1000);
        gateway.fail('status', new RequestError('network'));
        await settle();
        assert.equal(clock.pending(), 1, 'asked again');
        clock.advance(1000);
        gateway.fail('status', new RequestError('expired'));
        await settle();
        assert.equal(clock.pending(), 0);
        assert.equal(kinds(states).at(-1), 'run:running:lost:expired');
    });

    it('does nothing more once disposed: no answer reaches the page, no tick follows, every request is aborted', async () => {
        const { session, gateway, clock, states } = await started();
        clock.advance(1000);
        const before = states.length;
        session.dispose();
        gateway.answer('status', checkRun('running'));
        await settle();
        assert.equal(states.length, before);
        assert.equal(clock.pending(), 0);
        assert.ok(gateway.signals.every((signal) => signal.aborted));
    });

    it('does not start a second run while one is going', async () => {
        const { session, windows } = await started();
        session.run(1);
        assert.equal(windows.asked, 1);
    });

    it('takes up a running run by following it, and a finished one by asking once how it stands', async () => {
        const following = rig();
        following.session.resume(checkRun('running'));
        following.clock.advance(1000);
        assert.deepEqual(following.gateway.calls, [['status', 7]]);

        const asking = rig();
        asking.session.resume(checkRun('passed'));
        assert.deepEqual(asking.gateway.calls, [['status', 7]]);
        asking.gateway.answer('status', runWith('passed', ['stale'], true));
        await settle();
        const last = asking.states.at(-1);
        assert.ok(last?.kind === 'run' && last.run.stale);
        assert.equal(asking.clock.pending(), 0);
    });
});
