/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The list of records, newest first: a whole row opens its record in the drawer, the open row is marked, and a
 * test-mode record carries a "Test" badge. While a page loads, placeholder rows stand in for it; when it cannot be
 * loaded, the card says so — new choices are still recorded — with *Try again*. Nothing recorded yet and nothing the
 * filters match each have their own state. The pager walks the pages the server's cursors reach.
 *
 * Under 960 px the table shortens each consent id to its ends; the drawer shows it whole. The page path and every
 * other text a visitor's browser sent are printed as text.
 */
import type { JSX } from 'preact';
import { Badge, CardState, DataTable, Pager, type TableColumn } from '@hryvinskyi/admin-ui';
import { canRetry, failureText } from '../../shared/failure.ts';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { Remote } from '../application/records-state.ts';
import { shortId } from '../domain/consent-id.ts';
import type { ConsentId, Filters, RecordList, RecordRow } from '../domain/model.ts';
import { listKindOf, type ListKind } from '../domain/records-view.ts';
import { ChoiceBadge } from './ChoiceBadge.tsx';
import { allowedText, storeName } from './record-words.ts';
import { useRecordsEnv } from './records-context.tsx';
import { SOURCE_PHRASES } from './wording.ts';

/** The table's id: the ids of its rows' buttons, where focus returns from the drawer, derive from it. */
export const TABLE_ID = 'cc-records-table';

export interface RecordsListProps {
    readonly list: Remote<RecordList>;
    readonly filters: Filters;
    /** The page shown, from 1. */
    readonly page: number;
    readonly pageSize: number;
    /** The banner is on in some store view. */
    readonly live: boolean;
    readonly marked: ConsentId | null;
    readonly onOpen: (id: ConsentId) => void;
    readonly onNext: () => void;
    readonly onPrevious: () => void;
    readonly onRetry: () => void;
    readonly onClearFilters: () => void;
}

function useColumns(): readonly TableColumn<RecordRow>[] {
    const { translator } = usePage();
    const { t } = translator;
    const { time, stores } = useRecordsEnv();
    return [
        { key: 'time', header: t('records.table.time'), width: '176px', narrowWidth: '132px', cell: (row) => time.short(row.recordedAt) },
        {
            key: 'id',
            header: t('records.table.id'),
            width: 'minmax(0,1.55fr)',
            narrowWidth: 'minmax(0,1fr)',
            cell: (row) => (
                <span class="cc-records__id">
                    <span class="cc-records__id-full">{row.consentId}</span>
                    <span class="cc-records__id-short" aria-hidden="true">{shortId(row.consentId)}</span>
                    {row.test ? <Badge variant="neutral">{t('records.test.badge')}</Badge> : null}
                </span>
            ),
        },
        { key: 'choice', header: t('records.table.choice'), width: '150px', narrowWidth: '128px', cell: (row) => <ChoiceBadge method={row.method} /> },
        {
            key: 'allowed',
            header: t('records.table.allowed'),
            width: 'minmax(0,1fr)',
            cell: (row) => <span class={row.method === 'accept_all' || row.method === 'custom' ? undefined : 'cc-records__muted'}>{allowedText(row, translator)}</span>,
        },
        { key: 'revision', header: t('records.table.revision'), width: '84px', narrowWidth: '78px', cell: (row) => translator.n(row.revision) },
        { key: 'store', header: t('records.table.store'), width: '104px', narrowWidth: '96px', cell: (row) => storeName(row.storeId, stores, t) },
        { key: 'source', header: t('records.table.source'), width: '142px', narrowWidth: '100px', cell: (row) => t(SOURCE_PHRASES[row.source]) },
    ];
}

export function RecordsList(props: RecordsListProps): JSX.Element {
    const { t } = usePage().translator;
    const columns = useColumns();
    const table = (rows: readonly RecordRow[], loading: number): JSX.Element => (
        <DataTable<RecordRow>
            id={TABLE_ID}
            label={t('records.table.label')}
            columns={columns}
            items={rows.map((row) => ({ kind: 'row', row }))}
            rowKey={(row) => row.consentId}
            rowName={(row) => t('records.table.rowName', row.consentId)}
            onOpen={(row) => props.onOpen(row.consentId)}
            openKey={props.marked}
            loading={loading}
        />
    );

    if (props.list.kind === 'loading') {
        return table([], props.pageSize);
    }
    if (props.list.kind === 'failed') {
        const failure = props.list.failure;
        return (
            <CardState
                kind="failed"
                title={failureText(failure, t, t('records.failed.title'))}
                text={t('records.failed.text')}
                action={canRetry(failure) ? { label: t('records.retry'), onClick: props.onRetry } : undefined}
            />
        );
    }
    const list = props.list.value;
    const states: { readonly [K in ListKind]: () => JSX.Element } = {
        rows: () => (
            <>
                {table(list.records, 0)}
                <Pager
                    page={props.page}
                    pageSize={props.pageSize}
                    total={Math.max(list.total, (props.page - 1) * props.pageSize + list.records.length)}
                    onPage={(page) => (page > props.page ? props.onNext() : props.onPrevious())}
                />
            </>
        ),
        empty: () => (
            <CardState
                kind="empty"
                icon="description"
                title={t('records.empty.title')}
                text={t(props.live ? 'records.empty.textLive' : 'records.empty.textOff')}
            />
        ),
        'no-match': () => (
            <CardState
                kind="no-match"
                title={t('records.noMatch.title')}
                text={t('records.noMatch.text')}
                action={{ label: t('records.filter.clear'), onClick: props.onClearFilters }}
            />
        ),
    };
    // A later page emptied by a deletion still shows the pager, which leads back.
    return states[props.page > 1 ? 'rows' : listKindOf(list, props.filters)]();
}
