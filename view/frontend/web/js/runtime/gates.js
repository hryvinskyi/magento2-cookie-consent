/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Opens the markup a page holds back until a category is allowed, and closes again the embeds it opened when the
 * category is withdrawn. A gated script is `<script type="text/plain" data-consent-category="<code>">`, with its
 * real type, when it is not a classic script, in `data-consent-type`; a gated embed is any other element with
 * `data-consent-src` and `data-consent-category` and no `src`. The settings slice lists the codes of the policy's
 * categories: markup that names another code never opens.
 *
 * A gated script is replaced by a new script element that carries its attributes, text and nonce, copied as data.
 * Scripts open one at a time in document order, and a classic external one not marked `async` is awaited (`load`
 * or `error`) before the next opens, so an initialiser still finds the library it follows. One mutation observer,
 * for the life of the page, opens gated markup that arrives later. A gated element stays closed unless its
 * category is allowed; a failure with one element is logged and the next is handled.
 *
 * An embed held back is announced to the UI once, so its placeholder can be drawn: a batch of gated markup — the
 * page's at the first consent, each one the observer meets later — that holds back an embed not announced before
 * asks the UI once. The placeholder never opens the embed; only an allowed category does. The console log hears the
 * category of each element held back or opened.
 */
parts['gates'] = function (deps) {
    'use strict';

    const doc = deps.doc;

    /**
     * The document's element factory as it is when this part is made: a script opened here is the one its markup
     * put behind an allowed category, so nothing that later wraps the factory may judge it again
     *
     * @type {(this: Document, tagName: 'script') => HTMLScriptElement}
     */
    const create = doc.createElement;
    const logger = deps.logger;
    const CATEGORY = 'data-consent-category';
    const TYPE = 'data-consent-type';
    const SOURCE = 'data-consent-src';
    const SCRIPT = 'script[type="text/plain"][' + CATEGORY + ']';
    const EMBED = '[' + SOURCE + '][' + CATEGORY + ']:not([src]):not(script)';
    const GATED = SCRIPT + ',' + EMBED;

    /** What an opened script does not take over; the nonce is copied through its property */
    const DROPPED = Object.freeze(['type', 'nonce', CATEGORY, TYPE]);

    /** @type {readonly unknown[]} */
    const slice = Array.isArray(deps.slice) ? deps.slice : [null];
    const known = slice.every(function (code) {
        return typeof code === 'string';
    }) ? slice : null;

    /** The scripts this part inserted: the observer never looks at them */
    const opened = new WeakSet();

    /** @type {Set<string>} */
    const ran = new Set();

    /** @type {Set<string>} */
    const warned = new Set();

    /** The held-back embeds the UI was told about */
    const announced = new WeakSet();

    /** @type {HTMLScriptElement[]} */
    const queue = [];

    /** @type {[Element, string][]} */
    let embeds = [];

    /** @type {readonly string[]} */
    let allowed = [];
    let busy = false;

    if (known === null) {
        logger.warn('The gates settings are not a list of category codes');
    }

    /**
     * The element's category when it may open now; a category the policy does not hold is logged once
     *
     * @param {Element} element
     * @returns {string | null}
     */
    function allowedCode(element) {
        const code = element.getAttribute(CATEGORY) || '';
        if (known !== null && known.indexOf(code) === -1) {
            if (!warned.has(code)) {
                warned.add(code);
                logger.warn('Gated markup names category "' + code + '", which the policy does not hold');
            }

            return null;
        }
        if (allowed.indexOf(code) === -1) {
            logger.info('Held back', code);

            return null;
        }

        return code;
    }

    /**
     * @param {Node} node
     * @returns {node is Element}
     */
    function isElement(node) {
        return node.nodeType === 1;
    }

    /**
     * @param {Element} element
     * @returns {boolean}
     */
    function isGated(element) {
        return element.matches(GATED);
    }

    /**
     * @param {Element} element
     * @returns {element is HTMLScriptElement}
     */
    function isScript(element) {
        return element.matches(SCRIPT);
    }

    /**
     * @param {Element} element
     * @returns {boolean}
     */
    function isEmbed(element) {
        return element.matches(EMBED);
    }

    /**
     * Sets the embed's address when its category is allowed and the address is a web one: an address that would
     * run code in the page stays closed
     *
     * @param {Element} element
     * @returns {void}
     */
    function openEmbed(element) {
        const code = allowedCode(element);
        if (code === null || element.hasAttribute('src')) {
            return;
        }
        try {
            const address = element.getAttribute(SOURCE) || '';
            const link = doc.createElement('a');
            link.href = address;
            if (link.protocol !== 'https:' && link.protocol !== 'http:') {
                logger.warn('A gated embed whose address is not a web address stays closed', address);

                return;
            }
            element.setAttribute('src', address);
            embeds.push([element, code]);
            ran.add(code);
            logger.info('Opened', code);
        } catch (error) {
            logger.error('A gated embed could not be opened', error);
        }
    }

    /**
     * Replaces a gated script with a running copy; a classic external one holds the queue until it is done
     *
     * @param {HTMLScriptElement} gated
     * @param {string} code
     * @returns {void}
     */
    function openScript(gated, code) {
        const script = create.call(doc, 'script');
        const type = gated.getAttribute(TYPE);
        const waits = type === null && gated.hasAttribute('src') && !gated.hasAttribute('async');
        Array.from(gated.attributes).forEach(function (attribute) {
            if (DROPPED.indexOf(attribute.name) === -1) {
                script.setAttribute(attribute.name, attribute.value);
            }
        });
        if (type !== null) {
            script.setAttribute('type', type);
        }
        script.nonce = gated.nonce;
        script.text = gated.text;
        if (waits) {
            script.addEventListener('load', resume);
            script.addEventListener('error', resume);
        }
        opened.add(script);
        gated.replaceWith(script);
        ran.add(code);
        logger.info('Opened', code);
        busy = busy || waits;
    }

    /**
     * Opens the queued scripts in order until one must be awaited; one whose category was withdrawn, or that left
     * the page, while it waited is dropped and stays gated
     *
     * @returns {void}
     */
    function pump() {
        let gated = busy ? undefined : queue.shift();
        while (gated !== undefined) {
            const code = gated.getAttribute(CATEGORY) || '';
            if (gated.isConnected && allowed.indexOf(code) !== -1) {
                try {
                    openScript(gated, code);
                } catch (error) {
                    logger.error('A gated script could not be opened', error);
                }
            }
            gated = busy ? undefined : queue.shift();
        }
    }

    /**
     * @returns {void}
     */
    function resume() {
        busy = false;
        pump();
    }

    /**
     * Opens the allowed embeds among the elements and queues the allowed scripts, in the order given; asks the UI
     * once for the placeholders when it holds back an embed it did not announce before
     *
     * @param {readonly Element[]} elements gated elements in document order
     * @returns {void}
     */
    function take(elements) {
        let fresh = false;
        elements.filter(isEmbed).forEach(function (element) {
            openEmbed(element);
            if (!element.hasAttribute('src') && !announced.has(element)) {
                announced.add(element);
                fresh = true;
            }
        });
        elements.filter(isScript).forEach(function (gated) {
            if (allowedCode(gated) !== null && queue.indexOf(gated) === -1) {
                queue.push(gated);
            }
        });
        if (fresh) {
            try {
                deps.ui.embed('embeds');
            } catch (error) {
                logger.error('The UI could not be asked for the placeholders of held embeds', error);
            }
        }
        pump();
    }

    new deps.win.MutationObserver(function (records) {
        /** @type {Element[]} */
        const found = [];
        records.forEach(function (record) {
            record.addedNodes.forEach(function (node) {
                if (isElement(node) && !opened.has(node)) {
                    found.push(...[node].filter(isGated), ...Array.from(node.querySelectorAll(GATED)));
                }
            });
        });
        if (found.length > 0) {
            take(found);
        }
    }).observe(doc, { childList: true, subtree: true });

    return Object.freeze({
        apply: function (/** @type {ConsentView} */ consent) {
            allowed = consent.allowed;
            embeds = embeds.filter(function (pair) {
                if (allowed.indexOf(pair[1]) !== -1) {
                    return true;
                }
                try {
                    pair[0].removeAttribute('src');
                } catch (error) {
                    logger.error('A gated embed could not be closed', error);
                }

                return false;
            });
            take(Array.from(doc.querySelectorAll(GATED)));
        },
        hasRun: function (/** @type {string} */ categoryCode) {
            return ran.has(categoryCode);
        }
    });
};
