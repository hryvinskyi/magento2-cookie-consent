/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The look every row of the Blocking card shares: a glyph tile, the name with its badges, the addresses in monospace
 * followed by a line of what the row is, an optional status line and note under them, and the row's controls at its
 * end. A row that holds nothing back is muted. Every part arrives worded; the frame decides nothing.
 */
import type { ComponentChildren, JSX } from 'preact';
import { Icon } from '@hryvinskyi/admin-setup-wizard';

export interface RuleFrameProps {
    /** Names the row for tests and styles. */
    readonly id: string;
    readonly icon: string;
    readonly title: string;
    readonly badges?: ComponentChildren | undefined;
    readonly addresses: readonly string[];
    /** After the addresses, worded. */
    readonly meta?: string | undefined;
    /** Under them: what the row does now, as its source says it. */
    readonly status?: string | null | undefined;
    readonly note?: ComponentChildren | undefined;
    readonly controls?: ComponentChildren | undefined;
    readonly muted: boolean;
}

const ROW = {
    display: 'grid',
    gridTemplateColumns: '36px minmax(0,1fr) auto',
    gap: '8px 14px',
    alignItems: 'center',
    padding: '14px 0',
    borderTop: '1px solid var(--hui-line-faint)',
} as const;

const TILE = {
    width: '36px',
    height: '36px',
    borderRadius: 'var(--hui-radius-card)',
    background: 'var(--hui-canvas)',
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'center',
} as const;

export function RuleFrame(props: RuleFrameProps): JSX.Element {
    return (
        <div data-rule={props.id} data-muted={String(props.muted)} style={{ ...ROW, background: props.muted ? 'var(--hui-subtle)' : 'transparent' }}>
            <span style={TILE}><Icon name={props.icon} size={20} /></span>
            <span style={{ display: 'flex', flexDirection: 'column', gap: '3px', minWidth: 0 }}>
                <span style={{ display: 'flex', gap: '8px', alignItems: 'center', flexWrap: 'wrap' }}>
                    <span
                        data-role="rule-title"
                        style={{ fontSize: '14px', fontWeight: 600, color: props.muted ? 'var(--hui-muted)' : 'var(--hui-ink)' }}
                    >
                        {props.title}
                    </span>
                    {props.badges}
                </span>
                <span class="hui-muted" style={{ fontSize: '12px', lineHeight: 1.45, overflowWrap: 'anywhere' }}>
                    {props.addresses.length === 0
                        ? null
                        : <span style={{ fontFamily: 'var(--hui-mono)', fontSize: '11.5px' }}>{props.addresses.join(', ')}</span>}
                    {props.meta === undefined || props.meta === ''
                        ? null
                        : `${props.addresses.length === 0 ? '' : ' · '}${props.meta}`}
                </span>
                {props.status === null || props.status === undefined || props.status === ''
                    ? null
                    : <span data-role="rule-status" class="hui-muted" style={{ fontSize: '12px' }}>{props.status}</span>}
                {props.note}
            </span>
            <span class="hui-actions" style={{ justifyContent: 'flex-end' }}>{props.controls}</span>
        </div>
    );
}
