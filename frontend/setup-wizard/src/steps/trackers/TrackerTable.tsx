/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Trackers table: six columns — Name (with the row's source in a small line under it), Provider, Purpose, Kept
 * for, Kind and Category — drawn by the kit's data table, a row that needs a category flagged with the warning edge.
 *
 * Each kind of row draws its own purpose and category cells:
 * - a declared tracker: its purpose; its category in a select, fixed for a locked one ("Built in");
 * - a known tracker: its purpose; its category, with "Add" until it is added;
 * - a waiting name: inputs for its purpose and category, holding its suggestion until it is classified, with
 *   "Use the suggestion"; a classification that says what the suggestion says is marked as one.
 *
 * The consent cookie's own row shows how long a choice lasts, as the Rules step sets it.
 */
import type { ComponentChildren, JSX } from 'preact';
import { DataTable, TextInput, type TableColumn } from '@hryvinskyi/admin-ui';
import { Badge, Button, SelectInput, useT, type SelectOption } from '@hryvinskyi/admin-setup-wizard';
import { followsSuggestion, type TrackerEdit } from '../../domain/tracker-draft.ts';
import { needsCategory, type TrackerRow, type TrackerRowKind } from '../../domain/tracker-table.ts';
import { categoryLabel, withValue } from '../shared/category-options.ts';

export interface TrackerTableProps {
    readonly rows: readonly TrackerRow[];
    /** Every category a tracker may be in, in the order visitors see them. */
    readonly options: readonly SelectOption[];
    /** How long a choice lasts, worded: the consent cookie's own "Kept for". */
    readonly lifetime: string;
    readonly disabled: boolean;
    readonly onEdit: (edit: TrackerEdit) => void;
}

/** What every cell renderer is handed besides its row. */
interface CellContext {
    readonly options: readonly SelectOption[];
    readonly lifetime: string;
    readonly disabled: boolean;
    readonly onEdit: (edit: TrackerEdit) => void;
    readonly t: (key: string, ...params: readonly (string | number)[]) => string;
}

type Cell<K extends TrackerRowKind> = (row: TrackerRow<K>, context: CellContext) => ComponentChildren;
type Cells = { readonly [K in TrackerRowKind]: Cell<K> };

/** The kinds of storage as visitors read them; a kind this page does not know shows as itself. */
const STORAGE_KINDS: Readonly<Record<string, string>> = Object.freeze({
    cookie: 'cookie_consent.trackers.kind.cookie',
    local_storage: 'cookie_consent.trackers.kind.local_storage',
    session_storage: 'cookie_consent.trackers.kind.session_storage',
    indexed_db: 'cookie_consent.trackers.kind.indexed_db',
    pixel: 'cookie_consent.trackers.kind.pixel',
});

function storageKind(kind: string, t: CellContext['t']): string {
    const phrase = STORAGE_KINDS[kind];
    return phrase === undefined ? kind : t(phrase);
}

const SOURCES: Cells = {
    declared: (row, { t }) => t(row.tracker.locked ? 'cookie_consent.trackers.source.built_in' : 'cookie_consent.trackers.source.declared'),
    known: (row, { t }) => t(row.added ? 'cookie_consent.trackers.source.known_added' : 'cookie_consent.trackers.source.known'),
    waiting: (row, { t }) => (row.waiting.seenOn === null
        ? t('cookie_consent.trackers.source.seen_everywhere')
        : t('cookie_consent.trackers.source.seen_on', row.waiting.seenOn)),
};

const PROVIDERS: Cells = {
    declared: (row) => row.tracker.provider,
    known: (row) => row.entry.provider,
    waiting: (row) => row.shown.provider || row.waiting.initiator || '',
};

const KEPT_FOR: Cells = {
    declared: (row, { lifetime }) => (row.tracker.followsLifetime ? lifetime : row.tracker.keptFor),
    known: (row) => row.entry.keptFor,
    waiting: (row) => row.shown.keptFor,
};

const KINDS: Cells = {
    declared: (row, { t }) => storageKind(row.tracker.kind, t),
    known: (row, { t }) => storageKind(row.entry.kind, t),
    waiting: (row, { t }) => storageKind(row.waiting.kind, t),
};

const PURPOSES: Cells = {
    declared: (row) => row.tracker.purpose,
    known: (row) => row.entry.purpose,
    waiting: (row, { disabled, onEdit, t }) => {
        const suggested = row.waiting.suggestion !== null
            && (row.classification === null || followsSuggestion(row.waiting, row.classification));
        return (
            <span style={{ display: 'flex', flexDirection: 'column', gap: '4px' }}>
                <TextInput
                    id={`cookie-consent-tracker-${row.waiting.id}-purpose`}
                    label={t('cookie_consent.trackers.purpose_of', row.name)}
                    placeholder={t('cookie_consent.trackers.purpose_placeholder')}
                    value={row.shown.purpose}
                    disabled={disabled}
                    width="full"
                    onInput={(purpose) => onEdit({ type: 'classify', id: row.waiting.id, category: row.shown.category, purpose })}
                />
                {suggested ? (
                    <span style={{ display: 'flex', gap: '6px', alignItems: 'center', flexWrap: 'wrap' }}>
                        <Badge variant="source" icon="info">{t('cookie_consent.trackers.suggested')}</Badge>
                        {row.classification === null ? (
                            <Button
                                variant="link"
                                disabled={disabled}
                                onClick={() => onEdit({ type: 'classify', id: row.waiting.id, ...row.shown })}
                            >
                                {t('cookie_consent.trackers.use_suggestion')}
                            </Button>
                        ) : null}
                    </span>
                ) : null}
            </span>
        );
    },
};

const CATEGORIES: Cells = {
    declared: (row, { options, disabled, onEdit, t }) => (row.tracker.locked
        ? <Badge variant="fixed" icon="lock">{categoryLabel(options, row.category)}</Badge>
        : (
            <SelectInput
                value={row.category}
                options={withValue(options, row.category)}
                label={t('cookie_consent.trackers.category_of', row.name)}
                disabled={disabled}
                compact
                width="full"
                onChange={(category) => onEdit({ type: 'setCategory', id: row.tracker.id, category })}
            />
        )),
    known: (row, { options, disabled, onEdit, t }) => (
        <span style={{ display: 'flex', gap: '8px', alignItems: 'center', flexWrap: 'wrap' }}>
            <span>{categoryLabel(options, row.category)}</span>
            {row.added
                ? <Badge variant="on">{t('cookie_consent.trackers.added')}</Badge>
                : (
                    <Button variant="tertiary" disabled={disabled} onClick={() => onEdit({ type: 'addKnown', key: row.entry.key })}>
                        {t('cookie_consent.trackers.add')}
                    </Button>
                )}
        </span>
    ),
    waiting: (row, { options, disabled, onEdit, t }) => (
        <SelectInput
            value={row.shown.category}
            options={[{ value: '', label: t('cookie_consent.trackers.choose') }, ...withValue(options, row.shown.category)]}
            label={t('cookie_consent.trackers.category_of', row.name)}
            disabled={disabled}
            invalid={row.category === ''}
            compact
            width="full"
            onChange={(category) => onEdit(category === '' && row.shown.purpose === ''
                ? { type: 'unclassify', id: row.waiting.id }
                : { type: 'classify', id: row.waiting.id, category, purpose: row.shown.purpose })}
        />
    ),
};

function cell<K extends TrackerRowKind>(cells: Cells, row: TrackerRow<K>, context: CellContext): ComponentChildren {
    const draw: Cell<K> = cells[row.kind];
    return draw(row, context);
}

export function TrackerTable({ rows, options, lifetime, disabled, onEdit }: TrackerTableProps): JSX.Element {
    const { t } = useT();
    const context: CellContext = { options, lifetime, disabled, onEdit, t };
    const columns: readonly TableColumn<TrackerRow>[] = [
        {
            key: 'name',
            header: t('cookie_consent.trackers.column.name'),
            width: 'minmax(0,1.6fr)',
            narrowWidth: 'minmax(0,1.5fr)',
            cell: (row) => (
                <span style={{ display: 'flex', flexDirection: 'column', gap: '1px', minWidth: 0 }}>
                    <span style={{ fontFamily: 'var(--hui-mono)', fontSize: '12px', overflowWrap: 'anywhere' }}>{row.name}</span>
                    <span data-role="tracker-source" class="hui-muted" style={{ fontSize: '11px' }}>{cell(SOURCES, row, context)}</span>
                </span>
            ),
        },
        { key: 'provider', header: t('cookie_consent.trackers.column.provider'), width: 'minmax(0,.8fr)', cell: (row) => cell(PROVIDERS, row, context) },
        { key: 'purpose', header: t('cookie_consent.trackers.column.purpose'), width: 'minmax(0,1.8fr)', narrowWidth: 'minmax(0,1.5fr)', cell: (row) => cell(PURPOSES, row, context) },
        { key: 'kept', header: t('cookie_consent.trackers.column.kept_for'), width: '88px', narrowWidth: '84px', cell: (row) => cell(KEPT_FOR, row, context) },
        {
            key: 'kind',
            header: t('cookie_consent.trackers.column.kind'),
            width: '100px',
            narrowWidth: '96px',
            cell: (row) => cell(KINDS, row, context),
        },
        { key: 'category', header: t('cookie_consent.trackers.column.category'), width: '160px', narrowWidth: '150px', cell: (row) => cell(CATEGORIES, row, context) },
    ];
    return (
        <DataTable<TrackerRow>
            id="cookie-consent-trackers"
            label={t('cookie_consent.trackers.table')}
            columns={columns}
            items={rows.map((row) => ({ kind: 'row', row }))}
            rowKey={(row) => row.key}
            rowName={(row) => row.name}
            flagOf={(row) => (needsCategory(row) ? 'warning' : undefined)}
        />
    );
}
