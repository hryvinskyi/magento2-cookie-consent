/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What a visitor sees in the place of a held-back embed, drawn from what the drawer holds: what the embed is called
 * (the placeholder's title, else the rule's name), the category it waits for, the button that allows that category
 * and the one that opens the cookie settings. A picture of the placeholder, not a control.
 */
import type { JSX } from 'preact';
import { usePage } from '../../shared/ui/page-context.tsx';

export interface PlaceholderPreviewProps {
    /** What the embed is called; null when neither a title nor a name is typed. */
    readonly shown: string | null;
    /** The name of the category it waits for. */
    readonly category: string;
}

export function PlaceholderPreview({ shown, category }: PlaceholderPreviewProps): JSX.Element {
    const { t } = usePage().translator;
    return (
        <div class="cc-rules__preview" role="group" aria-label={t('rules.drawer.preview.label')}>
            <div class="cc-rules__preview-box">
                <span class="cc-rules__preview-title">{shown ?? t('rules.drawer.preview.fallback')}</span>
                <span class="cc-rules__preview-text">{t('rules.drawer.preview.text', category)}</span>
                <span class="cc-rules__preview-buttons">
                    <span class="cc-rules__preview-button cc-rules__preview-button--allow">
                        {t('rules.drawer.preview.allow', category)}
                    </span>
                    <span class="cc-rules__preview-button">{t('rules.drawer.preview.settings')}</span>
                </span>
            </div>
        </div>
    );
}
