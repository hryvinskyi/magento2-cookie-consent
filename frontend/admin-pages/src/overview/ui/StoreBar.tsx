/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The bar above the page that picks the store view the numbers are for, and says which they are. */
import type { JSX } from 'preact';
import { Icon, SelectInput } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { StoreView } from '../domain/model.ts';
import { storeViewOf } from '../domain/overview-view.ts';

const ALL = '';
const SELECT_ID = 'cookie-consent-overview-store';

export interface StoreBarProps {
    readonly stores: readonly StoreView[];
    readonly store: number | null;
    readonly onChange: (store: number | null) => void;
}

export function StoreBar({ stores, store, onChange }: StoreBarProps): JSX.Element {
    const { t } = usePage().translator;
    const view = storeViewOf(store, stores);
    const options = [
        { value: ALL, label: t('overview.store.all') },
        ...stores.map((option) => ({ value: String(option.id), label: option.name })),
    ];
    const choose = (value: string): void => onChange(stores.find((option) => String(option.id) === value)?.id ?? null);
    return (
        <div class="cc-overview__storebar">
            <label class="cc-overview__store-label" for={SELECT_ID}>
                <Icon name="language" size={18} />
                {t('overview.store.label')}
            </label>
            <SelectInput id={SELECT_ID} value={view === null ? ALL : String(view.id)} options={options} onChange={choose} strong />
            <span class="cc-overview__store-line">
                {view === null
                    ? t('overview.store.allLine')
                    : t('overview.store.oneLine', view.name, view.website, view.locale)}
            </span>
        </div>
    );
}
