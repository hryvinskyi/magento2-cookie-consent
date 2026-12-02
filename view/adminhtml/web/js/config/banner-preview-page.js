/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The live banner preview of the configuration page's Banner fieldset: the page's entry module.
 *
 * It reads the page config the server prints in the preview's element (a `<script type="application/json"
 * data-role="hryvinskyi-cookie-consent-preview-config">`), reads the current value of every Banner and Texts field it
 * names (a field whose "Use …" box is ticked shows the value it inherits), builds the banner options from them, and
 * draws them with the preview host, which it imports from the address the config gives. Every `input` or `change` of
 * one of those fields, or of its "Use …" box, redraws the banner with the options as they now are, saved or not; the
 * bar's buttons switch the view, the device and the shop.
 *
 * Under the preview, one region (`role="status"`) holds a warning for each own colour the banner replaces because it
 * reads poorly, as the preview host answers them: after the first draw, after every redraw from a field, and once a
 * switch of the bar has settled. Each warning is the page config's sentence for its pair, with the ratio to one
 * decimal and the colour shown instead; while the colour scheme is "auto" and the colour gives way in one variant
 * only, the sentence that names that variant wraps it. The region is emptied when there is none. Every warning is
 * shown as text.
 *
 * A text left empty shows its built-in wording for the scope; any other value is parsed, and one the storefront would
 * not take is the setting's default, as the storefront itself reads it. Nothing here decides what is saved: the
 * form and the settings' own checks do.
 */

/**
 * @typedef {object} PageConfig
 * @property {string} host the preview host's address
 * @property {string} banner
 * @property {string} trigger
 * @property {string} styles
 * @property {string} templates
 * @property {Readonly<Record<string, string>>} defaults each text's option key to its built-in wording
 * @property {Readonly<Record<string, string>>} fields each form element id to the option key it feeds
 * @property {Readonly<Record<string, string>>} inherited each form element id to the value it inherits
 * @property {string} failureText
 * @property {Readonly<Record<WarningKey, string>>} paletteWarnings the sentence of each pair, `%1` the ratio and `%2`
 *     the colour, and of each colour scheme variant, `%1` the warning it names the variant of
 */

/**
 * @typedef {Readonly<Record<string, string | number | boolean>>} Options
 */

/**
 * @typedef {object} Preview
 * @property {(options: Options) => void} update
 * @property {(choice: Readonly<Record<string, string>>) => Promise<void>} show
 * @property {() => readonly unknown[]} issues the own colours that gave way, as the host answers them
 */

const CONFIG_ROLE = 'hryvinskyi-cookie-consent-preview-config';

const MAX_Z_INDEX = 2147483647;

/** What each bar group switches, and the values it takes */
const BAR = Object.freeze({
    view: Object.freeze(['banner', 'after']),
    device: Object.freeze(['desktop', 'phone']),
    shop: Object.freeze(['light', 'dark'])
});

/** The setting's default for a value the storefront would not take: the defaults of the banner settings */
const DEFAULTS = Object.freeze({
    look: 'ink',
    layout: 'box',
    barPosition: 'bottom',
    corner: 'end',
    scheme: 'auto',
    corners: 'soft',
    buttons: 'ink',
    accent: '#8c4a2b',
    backgroundColour: '',
    textColour: '',
    buttonTextColour: '',
    trigger: 'float',
    zIndex: 900
});

/** Every sentence the warnings are built from: one per pair, then one per colour scheme variant */
const WARNING_KEYS = Object.freeze(/** @type {const} */ (['text', 'buttons', 'primary', 'light', 'dark']));

/** The pairs a warning is shown for */
const PAIRS = Object.freeze(['text', 'buttons', 'primary']);

/** The values each choice setting takes */
const CHOICES = Object.freeze({
    look: Object.freeze(['ink', 'contrast', 'paper']),
    layout: Object.freeze(['bar', 'box', 'dialog']),
    barPosition: Object.freeze(['bottom', 'top']),
    corner: Object.freeze(['end', 'start']),
    scheme: Object.freeze(['light', 'dark', 'auto']),
    corners: Object.freeze(['square', 'soft', 'round']),
    buttons: Object.freeze(['ink', 'own']),
    trigger: Object.freeze(['float', 'footer'])
});

/**
 * @param {unknown} value
 * @returns {value is Readonly<Record<string, unknown>>}
 */
function isRecord(value) {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

/**
 * A map of strings to strings, or an empty one for anything else; entries whose value is not a string are dropped
 *
 * @param {unknown} value
 * @returns {Readonly<Record<string, string>>}
 */
function strings(value) {
    /** @type {Record<string, string>} */
    const map = {};
    if (isRecord(value)) {
        Object.keys(value).forEach(function (key) {
            const entry = value[key];
            if (typeof entry === 'string') {
                map[key] = entry;
            }
        });
    }

    return Object.freeze(map);
}

/**
 * The warning sentences, or null when one of them is missing
 *
 * @param {unknown} value
 * @returns {Readonly<Record<WarningKey, string>> | null}
 */
function warningSentences(value) {
    const sentences = strings(value);
    const [text, buttons, primary, light, dark] = WARNING_KEYS.map(function (key) {
        return sentences[key];
    });
    if (text === undefined || buttons === undefined || primary === undefined || light === undefined
        || dark === undefined) {
        return null;
    }

    return Object.freeze({ text: text, buttons: buttons, primary: primary, light: light, dark: dark });
}

/**
 * The page config the server printed, or null when it is not one
 *
 * @param {unknown} raw
 * @returns {PageConfig | null}
 */
export function parsePageConfig(raw) {
    if (!isRecord(raw)) {
        return null;
    }
    const text = function (/** @type {string} */ key) {
        const value = raw[key];

        return typeof value === 'string' ? value : null;
    };
    const host = text('host');
    const banner = text('banner');
    const trigger = text('trigger');
    const styles = text('styles');
    const templates = text('templates');
    const failureText = text('failureText');
    const paletteWarnings = warningSentences(raw['paletteWarnings']);
    if (host === null || banner === null || trigger === null || styles === null || templates === null
        || failureText === null || paletteWarnings === null) {
        return null;
    }

    return Object.freeze({
        host: host,
        banner: banner,
        trigger: trigger,
        styles: styles,
        templates: templates,
        defaults: strings(raw['defaults']),
        fields: strings(raw['fields']),
        inherited: strings(raw['inherited']),
        failureText: failureText,
        paletteWarnings: paletteWarnings
    });
}

/**
 * @param {string} key
 * @param {string} value
 * @returns {string}
 */
function choice(key, value) {
    const allowed = Reflect.get(CHOICES, key);
    const fallback = Reflect.get(DEFAULTS, key);

    return Array.isArray(allowed) && allowed.includes(value) ? value : String(fallback);
}

/**
 * An own colour: `#` and six lower-case digits, or empty for the look's colour, as for anything that is not a colour
 *
 * @param {string} value
 * @returns {string}
 */
function ownColour(value) {
    const colour = value.trim().toLowerCase();

    return /^#[0-9a-f]{6}$/.test(colour) ? colour : '';
}

/**
 * How each option is read from its field's value; a text option not listed here is a text
 *
 * @type {Readonly<Record<string, (value: string, defaults: Readonly<Record<string, string>>, privacyAddress: string)
 *     => string | number>>}
 */
const READERS = Object.freeze({
    look: function (value) {
        return choice('look', value);
    },
    layout: function (value) {
        return choice('layout', value);
    },
    barPosition: function (value) {
        return choice('barPosition', value);
    },
    corner: function (value) {
        return choice('corner', value);
    },
    scheme: function (value) {
        return choice('scheme', value);
    },
    corners: function (value) {
        return choice('corners', value);
    },
    buttons: function (value) {
        return choice('buttons', value);
    },
    trigger: function (value) {
        return choice('trigger', value);
    },
    accent: function (value) {
        const colour = value.trim().toLowerCase();

        return /^#[0-9a-f]{6}$/.test(colour) ? colour : DEFAULTS.accent;
    },
    backgroundColour: ownColour,
    textColour: ownColour,
    buttonTextColour: ownColour,
    zIndex: function (value) {
        const digits = value.trim();
        const level = /^\d{1,10}$/.test(digits) ? Number(digits) : NaN;

        return Number.isInteger(level) && level <= MAX_Z_INDEX ? level : DEFAULTS.zIndex;
    },
    privacyUrl: function (value, _defaults, privacyAddress) {
        return value.trim() === '' ? '' : privacyAddress;
    }
});

/**
 * A text option: the field's text, or its built-in wording while the field is empty
 *
 * @param {string} key
 * @param {string} value
 * @param {Readonly<Record<string, string>>} defaults
 * @returns {string}
 */
function readText(key, value, defaults) {
    return value.trim() !== '' ? value.trim() : (defaults[key] ?? '');
}

/**
 * The banner options for these field values; every option key in `values` is read, every text key of `defaults`
 * is filled
 *
 * @param {Readonly<Record<string, string>>} values each option key to its field's current value
 * @param {Readonly<Record<string, string>>} defaults each text's option key to its built-in wording
 * @param {string} privacyAddress the address a linked privacy page shows as; the preview never follows it
 * @returns {Options}
 */
export function bannerOptions(values, defaults, privacyAddress) {
    /** @type {Record<string, string | number>} */
    const options = {};
    Object.keys(DEFAULTS).forEach(function (key) {
        options[key] = Reflect.get(DEFAULTS, key);
    });
    options['privacyUrl'] = '';
    Object.keys(defaults).forEach(function (key) {
        options[key] = readText(key, '', defaults);
    });
    Object.keys(values).forEach(function (key) {
        const value = values[key] ?? '';
        const reader = READERS[key];
        options[key] = reader === undefined ? readText(key, value, defaults) : reader(value, defaults, privacyAddress);
    });

    return Object.freeze(options);
}

/**
 * The value a field shows: what it inherits while its "Use …" box is ticked, otherwise its own
 *
 * @param {Document} doc
 * @param {string} id
 * @param {Readonly<Record<string, string>>} inherited
 * @returns {string | null} null when the page has no such field
 */
function fieldValue(doc, id, inherited) {
    const win = doc.defaultView;
    const element = doc.getElementById(id);
    if (win === null || element === null) {
        return null;
    }
    const inherit = doc.getElementById(id + '_inherit');
    const parent = inherited[id];
    if (inherit instanceof win.HTMLInputElement && inherit.checked && parent !== undefined) {
        return parent;
    }
    if (element instanceof win.HTMLInputElement || element instanceof win.HTMLSelectElement
        || element instanceof win.HTMLTextAreaElement) {
        return element.value;
    }

    return null;
}

/**
 * Each option key to the current value of its field, for the fields the page has
 *
 * @param {Document} doc
 * @param {PageConfig} config
 * @returns {Readonly<Record<string, string>>}
 */
export function fieldValues(doc, config) {
    /** @type {Record<string, string>} */
    const values = {};
    Object.keys(config.fields).forEach(function (id) {
        const key = config.fields[id];
        const value = fieldValue(doc, id, config.inherited);
        if (key !== undefined && value !== null) {
            values[key] = value;
        }
    });

    return Object.freeze(values);
}

/**
 * The value pressed in each bar group
 *
 * @param {Element} root
 * @returns {Readonly<Record<string, string>>}
 */
function pressed(root) {
    /** @type {Record<string, string>} */
    const choice = {};
    Object.keys(BAR).forEach(function (group) {
        const button = root.querySelector('[data-hcc-preview-group="' + group + '"] [aria-pressed="true"]');
        const value = button === null ? null : button.getAttribute('data-hcc-preview-value');
        const allowed = Reflect.get(BAR, group);
        choice[group] = value !== null && Array.isArray(allowed) && allowed.includes(value)
            ? value
            : String(Array.isArray(allowed) ? allowed[0] : '');
    });

    return Object.freeze(choice);
}

/**
 * The `createBannerPreview` export of the host module at this address
 *
 * @param {string} address
 * @param {(address: string) => Promise<unknown>} load
 * @returns {Promise<Function>}
 */
async function hostOf(address, load) {
    const module = await load(address);
    const create = typeof module === 'object' && module !== null
        ? Reflect.get(module, 'createBannerPreview')
        : undefined;
    if (typeof create !== 'function') {
        throw new TypeError('The module at ' + address + ' is no banner preview host');
    }

    return create;
}

/**
 * The preview the host answered, its members checked
 *
 * @param {unknown} preview
 * @returns {Preview}
 */
function previewOf(preview) {
    const member = function (/** @type {string} */ name) {
        const method = typeof preview === 'object' && preview !== null ? Reflect.get(preview, name) : undefined;
        if (typeof method !== 'function') {
            throw new TypeError('The banner preview has no ' + name);
        }

        return method;
    };
    const update = member('update');
    const show = member('show');
    const issues = member('issues');

    return Object.freeze({
        update: function (options) {
            Reflect.apply(update, preview, [options]);
        },
        show: async function (choice) {
            await Reflect.apply(show, preview, [choice]);
        },
        issues: function () {
            /** @type {unknown} */
            const answer = Reflect.apply(issues, preview, []);

            return Array.isArray(answer) ? answer : [];
        }
    });
}

/**
 * Puts each value in place of its placeholder, `%1` the first; one pass, so a value is never read for placeholders
 *
 * @param {string} sentence
 * @param {readonly string[]} values
 * @returns {string}
 */
function filled(sentence, values) {
    return sentence.replace(/%([1-9])/g, function (placeholder, position) {
        return values[Number(position) - 1] ?? placeholder;
    });
}

/**
 * The warning for one issue the host answered, or null for one it cannot be built for
 *
 * @param {unknown} issue
 * @param {Readonly<Record<WarningKey, string>>} sentences
 * @param {string} scheme the colour scheme of the options drawn
 * @returns {string | null}
 */
function warningOf(issue, sentences, scheme) {
    if (typeof issue !== 'object' || issue === null) {
        return null;
    }
    const pair = Reflect.get(issue, 'pair');
    const ratio = Reflect.get(issue, 'ratio');
    const used = Reflect.get(issue, 'used');
    /** @type {unknown} */
    const schemes = Reflect.get(issue, 'schemes');
    const sentence = typeof pair === 'string' && PAIRS.includes(pair) ? Reflect.get(sentences, pair) : undefined;
    if (typeof sentence !== 'string' || typeof ratio !== 'number' || typeof used !== 'string') {
        return null;
    }
    const warning = filled(sentence, [ratio.toFixed(1), used]);
    /** @type {unknown} */
    const only = Array.isArray(schemes) && schemes.length === 1 ? schemes[0] : null;
    const variant = scheme === 'auto' && (only === 'light' || only === 'dark') ? sentences[only] : null;

    return variant === null ? warning : filled(variant, [warning]);
}

/**
 * Shows a warning in the region for each issue, as text, in place of what it held; hides the region when none is left
 *
 * @param {HTMLElement} region
 * @param {readonly unknown[]} issues
 * @param {Readonly<Record<WarningKey, string>>} sentences
 * @param {string} scheme
 * @returns {void}
 */
function showWarnings(region, issues, sentences, scheme) {
    const doc = region.ownerDocument;
    /** @type {HTMLElement[]} */
    const warnings = [];
    issues.forEach(function (issue) {
        const warning = warningOf(issue, sentences, scheme);
        if (warning === null) {
            return;
        }
        const notice = doc.createElement('p');
        notice.className = 'hui-notice';
        notice.setAttribute('data-tone', 'warning');
        const text = doc.createElement('span');
        text.className = 'hui-notice__text';
        text.textContent = warning;
        notice.append(text);
        warnings.push(notice);
    });
    region.replaceChildren(...warnings);
    region.hidden = warnings.length === 0;
}

/**
 * Creates the preview in the stage; on a failure the stage shows the failure line and the cause is logged
 *
 * @param {PageConfig} config
 * @param {Element} root the preview's element, holding the bar
 * @param {HTMLElement} stage
 * @param {Options} options
 * @param {((address: string) => Promise<unknown>) | undefined} load
 * @returns {Promise<Preview | null>}
 */
async function open(config, root, stage, options, load) {
    try {
        const create = await hostOf(config.host, load ?? function (address) {
            return import(address);
        });
        const choice = pressed(root);

        return previewOf(await Reflect.apply(create, undefined, [{
            container: stage,
            modules: Object.freeze({ banner: config.banner, trigger: config.trigger }),
            styles: config.styles,
            templates: config.templates,
            options: options,
            view: choice['view'],
            device: choice['device'],
            shop: choice['shop'],
            failureText: config.failureText
        }]));
    } catch (cause) {
        console.error('The banner preview could not be started.', cause);
        const failure = stage.ownerDocument.createElement('p');
        failure.className = 'hcc-preview__failure';
        failure.textContent = config.failureText;
        stage.append(failure);

        return null;
    }
}

/**
 * Starts the preview on the page, when the page holds one
 *
 * @param {Document} doc
 * @param {(address: string) => Promise<unknown>} [load] imports a module by its address
 * @returns {Promise<void>}
 */
export async function start(doc, load) {
    const script = doc.querySelector('script[data-role="' + CONFIG_ROLE + '"]');
    const root = script === null ? null : script.parentElement;
    const stage = root === null ? null : root.querySelector('[data-hcc-preview-stage]');
    const win = doc.defaultView;
    if (script === null || root === null || win === null || !(stage instanceof win.HTMLElement)) {
        return;
    }
    /** @type {unknown} */
    let raw = null;
    try {
        raw = JSON.parse(script.textContent ?? '');
    } catch (cause) {
        console.error('The banner preview\'s config is not JSON.', cause);

        return;
    }
    const config = parsePageConfig(raw);
    if (config === null) {
        console.error('The banner preview\'s config is not one the preview reads.');

        return;
    }

    const privacyAddress = new URL('/', doc.baseURI).href;
    const options = function () {
        return bannerOptions(fieldValues(doc, config), config.defaults, privacyAddress);
    };
    /** @type {Set<string>} */
    const watched = new Set();
    Object.keys(config.fields).forEach(function (id) {
        watched.add(id);
        watched.add(id + '_inherit');
    });

    const region = doc.createElement('div');
    region.className = 'hui hcc-config-preview__warnings';
    region.setAttribute('role', 'status');
    region.setAttribute('data-hcc-preview-warnings', '');
    region.hidden = true;
    stage.after(region);

    let current = options();
    const opened = await open(config, root, stage, current, load);
    if (opened === null) {
        return;
    }
    const drawn = opened;
    const view = win;
    const sentences = config.paletteWarnings;

    /**
     * Shows the warnings for the options last drawn
     *
     * @returns {void}
     */
    function warn() {
        showWarnings(region, drawn.issues(), sentences, String(current['scheme'] ?? ''));
    }
    warn();

    /**
     * @param {Event} event
     * @returns {void}
     */
    function follow(event) {
        const target = event.target;
        if (target instanceof view.Element && watched.has(target.id)) {
            current = options();
            drawn.update(current);
            warn();
        }
    }
    doc.addEventListener('input', follow);
    doc.addEventListener('change', follow);

    root.addEventListener('click', function (event) {
        const target = event.target;
        const button = target instanceof view.Element ? target.closest('[data-hcc-preview-value]') : null;
        const group = button === null ? null : button.closest('[data-hcc-preview-group]');
        if (button === null || group === null || !root.contains(group)) {
            return;
        }
        group.querySelectorAll('[data-hcc-preview-value]').forEach(function (option) {
            option.setAttribute('aria-pressed', option === button ? 'true' : 'false');
        });
        drawn.show(pressed(root)).then(warn).catch(function (cause) {
            console.error('The banner preview could not be redrawn.', cause);
        });
    });
}

const page = globalThis.document;
if (page !== undefined) {
    start(page).catch(function (cause) {
        console.error('The banner preview could not be started.', cause);
    });
}
