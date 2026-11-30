/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The side column: what needs attention, most urgent first, each item with the link to the screen that fixes it, and
 * the share of the browsers whose privacy signal chose for them.
 */
import type { JSX } from 'preact';
import { Icon } from '@hryvinskyi/admin-ui';
import { LinkButton } from '../../shared/ui/LinkButton.tsx';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { AttentionItem, Choices, Severity } from '../domain/model.ts';
import { basisWords, PERIOD_NAMES } from '../domain/overview-view.ts';

const SEVERITY_LOOKS = {
    error: { icon: 'error', label: 'overview.severity.error' },
    warning: { icon: 'warning', label: 'overview.severity.warning' },
    info: { icon: 'info', label: 'overview.severity.info' },
} as const satisfies Record<Severity, { icon: string; label: string }>;

export function AttentionPanel({ items }: { readonly items: readonly AttentionItem[] }): JSX.Element {
    const { t, n } = usePage().translator;
    return (
        <section class="hui-panel cc-overview__attention">
            <div class="hui-panel__head">
                <Icon name="priority_high" size={18} class="hui-panel__icon" />
                <h3 class="hui-panel__title">{t('overview.attention.title')}</h3>
                {items.length === 0 ? null : <span class="cc-overview__attention-count">{n(items.length)}</span>}
            </div>
            {items.length === 0 ? (
                <p class="cc-overview__attention-none">
                    <Icon name="check_circle" size={20} filled class="cc-overview__ok" />
                    <span>{t('overview.attention.nothing')}</span>
                </p>
            ) : (
                <ul class="cc-overview__items">
                    {items.map((item) => (
                        <li key={item.code} class="cc-overview__item" data-severity={item.severity}>
                            <Icon
                                name={SEVERITY_LOOKS[item.severity].icon}
                                size={20}
                                filled
                                label={t(SEVERITY_LOOKS[item.severity].label)}
                                class="cc-overview__item-icon"
                            />
                            <span class="cc-overview__item-words">
                                <span class="cc-overview__item-title">{item.title}</span>
                                {item.detail === '' ? null : <span class="cc-overview__item-detail">{item.detail}</span>}
                                <LinkButton href={item.action.url} variant="link" forward>{item.action.label}</LinkButton>
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

export function PrivacyPanel({ choices }: { readonly choices: Choices }): JSX.Element {
    const { translator: { t, tn }, format } = usePage();
    const signal = choices.split.privacySignal;
    return (
        <section class="hui-panel cc-overview__privacy">
            <div class="hui-panel__head">
                <Icon name="visibility_off" size={18} class="hui-panel__icon" />
                <h3 class="hui-panel__title">{t('overview.privacy.title')}</h3>
            </div>
            <div class="hui-panel__body">
                <p class="cc-overview__privacy-figure">
                    <span class="cc-overview__privacy-share">{format.percent(choices.split.privacySignalShare)}</span>
                    <span class="cc-overview__privacy-count">
                        {tn(basisWords(choices.basis).privacyCount, signal, t(PERIOD_NAMES[choices.days].within))}
                    </span>
                </p>
                <p class="cc-overview__privacy-text">{t('overview.privacy.text')}</p>
            </div>
        </section>
    );
}
