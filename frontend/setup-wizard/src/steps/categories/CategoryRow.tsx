/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * One category of the Categories card: the arrows that move it, its name and description as visitors read them at
 * the default scope, how many trackers wait for it, "Always on" for the essential one or the "Offered" switch for
 * the others, and "Edit", which opens the name and the description in place. A new category shows the code its name
 * gives it, and can be removed until it is saved. A category not offered says what that means for what waits for it.
 *
 * The row only binds: every change is an edit of the categories item, and what the row may offer is handed in.
 */
import type { JSX } from 'preact';
import { characterCount, describedBy, FieldRow, TextArea, TextInput } from '@hryvinskyi/admin-ui';
import { Badge, Button, Notice, Switch, useT } from '@hryvinskyi/admin-setup-wizard';
import { characters, DEFAULT_STORE, NO_TEXT, type CategoryEdit, type DraftCategory } from '../../domain/category-draft.ts';
import { shownText } from '../../domain/category-preview.ts';
import { DESCRIPTION_COMFORT } from '../shared/description-length.ts';

export interface CategoryRowProps {
    readonly category: DraftCategory;
    /** How many declared trackers wait for it, as the draft stands. */
    readonly trackers: number;
    readonly canMoveUp: boolean;
    readonly canMoveDown: boolean;
    /** At the default scope, with no save in flight. */
    readonly editable: boolean;
    /** The name and description are open for editing. */
    readonly open: boolean;
    /** Show that the name is missing. */
    readonly nameError: boolean;
    readonly descriptionLimit: number | null;
    readonly onEdit: (edit: CategoryEdit) => void;
    /** "Edit", "Close" and "Done". */
    readonly onOpen: () => void;
    readonly onNameBlur: () => void;
}

const HEAD = {
    display: 'grid',
    gridTemplateColumns: '24px minmax(0,1fr) auto',
    gap: '6px 12px',
    alignItems: 'center',
    padding: '14px 22px 14px 10px',
} as const;

export function CategoryRow(props: CategoryRowProps): JSX.Element {
    const { category, editable, open } = props;
    const { t, tn, n } = useT();
    const shown = shownText(category, DEFAULT_STORE, 'default');
    const typed = category.texts.get(DEFAULT_STORE) ?? NO_TEXT;
    const name = shown.name;
    const id = `cookie-consent-category-${category.key}`;
    const length = characterCount(typed.description);
    const tooLong = props.descriptionLimit !== null && characters(typed.description) > props.descriptionLimit;
    const notes = [
        t('cookie_consent.category.description_count', n(length), n(DESCRIPTION_COMFORT)),
        ...(length > DESCRIPTION_COMFORT ? [t('cookie_consent.category.description_hint')] : []),
    ];
    const setText = (field: 'name' | 'description') => (value: string): void => props.onEdit(field === 'name'
        ? { type: 'setText', store: DEFAULT_STORE, category: category.key, name: value }
        : { type: 'setText', store: DEFAULT_STORE, category: category.key, description: value });
    const label = name === '' ? t('cookie_consent.category.untitled') : name;
    return (
        <div
            data-category={category.key}
            style={{
                display: 'flex',
                flexDirection: 'column',
                borderTop: '1px solid var(--hui-line-faint)',
                background: category.active ? 'transparent' : 'var(--hui-subtle)',
            }}
        >
            <div style={HEAD}>
                <span style={{ display: 'flex', flexDirection: 'column' }}>
                    <Button
                        variant="link"
                        icon="expand_less"
                        label={t('cookie_consent.categories.move_up', label)}
                        disabled={!editable || !props.canMoveUp}
                        onClick={() => props.onEdit({ type: 'move', category: category.key, direction: 'up' })}
                    />
                    <Button
                        variant="link"
                        icon="expand_more"
                        label={t('cookie_consent.categories.move_down', label)}
                        disabled={!editable || !props.canMoveDown}
                        onClick={() => props.onEdit({ type: 'move', category: category.key, direction: 'down' })}
                    />
                </span>
                <span style={{ display: 'flex', flexDirection: 'column', gap: '2px', minWidth: 0 }}>
                    <span style={{ display: 'flex', gap: '8px', alignItems: 'baseline', flexWrap: 'wrap' }}>
                        <span
                            data-role="category-name"
                            style={{
                                fontSize: '15px',
                                fontWeight: 700,
                                color: name === '' ? 'var(--hui-faint)' : category.active ? 'var(--hui-ink)' : 'var(--hui-muted)',
                            }}
                        >
                            {label}
                        </span>
                        <span class="hui-muted" style={{ fontSize: '12px' }}>
                            {tn('cookie_consent.categories.trackers', props.trackers)}
                        </span>
                    </span>
                    <span class="hui-muted" style={{ fontSize: '13px', lineHeight: 1.45 }}>{shown.description}</span>
                </span>
                <span class="hui-actions" style={{ justifyContent: 'flex-end' }}>
                    {category.essential
                        ? <Badge variant="fixed" icon="lock">{t('cookie_consent.categories.always_on')}</Badge>
                        : (
                            <Switch
                                size="small"
                                checked={category.active}
                                label={t('cookie_consent.categories.offer', label)}
                                disabled={!editable}
                                onChange={(offered) => props.onEdit({ type: 'setOffered', category: category.key, offered })}
                            />
                        )}
                    <Button variant="link" icon="edit" disabled={!editable} expanded={open} controls={`${id}-fields`} onClick={props.onOpen}>
                        {open ? t('cookie_consent.categories.close') : t('cookie_consent.categories.edit')}
                    </Button>
                </span>
            </div>
            {open && editable ? (
                <div id={`${id}-fields`} style={{ display: 'flex', flexDirection: 'column', gap: '14px', padding: '2px 22px 18px 46px' }}>
                    <FieldRow
                        controlId={`${id}-name`}
                        label={t('cookie_consent.categories.field.name')}
                        problems={props.nameError ? [t('cookie_consent.categories.name_missing')] : []}
                        help={category.isNew && category.code.ok ? t('cookie_consent.categories.code', category.code.value) : undefined}
                    >
                        <TextInput
                            id={`${id}-name`}
                            value={typed.name}
                            placeholder={category.shown.get('default')?.name ?? ''}
                            width="long"
                            invalid={props.nameError}
                            describedBy={describedBy(`${id}-name`, {
                                help: category.isNew && category.code.ok,
                                error: props.nameError,
                            })}
                            onInput={setText('name')}
                            onBlur={props.onNameBlur}
                        />
                    </FieldRow>
                    <FieldRow
                        controlId={`${id}-description`}
                        label={t('cookie_consent.categories.field.description')}
                        help={notes.join(' ')}
                        problems={tooLong && props.descriptionLimit !== null ? [t('cookie_consent.texts.too_long', n(props.descriptionLimit))] : []}
                    >
                        <TextArea
                            id={`${id}-description`}
                            value={typed.description}
                            placeholder={category.shown.get('default')?.description ?? ''}
                            invalid={tooLong}
                            describedBy={describedBy(`${id}-description`, { help: true, error: tooLong })}
                            onInput={setText('description')}
                        />
                    </FieldRow>
                    <div class="hui-actions">
                        <Button variant="tertiary" onClick={props.onOpen}>{t('cookie_consent.categories.done')}</Button>
                        {category.isNew ? (
                            <Button variant="link" onClick={() => props.onEdit({ type: 'removeNew', category: category.key })}>
                                {t('cookie_consent.categories.remove')}
                            </Button>
                        ) : null}
                    </div>
                </div>
            ) : null}
            {!open && props.nameError ? (
                <div style={{ padding: '0 22px 14px 46px' }}>
                    <Notice tone="error">{t('cookie_consent.categories.name_missing')}</Notice>
                </div>
            ) : null}
            {category.active || category.essential ? null : (
                <div style={{ padding: '0 22px 14px 46px' }} data-role="off-note">
                    <Notice tone="info" muted icon="block">
                        {props.trackers > 0
                            ? tn('cookie_consent.categories.off_note', props.trackers)
                            : t('cookie_consent.categories.off_note.none')}
                    </Notice>
                </div>
            )}
        </div>
    );
}
