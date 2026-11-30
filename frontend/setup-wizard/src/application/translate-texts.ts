/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Translating a store view's texts with the text help the server offers: one request per text, one after another,
 * each answer handed on as it arrives so the person sees the draft fill up. Nothing is saved here: the answers go into
 * the draft, and "Save all" stores them.
 *
 * - A text that is not answered stays as it was; its reason is collected for the report.
 * - `paused` or `not_configured` ends the run: every text after it would be refused for the same reason.
 * - Aborting the signal ends the run: the request in flight is dropped and nothing more is sent.
 */

/** One text to translate, and what it is (a title, a button label, a category's name …), as the server names it. */
export interface TranslationRequest {
    readonly text: string;
    readonly kind: string;
    /** The store id the text comes from; 0 for the default scope. */
    readonly from: number;
    /** The store id of the store view it is translated for. */
    readonly to: number;
}

/** Why one text was not answered: the server's own words, or how the request failed. */
export type UnansweredReason =
    | { readonly source: 'server'; readonly text: string | null }
    | { readonly source: 'request'; readonly failure: string };

/** What each outcome of one request carries. */
export interface TranslationOutcomes {
    answered: { readonly text: string };
    paused: { readonly reason: string };
    not_configured: Readonly<Record<never, never>>;
    unanswered: { readonly reason: UnansweredReason };
}

export type TranslationAnswer<K extends keyof TranslationOutcomes = keyof TranslationOutcomes> = {
    [P in K]: { readonly outcome: P } & TranslationOutcomes[P];
}[K];

/** The text help, as the run needs it. Rejects only with the signal's reason once it is aborted. */
export interface TextTranslator {
    translate(request: TranslationRequest, signal: AbortSignal): Promise<TranslationAnswer>;
}

export interface TranslationJob<T> {
    /** Where the answer goes. */
    readonly target: T;
    readonly text: string;
    readonly kind: string;
}

export interface RunListener<T> {
    answered(target: T, text: string): void;
    /** `done` texts of `total` were asked so far. */
    progress(done: number, total: number): void;
}

export type RunEnd =
    | { readonly kind: 'finished' }
    | { readonly kind: 'stopped' }
    | { readonly kind: 'paused'; readonly reason: string }
    | { readonly kind: 'not_configured' };

export interface RunReport {
    readonly end: RunEnd;
    /** Why each text that was asked and not answered was not, in the order asked. */
    readonly unanswered: readonly UnansweredReason[];
}

/** What a run keeps while it goes. */
interface Run<T> {
    readonly listener: RunListener<T>;
    readonly unanswered: UnansweredReason[];
}

/** What one answer does to the run: hands a text on, notes why none came, or ends the run. */
type Settle<K extends keyof TranslationOutcomes> = <T>(
    answer: TranslationAnswer<K>,
    job: TranslationJob<T>,
    run: Run<T>,
) => RunEnd | null;

const SETTLE: { readonly [K in keyof TranslationOutcomes]: Settle<K> } = {
    answered: (answer, job, run) => {
        run.listener.answered(job.target, answer.text);
        return null;
    },
    unanswered: (answer, _job, run) => {
        run.unanswered.push(answer.reason);
        return null;
    },
    paused: (answer) => ({ kind: 'paused', reason: answer.reason }),
    not_configured: () => ({ kind: 'not_configured' }),
};

function settle<K extends keyof TranslationOutcomes, T>(
    answer: TranslationAnswer<K>,
    job: TranslationJob<T>,
    run: Run<T>,
): RunEnd | null {
    const handler: Settle<K> = SETTLE[answer.outcome];
    return handler(answer, job, run);
}

/** Only texts that hold something are worth asking for. */
export const worthTranslating = <T>(jobs: readonly TranslationJob<T>[]): readonly TranslationJob<T>[] =>
    jobs.filter((job) => job.text.trim() !== '');

export async function translateTexts<T>(
    translator: TextTranslator,
    jobs: readonly TranslationJob<T>[],
    route: { readonly from: number; readonly to: number },
    listener: RunListener<T>,
    signal: AbortSignal,
): Promise<RunReport> {
    const unanswered: UnansweredReason[] = [];
    const run: Run<T> = { listener, unanswered };
    const asked = worthTranslating(jobs);
    for (const [index, job] of asked.entries()) {
        if (signal.aborted) {
            return { end: { kind: 'stopped' }, unanswered };
        }
        listener.progress(index, asked.length);
        let answer: TranslationAnswer;
        try {
            answer = await translator.translate({ text: job.text, kind: job.kind, ...route }, signal);
        } catch (error) {
            if (signal.aborted) {
                return { end: { kind: 'stopped' }, unanswered };
            }
            throw error;
        }
        if (signal.aborted) {
            return { end: { kind: 'stopped' }, unanswered };
        }
        const end = settle(answer, job, run);
        if (end !== null) {
            return { end, unanswered };
        }
    }
    listener.progress(asked.length, asked.length);
    return { end: { kind: 'finished' }, unanswered };
}
