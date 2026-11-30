/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { checkedStore, storeNumber } from './checked-store.ts';

const resolve = new Map([['default', 'store:1'], ['website:1', 'store:1'], ['website:2', 'store:3']]);

describe('the store view the Check step checks', () => {
    it('is the store view itself at a store view', () => {
        assert.equal(checkedStore({ id: 'store:2', type: 'store' }, resolve), 'store:2');
    });

    it('is the website\'s default store view at a website, and the default website\'s at the default scope', () => {
        assert.equal(checkedStore({ id: 'website:2', type: 'website' }, resolve), 'store:3');
        assert.equal(checkedStore({ id: 'default', type: 'default' }, resolve), 'store:1');
    });

    it('is none at a scope the server names no store view for', () => {
        assert.equal(checkedStore({ id: 'website:9', type: 'website' }, resolve), null);
    });

    it('reads a store view\'s number from its scope id, and none from another scope', () => {
        assert.equal(storeNumber('store:12'), 12);
        assert.equal(storeNumber('website:1'), null);
        assert.equal(storeNumber('default'), null);
        assert.equal(storeNumber('store:'), null);
    });
});
