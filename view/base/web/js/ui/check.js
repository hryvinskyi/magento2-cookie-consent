/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The storefront check's agent: a UI module, one ES module file with no relative import, that the runtime asks for
 * only in a test request whose settings carry its address. It executes what the store's check endpoint answers, page
 * after page, and reports what the browser sees; it decides nothing about the results.
 *
 * A run starts on the page whose address carries `#hryvinskyi-consent-check=<token>`: the token moves into the
 * session and the fragment leaves the address. Every later page of the window continues the run from the session;
 * without a run the module does nothing and sends nothing. Each page reports once it settled (`load`, then the
 * plan's settle time) the stage the last answer named, and each answer is one instruction:
 * - `visit` opens a path of the store's own origin, keeping the test parameter; any other origin is refused and
 *   reported as an error;
 * - `clear` expires the named cookies (on `/` and the page's path, host-only and on each domain from the host up to
 *   the consent cookie's), removes the named storage keys and the test consent cookie, and reports what survived;
 * - `reject` and `accept` count the gated scripts and embeds by category, decide through the public API, wait for
 *   the receipt (the pending-receipt list in local storage letting go of the consent id) up to five seconds, count
 *   again after the settle time, and report;
 * - `simulate_signal` sets the session flag the runtime reads as the browser's privacy signal in a test request
 *   only, removes the test consent cookie and reloads; the next instruction removes the flag;
 * - `finish` removes the run, the flag and the test consent cookie, shows the closing sentence and tries to close
 *   the window.
 *
 * A report holds names, never a value: cookie and storage names, script and frame addresses cut to scheme, host and
 * path. Every answer is parsed before it is followed; an answer that does not parse, or an instruction this module
 * does not know, is reported as an error once, and a second error in the same page ends the run here. A request
 * that fails, times out or is refused ends the run without a retry: the server times the run out.
 *
 * The status line is a fixed element with its own shadow root, so the shop's styles and its own never meet; its two
 * phrases come from the store's settings. Everything the agent keeps in storage is under a key starting with
 * `hryvinskyi-consent-check`, which the server ignores in a report.
 */

const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
const PREFIX = 'hryvinskyi-consent-check';
const FRAGMENT = '#' + PREFIX + '=';
const RUN_KEY = PREFIX + '-run';
const SIGNAL_KEY = PREFIX + '-signal';
const TOKEN_HEADER = 'X-Consent-Check-Token';
const TEST_PARAMETER = 'consent_test';
const PENDING_KEY = 'hryvinskyi_cookie_consent_pending';
const EXPIRED = 'Thu, 01 Jan 1970 00:00:00 GMT';

/** The token is 32 random bytes in base64url */
const TOKEN = /^[A-Za-z0-9_-]{43}$/;

/** A stage the server names: lower-case letters and underscores, empty after the last one */
const STAGE = /^[a-z_]{0,32}$/;

/** A cookie-name token, which is what may be written into `document.cookie` */
const COOKIE_NAME = /^[!#$%&'*+\-.^_`|~0-9A-Za-z]+$/;

/** A cookie's path and domain as they may be written into an attribute */
const COOKIE_PATH = /^\/[^;]*$/;
const COOKIE_DOMAIN = /^\.?[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*$|^$/;

/** How long a report may wait for its answer, in milliseconds */
const DEADLINE = 10000;

/** How long a page settles after `load` until the plan says otherwise, and the longest a plan may ask */
const SETTLE = 1500;
const MAX_SETTLE = 10000;

/** How long a decision's receipt is waited for, in steps of this many milliseconds */
const RECEIPT_STEPS = 20;
const RECEIPT_STEP = 250;

const MAX_BODY = 65536;
const MAX_NAMES = 200;
const MAX_NAME = 255;
const MAX_ADDRESSES = 100;
const MAX_STEPS = 1000;

const GATED_SCRIPTS = 'script[type="text/plain"][data-consent-category]';
const GATED_EMBEDS = '[data-consent-src][data-consent-category]:not([src]):not(script)';
const NAVIGATION_LINKS = 'nav a[href], [role="navigation"] a[href]';

/**
 * What the agent reads from the store's settings in a test request
 *
 * @typedef {object} CheckSettings
 * @property {string} endpoint where reports go, an address of the page's own origin
 * @property {string} step the status line, with `%1` for the step and `%2` for the steps
 * @property {string} finished the closing sentence
 * @property {{name: string, path: string, domain: string}} cookie the test consent cookie
 */

/**
 * The run as the session keeps it between pages
 *
 * @typedef {object} RunState
 * @property {string} token
 * @property {string} next the stage the next report carries
 * @property {number} step
 * @property {number} steps
 * @property {number} settle milliseconds a page settles after `load`
 * @property {string} home the plan's first page, empty until the plan arrives
 */

/**
 * The keys of a web storage, as the agent reads and writes them
 *
 * @typedef {object} NameStorage
 * @property {number} length
 * @property {(index: number) => string | null} key
 * @property {(key: string) => string | null} getItem
 * @property {(key: string, value: string) => void} setItem
 * @property {(key: string) => void} removeItem
 */

/**
 * @typedef {object} CheckRequest
 * @property {'POST'} method
 * @property {'same-origin'} credentials
 * @property {Record<string, string>} headers
 * @property {string} body
 * @property {AbortSignal} signal
 */

/**
 * @typedef {object} CheckResponse
 * @property {number} status
 * @property {() => Promise<unknown>} json
 */

/**
 * @typedef {object} ResourceEntry
 * @property {string} name the address that loaded
 * @property {string} initiatorType
 */

/**
 * The browser as the agent uses it; storage is reached on every use, as reaching it may throw
 *
 * @typedef {object} CheckHost
 * @property {Document} doc the page's markup and the place of the status line
 * @property {CookieConsentApi} api
 * @property {() => string} address the page's address
 * @property {(address: string) => void} replaceAddress rewrites the address without loading it
 * @property {(address: string) => void} go
 * @property {() => void} reload
 * @property {() => void} close
 * @property {{read: () => string, write: (text: string) => void}} cookies the page's cookie accessor
 * @property {() => NameStorage} session
 * @property {() => NameStorage} local
 * @property {(address: string, request: CheckRequest) => Promise<CheckResponse>} fetch
 * @property {(milliseconds: number) => AbortSignal} deadline
 * @property {() => readonly ResourceEntry[]} resources the resources the page loaded
 * @property {(milliseconds: number) => Promise<void>} wait
 * @property {() => Promise<void>} loaded settles once the page's `load` has fired
 */

/** @typedef {Readonly<Record<string, unknown>>} Fields */

/** @typedef {'visit' | 'clear' | 'reject' | 'accept' | 'simulate_signal' | 'finish'} InstructionName */

/**
 * Follows one instruction: answers the findings of the report that follows on this page, or null when the page
 * leaves or the run ends
 *
 * @typedef {(agent: Agent, instruction: Readonly<Record<string, unknown>>) => Promise<Fields | null>} InstructionRun
 */

/** @typedef {'local' | 'session'} StorageName */

/**
 * @typedef {object} Answer
 * @property {number} step
 * @property {number} steps
 * @property {string} next
 * @property {Readonly<Record<string, unknown>>} instruction
 * @property {{settle: number, home: string} | null} plan
 */

/**
 * @typedef {object} Agent
 * @property {CheckHost} host
 * @property {CheckSettings} settings
 * @property {RunState} state
 * @property {{show: (text: string) => void, remove: () => void}} status
 */

/**
 * @param {unknown} value
 * @returns {value is Readonly<Record<string, unknown>>}
 */
function isRecord(value) {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

/**
 * @param {unknown} raw
 * @param {string} key
 * @returns {unknown}
 */
function field(raw, key) {
    return isRecord(raw) && Object.hasOwn(raw, key) ? raw[key] : undefined;
}

/**
 * @param {unknown} raw
 * @param {string} key
 * @returns {string | null}
 */
function textOf(raw, key) {
    const value = field(raw, key);

    return typeof value === 'string' ? value : null;
}

/**
 * @param {unknown} raw
 * @param {string} key
 * @param {number} max
 * @returns {number | null}
 */
function countOf(raw, key, max) {
    const value = field(raw, key);

    return typeof value === 'number' && Number.isInteger(value) && value >= 0 && value <= max ? value : null;
}

/**
 * A list of strings, at most as long as a report's lists; null for anything else
 *
 * @param {unknown} raw
 * @param {string} key
 * @returns {string[] | null}
 */
function namesOf(raw, key) {
    const value = field(raw, key);
    if (!Array.isArray(value) || value.length > MAX_NAMES) {
        return null;
    }
    /** @type {readonly unknown[]} */
    const items = value;

    return items.every(function (item) {
        return typeof item === 'string';
    }) ? items.map(String) : null;
}

/**
 * The names without the agent's own storage keys, which a clear leaves in place
 *
 * @param {string[] | null} names
 * @returns {string[] | null}
 */
function notOwn(names) {
    return names === null ? null : names.filter(function (name) {
        return !name.startsWith(PREFIX);
    });
}

/**
 * Whether the address is an `http` or `https` address of the origin
 *
 * @param {string} address
 * @param {string} origin
 * @returns {boolean}
 */
function ofOrigin(address, origin) {
    try {
        const url = new URL(address);

        return url.origin === origin && (url.protocol === 'https:' || url.protocol === 'http:');
    } catch (error) {
        return false;
    }
}

/**
 * The settings the agent needs from the page's settings document; null unless it is a test request's document
 * whose report address is of the page's own origin
 *
 * @param {unknown} raw
 * @param {string} origin
 * @returns {CheckSettings | null}
 */
export function parseSettings(raw, origin) {
    const endpoint = textOf(field(raw, 'endpoints'), 'check');
    const phrases = field(field(raw, 'ui'), 'check');
    const step = textOf(phrases, 'step');
    const finished = textOf(phrases, 'finished');
    const cookie = field(raw, 'cookie');
    const name = textOf(cookie, 'name');
    const path = textOf(cookie, 'path');
    const domain = textOf(cookie, 'domain');
    if (field(raw, 'test') !== true || endpoint === null || !ofOrigin(endpoint, origin) || step === null
        || finished === null || name === null || !COOKIE_NAME.test(name) || path === null || !COOKIE_PATH.test(path)
        || domain === null || !COOKIE_DOMAIN.test(domain)
    ) {
        return null;
    }

    return Object.freeze({
        endpoint: endpoint,
        step: step,
        finished: finished,
        cookie: Object.freeze({ name: name, path: path, domain: domain.replace(/^\./, '') })
    });
}

/**
 * Runs a task on a storage; a storage that cannot be reached, or a task that throws, leaves it as it is
 *
 * @param {CheckHost} host
 * @param {StorageName} storage
 * @param {(storage: NameStorage) => void} task
 * @returns {void}
 */
function store(host, storage, task) {
    try {
        task(storage === 'local' ? host.local() : host.session());
    } catch (error) {
        return;
    }
}

/**
 * @param {CheckHost} host
 * @param {string} key
 * @returns {string | null}
 */
function sessionItem(host, key) {
    try {
        return host.session().getItem(key);
    } catch (error) {
        return null;
    }
}

/**
 * The run the session holds; null without one, and a stored run that does not parse is forgotten
 *
 * @param {CheckHost} host
 * @returns {RunState | null}
 */
function storedRun(host) {
    const text = sessionItem(host, RUN_KEY);
    if (text === null) {
        return null;
    }
    /** @type {unknown} */
    let raw = null;
    try {
        raw = JSON.parse(text);
    } catch (error) {
        raw = null;
    }
    const token = textOf(raw, 'token');
    const next = textOf(raw, 'next');
    const step = countOf(raw, 'step', MAX_STEPS);
    const steps = countOf(raw, 'steps', MAX_STEPS);
    const settle = countOf(raw, 'settle', MAX_SETTLE);
    const home = textOf(raw, 'home');
    if (token === null || !TOKEN.test(token) || next === null || !STAGE.test(next) || step === null
        || steps === null || settle === null || home === null
    ) {
        forget(host);

        return null;
    }

    return { token: token, next: next, step: step, steps: steps, settle: settle, home: home };
}

/**
 * @param {Agent} agent
 * @returns {void}
 */
function save(agent) {
    const text = JSON.stringify(agent.state);
    store(agent.host, 'session', function (session) {
        session.setItem(RUN_KEY, text);
    });
}

/**
 * Removes the run and the simulated signal from the session
 *
 * @param {CheckHost} host
 * @returns {void}
 */
function forget(host) {
    store(host, 'session', function (session) {
        session.removeItem(RUN_KEY);
        session.removeItem(SIGNAL_KEY);
    });
}

/**
 * The run of this page: a new one when the address carries a token, which leaves the address; otherwise the one the
 * session holds
 *
 * @param {CheckHost} host
 * @returns {RunState | null}
 */
function begin(host) {
    const address = host.address();
    const at = address.indexOf('#');
    if (at === -1 || !address.startsWith(FRAGMENT, at)) {
        return storedRun(host);
    }
    host.replaceAddress(address.slice(0, at));
    const token = address.slice(at + FRAGMENT.length);
    forget(host);
    if (!TOKEN.test(token)) {
        return null;
    }

    return { token: token, next: 'start', step: 0, steps: 0, settle: SETTLE, home: '' };
}

/**
 * @param {CheckHost} host
 * @returns {URL}
 */
function here(host) {
    return new URL(host.address());
}

/**
 * Names fit for a report: no value can hide in one, and the list is capped
 *
 * @param {readonly string[]} names
 * @returns {string[]}
 */
function reportable(names) {
    return names.filter(function (name, index) {
        return name !== '' && name.length <= MAX_NAME && !/[=;,]/.test(name) && names.indexOf(name) === index;
    }).slice(0, MAX_NAMES);
}

/**
 * The names of the cookies the page can read; never their values
 *
 * @param {CheckHost} host
 * @returns {string[]}
 */
function cookieNames(host) {
    return reportable(host.cookies.read().split(';').map(function (pair) {
        const at = pair.indexOf('=');

        return at === -1 ? '' : pair.slice(0, at).trim();
    }));
}

/**
 * The keys a storage holds; none when it cannot be read
 *
 * @param {CheckHost} host
 * @param {StorageName} storage
 * @returns {string[]}
 */
function storageNames(host, storage) {
    /** @type {string[]} */
    const names = [];
    store(host, storage, function (keys) {
        for (let index = 0; index < keys.length; index++) {
            const key = keys.key(index);
            if (key !== null) {
                names.push(key);
            }
        }
    });

    return reportable(names);
}

/**
 * @param {CheckHost} host
 * @returns {Fields}
 */
function inventory(host) {
    return {
        cookies: cookieNames(host),
        local: storageNames(host, 'local'),
        session: storageNames(host, 'session')
    };
}

/**
 * The addresses of the resources of one kind the page loaded, cut to scheme, host and path
 *
 * @param {CheckHost} host
 * @param {string} kind
 * @returns {string[]}
 */
function loadedAddresses(host, kind) {
    /** @type {string[]} */
    const found = [];
    host.resources().forEach(function (entry) {
        if (entry.initiatorType !== kind) {
            return;
        }
        try {
            const url = new URL(entry.name);
            const address = url.origin + url.pathname;
            if ((url.protocol === 'https:' || url.protocol === 'http:') && found.indexOf(address) === -1) {
                found.push(address);
            }
        } catch (error) {
            return;
        }
    });

    return found.slice(0, MAX_ADDRESSES);
}

/**
 * Whether a consent layer is in the page and not hidden
 *
 * @param {CheckHost} host
 * @param {string} layer
 * @returns {boolean}
 */
function showing(host, layer) {
    const element = host.doc.querySelector('[data-cc-layer="' + layer + '"]');

    return element !== null && element.closest('[hidden]') === null;
}

/**
 * The path of the first link of the page's own origin inside its navigation that leads to another page
 *
 * @param {CheckHost} host
 * @returns {string | null}
 */
function navigationLink(host) {
    const page = here(host);
    const links = Array.from(host.doc.querySelectorAll(NAVIGATION_LINKS));
    for (const link of links) {
        try {
            const url = new URL(link.getAttribute('href') ?? '', page);
            if (ofOrigin(url.href, page.origin) && url.pathname !== page.pathname) {
                return url.pathname;
            }
        } catch (error) {
            continue;
        }
    }

    return null;
}

/**
 * What a page shows before or after a choice
 *
 * @param {CheckHost} host
 * @returns {Fields}
 */
function view(host) {
    return {
        ...inventory(host),
        scripts: loadedAddresses(host, 'script'),
        frames: loadedAddresses(host, 'iframe'),
        banner: showing(host, 'banner'),
        notice: showing(host, 'notice')
    };
}

/**
 * @param {ConsentView} consent
 * @returns {Fields}
 */
function consentFields(consent) {
    return { id: consent.id, method: consent.method, revision: consent.revision };
}

/**
 * What a page reports once it settled, by the stage the report carries; a stage reached by an instruction on the
 * page itself (`cleared`, `reject`, `accept`) is not one of them
 *
 * @type {Readonly<Record<string, (agent: Agent) => Fields>>}
 */
const PAGE_REPORTS = Object.freeze({
    start: function () {
        return {};
    },
    inventory: function (agent) {
        return inventory(agent.host);
    },
    before: function (agent) {
        const link = here(agent.host).pathname === agent.state.home ? navigationLink(agent.host) : null;

        return link === null ? view(agent.host) : { ...view(agent.host), nav: link };
    },
    after_reject: function (agent) {
        return view(agent.host);
    },
    gpc: function (agent) {
        return {
            consent: consentFields(agent.host.api.get()),
            banner: showing(agent.host, 'banner'),
            notice: showing(agent.host, 'notice')
        };
    }
});

/**
 * The domains a cookie may be set on from this page: none (host-only), the host, and each parent up to the consent
 * cookie's domain when the host lies within it
 *
 * @param {Agent} agent
 * @returns {(string | null)[]}
 */
function domains(agent) {
    const host = here(agent.host).hostname;
    const top = agent.settings.cookie.domain;
    /** @type {(string | null)[]} */
    const found = [null, host];
    if (top === '' || (host !== top && !host.endsWith('.' + top))) {
        return found;
    }
    let parent = host;
    while (parent !== top) {
        parent = parent.slice(parent.indexOf('.') + 1);
        found.push(parent);
    }

    return found;
}

/**
 * Expires a cookie on every domain and path it may have been set on from this page
 *
 * @param {Agent} agent
 * @param {string} name
 * @param {readonly string[]} paths
 * @returns {void}
 */
function expire(agent, name, paths) {
    domains(agent).forEach(function (domain) {
        paths.forEach(function (path) {
            agent.host.cookies.write(name + '=; expires=' + EXPIRED + '; max-age=0; path=' + path
                + (domain === null ? '' : '; domain=' + domain));
        });
    });
}

/**
 * @param {Agent} agent
 * @returns {string[]}
 */
function pagePaths(agent) {
    const path = here(agent.host).pathname;

    return path === '/' || !COOKIE_PATH.test(path) ? ['/'] : ['/', path];
}

/**
 * @param {Agent} agent
 * @returns {void}
 */
function expireConsent(agent) {
    const cookie = agent.settings.cookie;
    expire(agent, cookie.name, pagePaths(agent).concat(cookie.path === '/' ? [] : [cookie.path]));
}

/**
 * Counts the gated scripts and the gated embeds of the page by category
 *
 * @param {CheckHost} host
 * @returns {{scripts: Record<string, number>, embeds: Record<string, number>}}
 */
function gated(host) {
    /**
     * @param {string} selector
     * @returns {Record<string, number>}
     */
    function count(selector) {
        /** @type {Record<string, number>} */
        const counts = {};
        host.doc.querySelectorAll(selector).forEach(function (element) {
            const category = element.getAttribute('data-consent-category') ?? '';
            counts[category] = (counts[category] ?? 0) + 1;
        });

        return counts;
    }

    return { scripts: count(GATED_SCRIPTS), embeds: count(GATED_EMBEDS) };
}

/**
 * Whether the pending-receipt list still holds the consent id
 *
 * @param {CheckHost} host
 * @param {string} id
 * @returns {boolean}
 */
function pending(host, id) {
    let held = true;
    store(host, 'local', function (local) {
        const text = local.getItem(PENDING_KEY);
        /** @type {unknown} */
        const list = text === null ? [] : JSON.parse(text);
        held = Array.isArray(list) && list.some(function (/** @type {unknown} */ item) {
            return field(item, 'consentId') === id;
        });
    });

    return held;
}

/**
 * Waits for the server to acknowledge the decision's receipt; false when it did not within the limit
 *
 * @param {CheckHost} host
 * @param {string | null} id
 * @returns {Promise<boolean>}
 */
async function receipt(host, id) {
    if (id === null) {
        return false;
    }
    for (let step = 0; step < RECEIPT_STEPS; step++) {
        await host.wait(RECEIPT_STEP);
        if (!pending(host, id)) {
            return true;
        }
    }

    return false;
}

/**
 * Decides through the public API between two counts of the gated markup
 *
 * @param {Agent} agent
 * @param {(api: CookieConsentApi) => void} decide
 * @returns {Promise<Fields>}
 */
async function decision(agent, decide) {
    const host = agent.host;
    const before = gated(host);
    decide(host.api);
    const consent = host.api.get();
    const received = await receipt(host, consent.id);
    await host.wait(agent.state.settle);

    return {
        gated: { before: before, after: gated(host) },
        consent: consentFields(consent),
        receipt: received
    };
}

/**
 * Each instruction by its name; each reads its own fields
 *
 * @type {Readonly<Record<InstructionName, InstructionRun>>}
 */
const INSTRUCTIONS = Object.freeze({
    visit: async function (agent, instruction) {
        const page = here(agent.host);
        const path = textOf(instruction, 'path');
        if (path === null || !path.startsWith('/')) {
            return { error: 'path_refused' };
        }
        let target = null;
        try {
            target = new URL(path, page.origin);
        } catch (error) {
            target = null;
        }
        if (target === null || !ofOrigin(target.href, page.origin)) {
            return { error: 'path_refused' };
        }
        const test = page.searchParams.get(TEST_PARAMETER);
        if (test !== null) {
            target.searchParams.set(TEST_PARAMETER, test);
        }
        target.hash = '';
        agent.host.go(target.href);

        return null;
    },
    clear: async function (agent, instruction) {
        const cookies = namesOf(instruction, 'cookies');
        const local = notOwn(namesOf(instruction, 'local'));
        const session = notOwn(namesOf(instruction, 'session'));
        if (cookies === null || local === null || session === null || !cookies.every(function (name) {
            return COOKIE_NAME.test(name);
        })) {
            return { error: 'invalid_answer' };
        }
        cookies.forEach(function (name) {
            expire(agent, name, pagePaths(agent));
        });
        expireConsent(agent);
        /** @type {[StorageName, string[]][]} */
        const storages = [['local', local], ['session', session]];
        storages.forEach(function ([storage, names]) {
            store(agent.host, storage, function (keys) {
                names.forEach(function (name) {
                    keys.removeItem(name);
                });
            });
        });
        const left = cookieNames(agent.host).concat(
            storageNames(agent.host, 'local'),
            storageNames(agent.host, 'session')
        );

        return {
            survivors: reportable(cookies.concat(local, session).filter(function (name) {
                return left.indexOf(name) !== -1;
            }))
        };
    },
    reject: function (agent) {
        return decision(agent, function (api) {
            api.rejectAll();
        });
    },
    accept: function (agent) {
        return decision(agent, function (api) {
            api.acceptAll();
        });
    },
    simulate_signal: async function (agent) {
        store(agent.host, 'session', function (session) {
            session.setItem(SIGNAL_KEY, '1');
        });
        expireConsent(agent);
        agent.host.reload();

        return null;
    },
    finish: async function (agent) {
        forget(agent.host);
        expireConsent(agent);
        agent.status.show(agent.settings.finished);
        agent.host.close();

        return null;
    }
});

/**
 * @param {unknown} name
 * @returns {name is InstructionName}
 */
function isInstruction(name) {
    return typeof name === 'string' && Object.hasOwn(INSTRUCTIONS, name);
}

/**
 * The server's answer to a report; null when it is not one
 *
 * @param {unknown} raw
 * @returns {Answer | null}
 */
export function parseAnswer(raw) {
    const step = countOf(raw, 'step', MAX_STEPS);
    const steps = countOf(raw, 'steps', MAX_STEPS);
    const next = textOf(raw, 'next');
    const instruction = field(raw, 'instruction');
    const plan = field(raw, 'plan');
    if (step === null || steps === null || next === null || !STAGE.test(next) || !isRecord(instruction)
        || typeof field(instruction, 'do') !== 'string'
    ) {
        return null;
    }
    if (plan === undefined) {
        return { step: step, steps: steps, next: next, instruction: instruction, plan: null };
    }
    const settle = countOf(plan, 'settle', MAX_SETTLE);
    const pages = namesOf(plan, 'pages');
    const home = pages === null ? undefined : pages[0];

    return settle === null || home === undefined || !home.startsWith('/')
        ? null
        : { step: step, steps: steps, next: next, instruction: instruction, plan: { settle: settle, home: home } };
}

/**
 * Posts one report and answers what the server answered; null when the request failed, timed out or was refused,
 * or the answer was no JSON
 *
 * @param {Agent} agent
 * @param {Fields} fields
 * @returns {Promise<{answer: unknown} | null>}
 */
async function report(agent, fields) {
    const head = { stage: agent.state.next, page: here(agent.host).pathname };
    let body = JSON.stringify({ ...head, ...fields });
    if (new TextEncoder().encode(body).length > MAX_BODY) {
        body = JSON.stringify({ ...head, error: 'too_large' });
    }
    try {
        const response = await agent.host.fetch(agent.settings.endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', [TOKEN_HEADER]: agent.state.token },
            body: body,
            signal: agent.host.deadline(DEADLINE)
        });
        if (response.status < 200 || response.status > 299) {
            return null;
        }
        /** @type {unknown} */
        const answer = await response.json();

        return { answer: answer };
    } catch (error) {
        return null;
    }
}

/**
 * Reports and follows the answers until the page leaves or the run ends
 *
 * @param {Agent} agent
 * @param {Fields} first the findings of the first report
 * @returns {Promise<void>}
 */
async function exchange(agent, first) {
    let fields = first;
    let errors = 'error' in fields ? 1 : 0;
    for (;;) {
        const answered = await report(agent, fields);
        if (answered === null) {
            forget(agent.host);
            agent.status.remove();

            return;
        }
        const answer = parseAnswer(answered.answer);
        const name = answer === null ? null : answer.instruction['do'];
        /** @type {Fields | null} */
        let next = null;
        if (answer === null) {
            next = { error: 'invalid_answer' };
        } else {
            agent.state.next = answer.next;
            agent.state.step = answer.step;
            agent.state.steps = answer.steps;
            if (answer.plan !== null) {
                agent.state.settle = answer.plan.settle;
                agent.state.home = answer.plan.home;
            }
            save(agent);
            agent.status.show(stepText(agent));
            if (name !== 'simulate_signal') {
                store(agent.host, 'session', function (session) {
                    session.removeItem(SIGNAL_KEY);
                });
            }
            next = isInstruction(name)
                ? await INSTRUCTIONS[name](agent, answer.instruction)
                : { error: 'unknown_instruction' };
        }
        if (next === null) {
            return;
        }
        errors += 'error' in next ? 1 : 0;
        if (errors > 1) {
            forget(agent.host);
            agent.status.remove();

            return;
        }
        fields = next;
    }
}

/**
 * @param {Agent} agent
 * @returns {string}
 */
function stepText(agent) {
    return agent.settings.step.replace('%1', String(agent.state.step)).replace('%2', String(agent.state.steps));
}

/**
 * The status line: a fixed element whose shadow root keeps the shop's styles out and its own in; drawn on first use
 *
 * @param {Document} doc
 * @returns {{show: (text: string) => void, remove: () => void}}
 */
function statusLine(doc) {
    /** @type {HTMLElement | null} */
    let root = null;
    /** @type {HTMLElement | null} */
    let line = null;

    /**
     * @param {HTMLElement} element
     * @param {Readonly<Record<string, string>>} rules
     * @returns {void}
     */
    function style(element, rules) {
        Object.keys(rules).forEach(function (property) {
            element.style.setProperty(property, rules[property] ?? '', 'important');
        });
    }

    return {
        show: function (text) {
            if (line === null) {
                root = doc.createElement('div');
                root.setAttribute('data-consent-check', '');
                style(root, {
                    position: 'fixed',
                    'inset-block-start': '12px',
                    'inset-inline-start': '50%',
                    transform: 'translateX(-50%)',
                    'z-index': '2147483647',
                    margin: '0',
                    padding: '0'
                });
                line = doc.createElement('p');
                line.setAttribute('role', 'status');
                style(line, {
                    margin: '0',
                    padding: '8px 14px',
                    'border-radius': '8px',
                    background: '#1d1d1b',
                    color: '#ffffff',
                    font: '500 13px/1.4 system-ui, sans-serif',
                    'box-shadow': '0 4px 16px rgba(0, 0, 0, 0.25)'
                });
                root.attachShadow({ mode: 'open' }).append(line);
                (doc.body ?? doc.documentElement).append(root);
            }
            line.textContent = text;
        },
        remove: function () {
            if (root !== null) {
                root.remove();
            }
            root = null;
            line = null;
        }
    };
}

/**
 * Runs the agent on one page: continues or starts the run, reports once the page settled and follows the answers
 *
 * @param {CheckHost} host
 * @param {CheckSettings} settings
 * @returns {Promise<void>}
 */
export async function run(host, settings) {
    const state = begin(host);
    if (state === null) {
        return;
    }
    /** @type {Agent} */
    const agent = { host: host, settings: settings, state: state, status: statusLine(host.doc) };
    save(agent);
    if (state.steps > 0) {
        agent.status.show(stepText(agent));
    }
    await host.loaded();
    await host.wait(state.settle);
    const page = Object.hasOwn(PAGE_REPORTS, state.next) ? PAGE_REPORTS[state.next] : undefined;
    await exchange(agent, page === undefined ? { error: 'unknown_stage' } : page(agent));
}

/**
 * The browser behind the agent: the page's window and document, and the public API
 *
 * @param {CookieConsentApi} api
 * @param {Document} doc
 * @param {Window & typeof globalThis} win
 * @returns {CheckHost}
 */
function hostOf(api, doc, win) {
    return {
        doc: doc,
        api: api,
        address: function () {
            return win.location.href;
        },
        replaceAddress: function (address) {
            win.history.replaceState(win.history.state, '', address);
        },
        go: function (address) {
            win.location.assign(address);
        },
        reload: function () {
            win.location.reload();
        },
        close: function () {
            win.close();
        },
        cookies: {
            read: function () {
                return doc.cookie;
            },
            write: function (text) {
                doc.cookie = text;
            }
        },
        session: function () {
            return win.sessionStorage;
        },
        local: function () {
            return win.localStorage;
        },
        fetch: function (address, request) {
            return win.fetch(address, request);
        },
        deadline: function (milliseconds) {
            return win.AbortSignal.timeout(milliseconds);
        },
        resources: function () {
            return win.performance.getEntriesByType('resource').map(function (entry) {
                /** @type {unknown} */
                const initiator = Reflect.get(entry, 'initiatorType');

                return { name: entry.name, initiatorType: typeof initiator === 'string' ? initiator : '' };
            });
        },
        wait: function (milliseconds) {
            return new Promise(function (resolve) {
                win.setTimeout(resolve, milliseconds);
            });
        },
        loaded: function () {
            return new Promise(function (resolve) {
                if (doc.readyState === 'complete') {
                    resolve();

                    return;
                }
                win.addEventListener('load', function () {
                    resolve();
                }, { once: true });
            });
        }
    };
}

/**
 * Mounts the agent on the document of the context: runs it when the page's settings are a test request's that
 * carry the check
 *
 * @param {UiMountContext} context
 * @returns {Promise<void>}
 */
export default async function mount(context) {
    const doc = context.doc;
    const win = doc.defaultView;
    const element = doc.getElementById(SETTINGS_ID);
    if (win === null || element === null) {
        return;
    }
    /** @type {unknown} */
    let raw = null;
    try {
        raw = JSON.parse(element.textContent ?? '');
    } catch (error) {
        return;
    }
    const settings = parseSettings(raw, win.location.origin);
    if (settings !== null) {
        await run(hostOf(context.api, doc, win), settings);
    }
}
