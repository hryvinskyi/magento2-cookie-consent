/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The banner preview host: draws the storefront's own banner, or its "Cookie settings" button, on a sample page inside
 * a frame, for any admin screen that previews the banner. One ES module with no import of its own; its published
 * declarations are `Test/Js/types/banner-preview.d.ts`.
 *
 * `createBannerPreview(params)` adds a box to `params.container` holding a same-origin blank frame at a real viewport
 * size (desktop 1120 × 640, phone 375 × 720), scaled down with a transform inside a box of the scaled size, so the
 * banner's own width rules apply as on a phone or a desktop. Into the frame's document it writes the backdrop (a
 * sample shop, or a neutral skeleton page, light or dark, built with DOM calls; the frame's `color-scheme` follows
 * the shop), links the storefront stylesheet and writes the server-rendered templates. Then it imports the view's UI
 * module by its address and calls its default export as the storefront's loader does, with `{api, options, doc}`:
 * the banner module for "banner", with a consent that is undecided; the trigger module for "after", with a decided
 * one, asked as on a page view after a choice (the button, never the "Saved" message).
 *
 * The `api` a module gets records nothing and changes nothing: a decision answers `{ok: true}`, a listener is
 * accepted and never called, opening the preferences does nothing. The frame is inert: no pointer reaches it and
 * keyboard focus never enters it, so the admin page around it works as before, and the styles of either document
 * never reach the other.
 *
 * `update(options)` hands the options to the mounted module's own `update`. `show(choice)` redraws only what changed:
 * a new view mounts the other module in a fresh frame, a new device resizes the frame, a new shop or backdrop redraws
 * the backdrop. `destroy()` removes the box. A failure (a module or the stylesheet that does not load, a module that
 * throws) leaves `params.failureText` as one line in the box and logs the cause; nothing is thrown at the caller.
 *
 * `issues()` answers, at once, the own colours that gave way for the options last handed in (by `params.options` or
 * the latest `update`), as the mounted module's own `ownPalette` export works them out from the options that module
 * draws with: its `parseOptions` export's reading of them when it has one, so a value being typed that the module
 * replaces by its default is judged as that default. The host keeps those exports of every module it imports to
 * mount, so after a choice they are the trigger module's. The answer is checked, as a theme's module may hand
 * anything back: only issues with a known pair, a finite ratio, a `#rrggbb` colour in lower case and at least one
 * known variant of the colour scheme are kept. It is empty before a module has loaded, for a module without an
 * `ownPalette` export, and when either export throws, which is logged.
 */

/**
 * @typedef {'banner' | 'after'} PreviewView
 * @typedef {'desktop' | 'phone'} PreviewDevice
 * @typedef {'light' | 'dark'} PreviewShop
 * @typedef {'shop' | 'skeleton'} PreviewBackdrop
 * @typedef {Readonly<Record<string, string | number | boolean>>} PreviewOptions
 */

/**
 * @typedef {object} PreviewModules
 * @property {string} banner the banner module's address
 * @property {string} trigger the trigger module's address
 */

/**
 * @typedef {object} BannerPreviewParams
 * @property {HTMLElement} container where the preview's box is added
 * @property {Readonly<PreviewModules>} modules
 * @property {string} styles the storefront stylesheet's address
 * @property {string} templates the server-rendered markup of the banner's and the trigger's templates
 * @property {PreviewOptions} options the banner options, as a store's storefront receives them
 * @property {PreviewView} view
 * @property {PreviewDevice} device
 * @property {PreviewShop} shop
 * @property {PreviewBackdrop} [backdrop] what the frame draws behind the banner; the sample shop when not given
 * @property {string} failureText the line shown when the preview cannot be drawn
 */

/**
 * @typedef {object} PreviewChoice
 * @property {PreviewView} [view]
 * @property {PreviewDevice} [device]
 * @property {PreviewShop} [shop]
 * @property {PreviewBackdrop} [backdrop]
 */

/**
 * @typedef {object} BannerPreview
 * @property {(options: PreviewOptions) => void} update draws the banner with these options
 * @property {(choice: PreviewChoice) => Promise<void>} show settles once the preview is drawn, or has failed
 * @property {() => void} destroy
 * @property {() => readonly PaletteIssue[]} issues the own colours that gave way for the options last handed in
 */

/**
 * @typedef {object} PreviewState
 * @property {PreviewView} view
 * @property {PreviewDevice} device
 * @property {PreviewShop} shop
 * @property {PreviewBackdrop} backdrop
 */

/**
 * @typedef {object} Viewport
 * @property {number} width
 * @property {number} height
 * @property {number} scale
 */

/**
 * @typedef {object} Drawn
 * @property {HTMLIFrameElement} frame
 * @property {Document} doc
 * @property {HTMLElement} backdrop the element of the frame's body the backdrop is drawn in
 * @property {unknown} handle what the module's mount answered
 */

/**
 * @typedef {object} Palette
 * @property {string} bg
 * @property {string} ink
 * @property {string} soft
 * @property {string} line
 * @property {string} strip
 * @property {string} stripInk
 * @property {string} from
 * @property {string} to
 * @property {readonly string[]} tiles
 * @property {string} block a skeleton's shape
 */

/** The variants of the colour scheme an issue may name, in the order an issue lists them */
const SCHEMES = Object.freeze(/** @type {const} */ (['light', 'dark']));

/** The colour an issue names as painted in place of an own colour */
const COLOUR = /^#[0-9a-f]{6}$/;

/** @satisfies {Record<PreviewDevice, Viewport>} */
const VIEWPORTS = Object.freeze({
    desktop: Object.freeze({ width: 1120, height: 640, scale: 0.71 }),
    phone: Object.freeze({ width: 375, height: 720, scale: 0.62 })
});

/** @satisfies {Record<PreviewShop, Palette>} */
const PALETTES = Object.freeze({
    light: Object.freeze({
        bg: '#f3eee6',
        ink: '#231f1a',
        soft: '#786d61',
        line: 'rgba(35, 31, 26, 0.14)',
        strip: '#231f1a',
        stripInk: '#f3eee6',
        from: 'oklch(0.88 0.04 75)',
        to: 'oklch(0.74 0.055 62)',
        tiles: Object.freeze(['oklch(0.9 0.028 75)', 'oklch(0.85 0.04 62)', 'oklch(0.88 0.035 98)', 'oklch(0.8 0.045 58)']),
        block: 'rgba(35, 31, 26, 0.1)'
    }),
    dark: Object.freeze({
        bg: '#1a1714',
        ink: '#efe8dc',
        soft: '#a2988b',
        line: 'rgba(239, 232, 220, 0.14)',
        strip: '#efe8dc',
        stripInk: '#1a1714',
        from: 'oklch(0.4 0.04 68)',
        to: 'oklch(0.27 0.03 62)',
        tiles: Object.freeze(['oklch(0.3 0.025 75)', 'oklch(0.34 0.035 62)', 'oklch(0.29 0.03 98)', 'oklch(0.36 0.04 58)']),
        block: 'rgba(239, 232, 220, 0.12)'
    })
});

/** The sample shop's products: name and price */
const PRODUCTS = Object.freeze([
    Object.freeze(['Field satchel', '€240']),
    Object.freeze(['Waxed tote', '€120']),
    Object.freeze(['Card sleeve', '€45']),
    Object.freeze(['Weekender', '€310'])
]);

/** What the frame's document starts as before it is drawn into */
const BLANK = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body></body></html>';

const SERIF = 'Georgia, "Times New Roman", serif';

/**
 * A consent view with no choice yet
 *
 * @returns {ConsentView}
 */
function undecidedConsent() {
    return Object.freeze({
        decided: false,
        allowed: Object.freeze([]),
        id: null,
        method: null,
        decidedAt: null,
        revision: 1,
        signalApplied: false,
        renewal: false
    });
}

/**
 * A consent view after a choice made in the banner
 *
 * @returns {ConsentView}
 */
function decidedConsent() {
    return Object.freeze({
        decided: true,
        allowed: Object.freeze([]),
        id: 'preview',
        method: 'accept_all',
        decidedAt: 0,
        revision: 1,
        signalApplied: false,
        renewal: false
    });
}

/**
 * The public API a previewed module is handed: it answers the given consent and records and changes nothing
 *
 * @param {ConsentView} consent
 * @returns {CookieConsentApi}
 */
export function previewApi(consent) {
    /** @type {ConsentActionResult} */
    const done = Object.freeze({ ok: true });
    const answerDone = function () {
        return done;
    };
    const unsubscribe = function () {};

    return Object.freeze({
        version: '1',
        get: function () {
            return consent;
        },
        allows: function () {
            return false;
        },
        categories: function () {
            return Object.freeze([]);
        },
        grantedBeforeDecision: function () {
            return Object.freeze([]);
        },
        onChange: function () {
            return unsubscribe;
        },
        acceptAll: answerDone,
        rejectAll: answerDone,
        withdraw: answerDone,
        choose: answerDone,
        allow: answerDone,
        openPreferences: function () {}
    });
}

/**
 * What each view mounts: the module's address among the params' modules, and the consent its API answers
 *
 * @satisfies {Record<PreviewView, {module: keyof PreviewModules, consent: () => ConsentView}>}
 */
const VIEWS = Object.freeze({
    banner: Object.freeze({ module: 'banner', consent: undecidedConsent }),
    after: Object.freeze({ module: 'trigger', consent: decidedConsent })
});

/**
 * Sets each style property on an element through its style object
 *
 * @param {HTMLElement} element
 * @param {Readonly<Record<string, string>>} styles
 * @returns {HTMLElement}
 */
function styled(element, styles) {
    Object.keys(styles).forEach(function (name) {
        element.style.setProperty(name, styles[name] ?? '');
    });

    return element;
}

/**
 * A new element of the document, styled, holding a text or other elements
 *
 * @param {Document} doc
 * @param {Readonly<Record<string, string>>} styles
 * @param {string | readonly HTMLElement[]} [content]
 * @returns {HTMLElement}
 */
function part(doc, styles, content) {
    const element = styled(doc.createElement('div'), styles);
    if (typeof content === 'string') {
        element.textContent = content;
    } else if (content !== undefined) {
        element.append(...content);
    }

    return element;
}

/**
 * The sample shop's product tiles
 *
 * @param {Document} doc
 * @param {Palette} palette
 * @param {number} columns
 * @param {string} padding
 * @returns {HTMLElement}
 */
function productGrid(doc, palette, columns, padding) {
    return part(doc, {
        display: 'grid',
        'grid-template-columns': 'repeat(' + columns + ', minmax(0, 1fr))',
        gap: columns === 4 ? '20px' : '12px',
        padding: padding
    }, PRODUCTS.map(function (product, index) {
        return part(doc, { display: 'flex', 'flex-direction': 'column', gap: '10px' }, [
            part(doc, { 'aspect-ratio': '4 / 5', background: palette.tiles[index] ?? palette.block }),
            part(doc, { display: 'flex', 'justify-content': 'space-between', gap: '12px', 'font-size': '14px' }, [
                part(doc, {}, product[0] ?? ''),
                part(doc, { color: palette.soft }, product[1] ?? '')
            ])
        ]);
    }));
}

/**
 * The sample shop as a desktop browser shows it
 *
 * @param {Document} doc
 * @param {Palette} palette
 * @returns {HTMLElement[]}
 */
function desktopShop(doc, palette) {
    const links = function (/** @type {readonly string[]} */ names, /** @type {string} */ align) {
        return part(doc, { display: 'flex', gap: '28px', 'justify-content': align, 'font-size': '13px' }, names.map(
            function (name) {
                return part(doc, {}, name);
            }
        ));
    };

    return [
        part(doc, {
            height: '30px', display: 'flex', 'align-items': 'center', 'justify-content': 'center',
            background: palette.strip, color: palette.stripInk, 'font-size': '11px', 'letter-spacing': '0.14em',
            'text-transform': 'uppercase'
        }, 'Free delivery on orders over €80'),
        part(doc, {
            height: '68px', display: 'grid', 'grid-template-columns': '1fr auto 1fr', 'align-items': 'center',
            padding: '0 40px', 'border-bottom': '1px solid ' + palette.line
        }, [
            links(['Shop', 'Journal', 'Repairs'], 'flex-start'),
            part(doc, { 'font-family': SERIF, 'font-size': '29px', 'font-weight': '600' }, 'Linden & Co.'),
            links(['Search', 'Account', 'Bag (2)'], 'flex-end')
        ]),
        part(doc, { height: '350px', display: 'grid', 'grid-template-columns': '1.1fr 1fr' }, [
            part(doc, { background: 'linear-gradient(155deg, ' + palette.from + ', ' + palette.to + ')' }),
            part(doc, {
                display: 'flex', 'flex-direction': 'column', 'justify-content': 'center', 'align-items': 'flex-start',
                gap: '16px', padding: '0 56px'
            }, [
                part(doc, {
                    'font-size': '11px', 'letter-spacing': '0.16em', 'text-transform': 'uppercase', color: palette.soft
                }, 'Autumn 2026'),
                part(doc, { 'font-family': SERIF, 'font-size': '52px', 'line-height': '1' },
                    'Bags that get better with every year'),
                part(doc, { 'font-size': '15px', 'line-height': '1.6', color: palette.soft, 'max-width': '340px' },
                    'Vegetable-tanned leather and waxed canvas, made in small batches.'),
                part(doc, { 'font-size': '13px', 'border-bottom': '1px solid ' + palette.ink, 'padding-bottom': '3px' },
                    'Shop the collection')
            ])
        ]),
        productGrid(doc, palette, 4, '28px 40px')
    ];
}

/**
 * The sample shop as a phone shows it
 *
 * @param {Document} doc
 * @param {Palette} palette
 * @returns {HTMLElement[]}
 */
function phoneShop(doc, palette) {
    const icon = function () {
        return part(doc, { width: '22px', height: '16px', 'border-top': '2px solid ' + palette.ink,
            'border-bottom': '2px solid ' + palette.ink, 'box-sizing': 'border-box' });
    };

    return [
        part(doc, {
            height: '28px', display: 'flex', 'align-items': 'center', 'justify-content': 'center',
            background: palette.strip, color: palette.stripInk, 'font-size': '10px', 'letter-spacing': '0.14em',
            'text-transform': 'uppercase'
        }, 'Free delivery on orders over €80'),
        part(doc, {
            height: '56px', display: 'flex', 'align-items': 'center', 'justify-content': 'space-between',
            padding: '0 16px', 'border-bottom': '1px solid ' + palette.line
        }, [
            icon(),
            part(doc, { 'font-family': SERIF, 'font-size': '24px', 'font-weight': '600' }, 'Linden & Co.'),
            icon()
        ]),
        part(doc, { height: '240px', background: 'linear-gradient(155deg, ' + palette.from + ', ' + palette.to + ')' }),
        part(doc, {
            display: 'flex', 'flex-direction': 'column', 'align-items': 'flex-start', gap: '12px',
            padding: '24px 20px 26px'
        }, [
            part(doc, { 'font-size': '11px', 'letter-spacing': '0.16em', 'text-transform': 'uppercase',
                color: palette.soft }, 'Autumn 2026'),
            part(doc, { 'font-family': SERIF, 'font-size': '38px', 'line-height': '1' },
                'Bags that get better with every year'),
            part(doc, { 'font-size': '13px', 'border-bottom': '1px solid ' + palette.ink, 'padding-bottom': '3px' },
                'Shop the collection')
        ]),
        productGrid(doc, palette, 2, '0 20px')
    ];
}

/**
 * A neutral page of grey shapes: a header, a large block and a row of tiles
 *
 * @param {Document} doc
 * @param {Palette} palette
 * @param {PreviewDevice} device
 * @returns {HTMLElement[]}
 */
function skeleton(doc, palette, device) {
    const phone = device === 'phone';
    const shape = function (/** @type {Readonly<Record<string, string>>} */ styles) {
        return part(doc, { background: palette.block, 'border-radius': '6px', ...styles });
    };
    const columns = phone ? 2 : 4;

    return [
        part(doc, {
            display: 'flex', 'align-items': 'center', 'justify-content': 'space-between', gap: '16px',
            padding: phone ? '16px' : '20px 40px'
        }, [shape({ width: '120px', height: '20px' }), shape({ width: phone ? '40px' : '240px', height: '14px' })]),
        part(doc, { padding: phone ? '0 16px' : '0 40px' }, [shape({ height: phone ? '220px' : '320px' })]),
        part(doc, {
            display: 'flex', 'flex-direction': 'column', gap: '10px', padding: phone ? '20px 16px' : '28px 40px'
        }, [shape({ width: '60%', height: '18px' }), shape({ width: '40%', height: '14px' })]),
        part(doc, {
            display: 'grid', 'grid-template-columns': 'repeat(' + columns + ', minmax(0, 1fr))', gap: '16px',
            padding: phone ? '0 16px' : '0 40px'
        }, Array.from({ length: columns }, function () {
            return shape({ 'aspect-ratio': '4 / 5' });
        }))
    ];
}

/** @satisfies {Record<PreviewBackdrop, (doc: Document, palette: Palette, device: PreviewDevice) => HTMLElement[]>} */
const BACKDROPS = Object.freeze({
    shop: function (/** @type {Document} */ doc, /** @type {Palette} */ palette, /** @type {PreviewDevice} */ device) {
        return device === 'phone' ? phoneShop(doc, palette) : desktopShop(doc, palette);
    },
    skeleton: skeleton
});

/**
 * Draws the backdrop of this state in its element, in place of what it held
 *
 * @param {Drawn} drawn
 * @param {PreviewState} state
 * @returns {void}
 */
function drawBackdrop(drawn, state) {
    const palette = PALETTES[state.shop];
    drawn.doc.documentElement.style.setProperty('color-scheme', state.shop);
    styled(drawn.doc.body, {
        margin: '0', background: palette.bg, color: palette.ink, 'font-family': 'system-ui, sans-serif'
    });
    styled(drawn.backdrop, { 'min-height': '100vh', background: palette.bg, color: palette.ink });
    drawn.backdrop.replaceChildren(...BACKDROPS[state.backdrop](drawn.doc, palette, state.device));
}

/**
 * Sizes the box and the frame for this device, and gives the frame the shop's colour scheme
 *
 * @param {HTMLElement} box
 * @param {HTMLIFrameElement} frame
 * @param {PreviewState} state
 * @returns {void}
 */
function fit(box, frame, state) {
    const viewport = VIEWPORTS[state.device];
    styled(box, {
        width: Math.round(viewport.width * viewport.scale) + 'px',
        height: Math.round(viewport.height * viewport.scale) + 'px'
    });
    styled(frame, {
        width: viewport.width + 'px',
        height: viewport.height + 'px',
        transform: 'scale(' + viewport.scale + ')',
        'color-scheme': state.shop
    });
}

/**
 * Settles once the element fires `load`, or fails on `error`
 *
 * @param {HTMLElement} element
 * @param {string} what
 * @returns {Promise<void>}
 */
function loaded(element, what) {
    return new Promise(function (resolve, reject) {
        element.addEventListener('load', function () {
            resolve();
        }, { once: true });
        element.addEventListener('error', function () {
            reject(new Error(what + ' did not load'));
        }, { once: true });
    });
}

/**
 * The default export of the UI module at this address, and its `ownPalette` and `parseOptions` exports when each is a
 * function
 *
 * @param {string} address
 * @returns {Promise<{mount: Function, palette: Function | null, parse: Function | null}>}
 */
async function mountOf(address) {
    /** @type {unknown} */
    const module = await import(address);
    const exported = function (/** @type {string} */ name) {
        /** @type {unknown} */
        const value = typeof module === 'object' && module !== null ? Reflect.get(module, name) : undefined;

        return typeof value === 'function' ? value : null;
    };
    const mount = exported('default');
    if (mount === null) {
        throw new TypeError('The module at ' + address + ' has no default export to mount');
    }

    return { mount: mount, palette: exported('ownPalette'), parse: exported('parseOptions') };
}

/**
 * @param {unknown} value
 * @returns {value is PaletteIssue['pair']}
 */
function isPair(value) {
    return value === 'text' || value === 'buttons' || value === 'primary';
}

/**
 * @param {unknown} value
 * @returns {value is PaletteScheme}
 */
function isScheme(value) {
    return value === 'light' || value === 'dark';
}

/**
 * One issue of an answer as the published contract describes it, its variants in their order; null for anything else
 *
 * @param {unknown} value
 * @returns {PaletteIssue | null}
 */
function paletteIssue(value) {
    if (typeof value !== 'object' || value === null) {
        return null;
    }
    const pair = Reflect.get(value, 'pair');
    const ratio = Reflect.get(value, 'ratio');
    const used = Reflect.get(value, 'used');
    /** @type {unknown} */
    const listed = Reflect.get(value, 'schemes');
    if (!isPair(pair) || typeof ratio !== 'number' || !Number.isFinite(ratio) || typeof used !== 'string'
        || !COLOUR.test(used) || !Array.isArray(listed) || listed.length === 0 || !listed.every(isScheme)) {
        return null;
    }
    const schemes = SCHEMES.filter(function (scheme) {
        return listed.includes(scheme);
    });

    return Object.freeze({ pair: pair, ratio: ratio, used: used, schemes: Object.freeze(schemes) });
}

/**
 * The issues of an `ownPalette` answer that the published contract describes; none when it holds no list
 *
 * @param {unknown} answer
 * @returns {readonly PaletteIssue[]}
 */
function paletteIssues(answer) {
    /** @type {unknown} */
    const issues = typeof answer === 'object' && answer !== null ? Reflect.get(answer, 'issues') : undefined;
    if (!Array.isArray(issues)) {
        return Object.freeze([]);
    }
    /** @type {PaletteIssue[]} */
    const kept = [];
    issues.forEach(function (/** @type {unknown} */ entry) {
        const issue = paletteIssue(entry);
        if (issue !== null) {
            kept.push(issue);
        }
    });

    return Object.freeze(kept);
}

/**
 * Creates the preview in the container and draws it
 *
 * @param {BannerPreviewParams} params
 * @returns {Promise<BannerPreview>}
 */
export async function createBannerPreview(params) {
    const host = params.container.ownerDocument;
    /** @type {PreviewState} */
    let state = {
        view: params.view,
        device: params.device,
        shop: params.shop,
        backdrop: params.backdrop ?? 'shop'
    };
    let options = params.options;
    /** @type {Drawn | null} */
    let drawn = null;
    /** @type {{palette: Function, parse: Function | null} | null} the palette exports of the module imported last */
    let judge = null;
    let generation = 0;
    let destroyed = false;

    const root = host.createElement('div');
    root.className = 'hcc-preview';
    const box = styled(host.createElement('div'), {
        position: 'relative', overflow: 'hidden', 'pointer-events': 'none', 'flex-shrink': '0'
    });
    box.inert = true;
    box.setAttribute('aria-hidden', 'true');
    const failure = host.createElement('p');
    failure.className = 'hcc-preview__failure';
    failure.setAttribute('role', 'status');
    failure.hidden = true;
    root.append(box, failure);
    params.container.append(root);

    /**
     * @param {unknown} cause
     * @returns {void}
     */
    function fail(cause) {
        console.error('The banner preview could not be drawn.', cause);
        failure.textContent = params.failureText;
        failure.hidden = false;
    }

    /**
     * Draws a fresh frame for the current state and mounts the view's module in it
     *
     * @returns {Promise<void>}
     */
    async function draw() {
        const mine = ++generation;
        box.replaceChildren();
        drawn = null;
        failure.hidden = true;

        const frame = host.createElement('iframe');
        frame.tabIndex = -1;
        styled(frame, {
            position: 'absolute', left: '0', top: '0', border: '0', 'transform-origin': '0 0', background: 'none'
        });
        fit(box, frame, state);
        frame.srcdoc = BLANK;
        const ready = loaded(frame, 'The preview frame');
        box.append(frame);
        await ready;
        const doc = frame.contentDocument;
        if (mine !== generation) {
            return;
        }
        if (doc === null) {
            throw new Error('The preview frame has no document');
        }

        const link = doc.createElement('link');
        link.rel = 'stylesheet';
        link.href = params.styles;
        const styles = loaded(link, 'The storefront stylesheet');
        doc.head.append(link);
        const backdrop = doc.createElement('div');
        doc.body.append(backdrop);
        const templates = doc.createElement('template');
        templates.innerHTML = params.templates;
        doc.body.append(templates.content);
        /** @type {Drawn} */
        const next = { frame: frame, doc: doc, backdrop: backdrop, handle: undefined };
        drawBackdrop(next, state);

        const view = VIEWS[state.view];
        const [module] = await Promise.all([mountOf(params.modules[view.module]), styles]);
        if (mine !== generation) {
            return;
        }
        judge = module.palette === null ? null : { palette: module.palette, parse: module.parse };
        /** @type {UiMountContext} */
        const context = Object.freeze({
            api: previewApi(view.consent()),
            options: options,
            doc: doc,
            cause: 'boot'
        });
        /** @type {unknown} */
        const handle = await Reflect.apply(module.mount, undefined, [context]);
        if (mine !== generation) {
            return;
        }
        next.handle = handle;
        drawn = next;
    }

    /**
     * @returns {Promise<void>}
     */
    function redraw() {
        return draw().catch(fail);
    }

    await redraw();

    /** @type {BannerPreview} */
    const preview = {
        update: function (next) {
            options = next;
            const handle = drawn?.handle;
            const update = typeof handle === 'object' && handle !== null ? Reflect.get(handle, 'update') : undefined;
            if (typeof update !== 'function') {
                return;
            }
            try {
                Reflect.apply(update, handle, [next]);
            } catch (cause) {
                fail(cause);
            }
        },
        show: function (choice) {
            if (destroyed) {
                return Promise.resolve();
            }
            const before = state;
            state = { ...state, ...choice };
            if (drawn === null || state.view !== before.view) {
                return redraw();
            }
            fit(box, drawn.frame, state);
            if (state.device !== before.device || state.shop !== before.shop || state.backdrop !== before.backdrop) {
                drawBackdrop(drawn, state);
            }

            return Promise.resolve();
        },
        destroy: function () {
            destroyed = true;
            generation++;
            drawn = null;
            root.remove();
        },
        issues: function () {
            if (judge === null) {
                return Object.freeze([]);
            }
            try {
                /** @type {unknown} */
                const drawnWith = judge.parse === null ? options : Reflect.apply(judge.parse, undefined, [options]);

                return paletteIssues(Reflect.apply(judge.palette, undefined, [drawnWith]));
            } catch (cause) {
                console.error('The banner preview could not work out the own palette\'s issues.', cause);

                return Object.freeze([]);
            }
        }
    };

    return Object.freeze(preview);
}
