/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import {
    translateTexts,
    type TextTranslator,
    type TranslationAnswer,
    type TranslationJob,
    type TranslationRequest,
} from './translate-texts.ts';

const JOBS: readonly TranslationJob<string>[] = [
    { target: 'title', text: 'We use cookies', kind: 'banner_title' },
    { target: 'empty', text: '  ', kind: 'link_text' },
    { target: 'accept', text: 'Accept all', kind: 'button_label' },
    { target: 'reject', text: 'Reject all', kind: 'button_label' },
];

function translator(...answers: readonly TranslationAnswer[]): TextTranslator & { readonly asked: TranslationRequest[] } {
    const asked: TranslationRequest[] = [];
    const queue = [...answers];
    return {
        asked,
        translate: async (request) => {
            asked.push(request);
            const answer = queue.shift();
            if (answer === undefined) {
                throw new Error('asked more than scripted');
            }
            return answer;
        },
    };
}

function listener() {
    const answered: [string, string][] = [];
    const progress: [number, number][] = [];
    return {
        answered,
        progress,
        listener: {
            answered: (target: string, text: string) => answered.push([target, text]),
            progress: (done: number, total: number) => progress.push([done, total]),
        },
    };
}

describe('translating a store view\'s texts', () => {
    it('asks one text at a time, skipping blank ones, and hands each answer on', async () => {
        const help = translator(
            { outcome: 'answered', text: 'Wir verwenden Cookies' },
            { outcome: 'answered', text: 'Alle akzeptieren' },
            { outcome: 'unanswered', reason: { source: 'server', text: 'The text could not be used.' } },
        );
        const seen = listener();
        const report = await translateTexts(help, JOBS, { from: 0, to: 2 }, seen.listener, new AbortController().signal);
        assert.deepEqual(help.asked, [
            { text: 'We use cookies', kind: 'banner_title', from: 0, to: 2 },
            { text: 'Accept all', kind: 'button_label', from: 0, to: 2 },
            { text: 'Reject all', kind: 'button_label', from: 0, to: 2 },
        ]);
        assert.deepEqual(seen.answered, [['title', 'Wir verwenden Cookies'], ['accept', 'Alle akzeptieren']]);
        assert.deepEqual(seen.progress, [[0, 3], [1, 3], [2, 3], [3, 3]]);
        assert.deepEqual(report, {
            end: { kind: 'finished' },
            unanswered: [{ source: 'server', text: 'The text could not be used.' }],
        });
    });

    it('ends the run at the first paused answer: the rest would be refused the same way', async () => {
        const help = translator({ outcome: 'paused', reason: 'Today’s limit is reached.' });
        const report = await translateTexts(help, JOBS, { from: 0, to: 2 }, listener().listener, new AbortController().signal);
        assert.equal(help.asked.length, 1);
        assert.deepEqual(report.end, { kind: 'paused', reason: 'Today’s limit is reached.' });
    });

    it('ends the run when nothing is set up to answer', async () => {
        const help = translator({ outcome: 'answered', text: 'Wir verwenden Cookies' }, { outcome: 'not_configured' });
        const report = await translateTexts(help, JOBS, { from: 0, to: 2 }, listener().listener, new AbortController().signal);
        assert.equal(help.asked.length, 2);
        assert.deepEqual(report.end, { kind: 'not_configured' });
    });

    it('sends nothing more once stopped, and drops the answer in flight', async () => {
        const controller = new AbortController();
        const asked: TranslationRequest[] = [];
        const help: TextTranslator = {
            translate: async (request) => {
                asked.push(request);
                controller.abort();
                return { outcome: 'answered', text: 'too late' };
            },
        };
        const seen = listener();
        const report = await translateTexts(help, JOBS, { from: 0, to: 2 }, seen.listener, controller.signal);
        assert.equal(asked.length, 1);
        assert.deepEqual(seen.answered, []);
        assert.deepEqual(report.end, { kind: 'stopped' });
    });
});
