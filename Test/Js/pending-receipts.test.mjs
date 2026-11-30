/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { recordingLogger } from './fakes/console.mjs';
import { memoryStorage } from './fakes/storage.mjs';
import { loadPart } from './load-part.mjs';
import { ownNamesIn, plain } from './vectors.mjs';

const KEY = 'hryvinskyi_cookie_consent_pending';
const sources = loadPart('consent')();

/**
 * @param {number} index
 * @returns {Receipt}
 */
function receipt(index) {
    return {
        consentId: index + 'a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d',
        replacesId: index === 0 ? null : (index - 1) + 'a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d',
        method: 'custom',
        codes: ['necessary', 'statistics'],
        revision: 7,
        decidedAt: 1794531600 + index,
        policyHash: '9f2c4b7e1a3d5f6081b2c3d4e5f60718293a4b5c6d7e8f90a1b2c3d4e5f60718'
    };
}

/**
 * @param {KeyStorage} storage
 * @param {ReturnType<typeof recordingLogger>} [logger]
 * @returns {PendingReceipts}
 */
function storeOver(storage, logger = recordingLogger()) {
    return loadPart('pending-receipts')({
        storage: function () {
            return storage;
        },
        logger: logger,
        sources: sources
    });
}

/**
 * A receipt kept with where its decision was made
 *
 * @param {number} index
 * @param {ConsentSource} [source]
 * @param {string} [page]
 * @returns {PendingReceipt}
 */
function placed(index, source = 'banner', page = '/checkout/cart/') {
    return { ...receipt(index), source: source, page: page };
}

describe('pending-receipts part', function () {
    it('keeps receipts in the order added and forgets one by its consent id', function () {
        const storage = memoryStorage();
        const store = storeOver(storage);
        store.add(receipt(0));
        store.add(receipt(1));
        store.remove(receipt(0).consentId);

        assert.deepEqual(plain(store.all()), [receipt(1)]);
        assert.deepEqual(JSON.parse(storage.items.get(KEY) ?? ''), [receipt(1)]);
    });

    it('keeps the receipts under the one local key the module declares for them', function () {
        const storage = memoryStorage();
        storeOver(storage).add(receipt(0));

        assert.deepEqual(Array.from(storage.items.keys()), [KEY]);
        assert.equal(ownNamesIn('local_storage', true).includes(KEY), true);
    });

    it('keeps at most five, dropping the oldest first', function () {
        const store = storeOver(memoryStorage());
        [0, 1, 2, 3, 4, 5, 6].forEach(function (index) {
            store.add(receipt(index));
        });

        assert.deepEqual(plain(store.all()), [2, 3, 4, 5, 6].map(receipt));
    });

    it('keeps one receipt per consent id, the newest last', function () {
        const store = storeOver(memoryStorage());
        store.add(receipt(0));
        store.add(receipt(1));
        store.add(receipt(0));

        assert.deepEqual(plain(store.all()), [receipt(1), receipt(0)]);
    });

    it('removes the key when the last receipt is forgotten', function () {
        const storage = memoryStorage();
        const store = storeOver(storage);
        store.add(receipt(0));
        store.remove(receipt(0).consentId);

        assert.equal(storage.items.has(KEY), false);
        assert.deepEqual(plain(store.all()), []);
    });

    [
        ['text that is not JSON', '{not json'],
        ['an object', JSON.stringify({ consentId: 'x' })],
        ['a list holding something else', JSON.stringify([receipt(0), 'x'])],
        ['a receipt with a field too many', JSON.stringify([{ ...receipt(0), extra: 1 }])],
        ['a receipt with a field missing', JSON.stringify([{ ...receipt(0), policyHash: undefined }])],
        ['a receipt whose codes are not text', JSON.stringify([{ ...receipt(0), codes: [1] }])],
        ['a receipt whose revision is not an integer', JSON.stringify([{ ...receipt(0), revision: '7' }])],
        ['a receipt whose replaced id is neither text nor null', JSON.stringify([{ ...receipt(1), replacesId: 0 }])],
        ['a receipt with a source and no page', JSON.stringify([{ ...receipt(0), source: 'banner' }])],
        ['a receipt with a page and no source', JSON.stringify([{ ...receipt(0), page: '/' }])],
        ['a receipt whose source is not one', JSON.stringify([{ ...placed(0), source: 'footer' }])],
        ['a receipt whose page is not text', JSON.stringify([{ ...placed(0), page: 7 }])],
        ['a receipt whose page is too long', JSON.stringify([placed(0, 'banner', '/' + 'p'.repeat(255))])],
        ['a placed receipt with a field too many', JSON.stringify([{ ...placed(0), extra: 1 }])],
        ['a placed receipt with a body field missing', JSON.stringify([{ ...placed(0), policyHash: undefined, x: 1 }])]
    ].forEach(function (pair) {
        it('reads ' + pair[0] + ' as empty and overwrites it', function () {
            const storage = memoryStorage({ [KEY]: pair[1] ?? '' });
            const store = storeOver(storage);

            assert.deepEqual(plain(store.all()), []);
            store.add(receipt(3));
            assert.deepEqual(JSON.parse(storage.items.get(KEY) ?? ''), [receipt(3)]);
        });
    });

    it('keeps where each decision was made beside its body, and reads it back', function () {
        const storage = memoryStorage();
        const store = storeOver(storage);
        store.add(placed(0, 'signal', '/'));
        store.add(placed(1, 'embed', '/' + 'p'.repeat(254)));

        assert.deepEqual(plain(store.all()), [placed(0, 'signal', '/'), placed(1, 'embed', '/' + 'p'.repeat(254))]);
        assert.deepEqual(JSON.parse(storage.items.get(KEY) ?? ''), plain(store.all()));
    });

    it('reads receipts kept before the source and the page were, and keeps them as they are', function () {
        const storage = memoryStorage({ [KEY]: JSON.stringify([receipt(0)]) });
        const store = storeOver(storage);
        store.add(placed(1));

        assert.deepEqual(plain(store.all()), [receipt(0), placed(1)]);
        assert.deepEqual(Object.keys(store.all()[0] ?? {}).sort(), Object.keys(receipt(0)).sort());
    });

    it('hands out frozen receipts', function () {
        const store = storeOver(memoryStorage());
        store.add(receipt(0));
        const all = store.all();

        assert.equal(Object.isFrozen(all), true);
        assert.equal(Object.isFrozen(all[0]), true);
        assert.equal(Object.isFrozen(all[0]?.codes), true);
    });

    it('does nothing, logged once, when the storage throws', function () {
        const storage = memoryStorage({}, { failing: true });
        const logger = recordingLogger();
        const store = storeOver(storage, logger);

        assert.doesNotThrow(function () {
            store.add(receipt(0));
            store.remove(receipt(0).consentId);
            assert.deepEqual(plain(store.all()), []);
        });
        assert.equal(logger.lines.length, 1);
        assert.equal(logger.lines[0]?.[0], 'warn');
        assert.equal(storage.calls, 1);
    });

    it('does nothing, logged once, when reaching the storage throws', function () {
        const logger = recordingLogger();
        const store = loadPart('pending-receipts')({
            storage: function () {
                throw new Error('SecurityError: the storage is blocked');
            },
            logger: logger,
            sources: sources
        });
        store.add(receipt(0));

        assert.deepEqual(plain(store.all()), []);
        assert.equal(logger.lines.length, 1);
    });
});
