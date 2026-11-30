/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The text help's translate endpoint, over the wizard's JSON client: it posts `{text, kind, from, to}` and reads the
 * answer `{outcome, text?, reason?}`.
 *
 * A request that fails as a whole (the network, the deadline, a refusal such as an unknown store) answers this one
 * text as not answered, with the way it failed, so the run goes on with the next text. An answer of the wrong shape
 * is logged and counts the same way. Only the caller's abort rejects.
 */
import {
    at,
    isContractError,
    isRequestError,
    optional,
    record,
    text,
    type JsonClient,
    type Logger,
} from '@hryvinskyi/admin-setup-wizard';
import type {
    TextTranslator,
    TranslationAnswer,
    TranslationOutcomes,
    TranslationRequest,
} from '../application/translate-texts.ts';

/** How long one translation may take: the text help asks a service of its own, which is slower than a lookup. */
export const TRANSLATE_DEADLINE_MS = 45_000;

type Reader<K extends keyof TranslationOutcomes> = (fields: Readonly<Record<string, unknown>>) => TranslationAnswer<K>;

const reason = (fields: Readonly<Record<string, unknown>>): string | null => optional(fields, 'reason', '$', text) ?? null;

/** The outcomes that answer a text or end the run; every other outcome leaves this one text not answered. */
const READERS: Readonly<Record<string, Reader<keyof TranslationOutcomes>>> = {
    answered: (fields) => ({ outcome: 'answered', text: text(fields['text'], at('$', 'text')) }),
    paused: (fields) => ({ outcome: 'paused', reason: reason(fields) ?? '' }),
    not_configured: () => ({ outcome: 'not_configured' }),
};

const unanswered: Reader<'unanswered'> = (fields) => ({
    outcome: 'unanswered',
    reason: { source: 'server', text: reason(fields) },
});

/** The endpoint's answer to one text. */
export function readTranslationAnswer(value: unknown): TranslationAnswer {
    const fields = record(value, '$');
    const outcome = text(fields['outcome'], at('$', 'outcome'));
    return (READERS[outcome] ?? unanswered)(fields);
}

export function createTextHelpClient(client: JsonClient, endpoint: string, logger: Logger): TextTranslator {
    return {
        async translate(request: TranslationRequest, signal: AbortSignal): Promise<TranslationAnswer> {
            try {
                return readTranslationAnswer(
                    await client.post(endpoint, request, { signal, timeoutMs: TRANSLATE_DEADLINE_MS }),
                );
            } catch (error) {
                if (signal.aborted) {
                    throw error;
                }
                if (isRequestError(error)) {
                    return { outcome: 'unanswered', reason: { source: 'request', failure: error.kind } };
                }
                if (isContractError(error)) {
                    logger.error('The text help answered a translation in a shape this page cannot read', error);
                    return { outcome: 'unanswered', reason: { source: 'request', failure: 'server' } };
                }
                throw error;
            }
        },
    };
}
