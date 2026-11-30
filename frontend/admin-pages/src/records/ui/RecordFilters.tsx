/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The list's filters: period, store view, choice, and whether test-mode records are shown (off as the page opens).
 * Each change filters the list at once and starts it over at its first page. *Clear filters* shows while any is set;
 * the count at the far end says how many records match, or that more than the count's cap do.
 */
import type { JSX } from 'preact';
import { Button, SelectInput, type SelectOption } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import { METHODS, PERIODS, type Filters, type Method, type Period, type RecordList, type StoreView } from '../domain/model.ts';
import { filtersSet } from '../domain/records-view.ts';
import { METHOD_PHRASES, PERIOD_PHRASES } from './wording.ts';

export interface RecordFiltersProps {
    readonly filters: Filters;
    readonly stores: readonly StoreView[];
    readonly methods: readonly Method[];
    /** The loaded list, whose count is shown; null while it loads or after it failed. */
    readonly list: RecordList | null;
    readonly onChange: (filters: Filters) => void;
    readonly onClear: () => void;
}

const asPeriod = (value: string): Period => PERIODS.find((period) => period === value) ?? 'all';
const asMethod = (value: string): Method | null => METHODS.find((method) => method === value) ?? null;

export function RecordFilters({ filters, stores, methods, list, onChange, onClear }: RecordFiltersProps): JSX.Element {
    const { translator } = usePage();
    const { t, tn } = translator;
    const periods: readonly SelectOption[] = PERIODS.map((period) => ({ value: period, label: t(PERIOD_PHRASES[period]) }));
    const storeOptions: readonly SelectOption[] = [
        { value: '', label: t('records.filter.store.all') },
        ...stores.map((store) => ({ value: String(store.id), label: store.name })),
    ];
    const choices: readonly SelectOption[] = [
        { value: '', label: t('records.filter.choice.all') },
        ...methods.map((method) => ({ value: method, label: t(METHOD_PHRASES[method]) })),
    ];
    const count = list === null ? '' : list.capped
        ? t('records.count.capped', translator.n(list.total))
        : tn('records.count', list.total);

    return (
        <div class="cc-records__filters">
            <SelectInput
                label={t('records.filter.period')}
                value={filters.period}
                options={periods}
                onChange={(value) => onChange({ ...filters, period: asPeriod(value) })}
                width="auto"
            />
            <SelectInput
                label={t('records.filter.store')}
                value={filters.store === null ? '' : String(filters.store)}
                options={storeOptions}
                onChange={(value) => onChange({ ...filters, store: value === '' ? null : Number(value) })}
                width="auto"
            />
            <SelectInput
                label={t('records.filter.choice')}
                value={filters.method ?? ''}
                options={choices}
                onChange={(value) => onChange({ ...filters, method: asMethod(value) })}
                width="auto"
            />
            <label class="cc-records__test">
                <input
                    type="checkbox"
                    checked={filters.test}
                    onChange={(event) => onChange({ ...filters, test: event.currentTarget.checked })}
                />
                {t('records.filter.test')}
            </label>
            {filtersSet(filters) ? <Button variant="link" onClick={onClear}>{t('records.filter.clear')}</Button> : null}
            <span class="cc-records__count" aria-live="polite">{count}</span>
        </div>
    );
}
