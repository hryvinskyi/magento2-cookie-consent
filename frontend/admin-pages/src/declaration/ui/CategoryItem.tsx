/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * One category of the list: the arrows that move it, its name with the number of trackers (which opens them) and
 * whether the scope shows its own text, its description, *Always on* or the *Offered* switch, and *Edit*. Under it,
 * while it is edited, its fields; and the confirmation a change that asks every visitor again waits for, or why the
 * last change to it was refused.
 */
import type { ComponentChildren, JSX } from 'preact';
import { Badge, Button, Icon, Notice } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { CategoryText, Refusal } from '../domain/model.ts';
import type { Step } from '../domain/category-order.ts';
import { refusalText } from './category-words.ts';

export interface CategoryItemProps {
    readonly code: string;
    /** A category not yet added: no arrows, no switch, no trackers. */
    readonly isNew?: boolean | undefined;
    readonly essential: boolean;
    readonly offered: boolean;
    readonly shown: CategoryText;
    readonly trackers: number;
    /** The badge saying the scope shows another language's text; null when it shows its own. */
    readonly otherLanguage: string | null;
    readonly canMoveUp: boolean;
    readonly canMoveDown: boolean;
    readonly editing: boolean;
    readonly busy: boolean;
    /** The refusal of the last change to this category; null for none. */
    readonly refusal: Refusal | null;
    /** The confirmation this category's change waits for, worded; null for none. */
    readonly confirmation: { readonly text: string; readonly action: string } | null;
    readonly onMove: (step: Step) => void;
    readonly onOffered: (offered: boolean) => void;
    readonly onEdit: () => void;
    readonly onShowTrackers: () => void;
    readonly onConfirm: () => void;
    readonly onCancel: () => void;
    /** The fields, while it is edited. */
    readonly children?: ComponentChildren;
}

/** *Always on* for the essential category, the *Offered* switch for another; nothing for one not yet added. */
function OfferControl(props: CategoryItemProps & { readonly name: string }): JSX.Element | null {
    const { t } = usePage().translator;
    if (props.isNew === true) {
        return null;
    }
    if (props.essential) {
        return <Badge variant="fixed" icon="lock">{t('declaration.category.alwaysOn')}</Badge>;
    }
    return (
        <button
            type="button"
            role="switch"
            class="hui-switch hui-switch--small"
            aria-checked={props.offered}
            aria-label={t('declaration.category.offer', props.name)}
            disabled={props.busy}
            onClick={() => props.onOffered(!props.offered)}
        >
            <span class="hui-switch__track" aria-hidden="true"><span class="hui-switch__knob" /></span>
            <span class="hui-switch__text">
                {props.offered ? t('declaration.category.offered') : t('declaration.category.notOffered')}
            </span>
        </button>
    );
}

export function CategoryItem(props: CategoryItemProps): JSX.Element {
    const { translator } = usePage();
    const { t, tn } = translator;
    const name = props.shown.name === '' ? t('declaration.category.untitled') : props.shown.name;
    return (
        <li class="cc-declaration__cat" data-offered={props.offered ? 'yes' : 'no'} data-code={props.code}>
            <div class="cc-declaration__cat-row">
                <span class="cc-declaration__arrows">
                    {props.essential || props.isNew === true ? null : (
                        <>
                            <button
                                type="button"
                                class="cc-declaration__arrow"
                                aria-label={t('declaration.category.moveUp', name)}
                                disabled={!props.canMoveUp}
                                onClick={() => props.onMove(-1)}
                            >
                                <Icon name="expand_less" size={20} />
                            </button>
                            <button
                                type="button"
                                class="cc-declaration__arrow"
                                aria-label={t('declaration.category.moveDown', name)}
                                disabled={!props.canMoveDown}
                                onClick={() => props.onMove(1)}
                            >
                                <Icon name="expand_more" size={20} />
                            </button>
                        </>
                    )}
                </span>
                <span class="cc-declaration__cat-main">
                    <span class="cc-declaration__cat-head">
                        <span class="cc-declaration__cat-name">{name}</span>
                        {props.isNew === true
                            ? null
                            : <Button variant="link" onClick={props.onShowTrackers}>{tn('declaration.category.trackers', props.trackers)}</Button>}
                        {props.otherLanguage === null ? null : <span class="hui-badge hui-badge--warn">{props.otherLanguage}</span>}
                    </span>
                    <span class="cc-declaration__cat-text">{props.shown.description}</span>
                </span>
                <span class="hui-actions cc-declaration__cat-actions">
                    <OfferControl {...props} name={name} />
                    <Button variant="link" icon="edit" onClick={props.onEdit} expanded={props.editing}>
                        {props.editing ? t('declaration.category.close') : t('declaration.category.edit')}
                    </Button>
                </span>
            </div>
            {props.confirmation === null ? null : (
                <div class="cc-declaration__notice">
                    <Notice tone="warning" role="alert">
                        <span class="cc-declaration__confirm-text">{props.confirmation.text}</span>
                        <span class="hui-actions">
                            <Button variant="tertiary" onClick={props.onConfirm} busy={props.busy}>{props.confirmation.action}</Button>
                            <Button variant="link" onClick={props.onCancel}>{t('declaration.confirm.cancel')}</Button>
                        </span>
                    </Notice>
                </div>
            )}
            {props.refusal === null ? null : (
                <div class="cc-declaration__notice">
                    <Notice
                        tone="error"
                        action={props.refusal.trackers > 0
                            ? { label: t('declaration.category.showThem'), onClick: props.onShowTrackers }
                            : undefined}
                    >
                        {refusalText(props.refusal, translator)}
                    </Notice>
                </div>
            )}
            {props.children}
        </li>
    );
}
