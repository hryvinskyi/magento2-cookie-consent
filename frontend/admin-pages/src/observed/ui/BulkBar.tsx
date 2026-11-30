/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The bar above the table while rows are ticked: how many, the category to add them to, *Add to declaration* (only
 * once a category is chosen), *Ignore* and *Clear selection*. While one of them runs, the others wait.
 */
import type { JSX } from 'preact';
import { Button, SelectInput } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { WriteKind } from '../application/observed-state.ts';
import { useObservedEnv } from './observed-env.tsx';

export interface BulkBarProps {
    readonly selected: number;
    readonly category: string;
    readonly writing: WriteKind | null;
    readonly onCategory: (category: string) => void;
    readonly onAdd: () => void;
    readonly onIgnore: () => void;
    readonly onClear: () => void;
}

export function BulkBar({ selected, category, writing, onCategory, onAdd, onIgnore, onClear }: BulkBarProps): JSX.Element {
    const { t, tn } = usePage().translator;
    const { categories } = useObservedEnv();
    const options = [
        { value: '', label: t('observed.bulk.categoryPlaceholder') },
        ...categories.map((known) => ({ value: known.code, label: known.name })),
    ];
    return (
        <div class="cc-observed__bulk" role="region" aria-label={t('observed.bulk.label')}>
            <strong class="cc-observed__bulk-count">{tn('observed.bulk.selected', selected)}</strong>
            <SelectInput value={category} options={options} onChange={onCategory} label={t('observed.bulk.category')} width="medium" />
            <Button
                variant="secondary"
                onClick={onAdd}
                disabled={category === '' || (writing !== null && writing !== 'declareMany')}
                busy={writing === 'declareMany'}
            >
                {writing === 'declareMany' ? t('observed.bulk.adding') : t('observed.bulk.add')}
            </Button>
            <Button
                variant="secondary"
                onClick={onIgnore}
                disabled={writing !== null && writing !== 'ignoreMany'}
                busy={writing === 'ignoreMany'}
            >
                {t('observed.bulk.ignore')}
            </Button>
            <span class="cc-observed__bulk-end">
                <Button variant="link" onClick={onClear} disabled={writing !== null}>{t('observed.bulk.clear')}</Button>
            </span>
        </div>
    );
}
