/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Categories step: the Categories card — one row per category in the order visitors see them, the essential one
 * first and fixed, and "Add category", which opens an empty row to name — and beside it the dialog's category list
 * as visitors of the scope read it.
 *
 * Categories are the same for every website, so away from the default scope the card shows them and cannot change
 * them, under the shared note that says so. While the set of offered categories differs from the stored one, a
 * notice says that saving asks every visitor again. A category without a name shows the problem the categories item
 * reports once its name field was left or "Done" was pressed, and whenever its row is closed.
 */
import type { ComponentType, JSX } from 'preact';
import { useState } from 'preact/hooks';
import {
    Button,
    Card,
    Columns,
    DEFAULT_SCOPE,
    Notice,
    useDraftItem,
    useEditLock,
    useScope,
    useT,
} from '@hryvinskyi/admin-setup-wizard';
import { categoriesReview, defaultName, NEW_KEY_PREFIX, type CategoryEdit, type DraftCategory } from '../../domain/category-draft.ts';
import { previewCategories } from '../../domain/category-preview.ts';
import { trackersPerCategory } from '../../domain/tracker-draft.ts';
import { DefaultOnlyNotice } from '../shared/DefaultOnlyNotice.tsx';
import type { ConsentPlugin } from '../shared/plugin.ts';
import { storeOf } from '../shared/scope-stores.ts';
import { useDataFaults } from '../shared/use-data-faults.ts';
import { CategoryPreview } from './CategoryPreview.tsx';
import { CategoryRow } from './CategoryRow.tsx';

const nameMissing = (category: DraftCategory): boolean => defaultName(category).trim() === '';

export function createCategoriesStep(plugin: ConsentPlugin): ComponentType {
    return function CategoriesStep(): JSX.Element {
        useDataFaults(plugin.faults);
        const categories = useDraftItem(plugin.categories);
        const trackers = useDraftItem(plugin.trackers);
        const { scope } = useScope();
        const locked = useEditLock();
        const { t } = useT();
        const [open, setOpen] = useState<string | null>(null);
        const [touched, setTouched] = useState<ReadonlySet<string>>(new Set());
        const editable = !locked && scope.id === DEFAULT_SCOPE;
        const list = categories.state.current;
        const counts = trackersPerCategory(trackers.state);
        const askedAgain = categoriesReview(categories.state).offered?.askedAgain ?? false;
        const unnamedNew = list.some((category) => category.isNew && nameMissing(category));

        const touch = (key: string): void => setTouched(new Set([...touched, key]));
        const edit = (change: CategoryEdit): void => {
            categories.edit(change);
        };
        const toggle = (category: DraftCategory): void => {
            if (open !== category.key) {
                setOpen(category.key);
                return;
            }
            touch(category.key);
            if (!nameMissing(category)) {
                setOpen(null);
            }
        };
        const add = (): void => {
            const key = `${NEW_KEY_PREFIX}${categories.state.added + 1}`;
            if (categories.edit({ type: 'add', name: '' }).status === 'applied') {
                setOpen(key);
            }
        };

        return (
            <Columns aside={<CategoryPreview categories={previewCategories(categories.state, storeOf(scope.id), scope.id)} />}>
                <DefaultOnlyNotice />
                <Card
                    icon="label"
                    title={t('cookie_consent.categories.card.title')}
                    aside={(
                        <Button variant="tertiary" disabled={!editable || unnamedNew} onClick={add}>
                            {t('cookie_consent.categories.add')}
                        </Button>
                    )}
                >
                    <p class="hui-muted">{t('cookie_consent.categories.card.subtitle')}</p>
                    <div data-role="categories">
                        {list.map((category, index) => {
                            const above = list[index - 1];
                            const below = list[index + 1];
                            const missing = nameMissing(category);
                            return (
                                <CategoryRow
                                    key={category.key}
                                    category={category}
                                    trackers={counts.get(category.code.ok ? category.code.value : category.key) ?? 0}
                                    canMoveUp={!category.essential && above !== undefined && !above.essential}
                                    canMoveDown={!category.essential && below !== undefined}
                                    editable={editable}
                                    open={open === category.key}
                                    nameError={missing && (touched.has(category.key) || open !== category.key)}
                                    descriptionLimit={plugin.data.limits.categoryDescription}
                                    onEdit={edit}
                                    onOpen={() => toggle(category)}
                                    onNameBlur={() => touch(category.key)}
                                />
                            );
                        })}
                    </div>
                </Card>
                {askedAgain ? (
                    <Notice tone="warning" role="status">{t('cookie_consent.categories.asked_again')}</Notice>
                ) : null}
            </Columns>
        );
    };
}
