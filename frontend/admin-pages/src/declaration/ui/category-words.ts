/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The page's words for what the server answered: a refusal, and what the last change came to. A refusal of a delete
 * that trackers or rules hold up says how many of each; every other refusal has the words the server's reason maps
 * to.
 */
import type { RequestFailure, Translator } from '@hryvinskyi/admin-ui';
import { failureText } from '../../shared/failure.ts';
import type { Outcome, OutcomeKind } from '../application/declaration-state.ts';
import type { Refusal } from '../domain/model.ts';

/** The words for a refusal. */
export function refusalText(refusal: Refusal, translator: Translator): string {
    const { t, tn, list } = translator;
    const held = refusal.trackers + refusal.rules;
    if (refusal.reason !== 'in_use' || held === 0) {
        return t(`declaration.refused.${refusal.reason}`);
    }
    const parts = [
        refusal.trackers > 0 ? tn('declaration.category.trackers', refusal.trackers) : '',
        refusal.rules > 0 ? tn('declaration.category.rules', refusal.rules) : '',
    ].filter((part) => part !== '');
    return t('declaration.category.inUse', list(parts));
}

/** The tone each outcome is shown in. */
export const OUTCOME_TONES = {
    offered: 'success',
    added: 'success',
    deleted: 'success',
    texts: 'success',
    refused: 'error',
    writeFailed: 'error',
    orderFailed: 'error',
} as const satisfies Record<OutcomeKind, 'success' | 'error'>;

const failed = (failure: RequestFailure, t: Translator['t'], key: string): string => failureText(failure, t, t(key));

/** The words of each outcome; `nameOf` gives a category's name in the scope shown. */
export function outcomeText(outcome: Outcome, translator: Translator, nameOf: (code: string) => string): string {
    const { t } = translator;
    const words: { [K in OutcomeKind]: (current: Outcome<K>) => string } = {
        offered: (current) => t(
            current.offered ? 'declaration.done.offered' : 'declaration.done.notOffered',
            nameOf(current.code),
            current.revision,
        ),
        added: (current) => t('declaration.done.added', nameOf(current.code), current.revision),
        deleted: (current) => (current.raised ? t('declaration.done.deletedAsked', current.revision) : t('declaration.done.deleted')),
        texts: (current) => t('declaration.done.texts', nameOf(current.code)),
        refused: (current) => refusalText(current.refusal, translator),
        writeFailed: (current) => failed(current.failure, t, 'declaration.failed.write'),
        orderFailed: (current) => failed(current.failure, t, 'declaration.failed.order'),
    };
    return wordsOf(words, outcome);
}

function wordsOf<K extends OutcomeKind>(words: { [P in OutcomeKind]: (current: Outcome<P>) => string }, outcome: Outcome<K>): string {
    return words[outcome.kind](outcome);
}
