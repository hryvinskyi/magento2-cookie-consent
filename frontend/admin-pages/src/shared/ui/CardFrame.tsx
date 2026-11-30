/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * A card of the kit with a line under its title that says what it holds, and an optional control at the right of
 * its head (a period switch). Drawn in the kit's card classes, as the kit's own card is.
 */
import type { ComponentChildren, JSX } from 'preact';
import { Icon } from '@hryvinskyi/admin-ui';

export interface CardFrameProps {
    readonly icon: string;
    /** Translated. */
    readonly title: string;
    /** Translated. */
    readonly subtitle: string;
    readonly aside?: ComponentChildren | undefined;
    /** The card is busy: its content is being replaced. */
    readonly busy?: boolean | undefined;
    readonly children: ComponentChildren;
}

export function CardFrame({ icon, title, subtitle, aside, busy, children }: CardFrameProps): JSX.Element {
    return (
        <section class="hui-card" aria-busy={busy === true ? 'true' : undefined}>
            <div class="hui-card__head cc-page__card-head">
                <span class="hui-card__tile"><Icon name={icon} size={20} /></span>
                <div class="hui-card__heading">
                    <h3 class="hui-card__title">{title}</h3>
                    <p class="hui-card__subtitle">{subtitle}</p>
                </div>
                {aside === undefined ? null : <div class="hui-card__aside">{aside}</div>}
            </div>
            {children}
        </section>
    );
}
