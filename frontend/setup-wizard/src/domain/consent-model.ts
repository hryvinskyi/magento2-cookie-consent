/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What each consent model means to a visitor, as the Rules step says it: its name and one-line description, the
 * sentence that states what happens under it, the guarantees that still hold, and the one guarantee it gives up.
 *
 * The set of models is closed (the store accepts exactly these three values), so the meanings are one map typed over
 * the union: a model without a meaning does not compile. Everything here is a phrase key; the step words it.
 */

export type ConsentModel = 'opt_in' | 'opt_out' | 'notice';

/** In the order the step offers them. */
export const CONSENT_MODELS: readonly ConsentModel[] = Object.freeze(['opt_in', 'opt_out', 'notice']);

export const isConsentModel = (raw: string): raw is ConsentModel => CONSENT_MODELS.some((model) => model === raw);

export interface ModelMeaning {
    /** Phrase key of the model's name. */
    readonly label: string;
    /** Phrase key of the line under the name. */
    readonly description: string;
    /** Phrase key of the sentence that says what happens under the model. */
    readonly status: string;
    /** Phrase keys of the built-in guarantees that hold under the model, in the order they are listed. */
    readonly holds: readonly string[];
    /** Phrase key of the guarantee the model gives up; null when every one holds. */
    readonly breaks: string | null;
}

const MODEL = 'cookie_consent.rules.model.';
const BUILT_IN = 'cookie_consent.rules.built_in.';

const MEANINGS = Object.freeze({
    opt_in: {
        label: `${MODEL}opt_in.label`,
        description: `${MODEL}opt_in.description`,
        status: `${MODEL}opt_in.status`,
        holds: [`${BUILT_IN}before_choice`, `${BUILT_IN}same_look`, `${BUILT_IN}nothing_preset`, `${BUILT_IN}refuse_anytime`],
        breaks: null,
    },
    opt_out: {
        label: `${MODEL}opt_out.label`,
        description: `${MODEL}opt_out.description`,
        status: `${MODEL}opt_out.status`,
        holds: [`${BUILT_IN}same_look`, `${BUILT_IN}refuse_anytime`],
        breaks: `${BUILT_IN}runs_before_choice`,
    },
    notice: {
        label: `${MODEL}notice.label`,
        description: `${MODEL}notice.description`,
        status: `${MODEL}notice.status`,
        holds: [`${BUILT_IN}same_look`],
        breaks: `${BUILT_IN}cannot_refuse`,
    },
} satisfies Record<ConsentModel, ModelMeaning>);

export const meaningOf = (model: ConsentModel): ModelMeaning => MEANINGS[model];
