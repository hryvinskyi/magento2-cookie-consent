/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The browser behind the storefront check's session: the test window and the clock.
 *
 * The test window opens empty and loses its link back to the admin page before it goes to the storefront, so no
 * script of the storefront can reach or redirect the admin page that opened it.
 */
import type { Scheduler, TestWindow, TestWindowOpener } from '../application/check-session.ts';

/** What opening the test window needs of the page's window. */
export interface WindowOpening {
    open(url: string, target: string): Window | null;
}

export function browserTestWindows(view: WindowOpening): TestWindowOpener {
    return {
        open: (): TestWindow | null => {
            const opened = view.open('about:blank', '_blank');
            if (opened === null) {
                return null;
            }
            opened.opener = null;
            return {
                navigate: (address) => {
                    opened.location.href = address;
                },
                close: () => opened.close(),
                get closed() {
                    return opened.closed;
                },
            };
        },
    };
}

export const browserScheduler: Scheduler = Object.freeze({
    now: () => Date.now(),
    later: (delayMs: number, task: () => void) => {
        const timer = setTimeout(task, delayMs);
        return () => clearTimeout(timer);
    },
});
