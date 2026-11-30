/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The six checks, one row each in the design's order: a glyph and a word for where the check stands (never the
 * colour alone), its title, what it found in a sentence or two, and for a failure a step can fix, the button that
 * opens that step.
 */
import type { JSX } from 'preact';
import { Button, Icon } from '@hryvinskyi/admin-setup-wizard';
import { CHECK_CODES, type CheckRun } from '../../domain/check-result.ts';
import { ROW_TITLES, ROW_WORDS, rowStates, verdictOf, type FixCode, type RowState } from '../../domain/check-verdict.ts';
import { verdictText, type VerdictWords } from './verdict-text.ts';

/** How each row's state is drawn. */
const LOOKS = {
    passed: { icon: 'check_circle', filled: true, colour: 'var(--hui-ok)', word: 'var(--hui-ok-ink)' },
    failed: { icon: 'error', filled: true, colour: 'var(--hui-error)', word: 'var(--hui-error-ink)' },
    skipped: { icon: 'block', filled: false, colour: 'var(--hui-muted)', word: 'var(--hui-muted)' },
    not_run: { icon: 'hourglass_empty', filled: false, colour: 'var(--hui-faint)', word: 'var(--hui-muted)' },
    checking: { icon: 'progress_activity', filled: false, colour: 'var(--hui-accent)', word: 'var(--hui-accent-ink)' },
    waiting: { icon: 'hourglass_empty', filled: false, colour: 'var(--hui-faint)', word: 'var(--hui-faint)' },
} as const satisfies Record<RowState, { readonly icon: string; readonly filled: boolean; readonly colour: string; readonly word: string }>;

/** The label of the button each fix code shows. */
const FIX_LABELS = { blocking: 'cookie_consent.check.fix.blocking' } as const satisfies Record<FixCode, string>;

export interface CheckRowsProps {
    readonly run: CheckRun | null;
    readonly words: VerdictWords;
    readonly onFix: (fix: FixCode) => void;
}

export function CheckRows({ run, words, onFix }: CheckRowsProps): JSX.Element {
    const { t } = words;
    const states = run === null ? null : rowStates(run);
    return (
        <div data-role="check-rows">
            {CHECK_CODES.map((code) => {
                const state: RowState = states?.get(code) ?? 'waiting';
                const result = run?.results.get(code);
                const verdict = result === undefined ? null : verdictOf(code, result);
                const look = LOOKS[state];
                const word = ROW_WORDS[state];
                const detail = verdict === null ? '' : verdictText(verdict.sentences, words);
                const fix: FixCode | null = state === 'failed' ? verdict?.fix ?? null : null;
                return (
                    <div
                        key={code}
                        data-check={code}
                        data-state={state}
                        style={{
                            display: 'grid',
                            gridTemplateColumns: '22px minmax(0, 1fr) auto',
                            gap: '4px 14px',
                            alignItems: 'start',
                            padding: '14px 22px',
                            borderTop: '1px solid var(--hui-line-faint)',
                            background: state === 'failed' ? '#fffafa' : 'transparent',
                        }}
                    >
                        <span style={{ color: look.colour }}><Icon name={look.icon} size={22} filled={look.filled} /></span>
                        <span style={{ display: 'flex', flexDirection: 'column', gap: '2px', minWidth: 0 }}>
                            <strong style={{ color: state === 'waiting' ? 'var(--hui-muted)' : 'var(--hui-ink)' }}>
                                {t.t(ROW_TITLES[code])}
                            </strong>
                            {detail === '' ? null : (
                                <span
                                    data-role="check-detail"
                                    style={{ color: state === 'failed' ? 'var(--hui-error-ink)' : 'var(--hui-muted)' }}
                                >
                                    {detail}
                                </span>
                            )}
                            {fix === null ? null : (
                                <span style={{ marginTop: '6px' }}>
                                    <Button variant="tertiary" onClick={() => onFix(fix)}>{t.t(FIX_LABELS[fix])}</Button>
                                </span>
                            )}
                        </span>
                        <span data-role="check-word" style={{ fontSize: '12px', fontWeight: 600, lineHeight: '22px', color: look.word }}>
                            {word === null ? '' : t.t(word)}
                        </span>
                    </div>
                );
            })}
        </div>
    );
}
