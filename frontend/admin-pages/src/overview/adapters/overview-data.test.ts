/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { isContractError } from '@hryvinskyi/admin-ui';
import { contractData, merged, pageDocument } from '../../test/fixtures.ts';
import { parseOverviewDocument } from './overview-document.ts';
import { parseChoicesAnswer, parseOverviewData, parseStatusAnswer } from './overview-data.ts';

function failedPath(read: () => unknown): string {
    try {
        read();
    } catch (error) {
        if (isContractError(error)) {
            return error.path;
        }
        throw error;
    }
    throw new Error('The data was read');
}

describe('the Overview\'s data', () => {
    it('reads the printed first state: store views, links, status, attention and the choices', () => {
        const data = parseOverviewData(contractData(), '$.data');

        assert.deepEqual(data.stores.map((view) => [view.id, view.name, view.website, view.locale]), [
            [1, 'English', 'Main Website', 'en_GB'],
            [2, 'Deutsch', 'Main Website', 'de_DE'],
            [3, 'Trade', 'Wholesale', 'en_GB'],
        ]);
        assert.match(data.links.setup ?? '', /hryvinskyi_setup_wizard\/wizard\/index\/id\/cookie_consent/);
        assert.equal(data.status.live, true);
        assert.equal(data.status.facts.length, 4);
        assert.deepEqual(data.attention.map((item) => item.severity), ['error', 'warning', 'warning', 'info']);
        assert.equal(data.choices.basis, 'visits');
        assert.equal(data.choices.split.total, 15480);
        assert.equal(data.choices.buckets.length, 7);
        assert.equal(data.choices.stores.length, 3);
        assert.equal(data.choices.categories[0]?.name, 'Preferences');
    });

    it('reads a link the admin may not open as none', () => {
        const data = parseOverviewData(merged(contractData(), ['links'], { setup: null, observed: null }), '$.data');
        assert.equal(data.links.setup, null);
        assert.equal(data.links.observed, null);
    });

    it('reads what the two endpoints answer', () => {
        const data = contractData();
        assert.equal(parseChoicesAnswer({ choices: data['choices'] }).days, 7);
        assert.equal(parseStatusAnswer({ status: data['status'], attention: [] }, '$').attention.length, 0);
    });

    it('refuses the first wrong field, naming its path', () => {
        const data = contractData();
        assert.equal(failedPath(() => parseOverviewData(merged(data, ['choices'], { days: 14 }), '$.data')), '$.data["choices"]["days"]');
        assert.equal(
            failedPath(() => parseOverviewData(merged(data, ['choices'], { basis: 'impressions' }), '$.data')),
            '$.data["choices"]["basis"]',
        );
        assert.equal(
            failedPath(() => parseOverviewData(merged(data, ['choices', 'split'], { acceptAllShare: 101 }), '$.data')),
            '$.data["choices"]["split"]["acceptAllShare"]',
        );
        assert.equal(
            failedPath(() => parseOverviewData(merged(data, ['status'], { liveStoreViews: -1 }), '$.data')),
            '$.data["status"]["liveStoreViews"]',
        );
        assert.equal(
            failedPath(() => parseOverviewData({ ...data, attention: [{ code: 'x', severity: 'fatal' }] }, '$.data')),
            '$.data["attention"][0]["severity"]',
        );
        assert.equal(failedPath(() => parseChoicesAnswer({})), '$["choices"]');
    });

    it('reads the whole page document with the Overview\'s two endpoints', () => {
        const document = parseOverviewDocument(pageDocument(contractData(), {}));
        assert.match(document.url('choices'), /overview\/choices/);
        assert.match(document.url('status'), /overview\/status/);
        assert.equal(document.data.choices.days, 7);
    });
});
