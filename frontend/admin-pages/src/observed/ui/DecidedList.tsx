/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The names already decided, in the tab's order.
 *
 * - Added to the declaration: the declarations made automatically and not reviewed come first, marked so — the page
 *   says "automatically" whichever advisor proposed it — each with *Undo* (after one confirmation: the tracker is
 *   removed and the name waits again, never declared automatically again) and *Mark as reviewed*; then the others,
 *   with who added them and when, and *Open in Declaration*.
 * - Ignored: who ignored each and when, and *Restore*, which puts it back under New.
 *
 * While one act runs, the others wait.
 */
import type { JSX } from 'preact';
import { Badge, Button, CardState, Notice, type Translator } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { ObservedControls } from '../application/use-observed.ts';
import type { ObservedRow } from '../domain/model.ts';
import { categoryName, useObservedEnv, type ObservedEnv } from './observed-env.tsx';
import { DECIDED_PHRASES, EMPTY_PHRASES, KIND_PHRASES } from './observed-words.ts';

export interface DecidedListProps {
    readonly controls: ObservedControls;
}

/** "Added 6 November by jane" or "Ignored …", with or without a person. */
function whenText(row: ObservedRow, env: ObservedEnv, t: Translator['t']): string {
    if (row.decidedAt === null) {
        return '';
    }
    const phrases = DECIDED_PHRASES[row.status];
    const day = env.time.moment(row.decidedAt);
    return row.decidedBy === '' ? t(phrases.nobody, day) : t(phrases.by, day, row.decidedBy);
}

export function DecidedList({ controls }: DecidedListProps): JSX.Element {
    const { t } = usePage().translator;
    const env = useObservedEnv();
    const { state } = controls;
    if (state.listing.kind !== 'loaded') {
        return <p class="cc-observed__loading" aria-busy="true">{t('observed.list.loading')}</p>;
    }
    const rows = state.listing.value.rows;
    if (rows.length === 0) {
        const empty = state.tab === 'ignored' ? EMPTY_PHRASES.ignored : EMPTY_PHRASES.declared;
        return <CardState kind="empty" title={t(empty.title)} text={t(empty.text)} />;
    }
    const busy = state.writing !== null;
    return (
        <>
            <ul class="hui-list cc-observed__decided" aria-label={t(state.tab === 'ignored' ? 'observed.list.label.ignored' : 'observed.list.label.declared')}>
                {rows.map((row) => {
                    const tracker = row.tracker;
                    const acting = state.actingOn === row.id;
                    const parts = [tracker?.provider ?? '', row.host === '' ? t('observed.row.byShop') : row.host, t(KIND_PHRASES[row.kind])]
                        .filter((part, index, all) => part !== '' && all.indexOf(part) === index);
                    const declaration = tracker === null ? null : env.trackerUrl(tracker.id);
                    const confirming = tracker !== null && state.confirmingUndo === tracker.id;
                    return (
                        <li key={row.id} class="hui-list__row cc-observed__decided-row">
                            <div class="hui-list__main">
                                <span class="hui-list__title cc-observed__name">{row.name}</span>
                                <span class="hui-list__meta cc-observed__meta">
                                    {parts.map((part) => <span key={part} class="cc-observed__meta-part">{part}</span>)}
                                </span>
                            </div>
                            <div class="hui-list__aside">
                                {tracker === null || tracker.category === '' ? null : <Badge>{categoryName(env, tracker.category)}</Badge>}
                                {tracker !== null && tracker.automatic ? (
                                    <>
                                        <Badge variant="override">{t('observed.list.automatic')}</Badge>
                                        <Button variant="tertiary" onClick={() => controls.askUndo(row)} disabled={busy}>{t('observed.list.undo')}</Button>
                                        <Button
                                            variant="tertiary"
                                            onClick={() => controls.review(row)}
                                            disabled={busy && !acting}
                                            busy={acting && state.writing === 'review'}
                                        >
                                            {t('observed.list.review')}
                                        </Button>
                                    </>
                                ) : (
                                    <span class="cc-observed__when">{whenText(row, env, t)}</span>
                                )}
                                {row.status === 'ignored' ? (
                                    <Button
                                        variant="tertiary"
                                        onClick={() => controls.restore(row)}
                                        disabled={busy && !acting}
                                        busy={acting}
                                    >
                                        {t('observed.list.restore')}
                                    </Button>
                                ) : null}
                                {declaration !== null && tracker !== null && !tracker.automatic ? (
                                    <a class="hui-button hui-button--link hui-button--anchor" href={declaration}>{t('observed.list.open')}</a>
                                ) : null}
                            </div>
                            {confirming ? (
                                <div class="cc-observed__confirm">
                                    <Notice tone="warning" role="alert">{t('observed.undo.confirm', row.name)}</Notice>
                                    <div class="hui-actions">
                                        <Button
                                            variant="secondary"
                                            onClick={() => controls.confirmUndo(row)}
                                            busy={acting && state.writing === 'undo'}
                                        >
                                            {t('observed.undo.yes')}
                                        </Button>
                                        <Button variant="link" onClick={controls.cancelUndo} disabled={acting}>{t('observed.undo.cancel')}</Button>
                                    </div>
                                </div>
                            ) : null}
                        </li>
                    );
                })}
            </ul>
            {state.tab === 'ignored' ? <p class="cc-observed__footer">{t('observed.ignored.note')}</p> : null}
        </>
    );
}
