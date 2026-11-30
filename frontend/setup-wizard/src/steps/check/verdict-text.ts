/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The text of a verdict's sentences, in the admin's language: each parameter formatted the way its kind asks — names
 * joined as the locale lists them, numbers the locale's way, counted phrases in their plural form, categories by
 * their names, a store view by its name, a step by its number.
 */
import type { Translator } from '@hryvinskyi/admin-setup-wizard';
import type { Sentence, VerdictParam } from '../../domain/check-verdict.ts';

export interface VerdictWords {
    readonly t: Translator;
    /** A category's name by its code; the code when the draft holds no such category. */
    categoryName(code: string): string;
    /** A store view's name by its code; the code when the wizard holds no such store view. */
    storeName(code: string): string;
    /** A step's place in the wizard; null when the step is not on the page. */
    stepNumber(step: string): number | null;
}

type ParamKind = VerdictParam['kind'];

type ParamHandlers = {
    readonly [K in ParamKind]: (param: Extract<VerdictParam, { readonly kind: K }>, words: VerdictWords) => string;
};

const PARAMS: ParamHandlers = {
    text: (param) => param.text,
    number: (param, words) => words.t.n(param.value),
    names: (param, words) => words.t.list(param.names),
    count: (param, words) => words.t.tn(param.key, param.count),
    categories: (param, words) => words.t.list(param.codes.map((code) => words.categoryName(code))),
    store: (param, words) => words.storeName(param.code),
    step: (param, words) => {
        const number = words.stepNumber(param.step);
        return number === null ? '' : words.t.n(number);
    },
};

function paramText<K extends ParamKind>(param: Extract<VerdictParam, { readonly kind: K }>, words: VerdictWords): string {
    const handler: ParamHandlers[K] = PARAMS[param.kind];
    return handler(param, words);
}

export function sentenceText(sentence: Sentence, words: VerdictWords): string {
    const params = sentence.params.map((param) => paramText(param, words));
    return sentence.count === undefined
        ? words.t.t(sentence.key, ...params)
        : words.t.tn(sentence.key, sentence.count, ...params);
}

/** A verdict's sentences as one text. */
export const verdictText = (sentences: readonly Sentence[], words: VerdictWords): string =>
    sentences.map((sentence) => sentenceText(sentence, words)).join(' ');
