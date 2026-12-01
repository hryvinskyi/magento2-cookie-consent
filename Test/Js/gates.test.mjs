/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The gates part, loaded through the isolating loader over a fake element tree: what opens, in which order, with
 * which attributes and nonce, what closes again, and what arrives later. The last group runs it inside the
 * assembled runtime, where the composition root makes it and the kernel applies the stored consent.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { assemble, REQUIRED_PARTS, runAssembled } from './assemble.mjs';
import { recordingLogger } from './fakes/console.mjs';
import { FakeDom } from './fakes/dom.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { loadPart } from './load-part.mjs';
import { load, map, plain } from './vectors.mjs';

/** The codes of the policy's categories, as the settings slice lists them */
const CODES = Object.freeze(['necessary', 'preferences', 'statistics', 'marketing']);

/**
 * A consent in force that allows the given codes
 *
 * @param {readonly string[]} allowed
 * @returns {ConsentView}
 */
function view(allowed) {
    return Object.freeze({
        decided: true,
        allowed: Object.freeze(allowed.slice()),
        id: '0a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d',
        method: 'custom',
        decidedAt: 1794531600,
        revision: 7,
        signalApplied: false,
        renewal: false
    });
}

/**
 * The gates over a page the given function fills, with a UI that records what it is asked for, or throws
 *
 * @param {(dom: FakeDom) => void} fill
 * @param {unknown} [slice]
 * @param {{brokenUi?: boolean}} [options]
 */
function gatesOver(fill, slice = CODES, options = {}) {
    const dom = new FakeDom();
    fill(dom);
    const logger = recordingLogger();
    /** @type {UiCause[]} */
    const asked = [];
    const gates = loadPart('gates')({
        doc: dom,
        win: dom.observerWindow(),
        logger: logger,
        slice: slice,
        ui: {
            embed: function (cause) {
                asked.push(cause);
                if (options.brokenUi === true) {
                    throw new Error('broken UI');
                }
            }
        }
    });

    return { dom: dom, gates: gates, logger: logger, asked: asked };
}

/**
 * A gated script with an id, in the given category
 *
 * @param {FakeDom} dom
 * @param {string} id
 * @param {string} category
 * @param {Record<string, string>} [attributes]
 * @param {string} [text]
 */
function gatedScript(dom, id, category, attributes = {}, text = '') {
    return dom.element('script', {
        id: id,
        type: 'text/plain',
        'data-consent-category': category,
        ...attributes
    }, { text: text });
}

/**
 * A gated frame with an id, in the given category
 *
 * @param {FakeDom} dom
 * @param {string} id
 * @param {string} category
 * @param {string} [address]
 */
function gatedFrame(dom, id, category, address = 'https://video.example/embed/' + id) {
    return dom.element('iframe', { id: id, 'data-consent-src': address, 'data-consent-category': category });
}

/**
 * The ids of what was put into the page, in order
 *
 * @param {FakeDom} dom
 * @returns {(string | undefined)[]}
 */
function insertedIds(dom) {
    return dom.inserted.map(function (entry) {
        return entry.attributes['id'];
    });
}

/**
 * The element put into the page with the given id
 *
 * @param {FakeDom} dom
 * @param {string} id
 */
function insertedElement(dom, id) {
    const found = dom.inserted.find(function (entry) {
        return entry.attributes['id'] === id;
    });
    if (found === undefined) {
        throw new Error('Nothing with id ' + id + ' was inserted');
    }

    return found.element;
}

describe('gates part', function () {
    it('watches the whole document for additions from the moment it is made', function () {
        const made = gatesOver(function () {});

        assert.equal(made.dom.observed.length, 1);
        assert.equal(made.dom.observed[0]?.[0], made.dom);
        assert.deepEqual(plain(made.dom.observed[0]?.[1]), { childList: true, subtree: true });
        assert.deepEqual(made.logger.lines, []);
    });

    it('opens nothing whose category is not allowed', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(
                gatedScript(dom, 'a', 'statistics', {}, 'track()'),
                gatedScript(dom, 'b', 'marketing', { src: 'https://cdn.example/tag.js' }),
                gatedFrame(dom, 'c', 'marketing')
            );
        });
        made.gates.apply(view(['necessary']));

        assert.deepEqual(made.dom.inserted, []);
        assert.equal(made.dom.body.children[2]?.hasAttribute('src'), false);
        assert.equal(made.gates.hasRun('statistics'), false);
        assert.equal(made.gates.hasRun('marketing'), false);
        assert.deepEqual(made.logger.lines, []);
    });

    it('never opens a category the policy does not hold, even when a consent names it, and logs it once', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(gatedScript(dom, 'a', 'ads', {}, 'ad()'), gatedFrame(dom, 'b', 'ads'));
        });
        made.gates.apply(view(CODES.concat(['ads'])));
        made.gates.apply(view(CODES.concat(['ads'])));
        const late = gatedScript(made.dom, 'c', 'ads');
        made.dom.body.append(late);
        made.dom.mutate([late]);

        assert.deepEqual(made.dom.inserted, []);
        assert.equal(made.dom.body.children[1]?.hasAttribute('src'), false);
        assert.equal(made.gates.hasRun('ads'), false);
        assert.equal(made.logger.lines.length, 1);
        assert.equal(made.logger.lines[0]?.[0], 'warn');
        assert.match(made.logger.lines[0]?.[1] ?? '', /"ads"/);
    });

    it('replaces a gated inline script in place with a real one: its text, attributes and nonce', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(
                dom.element('div', { id: 'before' }),
                dom.element('script', {
                    id: 'init',
                    type: 'text/plain',
                    'data-consent-category': 'statistics',
                    nonce: '',
                    crossorigin: 'anonymous',
                    'data-role': 'tracker'
                }, { nonce: 'r4nd0m', text: 'window.init("a < b");' }),
                dom.element('div', { id: 'after' })
            );
        });
        made.gates.apply(view(['necessary', 'statistics']));

        assert.deepEqual(made.dom.inserted.map(function (entry) {
            return [entry.tag, entry.attributes, entry.nonce, entry.text];
        }), [[
            'SCRIPT',
            { id: 'init', crossorigin: 'anonymous', 'data-role': 'tracker' },
            'r4nd0m',
            'window.init("a < b");'
        ]]);
        assert.deepEqual(made.dom.body.children.map(function (child) {
            return child.getAttribute('id');
        }), ['before', 'init', 'after']);
        assert.equal(made.dom.body.children[1], insertedElement(made.dom, 'init'));
    });

    it('gives a script the real type its gate kept, and does not wait for a module', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(
                gatedScript(dom, 'module', 'marketing', {
                    'data-consent-type': 'module',
                    src: 'https://cdn.example/app.mjs'
                }),
                gatedScript(dom, 'next', 'marketing', {}, 'next()')
            );
        });
        made.gates.apply(view(['necessary', 'marketing']));

        assert.deepEqual(insertedIds(made.dom), ['module', 'next']);
        assert.deepEqual(made.dom.inserted[0]?.attributes, {
            id: 'module',
            src: 'https://cdn.example/app.mjs',
            type: 'module'
        });
        assert.equal(made.dom.inserted[1]?.attributes['type'], undefined);
    });

    ['load', 'error'].forEach(function (event) {
        it('opens the inline script after a classic external one only once that fired ' + event, function () {
            const made = gatesOver(function (dom) {
                dom.body.append(
                    gatedScript(dom, 'first', 'marketing', {}, 'first()'),
                    gatedScript(dom, 'library', 'marketing', { src: 'https://cdn.example/lib.js', defer: '' }),
                    gatedScript(dom, 'init', 'marketing', {}, 'lib.init()')
                );
            });
            made.gates.apply(view(['necessary', 'marketing']));

            assert.deepEqual(insertedIds(made.dom), ['first', 'library']);

            insertedElement(made.dom, 'library').fire(event);

            assert.deepEqual(insertedIds(made.dom), ['first', 'library', 'init']);
            assert.deepEqual(made.logger.lines, []);
        });
    });

    it('does not wait for an external script marked async', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(
                gatedScript(dom, 'first', 'marketing', {}, 'first()'),
                gatedScript(dom, 'beacon', 'marketing', { src: 'https://cdn.example/beacon.js', async: '' }),
                gatedScript(dom, 'last', 'marketing', {}, 'last()')
            );
        });
        made.gates.apply(view(['necessary', 'marketing']));

        assert.deepEqual(insertedIds(made.dom), ['first', 'beacon', 'last']);
        assert.equal(made.dom.inserted[1]?.attributes['async'], '');
    });

    it('keeps document order across two categories allowed at once', function () {
        const made = gatesOver(function (dom) {
            dom.head.append(gatedScript(dom, 'm1', 'marketing', { src: 'https://cdn.example/m.js' }));
            dom.body.append(
                gatedScript(dom, 's1', 'statistics', {}, 's1()'),
                dom.element('div', {}).append(gatedScript(dom, 'm2', 'marketing', {}, 'm2()')),
                gatedScript(dom, 's2', 'statistics', { src: 'https://cdn.example/s.js' }),
                gatedScript(dom, 'm3', 'marketing', {}, 'm3()')
            );
        });
        made.gates.apply(view(['necessary', 'statistics', 'marketing']));

        assert.deepEqual(insertedIds(made.dom), ['m1']);

        insertedElement(made.dom, 'm1').fire('load');

        assert.deepEqual(insertedIds(made.dom), ['m1', 's1', 'm2', 's2']);

        insertedElement(made.dom, 's2').fire('load');

        assert.deepEqual(insertedIds(made.dom), ['m1', 's1', 'm2', 's2', 'm3']);
    });

    it('opens an embed, closes it when its category is withdrawn, and opens it again', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(
                gatedFrame(dom, 'video', 'marketing'),
                dom.element('img', { 'data-consent-src': '/pixel.gif', 'data-consent-category': 'statistics' })
            );
        });
        const frame = made.dom.body.children[0];
        const pixel = made.dom.body.children[1];

        made.gates.apply(view(['necessary', 'statistics', 'marketing']));

        assert.equal(frame?.getAttribute('src'), 'https://video.example/embed/video');
        assert.equal(pixel?.getAttribute('src'), '/pixel.gif');

        made.gates.apply(view(['necessary', 'statistics']));

        assert.equal(frame?.hasAttribute('src'), false);
        assert.equal(frame?.getAttribute('data-consent-src'), 'https://video.example/embed/video');
        assert.equal(pixel?.getAttribute('src'), '/pixel.gif');

        made.gates.apply(view(['necessary', 'statistics', 'marketing']));

        assert.equal(frame?.getAttribute('src'), 'https://video.example/embed/video');
        assert.deepEqual(made.dom.inserted, []);
        assert.deepEqual(made.logger.lines, []);
    });

    it('leaves closed an embed whose address would run code in the page, and logs it', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(
                gatedFrame(dom, 'bad', 'marketing', 'javascript:alert(1)'),
                gatedFrame(dom, 'good', 'marketing')
            );
        });
        made.gates.apply(view(['necessary', 'marketing']));

        assert.equal(made.dom.body.children[0]?.hasAttribute('src'), false);
        assert.equal(made.dom.body.children[1]?.hasAttribute('src'), true);
        assert.equal(made.logger.lines.length, 1);
        assert.equal(made.logger.lines[0]?.[0], 'warn');
    });

    it('does not close an embed it did not open', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(dom.element('iframe', {
                src: 'https://video.example/own',
                'data-consent-src': 'https://video.example/own',
                'data-consent-category': 'marketing'
            }));
        });
        made.gates.apply(view(['necessary', 'marketing']));
        made.gates.apply(view(['necessary']));

        assert.equal(made.dom.body.children[0]?.getAttribute('src'), 'https://video.example/own');
    });

    it('answers per category whether it opened anything of it', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(gatedScript(dom, 'a', 'statistics', {}, 'a()'), gatedFrame(dom, 'b', 'preferences'));
        });

        assert.equal(made.gates.hasRun('statistics'), false);
        assert.equal(made.gates.hasRun('preferences'), false);

        made.gates.apply(view(['necessary', 'statistics']));

        assert.equal(made.gates.hasRun('statistics'), true);
        assert.equal(made.gates.hasRun('preferences'), false);
        assert.equal(made.gates.hasRun('marketing'), false);

        made.gates.apply(view(['necessary', 'statistics', 'preferences']));
        made.gates.apply(view(['necessary']));

        assert.equal(made.gates.hasRun('preferences'), true);
        assert.equal(made.gates.hasRun('statistics'), true);
    });

    it('opens gated markup that arrives later when its category is allowed, and leaves the rest', function () {
        const made = gatesOver(function () {});
        made.gates.apply(view(['necessary', 'statistics']));

        const block = made.dom.element('div', {}).append(
            gatedScript(made.dom, 'inner', 'statistics', {}, 'inner()'),
            gatedFrame(made.dom, 'ad', 'marketing'),
            gatedFrame(made.dom, 'chart', 'statistics')
        );
        const own = gatedScript(made.dom, 'own', 'statistics', {}, 'own()');
        const text = { nodeType: 3 };
        made.dom.body.append(block, own);
        made.dom.mutate([text, block, own]);

        assert.deepEqual(insertedIds(made.dom), ['inner', 'own']);
        assert.equal(block.children[1]?.hasAttribute('src'), false);
        assert.equal(block.children[2]?.getAttribute('src'), 'https://video.example/embed/chart');
        assert.deepEqual(made.logger.lines, []);
    });

    it('does not open what arrives before the first consent is applied, and opens it with that consent', function () {
        const made = gatesOver(function () {});
        const late = gatedScript(made.dom, 'early', 'necessary', {}, 'early()');
        made.dom.body.append(late);
        made.dom.mutate([late]);

        assert.deepEqual(made.dom.inserted, []);

        made.gates.apply(view(['necessary']));

        assert.deepEqual(insertedIds(made.dom), ['early']);
    });

    it('does not take up again the scripts it inserted, and does nothing for records that add nothing', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(gatedScript(dom, 'a', 'statistics', {}, 'a()'));
        });
        made.gates.apply(view(['necessary', 'statistics']));
        made.dom.mutate(made.dom.inserted.map(function (entry) {
            return entry.element;
        }));
        made.dom.mutateWithoutAdditions();

        assert.deepEqual(insertedIds(made.dom), ['a']);
        assert.deepEqual(made.logger.lines, []);
    });

    it('opens nothing twice when the same consent is applied again, waiting scripts included', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(
                gatedScript(dom, 'lib', 'marketing', { src: 'https://cdn.example/lib.js' }),
                gatedScript(dom, 'init', 'marketing', {}, 'init()'),
                gatedFrame(dom, 'video', 'marketing')
            );
        });
        made.gates.apply(view(['necessary', 'marketing']));
        made.gates.apply(view(['necessary', 'marketing']));
        made.dom.mutate(made.dom.body.children);

        assert.deepEqual(insertedIds(made.dom), ['lib']);

        insertedElement(made.dom, 'lib').fire('load');
        made.gates.apply(view(['necessary', 'marketing']));

        assert.deepEqual(insertedIds(made.dom), ['lib', 'init']);
    });

    it('keeps gated a waiting script whose category was withdrawn before its turn', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(
                gatedScript(dom, 'lib', 'marketing', { src: 'https://cdn.example/lib.js' }),
                gatedScript(dom, 'init', 'marketing', {}, 'init()')
            );
        });
        made.gates.apply(view(['necessary', 'marketing']));
        made.gates.apply(view(['necessary']));
        insertedElement(made.dom, 'lib').fire('load');

        assert.deepEqual(insertedIds(made.dom), ['lib']);
        assert.equal(made.dom.body.children[1]?.getAttribute('type'), 'text/plain');

        made.gates.apply(view(['necessary', 'marketing']));

        assert.deepEqual(insertedIds(made.dom), ['lib', 'init']);
    });

    it('drops a waiting script that left the page', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(
                gatedScript(dom, 'lib', 'marketing', { src: 'https://cdn.example/lib.js' }),
                gatedScript(dom, 'gone', 'marketing', {}, 'gone()'),
                gatedScript(dom, 'kept', 'marketing', {}, 'kept()')
            );
        });
        made.gates.apply(view(['necessary', 'marketing']));
        const gone = made.dom.body.children[1];
        made.dom.body.children.splice(1, 1);
        if (gone !== undefined) {
            gone.parentNode = null;
        }
        insertedElement(made.dom, 'lib').fire('load');

        assert.deepEqual(insertedIds(made.dom), ['lib', 'kept']);
    });

    it('logs a script whose replacement throws and still opens the ones after it', function () {
        const made = gatesOver(function (dom) {
            const broken = gatedScript(dom, 'broken', 'statistics', { src: 'https://cdn.example/b.js' });
            broken.refuseReplace = true;
            dom.body.append(
                gatedScript(dom, 'a', 'statistics', {}, 'a()'),
                broken,
                gatedScript(dom, 'c', 'statistics')
            );
        });
        made.gates.apply(view(['necessary', 'statistics']));

        assert.deepEqual(insertedIds(made.dom), ['a', 'c']);
        assert.equal(made.logger.lines.length, 1);
        assert.equal(made.logger.lines[0]?.[0], 'error');
    });

    [
        ['no slice', undefined],
        ['a slice that is not a list of codes', { codes: CODES }],
        ['a list with a value that is not a code', ['necessary', 3]]
    ].forEach(function (pair) {
        it('warns once with ' + pair[0] + ' and opens only what the consent allows', function () {
            const made = gatesOver(function (dom) {
                dom.body.append(gatedScript(dom, 'a', 'statistics', {}, 'a()'), gatedScript(dom, 'b', 'ads'));
            }, pair[1]);
            made.gates.apply(view(['necessary', 'statistics']));

            assert.deepEqual(insertedIds(made.dom), ['a']);
            assert.equal(made.logger.lines.length, 1);
            assert.equal(made.logger.lines[0]?.[0], 'warn');
        });
    });
});

describe('gates part: the placeholders of held-back embeds', function () {
    it('asks once at the first consent when it holds back embeds, and not again for the same ones', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(gatedFrame(dom, 'video', 'marketing'), gatedFrame(dom, 'map', 'preferences'));
        });
        made.gates.apply(view(['necessary']));
        made.gates.apply(view(['necessary', 'statistics']));

        assert.deepEqual(made.asked, ['embeds']);
    });

    it('does not ask when every embed is allowed, nor for held-back scripts alone', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(gatedFrame(dom, 'chart', 'statistics'), gatedScript(dom, 'ad', 'marketing', {}, 'ad()'));
        });
        made.gates.apply(view(['necessary', 'statistics']));

        assert.deepEqual(made.asked, []);
    });

    it('asks again, once per batch, when the observer meets embeds it holds back, not for allowed ones', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(gatedFrame(dom, 'video', 'marketing'));
        });
        made.gates.apply(view(['necessary', 'statistics']));

        const batch = [gatedFrame(made.dom, 'one', 'marketing'), gatedFrame(made.dom, 'two', 'marketing')];
        made.dom.body.append(...batch);
        made.dom.mutate(batch);
        const allowed = gatedFrame(made.dom, 'chart', 'statistics');
        made.dom.body.append(allowed);
        made.dom.mutate([allowed]);
        const another = made.dom.element('div', {}).append(gatedFrame(made.dom, 'three', 'marketing'));
        made.dom.body.append(another);
        made.dom.mutate([another]);

        assert.deepEqual(made.asked, ['embeds', 'embeds', 'embeds']);
        assert.equal(allowed.getAttribute('src'), 'https://video.example/embed/chart');
    });

    it('asks for an embed a withdrawal closed when it was never held back before', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(gatedFrame(dom, 'video', 'marketing'));
        });
        made.gates.apply(view(['necessary', 'marketing']));
        made.gates.apply(view(['necessary']));
        made.gates.apply(view(['necessary']));

        assert.deepEqual(made.asked, ['embeds']);
        assert.equal(made.dom.body.children[0]?.hasAttribute('src'), false);
    });

    it('logs a UI that throws when asked, and still opens what is allowed', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(gatedFrame(dom, 'video', 'marketing'), gatedScript(dom, 'stats', 'statistics', {}, 's()'));
        }, CODES, { brokenUi: true });
        made.gates.apply(view(['necessary', 'statistics']));

        assert.deepEqual(insertedIds(made.dom), ['stats']);
        assert.deepEqual(made.logger.lines.map(function (line) {
            return [line[0], line[1]];
        }), [['error', 'The UI could not be asked for the placeholders of held embeds']]);
    });

    it('writes to the console log the category of each element it held back or opened', function () {
        const made = gatesOver(function (dom) {
            dom.body.append(
                gatedScript(dom, 'a', 'statistics', {}, 'a()'),
                gatedFrame(dom, 'video', 'marketing'),
                gatedScript(dom, 'b', 'marketing', {}, 'b()'),
                gatedFrame(dom, 'chart', 'statistics')
            );
        });
        made.gates.apply(view(['necessary', 'statistics']));

        assert.deepEqual(plain(made.logger.infos), [
            ['Held back', 'marketing'],
            ['Opened', 'statistics'],
            ['Held back', 'marketing'],
            ['Opened', 'statistics']
        ]);
    });
});

describe('gates part in the assembled runtime', function () {
    const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
    const canonical = map(load('config')['document'], 'document');
    const slices = map(canonical['parts'], 'parts');

    /**
     * A page with the store's settings and the categories in the gates slice, gated markup, and the given consent
     * cookie
     *
     * @param {string | null} cookie
     */
    function page(cookie) {
        const codes = REQUIRED_PARTS.concat(['gates']);
        const settings = JSON.stringify({ ...canonical, active: codes, parts: { ...slices, gates: CODES } });
        const dom = new FakeDom({ now: Date.now(), elements: { [SETTINGS_ID]: { textContent: settings } } });
        dom.body.append(
            gatedScript(dom, 'stats', 'statistics', {}, 'stats()'),
            gatedFrame(dom, 'video', 'marketing')
        );
        if (cookie !== null) {
            dom.put('hryvinskyi_cookie_consent', cookie);
        }
        const win = Object.assign(fakeWindow(), dom.observerWindow());
        runAssembled(assemble(codes), { window: win, document: dom });

        return { dom: dom, win: win };
    }

    it('opens what the stored consent allows when the page boots', function () {
        const decidedAt = Math.floor(Date.now() / 1000) - 60;
        const made = page('1.3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90.7.' + decidedAt + '.custom.necessary-statistics');

        assert.deepEqual(insertedIds(made.dom), ['stats']);
        assert.equal(made.dom.body.children[1]?.hasAttribute('src'), false);
        assert.deepEqual(made.win.console.lines, []);
    });

    it('opens nothing for a visitor who has not decided', function () {
        const made = page(null);

        assert.deepEqual(made.dom.inserted, []);
        assert.equal(made.dom.observers.length, 1);
        assert.deepEqual(made.win.console.lines, []);
    });
});
