/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Records page needs from the browser besides its endpoints, each built at the page's composition root and
 * faked in tests: a timer to ask again how far an export has got, whether the page is in view (a hidden page stops
 * asking), and the clipboard a consent id is copied to.
 */

export interface Scheduler {
    /** Runs `work` once after `ms`; the returned function cancels it if it has not run. */
    after(ms: number, work: () => void): () => void;
}

export interface Visibility {
    /** Whether the page is in view now. */
    visible(): boolean;
    /** Calls `changed` whenever the page comes into view or leaves it; the returned function stops that. */
    subscribe(changed: () => void): () => void;
}

export interface Clipboard {
    /** Puts the text on the clipboard; rejects when the browser refuses. */
    write(text: string): Promise<void>;
}
