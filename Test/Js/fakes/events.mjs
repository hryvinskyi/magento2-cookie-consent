/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The fake element tree with events: listeners that receive the event, events dispatched on the document and
 * written into `dispatched`, a click on an element that reaches the document's listeners as the bubbling would,
 * and the window members that make events and recognise elements.
 */
import { FakeDom, FakeElement } from './dom.mjs';

export class FakeEvent {
    /**
     * @param {string} type
     * @param {{detail?: unknown, target?: unknown}} [init]
     */
    constructor(type, init = {}) {
        this.type = type;
        this.detail = init.detail;
        this.target = init.target ?? null;
        this.defaultPrevented = false;
    }

    /**
     * @returns {void}
     */
    preventDefault() {
        this.defaultPrevented = true;
    }
}

export class EventDom extends FakeDom {
    /**
     * @param {ConstructorParameters<typeof FakeDom>[0]} [options]
     */
    constructor(options = {}) {
        super(options);
        /** @type {Map<string, ((event: FakeEvent) => void)[]>} */
        this.handlers = new Map();
        /** @type {FakeEvent[]} every event dispatched on the document, in order */
        this.dispatched = [];
    }

    /**
     * @override
     * @param {string} type
     * @param {(event: FakeEvent) => void} listener
     * @returns {void}
     */
    addEventListener(type, listener) {
        this.handlers.set(type, (this.handlers.get(type) ?? []).concat([listener]));
    }

    /**
     * @param {FakeEvent} event
     * @returns {boolean}
     */
    dispatchEvent(event) {
        this.dispatched.push(event);
        (this.handlers.get(event.type) ?? []).forEach(function (listener) {
            listener(event);
        });

        return !event.defaultPrevented;
    }

    /**
     * A click on the target, as the document's listeners see it once it has bubbled up
     *
     * @param {unknown} target
     * @returns {FakeEvent}
     */
    click(target) {
        const event = new FakeEvent('click', { target: target });
        (this.handlers.get('click') ?? []).forEach(function (listener) {
            listener(event);
        });

        return event;
    }

    /**
     * The window members the public API reaches: event and element constructors
     *
     * @returns {{CustomEvent: typeof FakeEvent, Element: typeof FakeElement}}
     */
    eventWindow() {
        return { CustomEvent: FakeEvent, Element: FakeElement };
    }
}
