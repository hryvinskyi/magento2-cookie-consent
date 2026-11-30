/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Text help as a page's document prints it, read or refused at the field that is wrong, and what a drawer offers for
 * each of its actions in each state the implementation reports.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { isContractError } from '@hryvinskyi/admin-ui';
import { parseTextHelp } from '../text-help-data.ts';
import { controlOf, type TextHelp } from './text-help.ts';

type State = 'available' | 'paused' | 'not_configured';

const LIFT = { label: 'Change', url: 'https://admin.test/helper/settings/' } as const;

function printed(suggest: State, translate: State | null = 'available', setUp = true): Record<string, unknown> {
    return {
        present: true,
        presentation: {
            suggestLabel: 'Suggest a purpose',
            suggestAgainLabel: 'Suggest another',
            translateLabel: 'Translate',
            busyLabel: 'Writing…',
            attribution: 'Suggested by the helper',
            attributionNote: 'Read it before you save.',
            discardLabel: 'Discard',
            notSetUpText: 'Set up the helper to write purposes for you.',
        },
        setUp: setUp ? { label: 'Set it up', url: 'https://admin.test/helper/setup/' } : null,
        availability: {
            suggest: {
                state: suggest,
                reason: suggest === 'paused' ? 'The daily limit is reached.' : '',
                link: suggest === 'paused' ? LIFT : null,
            },
            ...(translate === null ? {} : { translate: { state: translate, reason: '' } }),
        },
    };
}

const help = (suggest: State, translate: State | null = 'available', setUp = true): TextHelp =>
    parseTextHelp(printed(suggest, translate, setUp), '$');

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

describe('text help as the document prints it', () => {
    it('reads absent text help as absent, whatever else is printed', () => {
        assert.deepEqual(parseTextHelp({ present: false, presentation: 'ignored' }, '$'), { present: false });
    });

    it('reads the words, the set-up link and the state of every action reported', () => {
        const read = help('paused', 'not_configured');
        assert.ok(read.present);
        assert.equal(read.presentation.get('translateLabel'), 'Translate');
        assert.deepEqual(read.setUp, { label: 'Set it up', url: 'https://admin.test/helper/setup/' });
        assert.deepEqual(read.availability.get('suggest'), { state: 'paused', reason: 'The daily limit is reached.', link: LIFT });
        assert.deepEqual(read.availability.get('translate'), { state: 'not_configured', reason: '', link: null }, 'a state without a link offers none');
        const noLink = help('available', null, false);
        assert.ok(noLink.present);
        assert.equal(noLink.setUp, null);
        assert.equal(noLink.availability.has('translate'), false);
    });

    it('refuses a state without a name, and a set-up or pause link without an address', () => {
        const unnamed = { ...printed('available'), availability: { suggest: { state: '', reason: '' } } };
        assert.match(failedPath(() => parseTextHelp(unnamed, '$')), /suggest/);
        const nowhere = { ...printed('available'), setUp: { label: 'Set it up', url: '' } };
        assert.match(failedPath(() => parseTextHelp(nowhere, '$')), /setUp/);
        const pausedNowhere = {
            ...printed('available'),
            availability: { suggest: { state: 'paused', reason: '', link: { label: 'Change', url: '' } } },
        };
        assert.match(failedPath(() => parseTextHelp(pausedNowhere, '$')), /suggest.*link.*url/);
    });
});

describe('what a drawer offers for an action', () => {
    it('draws nothing where no implementation is there', () => {
        assert.deepEqual(controlOf({ present: false }, 'suggest', 'idle'), { kind: 'hidden' });
    });

    it('draws nothing for an action the implementation does not report, or without its words', () => {
        assert.deepEqual(controlOf(help('available', null), 'translate', 'idle'), { kind: 'hidden' });
        assert.deepEqual(controlOf(parseTextHelp({ ...printed('available'), presentation: {} }, '$'), 'suggest', 'idle'), {
            kind: 'hidden',
        });
    });

    it('draws the implementation\'s button with its own labels, busy while it works, and another one to suggest again', () => {
        assert.deepEqual(controlOf(help('available'), 'suggest', 'idle'), { kind: 'button', action: 'suggest', label: 'Suggest a purpose', busy: false });
        assert.deepEqual(controlOf(help('available'), 'suggest', 'busy'), { kind: 'button', action: 'suggest', label: 'Writing…', busy: true });
        assert.deepEqual(controlOf(help('available'), 'suggest', 'applied'), { kind: 'button', action: 'suggest', label: 'Suggest another', busy: false });
        assert.deepEqual(controlOf(help('available'), 'translate', 'idle'), { kind: 'button', action: 'translate', label: 'Translate', busy: false });
    });

    it('holds a paused action back with the implementation\'s reason and link, an action at a time', () => {
        assert.deepEqual(controlOf(help('paused'), 'suggest', 'idle'), {
            kind: 'paused',
            action: 'suggest',
            label: 'Suggest a purpose',
            reason: 'The daily limit is reached.',
            link: LIFT,
        });
        assert.equal(controlOf(help('paused'), 'translate', 'idle').kind, 'button');
        assert.deepEqual(controlOf(help('available', 'paused'), 'translate', 'idle'), {
            kind: 'paused',
            action: 'translate',
            label: 'Translate',
            reason: '',
            link: null,
        });
    });

    it('says where to set up an action that is not configured, with the link when the admin has one', () => {
        assert.deepEqual(controlOf(help('not_configured'), 'suggest', 'idle'), {
            kind: 'setUp',
            text: 'Set up the helper to write purposes for you.',
            link: { label: 'Set it up', url: 'https://admin.test/helper/setup/' },
        });
        assert.deepEqual(controlOf(help('not_configured', 'available', false), 'suggest', 'idle'), {
            kind: 'setUp',
            text: 'Set up the helper to write purposes for you.',
            link: null,
        });
    });
});
