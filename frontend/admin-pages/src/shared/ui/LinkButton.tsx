/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * A link to another admin page drawn as one of the kit's buttons: a real link, so it opens in a new tab like any
 * link, with an arrow after its words when it moves the person on.
 */
import type { ComponentChildren, JSX } from 'preact';
import { Icon } from '@hryvinskyi/admin-ui';

export interface LinkButtonProps {
    readonly href: string;
    readonly variant: 'primary' | 'secondary' | 'link';
    /** An arrow after the words. */
    readonly forward?: boolean | undefined;
    readonly children: ComponentChildren;
}

export function LinkButton({ href, variant, forward, children }: LinkButtonProps): JSX.Element {
    return (
        <a class={`hui-button hui-button--${variant} hui-button--anchor`} href={href}>
            {children}
            {forward === true ? <Icon name="arrow_forward" size={variant === 'link' ? 14 : 18} /> : null}
        </a>
    );
}
