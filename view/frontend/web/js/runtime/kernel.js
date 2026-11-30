/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The consent runtime's use cases: boot the page, submit a visitor's decision, follow a decision made in another
 * tab. It reaches the page only through the ports it is given, and every call into a port is isolated: a port
 * that throws is logged and the next step still runs, so a broken signal never keeps a gate closed or a cookie
 * unwritten.
 *
 * The console log hears how the page booted and each decision's method, codes and source; never an id.
 */
parts['kernel'] = function (deps) {
    'use strict';

    const consent = deps.consent;
    const policy = deps.policy;
    const settings = deps.settings;
    const NO_COOKIE = consent.decode(null);

    /** How many characters of the page's path a receipt keeps */
    const MAX_PAGE = 255;

    /** Whether a decided visitor's boot asks for the trigger, by the store's trigger style */
    const TRIGGER_AT_BOOT = Object.freeze({ float: true, footer: false });

    /** @type {((consent: ConsentView) => void)[]} */
    let listeners = [];
    let booted = false;

    /** Until boot has asked the browser, a privacy signal is assumed: only the essential category is allowed */
    let signal = true;
    let view = viewOf(NO_COOKIE, 0);

    /**
     * The id of the consent a renewal asks the visitor to renew: the next decision replaces it, and no view shows it
     *
     * @type {string | null}
     */
    let stale = null;

    /**
     * Runs one step; a step that throws is logged and answers the fallback
     *
     * @template T
     * @param {string} step
     * @param {() => T} task
     * @param {T} fallback
     * @returns {T}
     */
    function attempt(step, task, fallback) {
        try {
            return task();
        } catch (error) {
            deps.logger.error(step + ' failed', error);

            return fallback;
        }
    }

    /**
     * @param {ConsentState} state
     * @param {number} now
     * @returns {ConsentView}
     */
    function viewOf(state, now) {
        const judgement = consent.judge(policy, state, now, signal);

        return Object.freeze({
            ...judgement,
            revision: policy.revision,
            signalApplied: judgement.method === 'gpc',
            renewal: !judgement.decided && state.decided && state.revision < policy.revision
        });
    }

    /**
     * The consent the cookie holds now, and the id of the stale consent when the cookie asks for a renewal; a jar
     * that fails reads as no cookie
     *
     * @param {number} now
     * @returns {{view: ConsentView, stale: string | null}}
     */
    function stored(now) {
        const state = consent.decode(attempt('cookieJar.read', function () {
            return deps.cookieJar.read(settings.cookie.name);
        }, null));
        const found = viewOf(state, now);

        return { view: found, stale: found.renewal && state.decided ? state.id : null };
    }

    /**
     * The id of the consent a decision made now replaces: the one in force, or the stale one a renewal renews
     *
     * @returns {string | null}
     */
    function replaced() {
        return view.decided ? view.id : stale;
    }

    /**
     * Removes what every category the consent refuses declared, not only the ones a change took away: a name
     * written before the visitor decided, or while nothing kept it out, belongs to a category that was never
     * allowed and is still that category's
     *
     * @param {ConsentView} current
     * @returns {void}
     */
    function sweepRefused(current) {
        const refused = policy.categories.map(function (category) {
            return category.code;
        }).filter(function (code) {
            return current.allowed.indexOf(code) === -1;
        });
        if (refused.length > 0) {
            attempt('sweeper.sweep', function () {
                deps.sweeper.sweep(refused);
            }, undefined);
        }
    }

    /**
     * Puts a consent in force and tells everything that follows it; answers the codes the change took away
     *
     * @param {ConsentView} next
     * @returns {readonly string[]}
     */
    function enforce(next) {
        const lost = view.allowed.filter(function (code) {
            return next.allowed.indexOf(code) === -1;
        });
        view = next;
        attempt('signals.tellUpdate', function () {
            deps.signals.tellUpdate(next);
        }, undefined);
        attempt('gates.apply', function () {
            deps.gates.apply(next);
        }, undefined);
        sweepRefused(next);
        listeners.forEach(function (listener) {
            attempt('subscriber', function () {
                listener(next);
            }, undefined);
        });
        attempt('publisher.changed', function () {
            deps.publisher.changed(next);
        }, undefined);

        return lost;
    }

    /**
     * Reloads when the store asks for it and a script of a category the change took away already ran here, so
     * nothing it left in memory keeps working
     *
     * @param {readonly string[]} lost
     * @returns {void}
     */
    function reloadAfter(lost) {
        const ran = attempt('gates.hasRun', function () {
            return lost.some(function (code) {
                return deps.gates.hasRun(code);
            });
        }, false);
        if (settings.reloadOnWithdraw && ran) {
            attempt('page.reload', function () {
                deps.page.reload();
            }, undefined);
        }
    }

    /**
     * Decides and writes the cookie; a refused decision is returned and changes nothing
     *
     * @param {Decision} decision
     * @returns {DecisionResult}
     */
    function decideAndWrite(decision) {
        const result = consent.decide(
            policy,
            decision.method,
            decision.chosen,
            attempt('ids.uuid', function () {
                return deps.ids.uuid();
            }, ''),
            attempt('clock.now', function () {
                return deps.clock.now();
            }, 0)
        );
        if (!result.ok) {
            return result;
        }

        const state = result.state;
        const written = attempt('cookieJar.write', function () {
            return deps.cookieJar.write(settings.cookie.name, consent.encode(state), state.decidedAt + policy.lifetime);
        }, false);
        if (!written) {
            deps.logger.warn('The browser did not keep the consent cookie; the decision holds on this page only');
        }

        return result;
    }

    /**
     * Queues the receipt of a decided state with where it was made; `replacesId` is the consent it replaces, or
     * null. The page is its address's path, cut to the length a receipt keeps; a page that cannot say is empty.
     *
     * @param {DecidedState} state
     * @param {string | null} replacesId
     * @param {ConsentSource} source
     * @returns {void}
     */
    function enqueue(state, replacesId, source) {
        const page = attempt('page.path', function () {
            return deps.page.path().slice(0, MAX_PAGE);
        }, '');
        attempt('outbox.enqueue', function () {
            deps.outbox.enqueue(Object.freeze({
                consentId: state.id,
                replacesId: replacesId,
                method: state.method,
                codes: state.codes,
                revision: state.revision,
                decidedAt: state.decidedAt,
                policyHash: settings.policyHash,
                source: source,
                page: page
            }));
        }, undefined);
    }

    /**
     * Decides, writes the cookie, puts the consent in force, queues the receipt, asks the UI for the trigger and
     * reloads when a withdrawn category already ran; a refused decision changes nothing
     *
     * @param {Decision} decision
     * @returns {SubmitResult}
     */
    function submit(decision) {
        const replacesId = replaced();
        const result = decideAndWrite(decision);
        if (!result.ok) {
            return result;
        }

        stale = null;
        const lost = enforce(viewOf(result.state, result.state.decidedAt));
        enqueue(result.state, replacesId, decision.source);
        deps.logger.info('Decided', {
            method: result.state.method,
            codes: result.state.codes,
            source: decision.source
        });
        attempt('ui.trigger', function () {
            deps.ui.trigger('saved');
        }, undefined);
        reloadAfter(lost);

        return Object.freeze({ ok: true, consent: view });
    }

    /**
     * Follows a decision another tab wrote: applies the cookie's consent when it is another one than the one in
     * force, and asks the UI for what a page booted with it shows, so the page ends as a reload would leave it; the
     * tab that decided wrote the cookie, queued the receipt and showed that the choice was saved
     *
     * @returns {void}
     */
    function resync() {
        attempt('resync', function () {
            const next = stored(deps.clock.now());
            if (next.view.id !== view.id) {
                stale = next.stale;
                const lost = enforce(next.view);
                askAtBoot(false);
                reloadAfter(lost);
            }
        }, undefined);
    }

    /**
     * @returns {void}
     */
    function tellStored() {
        const current = view;
        attempt('signals.tellUpdate', function () {
            deps.signals.tellUpdate(current);
        }, undefined);
    }

    /**
     * Applies the browser's privacy signal as a refusal of everything but the essential category; answers whether
     * the refusal was made
     *
     * @returns {boolean}
     */
    function refuseBySignal() {
        const replacesId = replaced();
        const refusal = decideAndWrite({ method: 'gpc', chosen: [], source: 'signal' });
        if (!refusal.ok) {
            return false;
        }
        view = viewOf(refusal.state, refusal.state.decidedAt);
        stale = null;
        tellStored();
        enqueue(refusal.state, replacesId, 'signal');

        return true;
    }

    /**
     * How the page booted, for the console log
     *
     * @param {boolean} refused whether the privacy signal was just applied
     * @returns {string}
     */
    function bootState(refused) {
        if (refused) {
            return 'signal applied';
        }
        if (view.decided) {
            return 'decided';
        }

        return view.renewal ? 'renewal' : 'undecided';
    }

    /**
     * Asks the UI for what the page shows once booted, or once it follows another tab's decision: the notice in place
     * of the banner right after the privacy signal was applied, the banner while the visitor is undecided, and the
     * trigger of a decided visitor when the store floats it
     *
     * @param {boolean} refused whether the privacy signal was just applied
     * @returns {void}
     */
    function askAtBoot(refused) {
        if (refused || !view.decided) {
            attempt('ui.banner', function () {
                deps.ui.banner(refused ? 'signal' : 'boot');
            }, undefined);

            return;
        }
        if (TRIGGER_AT_BOOT[settings.ui.trigger]) {
            attempt('ui.trigger', function () {
                deps.ui.trigger('boot');
            }, undefined);
        }
    }

    /**
     * Once per page: tells the signals the default and then the stored consent, applies a privacy signal as a
     * refusal under every model, opens the gates, removes what the refused categories declared, publishes the
     * consent as ready, and asks the UI for what the page shows; a test request also asks for the storefront
     * check's agent
     *
     * A refusal applied from the privacy signal is part of booting: its cookie is written, the signals are told
     * and its receipt is queued, but the gates are applied once, with the final consent, and nothing is published
     * as changed, so a page script never sees a change before the consent is ready. A renewal is undecided, so the
     * signal refuses it as well, in place of the stale consent.
     *
     * @returns {void}
     */
    function boot() {
        if (booted) {
            return;
        }
        booted = true;
        signal = settings.privacySignal && attempt('page.privacySignal', function () {
            return deps.page.privacySignal();
        }, false);

        const now = deps.clock.now();
        const found = stored(now);
        view = found.view;
        stale = found.stale;
        attempt('signals.tellDefault', function () {
            deps.signals.tellDefault(viewOf(NO_COOKIE, now));
        }, undefined);
        if (view.decided) {
            tellStored();
        }
        const refused = !view.decided && signal && refuseBySignal();
        attempt('gates.apply', function () {
            deps.gates.apply(view);
        }, undefined);
        sweepRefused(view);
        attempt('publisher.ready', function () {
            deps.publisher.ready(view);
        }, undefined);
        deps.logger.info('Booted: ' + bootState(refused), { method: view.method, allowed: view.allowed });
        askAtBoot(refused);
        if (settings.test) {
            attempt('ui.check', function () {
                deps.ui.check('boot');
            }, undefined);
        }
        attempt('page.whenIdle', function () {
            deps.page.whenIdle(function () {
                attempt('outbox.sync', function () {
                    deps.outbox.sync();
                }, undefined);
            });
        }, undefined);
        attempt('page.onReturn', function () {
            deps.page.onReturn(resync);
        }, undefined);
    }

    /**
     * @param {string} code
     * @returns {boolean}
     */
    function allows(code) {
        return consent.allows(view, policy, code);
    }

    /**
     * @param {(consent: ConsentView) => void} listener
     * @returns {() => void}
     */
    function subscribe(listener) {
        listeners = listeners.concat([listener]);

        return function () {
            listeners = listeners.filter(function (each) {
                return each !== listener;
            });
        };
    }

    return Object.freeze({
        boot: boot,
        submit: submit,
        resync: resync,
        current: function () {
            return view;
        },
        allows: allows,
        subscribe: subscribe
    });
};
