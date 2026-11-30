/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The message under the page's header about the last act: what was added — and what happened about the host that
 * wrote it — with the reminder that visitors who already chose are asked again only once the revision is raised and
 * *Ask everyone again* for an admin who may raise it; that someone else decided a name first; what failed or was
 * refused; that collection is on, and where a website still keeps it off; that every visitor is asked again.
 *
 * Asking every visitor again waits for one confirmation that says what it does.
 */
import type { JSX } from 'preact';
import { Button, MessageStrip, type MessageAction, type RequestFailure, type Translator } from '@hryvinskyi/admin-ui';
import { failureText } from '../../shared/failure.ts';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { Notice, NoticeKind, RaiseState } from '../application/observed-state.ts';
import type { Added, AddedKind } from '../domain/outcome-view.ts';
import { categoryName, useObservedEnv, type ObservedEnv } from './observed-env.tsx';
import { ACT_REFUSALS, ADDED_PHRASES, FAILED_PHRASES } from './observed-words.ts';

export interface NoticeStripProps {
    readonly notice: Notice | null;
    readonly raise: RaiseState;
    readonly onAskRaise: () => void;
    readonly onConfirmRaise: () => void;
    readonly onCancelRaise: () => void;
    readonly onDismiss: () => void;
}

/** The reasons the revision raise refuses for, each with its own words. */
const RAISE_REFUSALS: Readonly<Record<string, string>> = {
    exhausted: 'observed.raise.exhausted',
    unknown_revision: 'observed.raise.unknownRevision',
};

/** The phrase of a refused raise, when the server gave a reason the page words. */
const raiseRefusalOf = (failure: RequestFailure): string | null =>
    failure.kind === 'rejected' && failure.reason !== null ? (RAISE_REFUSALS[failure.reason] ?? null) : null;

/** The sentence about one name added, by what happened about its host. */
function addedText(added: Added, env: ObservedEnv, t: Translator['t']): string {
    const words: { readonly [K in AddedKind]: (current: Added<K>) => string } = {
        held: (current) => t(ADDED_PHRASES.held, current.name, categoryName(env, current.category), current.host),
        existing: (current) => t(
            ADDED_PHRASES.existing,
            current.name,
            categoryName(env, current.category),
            current.host,
            current.rule,
            categoryName(env, current.ruleCategory),
        ),
        existingOff: (current) => t(
            ADDED_PHRASES.existingOff,
            current.name,
            categoryName(env, current.category),
            current.host,
            current.rule,
            categoryName(env, current.ruleCategory),
        ),
        plain: (current) => t(ADDED_PHRASES.plain, current.name, categoryName(env, current.category)),
        already: (current) => t(ADDED_PHRASES.already, current.name, current.pattern),
    };
    return addedWords(words, added);
}

function addedWords<K extends AddedKind>(
    words: { readonly [P in AddedKind]: (current: Added<P>) => string },
    added: Added<K>,
): string {
    return words[added.kind](added);
}

interface Strip {
    readonly tone: 'success' | 'info' | 'error';
    readonly text: string;
    /** Whether the reminder about raising the revision follows, with *Ask everyone again*. */
    readonly raisable: boolean;
}

function stripOf(notice: Notice, env: ObservedEnv, translator: Translator): Strip {
    const { t, tn, list } = translator;
    const strips: { readonly [K in NoticeKind]: (current: Notice<K>) => Strip } = {
        added: (current) => ({ tone: 'success', text: addedText(current.added, env, t), raisable: current.added.kind !== 'already' }),
        addedMany: (current) => ({
            tone: current.refused > 0 ? 'info' : 'success',
            text: [
                ...(current.added > 0 ? [tn('observed.added.many', current.added, categoryName(env, current.category))] : []),
                ...(current.refused > 0 ? [tn('observed.added.manyRefused', current.refused)] : []),
            ].join(' '),
            raisable: current.added > 0,
        }),
        decided: (current) => ({
            tone: 'info',
            text: t(current.outcome.result === 'gone' ? 'observed.decided.gone' : 'observed.decided.notWaiting', current.outcome.name),
            raisable: false,
        }),
        failed: (current) => ({ tone: 'error', text: failureText(current.failure, t, t(FAILED_PHRASES[current.act])), raisable: false }),
        refusedAct: (current) => ({
            tone: 'error',
            text: t(ACT_REFUSALS[current.reason]),
            raisable: false,
        }),
        started: (current) => ({
            tone: 'success',
            text: current.offWebsites.length === 0
                ? t('observed.started.on')
                : t('observed.started.offWebsites', list(current.offWebsites)),
            raisable: false,
        }),
        raised: (current) => ({ tone: 'success', text: t('observed.raise.done', current.revision), raisable: false }),
        raiseFailed: (current) => {
            const refusal = raiseRefusalOf(current.failure);
            return {
                tone: 'error',
                text: refusal === null ? failureText(current.failure, t, t('observed.raise.failed')) : t(refusal),
                raisable: false,
            };
        },
    };
    return stripWords(strips, notice);
}

function stripWords<K extends NoticeKind>(
    strips: { readonly [P in NoticeKind]: (current: Notice<P>) => Strip },
    notice: Notice<K>,
): Strip {
    return strips[notice.kind](notice);
}

export function NoticeStrip({ notice, raise, onAskRaise, onConfirmRaise, onCancelRaise, onDismiss }: NoticeStripProps): JSX.Element | null {
    const { translator } = usePage();
    const { t } = translator;
    const env = useObservedEnv();
    if (notice === null) {
        return null;
    }
    const strip = stripOf(notice, env, translator);
    const raisable = strip.raisable && env.permissions.raise;
    if (raisable && raise !== 'idle') {
        return (
            <MessageStrip
                tone="warning"
                role="alert"
                action={{ label: raise === 'raising' ? t('observed.raise.busy') : t('observed.raise.ask'), onClick: onConfirmRaise, busy: raise === 'raising' }}
            >
                {t('observed.raise.confirm')}{' '}
                <Button variant="link" onClick={onCancelRaise}>{t('observed.raise.cancel')}</Button>
            </MessageStrip>
        );
    }
    const action: MessageAction | undefined = raisable ? { label: t('observed.raise.ask'), onClick: onAskRaise } : undefined;
    return (
        <MessageStrip tone={strip.tone} role={strip.tone === 'error' ? 'alert' : 'status'} action={action}>
            <strong>{strip.text}</strong>
            {strip.raisable ? <> {t('observed.added.revision')}</> : null}{' '}
            <Button variant="link" onClick={onDismiss}>{t('observed.dismiss')}</Button>
        </MessageStrip>
    );
}
