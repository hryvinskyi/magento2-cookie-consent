/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The side column: the hosts that set trackers without a rule, each with a button that turns it into a rule, and how
 * it all works — the two sentences of the core, then the sentences the contributing modules add.
 *
 * *Without a rule* lists each host with what it sets and on how many visits, how many there are, a line naming
 * Observed (with its link, for an admin who may open it), or, when no host sets a tracker, that nothing does. While
 * the rules load, or when they could not, it says it is not available.
 */
import type { JSX } from 'preact';
import { Button, Icon } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { Remote, RemoteKind } from '../application/rules-state.ts';
import type { Links, Listing, UncoveredHost } from '../domain/model.ts';
import { uncoveredText } from './rules-words.ts';

export interface UncoveredPanelProps {
    readonly listing: Remote<Listing>;
    readonly links: Links;
    /** A write is on its way: adding a rule waits. */
    readonly busy: boolean;
    readonly onAdd: (host: UncoveredHost) => void;
}

function Hosts({ listing, links, busy, onAdd }: { readonly listing: Listing } & Omit<UncoveredPanelProps, 'listing'>): JSX.Element {
    const { translator, format } = usePage();
    const { t } = translator;
    if (listing.uncovered.length === 0) {
        return (
            <p class="cc-rules__none">
                <Icon name="check_circle" size={20} filled class="cc-rules__ok" />
                <span>{t('rules.uncovered.none', listing.days)}</span>
            </p>
        );
    }
    return (
        <>
            {listing.uncovered.map((host) => (
                <div key={host.host} class="cc-rules__host" data-host={host.host}>
                    <span class="cc-rules__host-name">{host.host}</span>
                    <span class="cc-rules__host-sets">{uncoveredText(host, translator, format)}</span>
                    <Button variant="link" disabled={busy} onClick={() => onAdd(host)}>{t('rules.uncovered.add')}</Button>
                </div>
            ))}
            <p class="cc-rules__host-source">
                <span>{t('rules.uncovered.source')}</span>
                {links.observed === null ? null : (
                    <a class="hui-button hui-button--link hui-button--anchor" href={links.observed}>
                        {t('rules.uncovered.observed')}
                        <Icon name="arrow_forward" size={14} />
                    </a>
                )}
            </p>
        </>
    );
}

export function UncoveredPanel(props: UncoveredPanelProps): JSX.Element {
    const { t, n } = usePage().translator;
    const states: { [K in RemoteKind]: (remote: Remote<Listing, K>) => JSX.Element } = {
        loading: () => <p class="cc-rules__wait">{t('rules.sub.loading')}</p>,
        failed: () => <p class="cc-rules__wait">{t('rules.uncovered.wait')}</p>,
        loaded: (remote) => <Hosts {...props} listing={remote.value} />,
    };
    const count = props.listing.kind === 'loaded' ? props.listing.value.uncovered.length : 0;
    return (
        <section class="hui-panel cc-rules__uncovered">
            <div class="hui-panel__head">
                <Icon name="warning" size={18} class="hui-panel__icon" />
                <h3 class="hui-panel__title">{t('rules.uncovered.title')}</h3>
                {count === 0 ? null : <span class="cc-rules__count">{n(count)}</span>}
            </div>
            {drawRemote(states, props.listing)}
        </section>
    );
}

function drawRemote<K extends RemoteKind>(
    states: { [P in RemoteKind]: (remote: Remote<Listing, P>) => JSX.Element },
    remote: Remote<Listing, K>,
): JSX.Element {
    return states[remote.kind](remote);
}

export interface HowItWorksPanelProps {
    /** The sentences the contributing modules add. */
    readonly lines: readonly string[];
}

export function HowItWorksPanel({ lines }: HowItWorksPanelProps): JSX.Element {
    const { t } = usePage().translator;
    return (
        <section class="hui-panel cc-rules__how">
            <div class="hui-panel__head">
                <Icon name="info" size={18} class="hui-panel__icon" />
                <h3 class="hui-panel__title">{t('rules.how.title')}</h3>
            </div>
            <div class="hui-panel__body cc-rules__how-body">
                <div>{t('rules.how.script')}</div>
                <div>{t('rules.how.embed')}</div>
                {lines.map((line) => <div key={line}>{line}</div>)}
            </div>
        </section>
    );
}
