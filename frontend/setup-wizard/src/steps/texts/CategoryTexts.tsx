/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The category names and descriptions of the Texts step, folded under the banner texts. They are kept per store view
 * (the default text for the default scope), so at a website they are shown and cannot be changed. A field holds the
 * text typed at this scope; empty, it shows what visitors read instead. A description is counted against the length
 * that still reads well in the narrowest banner, with a hint past it; only the store's own limit makes it an issue.
 */
import type { JSX } from 'preact';
import { useState } from 'preact/hooks';
import { characterCount, DisclosureButton, TextInput as KitTextInput } from '@hryvinskyi/admin-ui';
import {
    useDraftItem,
    useEditLock,
    useScope,
    useT,
    type RegisteredDraftItem,
} from '@hryvinskyi/admin-setup-wizard';
import {
    characters,
    DEFAULT_STORE,
    inheritedText,
    NO_TEXT,
    type CategoriesState,
    type CategoryEdit,
} from '../../domain/category-draft.ts';
import { DESCRIPTION_COMFORT } from '../shared/description-length.ts';
import { storeOf } from '../shared/scope-stores.ts';
import { categoryField } from './category-fields.ts';
import { isSuggested, type SuggestionMarks } from './suggestion-marks.ts';

export interface CategoryTextsProps {
    readonly item: RegisteredDraftItem<CategoriesState, CategoryEdit>;
    /** Whether the Texts card is the scope's own, so its category texts can be changed here. */
    readonly editable: boolean;
    readonly descriptionLimit: number | null;
    readonly marks: SuggestionMarks;
    readonly attribution: string | null;
}

export function CategoryTexts({ item, editable, descriptionLimit, marks, attribution }: CategoryTextsProps): JSX.Element {
    const categories = useDraftItem(item);
    const { scope } = useScope();
    const locked = useEditLock();
    const { t, tn, n } = useT();
    const [open, setOpen] = useState(false);
    const store = storeOf(scope.id);
    const list = categories.state.current;
    const disabled = locked || !editable || store === null;
    const region = 'cookie-consent-category-texts';
    return (
        <section class="cookie-consent-texts__categories">
            <DisclosureButton expanded={open} onToggle={() => setOpen(!open)} controls={region}>
                {t('cookie_consent.texts.categories.title')}
                {' · '}
                {tn('cookie_consent.texts.categories.count', list.length * 2)}
            </DisclosureButton>
            {!open ? null : (
                <div id={region} style={{ display: 'flex', flexDirection: 'column', gap: '12px', marginTop: '12px' }}>
                    {store === null ? <p class="hui-muted">{t('cookie_consent.texts.categories.per_store_view')}</p> : null}
                    {list.map((category) => {
                        const typed = store === null ? NO_TEXT : category.texts.get(store) ?? NO_TEXT;
                        const fallback = inheritedText(category, store ?? DEFAULT_STORE, scope.id);
                        const length = characterCount(typed.description);
                        const notes = [
                            typed.description === '' ? null : t('cookie_consent.category.description_count', n(length), n(DESCRIPTION_COMFORT)),
                            length > DESCRIPTION_COMFORT ? t('cookie_consent.category.description_hint') : null,
                            descriptionLimit !== null && characters(typed.description) > descriptionLimit
                                ? t('cookie_consent.texts.too_long', n(descriptionLimit))
                                : null,
                            attribution !== null && (
                                isSuggested(marks, scope.id, categoryField(category.key, 'name'), typed.name)
                                || isSuggested(marks, scope.id, categoryField(category.key, 'description'), typed.description)
                            ) ? attribution : null,
                        ].filter((note): note is string => note !== null);
                        const edit = (field: 'name' | 'description') => (value: string): void => {
                            if (store !== null) {
                                const typedField = field === 'name' ? { name: value } : { description: value };
                                categories.edit({ type: 'setText', store, category: category.key, ...typedField });
                            }
                        };
                        return (
                            <div key={category.key} data-category={category.key} style={{ display: 'grid', gap: '6px' }}>
                                <div style={{ display: 'grid', gridTemplateColumns: 'minmax(0,1fr) minmax(0,2.2fr)', gap: '10px' }}>
                                    <KitTextInput
                                        id={`cookie-consent-category-${category.key}-name`}
                                        label={t('cookie_consent.texts.categories.name', category.code.ok ? category.code.value : category.key)}
                                        value={typed.name}
                                        placeholder={fallback.name}
                                        disabled={disabled}
                                        width="full"
                                        onInput={edit('name')}
                                    />
                                    <KitTextInput
                                        id={`cookie-consent-category-${category.key}-description`}
                                        label={t('cookie_consent.texts.categories.description', category.code.ok ? category.code.value : category.key)}
                                        value={typed.description}
                                        placeholder={fallback.description}
                                        disabled={disabled}
                                        width="full"
                                        onInput={edit('description')}
                                    />
                                </div>
                                {notes.map((note) => <p key={note} class="hui-muted">{note}</p>)}
                            </div>
                        );
                    })}
                </div>
            )}
        </section>
    );
}
