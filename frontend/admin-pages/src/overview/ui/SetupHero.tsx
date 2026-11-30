/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The first screen after the module is installed: what setup takes, and one action, *Start setup*. */
import type { JSX } from 'preact';
import { usePage } from '../../shared/ui/page-context.tsx';
import { LinkButton } from '../../shared/ui/LinkButton.tsx';

/** The phrase keys of the setup wizard's steps, in their order. */
const STEPS = [
    'overview.setup.step.scope',
    'overview.setup.step.rules',
    'overview.setup.step.categories',
    'overview.setup.step.trackers',
    'overview.setup.step.blocking',
    'overview.setup.step.banner',
    'overview.setup.step.texts',
    'overview.setup.step.check',
    'overview.setup.step.review',
] as const;

export function SetupHero({ setup }: { readonly setup: string | null }): JSX.Element {
    const { t, n } = usePage().translator;
    return (
        <section class="hui-card cc-overview__hero">
            <div class="cc-overview__hero-words">
                <h2 class="cc-overview__hero-title">{t('overview.setup.title')}</h2>
                <p class="cc-overview__hero-text">{t('overview.setup.text')}</p>
                {setup === null ? null : <LinkButton href={setup} variant="primary" forward>{t('overview.setup.start')}</LinkButton>}
            </div>
            <ol class="cc-overview__steps" aria-label={t('overview.setup.steps')}>
                {STEPS.map((step, index) => (
                    <li key={step} class="cc-overview__step">
                        <span class="cc-overview__step-number" aria-hidden="true">{n(index + 1)}</span>
                        {t(step)}
                    </li>
                ))}
            </ol>
        </section>
    );
}
