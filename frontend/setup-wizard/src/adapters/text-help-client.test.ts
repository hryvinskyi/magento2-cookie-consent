/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { RequestError, type JsonClient } from '@hryvinskyi/admin-setup-wizard';
import { fixture } from '../test/contract.ts';
import { createTextHelpClient, readTranslationAnswer, TRANSLATE_DEADLINE_MS } from './text-help-client.ts';

const ENDPOINT = 'https://admin.test/admin/cookieconsent/texthelp/translate/key/1a2b3c/';

function client(answer: () => Promise<unknown>): JsonClient & { readonly posted: unknown[] } {
    const posted: unknown[] = [];
    return {
        posted,
        get: () => Promise.reject(new Error('the text help is never read')),
        post: (url, body, options) => {
            posted.push({ url, body, timeoutMs: options.timeoutMs });
            return answer();
        },
    };
}

describe('the text help\'s translate endpoint', () => {
    it('reads each answer of the contract', () => {
        assert.deepEqual(readTranslationAnswer(fixture('translate', 'answered', 'answer')), {
            outcome: 'answered',
            text: 'Wir verwenden Cookies',
        });
        assert.deepEqual(readTranslationAnswer(fixture('translate', 'paused', 'answer')), {
            outcome: 'paused',
            reason: 'Today’s limit is reached.',
        });
        assert.deepEqual(readTranslationAnswer(fixture('translate', 'notConfigured', 'answer')), { outcome: 'not_configured' });
        assert.deepEqual(readTranslationAnswer({ outcome: 'refused', reason: 'The key is not accepted.' }), {
            outcome: 'unanswered',
            reason: { source: 'server', text: 'The key is not accepted.' },
        });
    });

    it('posts the contract\'s request with its own deadline', async () => {
        const json = client(async () => fixture('translate', 'answered', 'answer'));
        const help = createTextHelpClient(json, ENDPOINT, { error: () => undefined });
        const body = fixture('translate', 'answered', 'body');
        assert.deepEqual(await help.translate({ text: 'We use cookies', kind: 'banner_title', from: 0, to: 2 }, new AbortController().signal), {
            outcome: 'answered',
            text: 'Wir verwenden Cookies',
        });
        assert.deepEqual(json.posted, [{ url: ENDPOINT, body, timeoutMs: TRANSLATE_DEADLINE_MS }]);
    });

    it('a refused or failed request leaves the one text unanswered', async () => {
        const help = createTextHelpClient(client(() => Promise.reject(new RequestError('rejected', 'unknown_store'))), ENDPOINT, {
            error: () => undefined,
        });
        assert.deepEqual(await help.translate({ text: 'Reject all', kind: 'button_label', from: 0, to: 7 }, new AbortController().signal), {
            outcome: 'unanswered',
            reason: { source: 'request', failure: 'rejected' },
        });
    });

    it('an answer of the wrong shape is logged and leaves the text unanswered', async () => {
        const logged: string[] = [];
        const help = createTextHelpClient(client(async () => ({ outcome: 'answered' })), ENDPOINT, {
            error: (message) => logged.push(message),
        });
        assert.deepEqual(await help.translate({ text: 'Reject all', kind: 'button_label', from: 0, to: 2 }, new AbortController().signal), {
            outcome: 'unanswered',
            reason: { source: 'request', failure: 'server' },
        });
        assert.equal(logged.length, 1);
    });
});
