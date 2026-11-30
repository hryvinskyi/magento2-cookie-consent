/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fixture, withField } from './test/contract.ts';
import { createRuntime } from './test/harness.tsx';

describe('the consent plug-in\'s registration', () => {
    it('registers the categories first, the revision after the trackers and blocking rules, and the banner\'s switch to save last', () => {
        const runtime = createRuntime();
        assert.deepEqual(runtime.items.list().map((item) => [item.id, item.saveOrder ?? 'normal']), [
            ['categories', 'normal'],
            ['trackers', 'normal'],
            ['blocking', 'normal'],
            ['revision', 'normal'],
            ['live', 'last'],
            ['check', 'normal'],
        ]);
    });

    it('places Scope, Rules, Categories, Trackers, Blocking, Banner, Texts and Check in that order, before the closing steps', () => {
        const { placed, unplaced } = createRuntime().steps.ordered();
        assert.deepEqual(placed.map((step) => step.id), ['scope', 'rules', 'categories', 'trackers', 'blocking', 'banner', 'texts', 'check']);
        assert.deepEqual(unplaced, []);
    });

    it('offers to skip only the Blocking and Check steps', () => {
        const { placed } = createRuntime().steps.ordered();
        assert.deepEqual(placed.filter((step) => step.skippable === true).map((step) => step.id), ['blocking', 'check']);
    });

    it('registers with data of the wrong shape, going without the broken part', () => {
        const data = withField(fixture('extensionData', 'cookie_consent'), ['locales'], 'everywhere');
        const runtime = createRuntime({ data });
        assert.deepEqual(
            runtime.steps.ordered().placed.map((step) => step.id),
            ['scope', 'rules', 'categories', 'trackers', 'blocking', 'banner', 'texts', 'check'],
        );
    });
});
