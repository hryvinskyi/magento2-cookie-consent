/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * "In the cookie settings": what visitors of the scope see, drawn from the page's own state — the offered categories
 * in order, each with its name, its tracker count and its description, the essential one always on — following
 * every keystroke of a category being edited. Under the list on a narrow page.
 */
import type { JSX } from 'preact';
import { Icon } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { PreviewCategory } from '../domain/preview.ts';

export interface CategoryPreviewProps {
    readonly categories: readonly PreviewCategory[];
}

export function CategoryPreview({ categories }: CategoryPreviewProps): JSX.Element {
    const { t, n } = usePage().translator;
    return (
        <aside class="cc-declaration__preview" aria-label={t('declaration.preview.label')}>
            <span class="cc-declaration__preview-label">
                <Icon name="visibility" size={18} />
                {t('declaration.preview.label')}
            </span>
            <div class="cc-declaration__preview-card">
                <div class="cc-declaration__preview-title">{t('declaration.preview.title')}</div>
                <ul class="cc-declaration__preview-list">
                    {categories.map((category) => (
                        <li key={category.code === '' ? '-new' : category.code} class="cc-declaration__preview-item">
                            <div class="cc-declaration__preview-head">
                                <span class="cc-declaration__preview-name">
                                    {category.name === '' ? t('declaration.category.untitled') : category.name}
                                    {' '}
                                    <span class="cc-declaration__preview-count">{t('declaration.preview.count', n(category.trackers))}</span>
                                </span>
                                {category.essential
                                    ? (
                                        <span class="cc-declaration__preview-locked">
                                            <Icon name="lock" size={14} />
                                            {t('declaration.preview.alwaysOn')}
                                        </span>
                                    )
                                    : <span class="cc-declaration__preview-switch" aria-hidden="true"><span /></span>}
                            </div>
                            <p class="cc-declaration__preview-text">{category.description}</p>
                        </li>
                    ))}
                </ul>
            </div>
            <span class="cc-declaration__preview-note">{t('declaration.preview.note')}</span>
        </aside>
    );
}
