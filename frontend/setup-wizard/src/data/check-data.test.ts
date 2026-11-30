/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fixture, withField } from '../test/contract.ts';
import { wireRun } from '../test/check-runs.ts';
import { readCheckData, readCheckRun, readLinks, readStartAnswer } from './check-data.ts';

describe('the storefront check\'s documents', () => {
    it('reads a run, with no facts written as an empty list', () => {
        const run = readCheckRun(wireRun('failed'), '$');
        assert.equal(run.runId, 7);
        assert.equal(run.storeId, 1);
        assert.equal(run.outcome, 'finished');
        assert.equal(run.finishedAt, '2026-11-15T09:14:05Z');
        assert.deepEqual(run.results.get('before')?.facts.get('hosts'), ['tags.example.net']);
        assert.equal(run.results.get('before')?.fix, 'blocking');
        assert.equal(readCheckRun(wireRun('running'), '$').results.get('gpc')?.facts.size, 0);
        assert.equal(readCheckRun(wireRun('running'), '$').finishedAt, null);
    });

    it('refuses a run of the wrong shape, naming the path', () => {
        assert.throws(() => readCheckRun(withField(wireRun('passed'), ['outcome'], 'paused'), '$'), /outcome/);
        assert.throws(() => readCheckRun(withField(wireRun('passed'), ['results', 'gpc', 'status'], 'maybe'), '$'), /gpc.*status/);
        assert.throws(() => readCheckRun(withField(wireRun('passed'), ['results', 'gpc'], undefined), '$'), /gpc/);
    });

    it('reads the start answer: the window\'s address and the run', () => {
        const answer = readStartAnswer(fixture('items', 'check', 'start', 'answer'));
        assert.match(answer.address, /^https:\/\/www\.example\.com\/\?consent_test=1#hryvinskyi-consent-check=/);
        assert.equal(answer.run.outcome, 'running');
    });

    it('reads the check section: test mode, its anchor, each store view\'s test address, what each scope stands for', () => {
        const data = readCheckData(fixture('extensionData', 'cookie_consent', 'check'), '$');
        assert.equal(data.testMode, true);
        assert.equal(data.testModeAnchor, 'hryvinskyi_cookie_consent_general-link');
        assert.deepEqual([...data.addresses], [
            ['store:1', 'https://www.example.com/?consent_test=1'],
            ['store:2', 'https://www.example.com/de/?consent_test=1'],
        ]);
        assert.deepEqual([...data.resolve], [['default', 'store:1'], ['website:1', 'store:1']]);
        assert.throws(
            () => readCheckData({ testMode: true, testModeAnchor: 'a-link', stores: [{ scope: 'shop', address: 'x' }], resolve: [] }, '$'),
            /scope id/,
        );
        assert.throws(() => readCheckData({ testMode: true, stores: [], resolve: [] }, '$'), /testModeAnchor/);
    });

    it('reads the links section, a page that is not there as none', () => {
        const links = readLinks(fixture('extensionData', 'cookie_consent', 'links'), '$');
        assert.equal(links.observed, 'https://admin.test/admin/cookieconsent/observed/index/key/0a1b2c/');
        assert.deepEqual(readLinks({ declaration: null, overview: 'https://admin.test/o/' }, '$'), {
            declaration: null,
            observed: null,
            overview: 'https://admin.test/o/',
        });
    });
});
