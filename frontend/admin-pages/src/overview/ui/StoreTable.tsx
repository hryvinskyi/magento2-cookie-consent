/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** How each store view chose, as shares of its own total, for every store view together. */
import type { JSX } from 'preact';
import { DataTable, type TableColumn } from '@hryvinskyi/admin-ui';
import { CardFrame } from '../../shared/ui/CardFrame.tsx';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { Choices, StoreView } from '../domain/model.ts';
import { basisWords, PART_NAMES, partsOf, storeRows, type StoreRow } from '../domain/overview-view.ts';

const NUMBER_WIDTH = '104px';

export function StoreTable({ choices, stores }: { readonly choices: Choices; readonly stores: readonly StoreView[] }): JSX.Element {
    const { translator: { t }, format } = usePage();
    const words = basisWords(choices.basis);
    const nameOf = (row: StoreRow): string => row.view?.name ?? t('overview.table.unknownStore', format.number(row.storeId));
    const columns: TableColumn<StoreRow>[] = [
        {
            key: 'store',
            header: t('overview.table.store'),
            width: 'minmax(0,1.6fr)',
            cell: (row) => (
                <span class="cc-overview__store-cell">
                    <span class="cc-overview__store-name">{nameOf(row)}</span>
                    {row.view === null ? null : (
                        <span class="cc-overview__store-sub">{t('overview.table.storeSub', row.view.website, row.view.locale)}</span>
                    )}
                </span>
            ),
        },
        {
            key: 'total',
            header: t(words.tableTotal),
            width: '96px',
            narrowWidth: '76px',
            align: 'end',
            cell: (row) => format.number(row.split.total),
        },
        ...words.parts.map((part): TableColumn<StoreRow> => ({
            key: part,
            header: t(PART_NAMES[part]),
            width: NUMBER_WIDTH,
            narrowWidth: '84px',
            align: 'end',
            cell: (row) => format.percent(partsOf(row.split, choices.basis).find((value) => value.part === part)?.share ?? 0),
        })),
        {
            key: 'privacy',
            header: t('overview.table.privacy'),
            width: '132px',
            narrowWidth: '108px',
            align: 'end',
            cell: (row) => t(words.tableOf, format.percent(row.split.privacySignalShare)),
        },
    ];
    return (
        <CardFrame icon="translate" title={t('overview.table.title')} subtitle={t(words.tableSubtitle)}>
            <DataTable
                id="cookie-consent-overview-stores"
                label={t('overview.table.label')}
                columns={columns}
                items={storeRows(choices, stores).map((row) => ({ kind: 'row', row }))}
                rowKey={(row) => String(row.storeId)}
                rowName={nameOf}
            />
        </CardFrame>
    );
}
