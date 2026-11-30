/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The small drawings of the Banner card's choices: each look as a miniature page with its banner and a button, each
 * layout as a sketch of a screen with the banner where it sits. Decorative; the words next to them say the same.
 */
import type { JSX } from 'preact';
import type { Layout, Look } from '../../domain/banner-look.ts';

interface Miniature {
    readonly page: string;
    readonly card: string;
    readonly cardShadow: string;
    readonly button: string;
    readonly inset: string;
    readonly radius: string;
    readonly buttonRadius: string;
    readonly buttonInset: string;
}

const MINIATURES = {
    ink: {
        page: '#eeeeee',
        card: '#ffffff',
        cardShadow: '0 -1px 0 rgba(21, 21, 21, .18)',
        button: '#151515',
        inset: '0px',
        radius: '0px',
        buttonRadius: '1px',
        buttonInset: '4px',
    },
    contrast: {
        page: '#eeeeee',
        card: '#131315',
        cardShadow: 'none',
        button: '#ffffff',
        inset: '4px',
        radius: '7px',
        buttonRadius: '3px',
        buttonInset: '8px',
    },
    paper: {
        page: '#f3eee6',
        card: '#fdfaf5',
        cardShadow: '0 0 0 1px rgba(42, 35, 28, .12)',
        button: '#d9b7a3',
        inset: '4px',
        radius: '5px',
        buttonRadius: '2px',
        buttonInset: '8px',
    },
} as const satisfies { readonly [K in Look]: Miniature };

export function LookPicture({ look }: { readonly look: Look }): JSX.Element {
    const mini = MINIATURES[look];
    return (
        <span
            data-picture={look}
            style={{
                position: 'relative',
                display: 'block',
                width: '52px',
                height: '38px',
                borderRadius: '6px',
                background: mini.page,
                boxShadow: 'inset 0 0 0 1px rgba(0, 0, 0, .1)',
                overflow: 'hidden',
            }}
        >
            <span
                style={{
                    position: 'absolute',
                    left: mini.inset,
                    right: mini.inset,
                    bottom: mini.inset,
                    height: '14px',
                    borderRadius: mini.radius,
                    background: mini.card,
                    boxShadow: mini.cardShadow,
                }}
            />
            <span
                style={{
                    position: 'absolute',
                    right: mini.buttonInset,
                    bottom: mini.buttonInset,
                    width: '12px',
                    height: '6px',
                    borderRadius: mini.buttonRadius,
                    background: mini.button,
                }}
            />
        </span>
    );
}

/** Where the banner sits in each layout's sketch. */
const SKETCHES = {
    bar: { left: '2px', right: '2px', bottom: '2px', height: '3px' },
    box: { right: '2px', bottom: '2px', width: '8px', height: '6px' },
    dialog: { left: '5px', right: '5px', top: '3px', bottom: '3px' },
} as const satisfies { readonly [K in Layout]: Readonly<Record<string, string>> };

export function LayoutPicture({ layout }: { readonly layout: Layout }): JSX.Element {
    return (
        <span class="hui-radio__tile" data-picture={layout}>
            <span
                style={{
                    position: 'relative',
                    display: 'block',
                    width: '22px',
                    height: '16px',
                    border: '1.5px solid currentColor',
                    borderRadius: '3px',
                }}
            >
                <span style={{ position: 'absolute', borderRadius: '1px', background: 'currentColor', ...SKETCHES[layout] }} />
            </span>
        </span>
    );
}
