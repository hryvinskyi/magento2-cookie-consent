/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import {
    bannerAt,
    choiceAt,
    isLivePending,
    liveAtTarget,
    reviewValues,
    saveLabelKey,
    settled,
    keepingTheirOwn,
    type LiveState,
} from './live-switch.ts';

const state = (overrides: Partial<LiveState> = {}): LiveState => ({
    stored: false,
    setupFinished: true,
    scopes: [
        { id: 'website:1', name: 'Main Website', own: false, value: false },
        { id: 'store:1', name: 'English', own: true, value: true },
        { id: 'website:2', name: 'Wholesale', own: true, value: true },
        { id: 'store:3', name: 'Trade', own: false, value: true },
    ],
    target: 'default',
    on: false,
    finish: false,
    ...overrides,
});

describe('the banner\'s switch', () => {
    it('is pending while the choice differs from what is stored, or while setup is still to finish', () => {
        assert.equal(isLivePending(state()), false);
        assert.equal(isLivePending(state({ on: true })), true);
        assert.equal(isLivePending(state({ finish: true })), true);
        assert.equal(isLivePending(settled(state({ on: true, finish: true }))), false);
    });

    it('labels the primary button "Save and switch on" only while saving turns the banner on', () => {
        assert.equal(saveLabelKey(state({ on: true })), 'cookie_consent.review.save_switch_on');
        assert.equal(saveLabelKey(state()), null);
        assert.equal(saveLabelKey(state({ finish: true })), null);
        assert.equal(saveLabelKey(state({ stored: true, on: true })), null, 'already on');
        assert.equal(saveLabelKey(state({ stored: true, on: false })), null, 'switching off');
    });

    it('reads its review row as what is stored and what saving stores', () => {
        assert.deepEqual(reviewValues(state({ on: true })), {
            current: 'cookie_consent.review.banner.off',
            next: 'cookie_consent.review.banner.shown',
        });
        assert.deepEqual(reviewValues(state({ finish: true })), {
            current: 'cookie_consent.review.banner.off',
            next: 'cookie_consent.review.banner.stays_off',
        });
        assert.deepEqual(reviewValues(state({ stored: true, on: true, finish: true })), {
            current: 'cookie_consent.review.banner.shown',
            next: 'cookie_consent.review.banner.stays_shown',
        });
    });

    it('a scope reads the value the server read for it, or the default scope\'s when it is not listed', () => {
        assert.equal(bannerAt(state(), 'website:2'), true);
        assert.equal(bannerAt(state(), 'store:1'), true, 'a store view on while its website is off');
        assert.equal(bannerAt(state(), 'store:3'), true, 'a store view reading its website');
        assert.equal(bannerAt(state({ stored: true }), 'store:9'), true, 'a scope the state does not list inherits');
        assert.equal(bannerAt(state(), 'default'), false);
    });

    it('names the scopes below a scope that keep a value of their own', () => {
        const below: Readonly<Record<string, readonly string[]>> = {
            default: ['website:1', 'store:1', 'website:2', 'store:3'],
            'website:1': ['store:1'],
            'store:1': [],
        };
        const under = (above: string) => (scope: string): boolean => (below[above] ?? []).includes(scope);
        assert.deepEqual(keepingTheirOwn(state(), under('default')).map((scope) => scope.name), ['English', 'Wholesale']);
        assert.deepEqual(keepingTheirOwn(state(), under('website:1')).map((scope) => scope.name), ['English']);
        assert.deepEqual(keepingTheirOwn(state(), under('store:1')), []);
    });

    it('measures a choice for a store view against what that store view reads, not the default scope', () => {
        const onByDefault = state({
            stored: true,
            scopes: [
                { id: 'website:1', name: 'Main Website', own: false, value: true },
                { id: 'store:2', name: 'Deutsch', own: false, value: true },
            ],
        });
        const keepOff = { ...onByDefault, target: 'store:2', on: false };
        assert.equal(isLivePending(keepOff), true);
        assert.deepEqual(reviewValues(keepOff), {
            current: 'cookie_consent.review.banner.shown',
            next: 'cookie_consent.review.banner.off',
        });
        assert.equal(saveLabelKey({ ...keepOff, on: true }), null, 'the store view shows the banner already');
        assert.equal(liveAtTarget(keepOff), true);
    });

    it('shows the pending choice for its own target and what another target reads for that one', () => {
        const keepOff = state({ stored: true, target: 'website:1', on: false });
        assert.equal(choiceAt(keepOff, 'website:1'), false);
        assert.equal(choiceAt(keepOff, 'website:2'), true, 'Wholesale reads its own value');
        assert.equal(choiceAt(keepOff, 'default'), true);
    });
});
