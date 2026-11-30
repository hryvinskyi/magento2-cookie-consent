/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/*
 * Only the check that has the DOM library reads this file: there the page's window and document a part is
 * handed are the browser's own types. The library's `Window` leaves out the constructors the browser's window
 * carries, so the ones a part reaches through the window are named here.
 */
interface HostWindow extends Window {
    readonly MutationObserver: typeof MutationObserver;
    readonly CustomEvent: typeof CustomEvent;
    readonly Element: typeof Element;
    readonly AbortController: typeof AbortController;
}
interface HostDocument extends Document {}
