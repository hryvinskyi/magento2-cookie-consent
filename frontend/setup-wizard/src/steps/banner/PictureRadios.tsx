/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Radio cards that show a small drawing of each choice in place of a glyph: the looks as a miniature banner, the
 * layouts as a sketch of where the banner sits. Native radio buttons in a named group, in the kit's card styles, so
 * the arrow keys move between them; the drawing is decorative.
 */
import type { ComponentChildren, JSX } from 'preact';
import { Badge } from '@hryvinskyi/admin-setup-wizard';

export interface PictureOption {
    readonly value: string;
    /** Translated. */
    readonly label: string;
    /** Translated. */
    readonly description: string;
    readonly picture: ComponentChildren;
    /** A short note beside the label ("Default"); translated. */
    readonly badge?: string | undefined;
}

export interface PictureRadiosProps {
    readonly name: string;
    /** Translated. */
    readonly label: string;
    readonly value: string;
    readonly options: readonly PictureOption[];
    readonly onChange: (value: string) => void;
    readonly disabled: boolean;
    readonly describedBy?: string | undefined;
    /** The CSS grid columns the cards are laid out in. */
    readonly columns: string;
}

export function PictureRadios(props: PictureRadiosProps): JSX.Element {
    return (
        <div
            role="radiogroup"
            aria-label={props.label}
            aria-describedby={props.describedBy}
            aria-disabled={props.disabled ? true : undefined}
            class="hui-radios hui-radios--cards"
            style={{ display: 'grid', gridTemplateColumns: props.columns, gap: '12px' }}
        >
            {props.options.map((option) => {
                const checked = option.value === props.value;
                return (
                    <label
                        key={option.value}
                        class="hui-radio"
                        data-checked={checked ? 'true' : 'false'}
                        data-disabled={props.disabled ? 'true' : 'false'}
                    >
                        <span aria-hidden="true" style={{ flex: 'none' }}>{option.picture}</span>
                        <span class="hui-radio__text">
                            <span class="hui-radio__label">
                                <span>{option.label}</span>
                                {option.badge === undefined ? null : <Badge>{option.badge}</Badge>}
                            </span>
                            <span class="hui-radio__description">{option.description}</span>
                        </span>
                        <input
                            type="radio"
                            class="hui-radio__input"
                            name={props.name}
                            value={option.value}
                            checked={checked}
                            disabled={props.disabled}
                            onChange={() => props.onChange(option.value)}
                        />
                    </label>
                );
            })}
        </div>
    );
}
