/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Fakes of what the storefront check runs with: a test window that records where it was sent, an opener that hands
 * one out or refuses as a pop-up blocker does, and a clock that moves only when the test moves it.
 */
import type { Scheduler, TestWindow, TestWindowOpener } from '../application/check-session.ts';

export interface FakeWindow extends TestWindow {
    readonly visited: string[];
    closed: boolean;
}

export interface FakeOpener extends TestWindowOpener {
    /** Every window handed out, in order. */
    readonly opened: FakeWindow[];
    /** How often the page asked for a window. */
    asked: number;
    /** Whether the next ask is refused. */
    refuse: boolean;
}

export function fakeOpener(): FakeOpener {
    const opener: FakeOpener = {
        opened: [],
        asked: 0,
        refuse: false,
        open: () => {
            opener.asked += 1;
            if (opener.refuse) {
                return null;
            }
            const opened: FakeWindow = {
                visited: [],
                closed: false,
                navigate: (address) => {
                    opened.visited.push(address);
                },
                close: () => {
                    opened.closed = true;
                },
            };
            opener.opened.push(opened);
            return opened;
        },
    };
    return opener;
}

export interface FakeClock extends Scheduler {
    /** The delays asked for, in order. */
    readonly delays: number[];
    /** How many tasks wait. */
    pending(): number;
    /** Moves the clock on, running every task that falls due on the way. */
    advance(ms: number): void;
}

export function fakeClock(): FakeClock {
    let now = 0;
    const tasks: { at: number; task: () => void; cancelled: boolean }[] = [];
    const delays: number[] = [];
    return {
        delays,
        now: () => now,
        later: (delayMs, task) => {
            delays.push(delayMs);
            const entry = { at: now + delayMs, task, cancelled: false };
            tasks.push(entry);
            return () => {
                entry.cancelled = true;
            };
        },
        pending: () => tasks.filter((entry) => !entry.cancelled).length,
        advance: (ms) => {
            const until = now + ms;
            for (;;) {
                const due = tasks.filter((entry) => !entry.cancelled && entry.at <= until).sort((a, b) => a.at - b.at)[0];
                if (due === undefined) {
                    break;
                }
                due.cancelled = true;
                now = due.at;
                due.task();
            }
            now = until;
        },
    };
}

/** Lets every promise that can settle now settle. */
export async function settle(): Promise<void> {
    for (let round = 0; round < 10; round += 1) {
        await new Promise<void>((resolve) => {
            setImmediate(resolve);
        });
    }
}

/** One answer of the routed network: a status and a body. */
export interface RoutedAnswer {
    readonly status: number;
    readonly body: unknown;
}

export const ok = (body: unknown): RoutedAnswer => ({ status: 200, body });
