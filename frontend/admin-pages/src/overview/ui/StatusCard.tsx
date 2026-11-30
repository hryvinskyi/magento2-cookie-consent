/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Whether the banner is live, in a word and a line, the facts the modules contribute, and the way on: *Switch on*
 * while it is off, *Open setup* while it is live — each only when the admin may open setup.
 */
import type { JSX } from 'preact';
import { Icon, type Translator } from '@hryvinskyi/admin-ui';
import type { Format } from '../../shared/format.ts';
import { LinkButton } from '../../shared/ui/LinkButton.tsx';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { Status } from '../domain/model.ts';
import { statusNote, type NotePart, type NotePartKind } from '../domain/overview-view.ts';

type NoteWords = { [K in NotePartKind]: (part: NotePart<K>, translator: Translator, format: Format) => string };

const NOTE_WORDS: NoteWords = {
    asked: (part, { tn }) => tn('overview.status.asked', part.count),
    switchedOnToday: (part, { t }, format) => t('overview.status.switchedOnToday', format.time(part.at)),
    switchedOn: (part, { t }, format) => t('overview.status.switchedOn', format.day(part.at)),
    notAsked: (_part, { t }) => t('overview.status.notAsked'),
    setupFinished: (part, { t }, format) => t('overview.status.setupFinished', format.day(part.at)),
};

function noteText<K extends NotePartKind>(part: NotePart<K>, translator: Translator, format: Format): string {
    return NOTE_WORDS[part.kind](part, translator, format);
}

export function StatusCard({ status, setup }: { readonly status: Status; readonly setup: string | null }): JSX.Element {
    const { translator, format, clock } = usePage();
    const { t } = translator;
    const now = clock.now();
    const note = statusNote(status, (at) => format.sameDay(at, now)).map((part) => noteText(part, translator, format));
    return (
        <section class="hui-card cc-overview__status" aria-label={t('overview.status.title')}>
            <div class="hui-status" data-state={status.live ? 'ok' : undefined}>
                <div class="hui-status__summary">
                    <span class="hui-status__tile">
                        <Icon name={status.live ? 'check_circle' : 'visibility_off'} size={24} filled />
                    </span>
                    <div class="hui-status__words">
                        <span class="hui-status__word">{t(status.live ? 'overview.status.live' : 'overview.status.off')}</span>
                        <span class="hui-status__note">{note.join(' ')}</span>
                    </div>
                </div>
            </div>
            {status.facts.length === 0 ? null : (
                <dl class="hui-facts cc-overview__facts">
                    {status.facts.map((fact) => (
                        <div key={fact.code} class="hui-facts__item">
                            <dt class="hui-facts__label">{fact.label}</dt>
                            <dd class="hui-facts__value">{fact.value}</dd>
                        </div>
                    ))}
                </dl>
            )}
            {setup === null ? null : (
                <div class="hui-actions cc-overview__status-actions">
                    {status.live
                        ? <LinkButton href={setup} variant="secondary">{t('overview.status.openSetup')}</LinkButton>
                        : <LinkButton href={setup} variant="primary" forward>{t('overview.status.switchOn')}</LinkButton>}
                </div>
            )}
        </section>
    );
}
