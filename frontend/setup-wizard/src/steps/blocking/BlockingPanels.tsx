/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Blocking step's side panels: a sample of the placeholder visitors see instead of a held-back embed, drawn in
 * the kit's look as a static sample, and "How it works".
 */
import type { JSX } from 'preact';
import { Icon, Panel, useT } from '@hryvinskyi/admin-setup-wizard';

const SAMPLE = {
    aspectRatio: '16 / 10',
    display: 'flex',
    flexDirection: 'column',
    alignItems: 'center',
    justifyContent: 'center',
    gap: '6px',
    padding: '16px',
    borderRadius: '8px',
    background: 'var(--hui-surface)',
    boxShadow: '0 1px 3px rgba(0, 0, 0, .12)',
    fontFamily: "system-ui, -apple-system, 'Segoe UI', Helvetica, Arial, sans-serif",
    textAlign: 'center',
} as const;

const SAMPLE_BUTTON = {
    display: 'flex',
    alignItems: 'center',
    height: '30px',
    padding: '0 10px',
    borderRadius: '6px',
    fontSize: '11.5px',
    fontWeight: 600,
    whiteSpace: 'nowrap',
} as const;

export function PlaceholderPanel(): JSX.Element {
    const { t } = useT();
    return (
        <Panel icon="visibility" title={t('cookie_consent.blocking.placeholder_panel.title')}>
            <div aria-hidden="true" style={SAMPLE}>
                <Icon name="pause_circle" size={24} />
                <span style={{ fontSize: '14px', fontWeight: 600 }}>{t('cookie_consent.blocking.placeholder_panel.sample_title')}</span>
                <span class="hui-muted" style={{ fontSize: '11.5px', lineHeight: 1.45 }}>
                    {t('cookie_consent.blocking.placeholder_panel.sample_text')}
                </span>
                <span style={{ display: 'flex', gap: '6px', marginTop: '6px' }}>
                    <span style={{ ...SAMPLE_BUTTON, background: 'var(--hui-ink)', color: 'var(--hui-surface)' }}>
                        {t('cookie_consent.blocking.placeholder_panel.allow')}
                    </span>
                    <span style={{ ...SAMPLE_BUTTON, boxShadow: 'inset 0 0 0 1px var(--hui-line-mid)' }}>
                        {t('cookie_consent.blocking.placeholder_panel.settings')}
                    </span>
                </span>
            </div>
            <p class="hui-muted" style={{ fontSize: '12px', lineHeight: 1.45 }}>{t('cookie_consent.blocking.placeholder_panel.note')}</p>
        </Panel>
    );
}

export function HowItWorksPanel(): JSX.Element {
    const { t } = useT();
    return (
        <Panel icon="info" title={t('cookie_consent.blocking.how.title')}>
            <p>{t('cookie_consent.blocking.how.held_back')}</p>
            <p>{t('cookie_consent.blocking.how.without_rule')}</p>
        </Panel>
    );
}
