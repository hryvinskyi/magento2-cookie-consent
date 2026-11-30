/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The composition root: the last file of the runtime closure and the only one that runs when it is parsed. It
 * reads the page's settings, calls every part's factory once with that part's ports and settings slice, and boots
 * the kernel.
 *
 * Fail closed for gates, open for the page: without settings that parse, or without a required part, it logs one
 * line and does nothing more, so gated scripts stay gated and the page works. A known optional part that is
 * absent is replaced by a port that does nothing; one that throws is logged and replaced the same way; any other
 * part is an extension, logged and skipped when it throws. `pattern` and `rule` are libraries the page carries
 * only for the parts that need them: a part whose library is missing is not made, and the page still boots.
 *
 * The console log stays silent until the settings parsed and turned it on. Every part that reports to the store is
 * told whether the page view is a test request through what it is handed, never through a global.
 */
(function () {
    'use strict';

    const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
    const REQUIRED = Object.freeze([
        'config', 'consent', 'logger', 'clock', 'id', 'cookie-jar', 'page', 'signals', 'pending-receipts', 'kernel'
    ]);
    const KNOWN = Object.freeze(REQUIRED.concat([
        'pattern', 'rule', 'sweep', 'gates', 'ui-loader', 'receipt', 'api', 'observer', 'guard-cookie', 'guard-script'
    ]));

    /** @type {readonly BrowserKind[]} */
    const BROWSER_KINDS = Object.freeze(['cookie', 'local_storage', 'session_storage']);
    const win = window;
    const doc = document;
    const nothing = function () {};

    /**
     * Silent until the logger part is made
     *
     * @type {Logger}
     */
    let logger = Object.freeze({ info: nothing, warn: nothing, error: nothing });

    /**
     * Makes an optional part; an absent one, or one whose factory throws, is replaced by what stands in for it
     *
     * @template F, T
     * @param {string} code
     * @param {F | undefined} factory
     * @param {(factory: F) => T} create
     * @param {T} absent
     * @returns {T}
     */
    function optional(code, factory, create, absent) {
        if (factory === undefined) {
            return absent;
        }
        try {
            return create(factory);
        } catch (error) {
            logger.error('Part ' + code + ' failed', error);

            return absent;
        }
    }

    /**
     * Makes an optional part that needs a library; without the library the part is not made, with one warning
     *
     * @template F, L, T
     * @param {string} code
     * @param {F | undefined} factory
     * @param {string} name the library's part code
     * @param {L | null} library
     * @param {(factory: F, library: L) => T} create
     * @param {T} absent
     * @returns {T}
     */
    function needing(code, factory, name, library, create, absent) {
        if (factory === undefined) {
            return absent;
        }
        if (library === null) {
            logger.warn('Part ' + code + ' needs part ' + name + ', which is not in the page');

            return absent;
        }
        const given = library;

        return optional(code, factory, function (make) {
            return create(make, given);
        }, absent);
    }

    /**
     * @param {unknown} kind
     * @returns {kind is BrowserKind}
     */
    function isBrowserKind(kind) {
        return BROWSER_KINDS.some(function (known) {
            return known === kind;
        });
    }

    /**
     * @param {unknown} value
     * @returns {DeclaredTracker | null}
     */
    function tracker(value) {
        if (!Array.isArray(value) || value.length !== 3) {
            return null;
        }
        /** @type {readonly unknown[]} */
        const items = value;
        const pattern = items[0];
        const kind = items[1];
        const category = items[2];

        return typeof pattern === 'string' && isBrowserKind(kind) && typeof category === 'string'
            ? Object.freeze(/** @type {const} */ ([pattern, kind, category]))
            : null;
    }

    /**
     * @param {DeclaredTracker | null} value
     * @returns {value is DeclaredTracker}
     */
    function isTracker(value) {
        return value !== null;
    }

    /**
     * The page's declared trackers from the `pattern` part's slice; a slice that is not exactly a list of
     * `[pattern, kind, categoryCode]` triples is read as no tracker at all
     *
     * @param {unknown} slice
     * @returns {readonly DeclaredTracker[]}
     */
    function trackers(slice) {
        /** @type {readonly unknown[]} */
        const items = Array.isArray(slice) ? slice : [null];
        const found = items.map(tracker).filter(isTracker);
        if (found.length === items.length) {
            return found;
        }
        logger.warn('The declared trackers are not a list of [pattern, kind, category]; none is declared');

        return [];
    }

    /**
     * @param {unknown} value
     * @returns {value is ExtensionFactory}
     */
    function isFactory(value) {
        return typeof value === 'function';
    }

    /**
     * Wires every part and answers the kernel; throws when a required part or the settings are missing
     *
     * @returns {Kernel}
     */
    function wire() {
        logger = parts.logger({ console: win.console, log: false });
        const missing = REQUIRED.filter(function (code) {
            return typeof parts[code] !== 'function';
        });
        if (missing.length > 0) {
            throw new Error('Required parts are missing: ' + missing.join(', '));
        }

        const element = doc.getElementById(SETTINGS_ID);
        if (element === null) {
            throw new Error('The settings element is missing');
        }
        const consent = parts.consent();
        /** @type {unknown} */
        const raw = JSON.parse(element.textContent || '');
        const parsed = parts.config({ consent: consent }).parse(raw, { origins: [win.location.origin] });
        if (!parsed.ok) {
            throw new Error('The settings are refused at ' + parsed.reason);
        }

        const config = parsed.config;
        logger = parts.logger({ console: win.console, log: config.log });
        const slices = config.parts;
        const clock = parts.clock({ date: Date });
        const cookieJar = parts['cookie-jar']({ doc: doc, attributes: config.cookie });
        const page = parts.page({ win: win, doc: doc, test: config.test });
        const signals = parts.signals({ logger: logger });
        const pattern = optional('pattern', parts.pattern, function (create) {
            return create();
        }, null);
        const rule = optional('rule', parts.rule, function (create) {
            return create();
        }, null);
        const declared = pattern === null ? null : pattern.matcher(trackers(slices['pattern']));
        const pending = parts['pending-receipts']({
            storage: function () {
                return win.localStorage;
            },
            logger: logger,
            sources: consent
        });

        /** @type {Sweeper} */
        const sweeper = needing('sweep', parts.sweep, 'pattern', declared, function (create, matcher) {
            return create({
                cookieJar: cookieJar,
                storages: {
                    local_storage: function () {
                        return win.localStorage;
                    },
                    session_storage: function () {
                        return win.sessionStorage;
                    }
                },
                declared: matcher,
                logger: logger
            });
        }, { sweep: nothing });
        /** @type {UiLoader} */
        const ui = optional('ui-loader', parts['ui-loader'], function (create) {
            return create({
                doc: doc,
                win: win,
                logger: logger,
                ui: config.ui,
                load: function (address) {
                    return import(address);
                }
            });
        }, {
            banner: nothing, preferences: nothing, declaration: nothing, embed: nothing, trigger: nothing, check: nothing
        });
        /** @type {GateController} */
        const gates = optional('gates', parts.gates, function (create) {
            return create({ doc: doc, win: win, logger: logger, slice: slices['gates'], ui: ui });
        }, {
            apply: nothing,
            hasRun: function () {
                return false;
            }
        });
        /** @type {Outbox} */
        const outbox = optional('receipt', parts.receipt, function (create) {
            return create({
                win: win,
                logger: logger,
                clock: clock,
                pending: pending,
                endpoint: config.endpoints.decisions
            });
        }, { enqueue: nothing, sync: nothing });
        /**
         * The public API publishes the consent and needs the kernel to do it, so the kernel publishes through
         * this forwarder, which reaches the API once it is made; it is made before the kernel boots
         *
         * @type {Publisher | null}
         */
        let api = null;
        const kernel = parts.kernel({
            consent: consent,
            policy: config,
            settings: config,
            cookieJar: cookieJar,
            clock: clock,
            ids: parts.id({ crypto: win.crypto }),
            page: page,
            signals: signals,
            gates: gates,
            sweeper: sweeper,
            publisher: {
                ready: function (view) {
                    if (api !== null) {
                        api.ready(view);
                    }
                },
                changed: function (view) {
                    if (api !== null) {
                        api.changed(view);
                    }
                }
            },
            outbox: outbox,
            ui: ui,
            logger: logger
        });

        /**
         * Made after the kernel, so it reads the consent in force from it; it reads only from idle tasks, which run
         * after the kernel booted
         *
         * @type {ObservationReporter}
         */
        const observer = needing('observer', parts.observer, 'pattern', declared, function (create, matcher) {
            return create({
                win: win,
                doc: doc,
                logger: logger,
                page: page,
                declared: matcher,
                endpoint: config.endpoints.observations,
                slice: slices['observer'],
                consent: kernel.current
            });
        }, { report: nothing });

        api = optional('api', parts.api, function (create) {
            return create({
                win: win,
                doc: doc,
                logger: logger,
                kernel: kernel,
                ui: ui,
                policy: config,
                sources: consent
            });
        }, null);
        needing('guard-cookie', parts['guard-cookie'], 'pattern', declared, function (create, matcher) {
            create({
                doc: doc,
                win: win,
                logger: logger,
                kernel: kernel,
                declared: matcher,
                slice: slices['guard-cookie'],
                report: observer.report
            });
        }, undefined);
        needing('guard-script', parts['guard-script'], 'rule', rule, function (create, library) {
            create({
                doc: doc,
                win: win,
                logger: logger,
                kernel: kernel,
                rule: library,
                slice: slices['guard-script']
            });
        }, undefined);
        const registry = Object.freeze({ register: signals.register });
        const reader = Object.freeze({ current: kernel.current, allows: kernel.allows, subscribe: kernel.subscribe });
        Object.keys(parts).forEach(function (code) {
            const factory = parts[code];
            if (KNOWN.indexOf(code) === -1 && isFactory(factory)) {
                optional(code, factory, function (create) {
                    create({
                        settings: slices[code],
                        signals: registry,
                        consent: reader,
                        policy: config,
                        logger: logger,
                        win: win,
                        doc: doc,
                        test: config.test
                    });
                }, undefined);
            }
        });

        return kernel;
    }

    try {
        wire().boot();
    } catch (error) {
        logger.error('The consent runtime did not start', error);
    }
})();
