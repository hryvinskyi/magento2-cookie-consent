/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { isContractError, text } from '@hryvinskyi/admin-ui';
import { parsePageDocument } from './page-document.ts';

const DOCUMENT = Object.freeze({
    phrases: { 'page.title': 'Overview', 'page.count.other': '%1 things' },
    urls: { choices: 'https://admin.test/admin/cookieconsent/overview/choices/key/1/', extra: 'https://admin.test/x/' },
    timezone: 'Europe/Berlin',
    formKey: 'form-key',
    data: 'the page data',
});

const spec = { urls: ['choices'] as const, data: text };

/** The path of the contract error a broken document throws. */
function failedPath(value: unknown): string {
    try {
        parsePageDocument(value, spec);
    } catch (error) {
        if (isContractError(error)) {
            return error.path;
        }
        throw error;
    }
    throw new Error('The document was read');
}

describe('the page document', () => {
    it('reads every field: the phrases, the endpoints, the time zone, the form key and the page\'s data', () => {
        const document = parsePageDocument(DOCUMENT, spec);

        assert.deepEqual([...document.phrases], [['page.title', 'Overview'], ['page.count.other', '%1 things']]);
        assert.equal(document.url('choices'), 'https://admin.test/admin/cookieconsent/overview/choices/key/1/');
        assert.equal(document.timeZone, 'Europe/Berlin');
        assert.equal(document.formKey, 'form-key');
        assert.equal(document.data, 'the page data');
    });

    it('refuses a broken document at the first wrong field, naming its path', () => {
        assert.equal(failedPath(null), '$');
        assert.equal(failedPath({ ...DOCUMENT, phrases: { 'page.title': 3 } }), '$["phrases"]["page.title"]');
        assert.equal(failedPath({ ...DOCUMENT, urls: { extra: 'https://admin.test/x/' } }), '$["urls"]["choices"]');
        assert.equal(failedPath({ ...DOCUMENT, urls: { choices: '' } }), '$["urls"]["choices"]');
        assert.equal(failedPath({ ...DOCUMENT, timezone: 'Mars/Olympus' }), '$["timezone"]');
        assert.equal(failedPath({ ...DOCUMENT, formKey: null }), '$["formKey"]');
        assert.equal(failedPath({ ...DOCUMENT, data: 7 }), '$["data"]');
    });
});
