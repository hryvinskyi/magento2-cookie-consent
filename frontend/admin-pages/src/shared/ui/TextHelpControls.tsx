/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What a drawer shows beside a field for one text-help action, drawn only where the document says an implementation
 * is there: its button with its own labels (busy while it works, the button saying so), the reason it is held back
 * with the link to where the pause is lifted when it offers one, or the line that says where to set it up; after an
 * answer, the line that says whose text this is and the note under it, with *Discard* when the implementation words
 * it, until the page says the answer is no longer the field's. A request that gave no text says why in the
 * implementation's words, or in the page's when it gave none.
 *
 * Every word about the helper is the implementation's, handed through the page's document, or the page's own: this
 * file names nobody.
 */
import type { JSX } from 'preact';
import { Button, OriginLine, type RequestFailure } from '@hryvinskyi/admin-ui';
import { failureText } from '../failure.ts';
import { controlOf, type HelpAction, type HelpLink, type Progress, type TextHelp } from '../domain/text-help.ts';
import { usePage } from './page-context.tsx';

interface Notes {
    idle: Record<never, never>;
    busy: Record<never, never>;
    /** An answer fills the field. */
    applied: Record<never, never>;
    /** Text help gave no text: its reason, if it gave one. */
    unanswered: { readonly reason: string };
    failed: { readonly failure: RequestFailure };
}

export type HelpProgressKind = keyof Notes;

/** Where a request for text help stands, as the controls draw it; a page's own state may carry more. */
export type HelpProgress<K extends HelpProgressKind = HelpProgressKind> = { [P in K]: { readonly kind: P } & Notes[P] }[K];

export interface TextHelpControlsProps {
    readonly help: TextHelp;
    readonly action: HelpAction;
    readonly state: HelpProgress;
    readonly onAsk: () => void;
    readonly onDiscard: () => void;
    /** The page's words for an answer without a text and without a reason; translated. */
    readonly unansweredText: string;
    /** The page's words for a request that failed; translated. */
    readonly failedText: string;
}

const PROGRESS = {
    idle: 'idle',
    busy: 'busy',
    applied: 'applied',
    unanswered: 'idle',
    failed: 'idle',
} as const satisfies Record<HelpProgressKind, Progress>;

const words = (help: TextHelp, key: string): string => (help.present ? (help.presentation.get(key) ?? '') : '');

function LinkTo({ link }: { readonly link: HelpLink | null }): JSX.Element | null {
    return link === null ? null : (
        <a class="hui-button hui-button--link hui-button--anchor" href={link.url}>{link.label}</a>
    );
}

export function TextHelpControls(props: TextHelpControlsProps): JSX.Element | null {
    const { help, action, state, onAsk, onDiscard, unansweredText, failedText } = props;
    const { t } = usePage().translator;
    const control = controlOf(help, action, PROGRESS[state.kind]);
    if (control.kind === 'hidden') {
        return null;
    }
    if (control.kind === 'setUp') {
        return (
            <div class="cc-text-help">
                <span class="cc-text-help__line">{control.text}</span>
                <LinkTo link={control.link} />
            </div>
        );
    }
    const discardLabel = words(help, 'discardLabel');
    const notes: { readonly [K in HelpProgressKind]: (current: HelpProgress<K>) => JSX.Element | null } = {
        idle: () => null,
        busy: () => null,
        applied: () => (
            <>
                <OriginLine
                    text={words(help, 'attribution')}
                    icon="edit_note"
                    own
                    action={discardLabel === '' ? undefined : { label: discardLabel, onClick: onDiscard }}
                />
                <span class="cc-text-help__line">{words(help, 'attributionNote')}</span>
            </>
        ),
        unanswered: (current) => (
            <span class="cc-text-help__line" role="alert">{current.reason === '' ? unansweredText : current.reason}</span>
        ),
        failed: (current) => (
            <span class="cc-text-help__line" role="alert">{failureText(current.failure, t, failedText)}</span>
        ),
    };
    return (
        <div class="cc-text-help">
            <Button
                variant="link"
                onClick={onAsk}
                busy={control.kind === 'button' && control.busy}
                disabled={control.kind === 'paused'}
            >
                {control.label}
            </Button>
            {control.kind === 'paused' && control.reason !== '' ? <span class="cc-text-help__line">{control.reason}</span> : null}
            {control.kind === 'paused' ? <LinkTo link={control.link} /> : null}
            {noteOf(notes, state)}
        </div>
    );
}

function noteOf<K extends HelpProgressKind>(
    notes: { readonly [P in HelpProgressKind]: (current: HelpProgress<P>) => JSX.Element | null },
    state: HelpProgress<K>,
): JSX.Element | null {
    return notes[state.kind](state);
}
