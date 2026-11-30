/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The drawer a record opens in: its consent id in full with *Copy ID*, the record itself, and in the footer *Download
 * as PDF* — one document with everything shown, to hand to the visitor or an authority.
 *
 * For an admin who may delete histories, *Delete history* sits at the footer's far end. It asks once, in the drawer,
 * worded from how many records the server says would go — this one alone, or this one and every earlier and later
 * record of its history — and that the consent in the visitor's browser and the statistics do not change. A history
 * too long to delete here is refused in the drawer, which stays open.
 */
import type { JSX } from 'preact';
import { useState } from 'preact/hooks';
import { Button, Drawer, Icon, Notice, rowOpenerId } from '@hryvinskyi/admin-ui';
import { canRetry, failureText } from '../../shared/failure.ts';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { Deletion, DrawerState } from '../application/records-state.ts';
import type { ConsentId, OpenedRecord } from '../domain/model.ts';
import { RecordView } from './RecordView.tsx';
import { TABLE_ID } from './RecordsList.tsx';
import { useRecordsEnv } from './records-context.tsx';

export interface RecordDrawerProps {
    readonly drawer: DrawerState;
    readonly mayDelete: boolean;
    readonly onClose: () => void;
    readonly onRetry: (id: ConsentId) => void;
    readonly onAskDeletion: () => void;
    readonly onKeep: () => void;
    readonly onDelete: () => void;
}

type CopyState = 'idle' | 'copied' | 'failed';

const COPY_PHRASES = {
    idle: 'records.drawer.copy',
    copied: 'records.drawer.copied',
    failed: 'records.drawer.copyFailed',
} as const satisfies Record<CopyState, string>;

function CopyButton({ id }: { readonly id: ConsentId }): JSX.Element {
    const { t } = usePage().translator;
    const { clipboard } = useRecordsEnv();
    const [copy, setCopy] = useState<CopyState>('idle');
    return (
        <span aria-live="polite">
            <Button
                variant="link"
                icon={copy === 'copied' ? 'check' : undefined}
                onClick={() => {
                    void clipboard.write(id).then(() => setCopy('copied'), () => setCopy('failed'));
                }}
            >
                {t(COPY_PHRASES[copy])}
            </Button>
        </span>
    );
}

function DeletionPart({ deletion, opened, onKeep, onDelete }: {
    readonly deletion: Deletion;
    readonly opened: OpenedRecord;
    readonly onKeep: () => void;
    readonly onDelete: () => void;
}): JSX.Element | null {
    const { translator } = usePage();
    const { t, tn } = translator;
    const count = opened.erase?.count ?? 0;
    const confirm = (busy: boolean): JSX.Element => (
        <Notice tone="error" role="alert">
            <p>{tn('records.delete.ask', count)}</p>
            <p>{t('records.delete.keeps')}</p>
            <span class="hui-actions cc-records__delete-actions">
                <Button variant="tertiary" busy={busy} onClick={onDelete}>{tn('records.delete.confirm', count)}</Button>
                <Button variant="link" onClick={onKeep}>{t('records.delete.cancel')}</Button>
            </span>
        </Notice>
    );
    const parts: { readonly [K in Deletion['kind']]: (state: Deletion) => JSX.Element | null } = {
        idle: () => null,
        confirming: () => confirm(false),
        deleting: () => confirm(true),
        'too-long': () => <Notice tone="error" role="alert">{t('records.delete.tooLong')}</Notice>,
        // A deletion that failed asks again; it is sent again only when the admin confirms it again.
        failed: (state) => (
            <>
                <Notice tone="error" role="alert">
                    {state.kind === 'failed' ? failureText(state.failure, t, t('records.delete.failed')) : ''}
                </Notice>
                {confirm(false)}
            </>
        ),
    };
    return parts[deletion.kind](deletion);
}

export function RecordDrawer(props: RecordDrawerProps): JSX.Element | null {
    const { t } = usePage().translator;
    const { addresses } = useRecordsEnv();
    const drawer = props.drawer;
    if (drawer.kind === 'closed') {
        return null;
    }
    const id = drawer.kind === 'open' ? drawer.opened.detail.record.consentId : drawer.id;
    const pdf = (
        <>
            <a class="hui-button hui-button--secondary hui-button--anchor" href={addresses.pdfUrl(id)}>
                <Icon name="description" size={18} />
                {t('records.pdf')}
            </a>
            <span class="cc-records__pdf-note">{t('records.pdf.note')}</span>
        </>
    );
    const offersDeletion = drawer.kind === 'open' && props.mayDelete && drawer.opened.erase !== null
        && drawer.deletion.kind === 'idle';

    const bodies: { readonly [K in DrawerState['kind']]: () => JSX.Element | null } = {
        closed: () => null,
        loading: () => <p class="cc-records__drawer-line" aria-busy="true">{t('records.drawer.loading')}</p>,
        failed: () => (drawer.kind === 'failed' ? (
            <Notice
                tone="error"
                role="alert"
                action={canRetry(drawer.failure) ? { label: t('records.retry'), onClick: () => props.onRetry(drawer.id) } : undefined}
            >
                {failureText(drawer.failure, t, t('records.drawer.failed'))}
            </Notice>
        ) : null),
        open: () => (drawer.kind === 'open' ? (
            <>
                <RecordView detail={drawer.opened.detail} />
                <DeletionPart deletion={drawer.deletion} opened={drawer.opened} onKeep={props.onKeep} onDelete={props.onDelete} />
            </>
        ) : null),
    };

    return (
        <Drawer
            title={id}
            eyebrow={t('records.drawer.eyebrow')}
            titleStyle="code"
            aside={<CopyButton id={id} />}
            onClose={props.onClose}
            actions={drawer.kind === 'open' ? pdf : undefined}
            destructive={offersDeletion ? { label: t('records.delete.link'), onClick: props.onAskDeletion } : undefined}
            returnFocusId={rowOpenerId(TABLE_ID, id)}
        >
            {bodies[drawer.kind]()}
        </Drawer>
    );
}
