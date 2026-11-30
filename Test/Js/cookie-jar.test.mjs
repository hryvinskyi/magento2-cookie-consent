/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { FakeDocument } from './fakes/document.mjs';
import { loadPart } from './load-part.mjs';
import { plain } from './vectors.mjs';

/** @type {CookieSettings} */
const ATTRIBUTES = Object.freeze({
    name: 'hryvinskyi_cookie_consent',
    path: '/',
    domain: '.shop.example',
    secure: true,
    sameSite: 'Lax'
});

/**
 * @param {FakeDocument} doc
 * @param {CookieSettings} [attributes]
 * @returns {CookieJar}
 */
function jarOf(doc, attributes = ATTRIBUTES) {
    return loadPart('cookie-jar')({ doc: doc, attributes: attributes });
}

describe('cookie-jar part', function () {
    it('reads the right cookie among several', function () {
        const doc = new FakeDocument();
        doc.put('hryvinskyi_cookie_consent_old', 'a');
        doc.put('hryvinskyi_cookie_consent', '1.b');
        doc.put('other', 'c=d');

        assert.equal(jarOf(doc).read('hryvinskyi_cookie_consent'), '1.b');
        assert.equal(jarOf(doc).read('other'), 'c=d');
        assert.equal(jarOf(doc).read('missing'), null);
    });

    it('writes path, domain, Secure, SameSite and an absolute expiry, and reads the cookie back', function () {
        const doc = new FakeDocument();

        assert.equal(jarOf(doc).write('hryvinskyi_cookie_consent', '1.value', 1826064000), true);
        assert.deepEqual(doc.writes, [
            'hryvinskyi_cookie_consent=1.value; Path=/; Domain=.shop.example; '
            + 'Expires=Sat, 13 Nov 2027 00:00:00 GMT; Secure; SameSite=Lax'
        ]);
        assert.equal(doc.cookie, 'hryvinskyi_cookie_consent=1.value');
    });

    it('leaves the domain out when none is configured, and Secure when the store is not secure', function () {
        const doc = new FakeDocument();
        jarOf(doc, { ...ATTRIBUTES, domain: '', secure: false, sameSite: 'Strict' }).write('n', 'v', 1826064000);

        assert.deepEqual(doc.writes, ['n=v; Path=/; Expires=Sat, 13 Nov 2027 00:00:00 GMT; SameSite=Strict']);
    });

    it('answers false when the browser does not keep the cookie', function () {
        const doc = new FakeDocument({ refuse: true });

        assert.equal(jarOf(doc).write('n', 'v', 1826064000), false);
    });

    it('keeps writing through the original accessor after the document cookie is redefined', function () {
        const doc = new FakeDocument();
        const jar = jarOf(doc);
        /** @type {string[]} */
        const intercepted = [];
        Object.defineProperty(doc, 'cookie', {
            configurable: true,
            get: function () {
                intercepted.push('read');

                return '';
            },
            set: function (/** @type {string} */ text) {
                intercepted.push(text);
            }
        });

        assert.equal(jar.write('hryvinskyi_cookie_consent', '1.value', 1826064000), true);
        assert.equal(jar.read('hryvinskyi_cookie_consent'), '1.value');
        assert.deepEqual(intercepted, []);
        assert.equal(doc.writes.length, 1);
    });

    it('tries the host and each parent domain, with and without a leading dot, on the path /', function () {
        const doc = new FakeDocument({ hostname: 'www.shop.example' });
        doc.put('_ga', 'x', 'shop.example');
        jarOf(doc).remove('_ga');
        const expired = '_ga=; Path=/; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Max-Age=0';

        assert.deepEqual(doc.writes, [
            expired,
            expired + '; Domain=www.shop.example',
            expired + '; Domain=.www.shop.example',
            expired + '; Domain=shop.example',
            expired + '; Domain=.shop.example'
        ]);
        assert.equal(jarOf(doc).read('_ga'), null);
    });

    it('tries a single-label host itself', function () {
        const doc = new FakeDocument({ hostname: 'localhost' });
        jarOf(doc).remove('n');

        assert.equal(doc.writes.length, 3);
        assert.equal(doc.writes[1]?.endsWith('; Domain=localhost'), true);
    });

    it('lists the names of the cookies the page can read, once each', function () {
        const doc = new FakeDocument();
        doc.put('a', '1');
        doc.put('b', '2');
        doc.put('a', '3', 'shop.example');

        assert.deepEqual(plain(jarOf(doc).names()), ['a', 'b']);
        assert.deepEqual(plain(jarOf(new FakeDocument()).names()), []);
    });

    it('refuses to work without a cookie accessor', function () {
        assert.throws(function () {
            loadPart('cookie-jar')({ doc: { location: { hostname: 'shop.example' } }, attributes: ATTRIBUTES });
        }, /no cookie accessor/);
    });
});
