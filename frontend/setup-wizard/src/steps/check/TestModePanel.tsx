/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The side panel of the Check step: what test mode does, the store view's test address, and a link that opens the
 * storefront in test mode in a new tab. That window shows the banner as the check sees it, but no check runs in it.
 * With test mode off the panel says so, and where to switch it on.
 */
import type { JSX } from 'preact';
import { ExternalLink, Panel, type Translator } from '@hryvinskyi/admin-setup-wizard';

export interface TestModePanelProps {
    readonly t: Translator;
    readonly testMode: boolean;
    /** The checked store view's test address; null when there is none. */
    readonly address: string | null;
    /** The advanced settings page; null when the page has no link to it. */
    readonly advanced: string | null;
}

export function TestModePanel({ t, testMode, address, advanced }: TestModePanelProps): JSX.Element {
    return (
        <Panel icon="info" title={t.t('cookie_consent.check.panel.title')}>
            <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }} data-role="test-mode">
                <p style={{ margin: 0 }}>{t.t(testMode ? 'cookie_consent.check.panel.text' : 'cookie_consent.check.panel.off')}</p>
                {!testMode && advanced !== null ? (
                    <a class="hui-button hui-button--secondary hui-button--anchor" href={advanced} style={{ alignSelf: 'flex-start' }}>
                        {t.t('cookie_consent.check.open_advanced')}
                    </a>
                ) : null}
                {testMode && address !== null ? (
                    <>
                        <span class="hui-muted">{t.t('cookie_consent.check.panel.address')}</span>
                        <div class="hui-code"><pre class="hui-code__block"><code data-role="test-address">{address}</code></pre></div>
                        <span style={{ alignSelf: 'flex-start' }}>
                            <ExternalLink href={address} variant="secondary">{t.t('cookie_consent.check.panel.open')}</ExternalLink>
                        </span>
                    </>
                ) : null}
            </div>
        </Panel>
    );
}
