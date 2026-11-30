/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The scope cards: one radio group in which every card, and every store view row inside a website's card, is a
 * native radio button with the scope's name as its label, so the arrow keys move between them and the chosen one is
 * announced as checked. Each card and each store view row carries the banner's state there, when the page gives one.
 * Drawn in the admin UI kit's card and badge parts.
 */
import type { ComponentType, JSX } from 'preact';
import {
    Badge,
    DEFAULT_SCOPE,
    Icon,
    useT,
    type Scope,
    type ScopeId,
    type ScopeTree,
    type Translator,
} from '@hryvinskyi/admin-setup-wizard';
import type { ScopeLocale } from '../../data/consent-data.ts';
import type { ScopeCard, ScopeOverview, StoreViewCard } from '../../domain/scope-overview.ts';

const GROUP = 'cookie-consent-scope';

/** The scope of the tree an id names. */
const scopeAt = (tree: ScopeTree, id: string): Scope | undefined => tree.scopes.find((scope) => scope.id === id);

/** The badge of each card a scope can own. */
const CARD_BADGES: Readonly<Record<string, string>> = Object.freeze({
    rules: 'cookie_consent.scope.badge.rules',
    banner: 'cookie_consent.scope.badge.banner',
    texts: 'cookie_consent.scope.badge.texts',
});

export interface ScopeCardsProps {
    readonly overview: ScopeOverview;
    readonly tree: ScopeTree;
    readonly selected: ScopeId;
    readonly locales: ReadonlyMap<ScopeId, ScopeLocale>;
    readonly disabled: boolean;
    readonly onSelect: (scope: ScopeId) => void;
    readonly bannerState?: ComponentType<{ readonly scope: ScopeId }> | undefined;
}

function OwnedBadges({ owned, t }: { readonly owned: readonly string[]; readonly t: Translator }): JSX.Element {
    return (
        <>
            {owned.map((card) => {
                const phrase = CARD_BADGES[card];
                return phrase === undefined ? null : <Badge key={card} variant="override" icon="edit">{t.t(phrase)}</Badge>;
            })}
        </>
    );
}

interface ItemProps extends Omit<ScopeCardsProps, 'overview'> {
    readonly t: Translator;
}

function StoreViewRow({ view, websiteName, ...props }: ItemProps & {
    readonly view: StoreViewCard;
    readonly websiteName: string;
}): JSX.Element | null {
    const scope = scopeAt(props.tree, view.scope);
    if (scope === undefined) {
        return null;
    }
    const checked = props.selected === scope.id;
    const BannerState = props.bannerState;
    return (
        <label
            class="cookie-consent-scope__view"
            data-selected={checked ? 'true' : 'false'}
            style={{
                display: 'flex',
                flexWrap: 'wrap',
                alignItems: 'center',
                gap: '6px 10px',
                margin: 0,
                padding: '8px 10px',
                border: `1px solid ${checked ? 'var(--hui-accent)' : 'var(--hui-line)'}`,
                borderRadius: 'var(--hui-radius-box)',
                background: checked ? 'var(--hui-accent-bg)' : 'var(--hui-surface)',
                cursor: props.disabled ? 'default' : 'pointer',
            }}
        >
            <Icon name="subdirectory_arrow_right" size={18} />
            <strong>{scope.name}</strong>
            <span class="hui-muted">{props.locales.get(scope.id)?.locale ?? ''}</span>
            <span style={{ marginLeft: 'auto' }} class="hui-muted">
                {view.owned.length === 0 ? props.t.t('cookie_consent.scope.inherits_from', websiteName) : ''}
            </span>
            {BannerState === undefined ? null : <BannerState scope={scope.id} />}
            <OwnedBadges owned={view.owned} t={props.t} />
            <input
                type="radio"
                name={GROUP}
                value={scope.id}
                checked={checked}
                disabled={props.disabled}
                aria-label={scope.name}
                onChange={() => props.onSelect(scope.id)}
            />
        </label>
    );
}

function ScopeCardItem({ card, websites, storeViews, ...props }: ItemProps & {
    readonly card: ScopeCard;
    readonly websites: number;
    readonly storeViews: number;
}): JSX.Element | null {
    const { t } = props;
    const scope = scopeAt(props.tree, card.scope);
    if (scope === undefined) {
        return null;
    }
    const isDefault = scope.id === DEFAULT_SCOPE;
    const checked = props.selected === scope.id;
    const name = isDefault ? t.t('cookie_consent.scope.default.name') : scope.name;
    const sub = isDefault
        ? t.t('cookie_consent.scope.default.sub', t.tn('cookie_consent.scope.websites', websites),
            t.tn('cookie_consent.scope.store_views', storeViews))
        : t.t('cookie_consent.scope.website.sub', scope.domain ?? scope.code,
            t.tn('cookie_consent.scope.store_views', card.storeViews.length));
    const BannerState = props.bannerState;
    return (
        <div
            class="hui-card cookie-consent-scope__card"
            data-selected={checked ? 'true' : 'false'}
            style={{
                gridColumn: isDefault ? '1 / -1' : 'auto',
                borderColor: checked ? 'var(--hui-accent)' : undefined,
                boxShadow: checked ? '0 0 0 1px var(--hui-accent)' : undefined,
            }}
        >
            <label
                style={{
                    display: 'flex',
                    gap: '14px',
                    alignItems: 'flex-start',
                    margin: 0,
                    padding: '18px 20px',
                    cursor: props.disabled ? 'default' : 'pointer',
                }}
            >
                <span class="hui-card__tile"><Icon name={isDefault ? 'public' : 'storefront'} size={22} /></span>
                <span style={{ flex: 1, minWidth: 0, display: 'flex', flexDirection: 'column', gap: '6px' }}>
                    <span style={{ display: 'flex', justifyContent: 'space-between', gap: '12px', alignItems: 'center' }}>
                        <strong>{name}</strong>
                        <input
                            type="radio"
                            name={GROUP}
                            value={scope.id}
                            checked={checked}
                            disabled={props.disabled}
                            aria-label={name}
                            onChange={() => props.onSelect(scope.id)}
                        />
                    </span>
                    <span class="hui-muted">{sub}</span>
                    <span style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', alignItems: 'center', marginTop: '4px' }}>
                        {BannerState === undefined ? null : <BannerState scope={scope.id} />}
                        <OwnedBadges owned={card.owned} t={t} />
                        {!isDefault && card.owned.length === 0
                            ? <span class="hui-muted">{t.t('cookie_consent.scope.inherits_everything')}</span>
                            : null}
                    </span>
                </span>
            </label>
            {card.storeViews.length === 0 ? null : (
                <div style={{ display: 'flex', flexDirection: 'column', gap: '6px', padding: '10px 20px 14px' }}>
                    {card.storeViews.map((view) => (
                        <StoreViewRow key={view.scope} {...props} view={view} websiteName={name} />
                    ))}
                </div>
            )}
        </div>
    );
}

export function ScopeCards({ overview, ...props }: ScopeCardsProps): JSX.Element {
    const t = useT();
    return (
        <div
            role="radiogroup"
            aria-label={t.t('cookie_consent.scope.label')}
            class="cookie-consent-scope__cards"
            style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(320px, 1fr))', gap: '16px' }}
        >
            {overview.cards.map((card) => (
                <ScopeCardItem
                    key={card.scope}
                    {...props}
                    t={t}
                    card={card}
                    websites={overview.websites}
                    storeViews={overview.storeViews}
                />
            ))}
        </div>
    );
}
