/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The strip of the admin's export: while its file is built, how many records it prepares and how far it has got, that
 * the page may be left, and *Cancel*; once ready, the file's name, how many records it holds, until when the link
 * works and *Download*; a failed export says so with *Try again*. A start or a cancel that could not be sent says so
 * too. The strip reads what it shows from the export; whether to ask again is the page's.
 */
import type { JSX } from 'preact';
import { Button, Icon, MessageStrip, ProgressBar } from '@hryvinskyi/admin-ui';
import { canRetry, failureText } from '../../shared/failure.ts';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { ExportView } from '../application/records-state.ts';
import type { ExportState } from '../domain/model.ts';
import { stripOf, type StripKind } from '../domain/records-view.ts';
import { timeWithOffset } from './record-words.ts';
import { useRecordsEnv } from './records-context.tsx';

export interface ExportStripProps {
    readonly exports: ExportView;
    readonly onCancel: () => void;
    readonly onRetry: () => void;
}

export function ExportStrip({ exports, onCancel, onRetry }: ExportStripProps): JSX.Element | null {
    const { translator } = usePage();
    const { t, tn } = translator;
    const { time, addresses } = useRecordsEnv();
    const current = exports.current;

    const strips: { readonly [K in StripKind]: (state: ExportState) => JSX.Element | null } = {
        none: () => null,
        preparing: (state) => (
            <MessageStrip tone="info" role="status">
                <span class="cc-records__strip-lines">
                    <span>
                        {state.capped
                            ? t('records.export.preparingCapped', translator.n(state.total))
                            : tn('records.export.preparing', state.total)}
                    </span>
                    <ProgressBar
                        label={t('records.export.progress')}
                        value={state.done}
                        max={state.total}
                        valueText={t('records.export.progressText', translator.n(state.done), translator.n(state.total))}
                    />
                </span>
                <Button variant="tertiary" onClick={onCancel} busy={exports.busy}>{t('records.export.cancel')}</Button>
            </MessageStrip>
        ),
        ready: (state) => (
            <MessageStrip tone="success" role="status">
                <span>
                    {tn(
                        'records.export.ready',
                        state.done,
                        state.fileName,
                        state.expiresAt === null ? '' : timeWithOffset(state.expiresAt, time, t),
                    )}
                </span>
                <a class="hui-button hui-button--tertiary hui-button--anchor" href={addresses.downloadUrl(state.id)}>
                    <Icon name="description" size={16} />
                    {t('records.export.download')}
                </a>
            </MessageStrip>
        ),
        failed: () => (
            <MessageStrip tone="error" role="alert" action={{ label: t('records.retry'), onClick: onRetry, busy: exports.busy }}>
                {t('records.export.failed')}
            </MessageStrip>
        ),
    };

    return (
        <>
            {exports.failure === null ? null : (
                <MessageStrip
                    tone="error"
                    role="alert"
                    action={canRetry(exports.failure) ? { label: t('records.retry'), onClick: onRetry, busy: exports.busy } : undefined}
                >
                    {failureText(exports.failure, t, t('records.export.startFailed'))}
                </MessageStrip>
            )}
            {current === null ? null : strips[stripOf(current)](current)}
        </>
    );
}
