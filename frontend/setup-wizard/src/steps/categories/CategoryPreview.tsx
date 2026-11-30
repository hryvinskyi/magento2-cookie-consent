/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The side panel "In the cookie settings": the storefront dialog's category list as visitors of the scope being
 * edited would read it, drawn in the kit's look — the offered categories in order, each with its name, its
 * description and its switch (off, as every switch starts), the essential one "Always on". It follows every edit
 * as it is typed. The storefront draws the dialog in the theme's own font, which the note under it says.
 */
import type { JSX } from 'preact';
import { Icon, Panel, useT } from '@hryvinskyi/admin-setup-wizard';
import type { PreviewCategory } from '../../domain/category-preview.ts';

const DIALOG = {
    display: 'flex',
    flexDirection: 'column',
    padding: '16px 16px 4px',
    borderRadius: '8px',
    background: 'var(--hui-surface)',
    boxShadow: '0 1px 3px rgba(0, 0, 0, .12)',
    fontFamily: "system-ui, -apple-system, 'Segoe UI', Helvetica, Arial, sans-serif",
} as const;

const ROW = {
    display: 'flex',
    flexDirection: 'column',
    gap: '3px',
    padding: '10px 0 12px',
    borderTop: '1px solid var(--hui-line-faint)',
} as const;

const SWITCH = {
    position: 'relative',
    flex: 'none',
    width: '34px',
    height: '20px',
    borderRadius: '10px',
    boxShadow: 'inset 0 0 0 1.5px var(--hui-muted)',
} as const;

export function CategoryPreview({ categories }: { readonly categories: readonly PreviewCategory[] }): JSX.Element {
    const { t } = useT();
    return (
        <Panel icon="visibility" title={t('cookie_consent.categories.preview.title')} live>
            <div data-role="category-preview" style={DIALOG}>
                <div style={{ paddingBottom: '10px', fontSize: '15px', fontWeight: 600 }}>
                    {t('cookie_consent.categories.preview.heading')}
                </div>
                {categories.map((category) => (
                    <div key={category.key} data-category={category.key} style={ROW}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '10px' }}>
                            <span data-role="preview-name" style={{ fontSize: '13px', fontWeight: 600 }}>
                                {category.name === '' ? t('cookie_consent.category.untitled') : category.name}
                            </span>
                            {category.essential
                                ? (
                                    <span class="hui-muted" style={{ display: 'flex', alignItems: 'center', gap: '4px', fontSize: '11.5px' }}>
                                        <Icon name="lock" size={14} />
                                        {t('cookie_consent.categories.always_on')}
                                    </span>
                                )
                                : <span aria-hidden="true" style={SWITCH} />}
                        </div>
                        <div data-role="preview-description" class="hui-muted" style={{ fontSize: '12px', lineHeight: 1.45 }}>
                            {category.description}
                        </div>
                    </div>
                ))}
            </div>
            <p class="hui-muted" style={{ fontSize: '12px', lineHeight: 1.45 }}>{t('cookie_consent.categories.preview.note')}</p>
        </Panel>
    );
}
