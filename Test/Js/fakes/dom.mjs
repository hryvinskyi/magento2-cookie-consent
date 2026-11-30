/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The little element tree the gates and the script guard touch: elements with attributes, a local name, the `src`,
 * `type`, `nonce` and `text` properties, children, replacement in place, the nearest matching ancestor, listeners a
 * test fires, and selectors made of tag names, `[name]`, `[name="value"]` and `:not(…)`, joined by commas. The
 * document keeps the cookie store and the elements by id of `FakeDocument`, and writes every element put in place of
 * another into `inserted`, as it was at that moment. Mutation observers are told only what a test hands to
 * `mutate()`, as the parser's records would tell them.
 */
import { FakeDocument } from './document.mjs';

/**
 * @typedef {object} Inserted what a replacement put into the page, as it was when it went in
 * @property {string} tag
 * @property {Record<string, string>} attributes
 * @property {string} nonce
 * @property {string} text
 * @property {FakeElement} element
 */

/**
 * @typedef {{addedNodes: readonly (FakeElement | {nodeType: number})[]}} FakeRecord
 */

/**
 * @typedef {(element: FakeElement, found: RegExpExecArray) => boolean} TokenTest what a selector token asks of an
 *     element, given what its expression found
 */

/** @type {TokenTest} */
function isTag(element, found) {
    return element.tagName === found[0].toUpperCase();
}

/** @type {TokenTest} */
function hasAttribute(element, found) {
    const value = element.getAttribute(found[1] ?? '');

    return value !== null && (found[2] === undefined || value === found[2]);
}

/** @type {TokenTest} */
function isNot(element, found) {
    return !compound(element, found[1] ?? '');
}

/**
 * The selector tokens the fake understands, each with what it asks of an element
 *
 * @type {readonly (readonly [RegExp, TokenTest])[]}
 */
const TOKENS = Object.freeze([
    Object.freeze(/** @type {const} */ ([/^[a-z]+/, isTag])),
    Object.freeze(/** @type {const} */ ([/^\[([a-z-]+)(?:="([^"]*)")?\]/, hasAttribute])),
    Object.freeze(/** @type {const} */ ([/^:not\(([^)]*)\)/, isNot]))
]);

/**
 * @param {FakeElement} element
 * @param {string} text one compound selector
 * @returns {boolean}
 */
function compound(element, text) {
    let rest = text.trim();
    while (rest !== '') {
        /** @type {RegExpExecArray | null} */
        let found = null;
        /** @type {TokenTest | null} */
        let test = null;
        for (const token of TOKENS) {
            found = token[0].exec(rest);
            if (found !== null) {
                test = token[1];
                break;
            }
        }
        if (test === null || found === null) {
            throw new Error('The fake document does not understand the selector ' + text);
        }
        if (!test(element, found)) {
            return false;
        }
        rest = rest.slice(found[0].length);
    }

    return true;
}

/**
 * @param {FakeElement} element
 * @param {string} selector
 * @returns {boolean}
 */
function matches(element, selector) {
    return selector.split(',').some(function (part) {
        return compound(element, part);
    });
}

/**
 * @param {readonly FakeElement[]} children
 * @returns {FakeElement[]} every descendant, in document order
 */
function descendants(children) {
    return children.flatMap(function (child) {
        return [child].concat(descendants(child.children));
    });
}

export class FakeElement {
    /**
     * @param {FakeDom} owner
     * @param {string} tag
     * @param {Record<string, string>} [attributes]
     */
    constructor(owner, tag, attributes = {}) {
        this.owner = owner;
        this.nodeType = 1;
        this.tagName = tag.toUpperCase();
        /** The name as a browser keeps it for an element of an HTML document */
        this.localName = tag.toLowerCase();
        /** @type {Map<string, string>} */
        this.attrs = new Map(Object.entries(attributes));
        /** @type {FakeElement | FakeDom | null} */
        this.parentNode = null;
        /** @type {FakeElement[]} */
        this.children = [];
        this.nonce = '';
        this.text = '';
        /** When set, putting another element in this one's place throws */
        this.refuseReplace = false;
        /** @type {Map<string, (() => void)[]>} */
        this.listeners = new Map();
    }

    get attributes() {
        return Array.from(this.attrs, function (pair) {
            return { name: pair[0], value: pair[1] };
        });
    }

    /**
     * Attribute names are read in lower case, as a browser reads them on an element of an HTML document
     *
     * @param {string} name
     * @returns {string | null}
     */
    getAttribute(name) {
        return this.attrs.get(name.toLowerCase()) ?? null;
    }

    /**
     * @param {string} name
     * @param {string} value
     * @returns {void}
     */
    setAttribute(name, value) {
        this.attrs.set(name.toLowerCase(), String(value));
    }

    /**
     * @param {string} name
     * @returns {boolean}
     */
    hasAttribute(name) {
        return this.attrs.has(name.toLowerCase());
    }

    /**
     * @param {string} name
     * @returns {void}
     */
    removeAttribute(name) {
        this.attrs.delete(name.toLowerCase());
    }

    /** The address, as the `src` attribute holds it */
    set src(address) {
        this.attrs.set('src', String(address));
    }

    get src() {
        return this.attrs.get('src') ?? '';
    }

    /** The type, as the `type` attribute holds it */
    set type(value) {
        this.attrs.set('type', String(value));
    }

    get type() {
        return this.attrs.get('type') ?? '';
    }

    /** The address set through `href`, as an anchor reads it against the document's base */
    set href(address) {
        this.attrs.set('href', address);
    }

    get href() {
        return this.attrs.get('href') ?? '';
    }

    get protocol() {
        try {
            return new URL(this.href, this.owner.baseURI).protocol;
        } catch {
            return ':';
        }
    }

    get isConnected() {
        /** @type {FakeElement | FakeDom | null} */
        let node = this.parentNode;
        while (node instanceof FakeElement) {
            node = node.parentNode;
        }

        return node === this.owner;
    }

    /**
     * @param {...FakeElement} children
     * @returns {FakeElement} this element
     */
    append(...children) {
        children.forEach((child) => {
            child.parentNode = this;
            this.children.push(child);
        });

        return this;
    }

    /**
     * @param {string} selector
     * @returns {boolean}
     */
    matches(selector) {
        return matches(this, selector);
    }

    /**
     * This element or its nearest ancestor that matches the selector
     *
     * @param {string} selector
     * @returns {FakeElement | null}
     */
    closest(selector) {
        /** @type {FakeElement | FakeDom | null} */
        let node = this;
        while (node instanceof FakeElement) {
            if (node.matches(selector)) {
                return node;
            }
            node = node.parentNode;
        }

        return null;
    }

    /**
     * @param {string} selector
     * @returns {FakeElement[]}
     */
    querySelectorAll(selector) {
        return descendants(this.children).filter(function (element) {
            return element.matches(selector);
        });
    }

    /**
     * Puts the element in this one's place; does nothing when this one has no parent, as a browser does
     *
     * @param {FakeElement} element
     * @returns {void}
     */
    replaceWith(element) {
        const parent = this.parentNode;
        if (!(parent instanceof FakeElement)) {
            return;
        }
        if (this.refuseReplace) {
            throw new Error('replacement refused');
        }
        parent.children[parent.children.indexOf(this)] = element;
        element.parentNode = parent;
        this.parentNode = null;
        this.owner.inserted.push({
            tag: element.tagName,
            attributes: Object.fromEntries(element.attrs),
            nonce: element.nonce,
            text: element.text,
            element: element
        });
    }

    /**
     * @param {string} type
     * @param {() => void} listener
     * @returns {void}
     */
    addEventListener(type, listener) {
        this.listeners.set(type, (this.listeners.get(type) ?? []).concat([listener]));
    }

    /**
     * Fires an event at the element, as the browser does when a script loads or fails
     *
     * @param {string} type
     * @returns {void}
     */
    fire(type) {
        (this.listeners.get(type) ?? []).forEach(function (listener) {
            listener();
        });
    }
}

/** A document with an element tree under `<html>`, with `<head>` and `<body>` */
export class FakeDom extends FakeDocument {
    /**
     * @param {ConstructorParameters<typeof FakeDocument>[0]} [options]
     */
    constructor(options = {}) {
        super(options);
        this.baseURI = 'https://' + this.location.hostname + '/page';
        /** @type {Inserted[]} */
        this.inserted = [];
        /** @type {((records: FakeRecord[]) => void)[]} */
        this.observers = [];
        /** @type {[unknown, unknown][]} what each observer was asked to watch, and how */
        this.observed = [];
        this.documentElement = new FakeElement(this, 'html');
        this.documentElement.parentNode = this;
        this.head = this.element('head');
        this.body = this.element('body');
        this.documentElement.append(this.head, this.body);
    }

    /**
     * @param {string} tag
     * @returns {FakeElement}
     */
    createElement(tag) {
        return new FakeElement(this, tag);
    }

    /**
     * An element for a test to place, with its attributes and, for a script, its nonce and text properties
     *
     * @param {string} tag
     * @param {Record<string, string>} [attributes]
     * @param {{nonce?: string, text?: string}} [properties]
     * @returns {FakeElement}
     */
    element(tag, attributes = {}, properties = {}) {
        const made = new FakeElement(this, tag, attributes);
        made.nonce = properties.nonce ?? '';
        made.text = properties.text ?? '';

        return made;
    }

    /**
     * @override
     * @param {string} selector
     * @returns {FakeElement[]}
     */
    querySelectorAll(selector) {
        return [this.documentElement].concat(this.documentElement.querySelectorAll(selector)).filter(
            function (element) {
                return element.matches(selector);
            }
        );
    }

    /**
     * Tells every observer that these nodes were added, in one record each
     *
     * @param {readonly (FakeElement | {nodeType: number})[]} nodes
     * @returns {void}
     */
    mutate(nodes) {
        /** @type {FakeRecord[]} */
        const records = nodes.map(function (node) {
            return { addedNodes: [node] };
        });
        this.observers.forEach(function (observer) {
            observer(records);
        });
    }

    /**
     * Tells every observer about records that added nothing, as a removal would
     *
     * @returns {void}
     */
    mutateWithoutAdditions() {
        this.observers.forEach(function (observer) {
            observer([{ addedNodes: [] }]);
        });
    }

    /**
     * The window members the gates reach: a mutation observer that registers with this document
     *
     * @returns {{MutationObserver: new (callback: (records: FakeRecord[]) => void) => {
     *     observe: (target: unknown, options: unknown) => void}}}
     */
    observerWindow() {
        const dom = this;

        return {
            MutationObserver: class {
                /**
                 * @param {(records: FakeRecord[]) => void} callback
                 */
                constructor(callback) {
                    this.callback = callback;
                }

                /**
                 * @param {unknown} target
                 * @param {unknown} options
                 * @returns {void}
                 */
                observe(target, options) {
                    dom.observed.push([target, options]);
                    dom.observers.push(this.callback);
                }
            }
        };
    }
}
