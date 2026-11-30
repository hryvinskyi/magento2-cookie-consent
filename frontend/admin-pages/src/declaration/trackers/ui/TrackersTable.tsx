/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The trackers in a table grouped by category, in the order visitors see the categories: a group row says how many
 * trackers it holds and how the category is offered, and folds on a click; a row opens the drawer. A row names the
 * tracker with where it came from, its provider, the purpose the scope shows (grey and marked where the scope shows
 * another language's text) with the warning words for a missing one, how long it is kept, and its kind.
 */
import type { JSX } from 'preact';
import { Badge, DataTable, type TableColumn, type TableItem } from '@hryvinskyi/admin-ui';
import { usePage } from '../../../shared/ui/page-context.tsx';
import type { CategoryRow } from '../../domain/model.ts';
import { shownText } from '../../domain/preview.ts';
import { groupsOf, shownPurpose, statusOf, warningOf, type Group, type RowWarning } from '../domain/tracker-listing.ts';
import type { TrackerRow } from '../domain/tracker-model.ts';
import { KIND_PHRASES, STATUS_PHRASES, keptForText, sourceText } from './tracker-words.ts';

export const TABLE_ID = 'cc-trackers-table';

const CHANGE_PHRASES = {
    added: 'declaration.trackers.change.added',
    edited: 'declaration.trackers.change.edited',
} as const satisfies Record<NonNullable<TrackerRow['change']>, string>;

export interface TrackersTableProps {
    /** The trackers the chips and the search leave. */
    readonly rows: readonly TrackerRow[];
    readonly categories: readonly CategoryRow[];
    readonly scope: number;
    readonly lifetimeDays: number;
    /** The default texts' language, for what a store view that shows them says. */
    readonly defaultLanguage: string;
    readonly folded: readonly string[];
    /** The chips, the search or a category narrow the list, so a group without a tracker is left out. */
    readonly narrowed: boolean;
    /** The tracker whose drawer is open. */
    readonly openId: number | null;
    readonly loading: boolean;
    readonly onToggle: (code: string) => void;
    readonly onOpen: (id: number) => void;
}

const placeholders = 8;

export function TrackersTable(props: TrackersTableProps): JSX.Element {
    const { translator, format } = usePage();
    const { t, tn } = translator;
    const { scope } = props;
    const nameOf = (group: Group): string => {
        const name = group.category === null ? group.code : shownText(group.category, scope, null).name;
        return name === '' ? t('declaration.trackers.untitled') : name;
    };
    const warning = (row: TrackerRow): JSX.Element | null => {
        const words: { readonly [W in Exclude<RowWarning, null>]: string } = {
            noPurpose: t('declaration.trackers.warn.noPurpose'),
            showsDefault: t('declaration.trackers.warn.showsDefault', props.defaultLanguage),
        };
        const kind = warningOf(row, scope);
        return kind === null ? null : <Badge variant="neutral" icon="warning">{words[kind]}</Badge>;
    };
    const columns: readonly TableColumn<TrackerRow>[] = [
        {
            key: 'name',
            header: t('declaration.trackers.col.name'),
            width: 'minmax(0,1.5fr)',
            narrowWidth: 'minmax(0,1.5fr)',
            cell: (row) => (
                <span class="cc-trackers__name">
                    <span class="cc-trackers__pattern">
                        {row.pattern}
                        {row.change === null ? null : <Badge variant="override">{t(CHANGE_PHRASES[row.change])}</Badge>}
                    </span>
                    <span class="cc-trackers__source">{sourceText(row, translator, format)}</span>
                </span>
            ),
        },
        {
            key: 'provider',
            header: t('declaration.trackers.col.provider'),
            width: 'minmax(0,.8fr)',
            cell: (row) => row.provider,
        },
        {
            key: 'purpose',
            header: t('declaration.trackers.col.purpose'),
            width: 'minmax(0,2.3fr)',
            narrowWidth: 'minmax(0,1.9fr)',
            cell: (row) => {
                const shown = shownPurpose(row, scope);
                return (
                    <span class="cc-trackers__purpose">
                        {shown.text === '' ? null : <span class={shown.falling ? 'cc-trackers__muted' : undefined}>{shown.text}</span>}
                        {warning(row)}
                    </span>
                );
            },
        },
        {
            key: 'keptFor',
            header: t('declaration.trackers.col.keptFor'),
            width: '104px',
            narrowWidth: '88px',
            cell: (row) => keptForText(row, scope, props.lifetimeDays, translator),
        },
        {
            key: 'kind',
            header: t('declaration.trackers.col.kind'),
            width: '120px',
            narrowWidth: '104px',
            cell: (row) => t(KIND_PHRASES[row.kind]),
        },
    ];
    const items: readonly TableItem<TrackerRow>[] = groupsOf(props.rows, props.categories, props.narrowed).flatMap((group) => {
        const expanded = !props.folded.includes(group.code);
        const status = statusOf(group.category);
        return [
            {
                kind: 'group' as const,
                group: {
                    key: group.code,
                    label: nameOf(group),
                    count: tn('declaration.trackers.count', group.rows.length),
                    aside: (
                        <Badge variant={status === 'alwaysOn' ? 'fixed' : status === 'notOffered' ? 'off' : 'neutral'}>
                            {t(STATUS_PHRASES[status])}
                        </Badge>
                    ),
                    expanded,
                    onToggle: () => props.onToggle(group.code),
                },
            },
            ...(expanded ? group.rows.map((row) => ({ kind: 'row' as const, row })) : []),
        ];
    });
    return (
        <DataTable
            id={TABLE_ID}
            label={t('declaration.trackers.table.label')}
            columns={columns}
            items={props.loading ? [] : items}
            rowKey={(row) => String(row.id)}
            rowName={(row) => row.pattern}
            onOpen={(row) => props.onOpen(row.id)}
            openKey={props.openId === null ? null : String(props.openId)}
            flagOf={(row) => (row.needsText ? 'warning' : undefined)}
            loading={props.loading ? placeholders : 0}
        />
    );
}
