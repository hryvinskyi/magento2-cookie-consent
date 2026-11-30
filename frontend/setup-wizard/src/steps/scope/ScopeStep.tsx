/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Scope step: a card for the default scope and one per website with its store views nested in it. Each card says
 * what the scope covers and which cards it has of its own ("Rules", "Banner", "Texts"); picking one selects that scope
 * for every step after, as the scope bar above does. A shop with one website has nothing to choose, and says so.
 *
 * A card can carry one more part: the banner's state at that scope, which the banner's switch fills in once it is
 * there; until then the place stays empty.
 */
import type { ComponentType, JSX } from 'preact';
import {
    MessageStrip,
    useDraftItem,
    useEditLock,
    useScope,
    useStepNavigation,
    useT,
    useWizard,
    type ScopeId,
} from '@hryvinskyi/admin-setup-wizard';
import { scopeOverview } from '../../domain/scope-overview.ts';
import { consentCards, draftOwnership } from '../shared/draft-facts.ts';
import type { ConsentPlugin } from '../shared/plugin.ts';
import { useDataFaults } from '../shared/use-data-faults.ts';
import { ScopeCards } from './ScopeCards.tsx';

/** What a scope card may show besides its own facts. */
export interface ScopeStepParts {
    /** The banner's state at a scope, as a badge; left out, the card shows none. */
    readonly bannerState?: ComponentType<{ readonly scope: ScopeId }> | undefined;
}

export function createScopeStep(plugin: ConsentPlugin, parts: ScopeStepParts = {}): ComponentType {
    return function ScopeStep(): JSX.Element {
        useDataFaults(plugin.faults);
        const { state, view } = useWizard();
        const { scope, tree, select } = useScope();
        const categories = useDraftItem(plugin.categories);
        const navigation = useStepNavigation();
        const locked = useEditLock();
        const { t } = useT();
        const overview = scopeOverview(
            tree.scopes.map((item) => ({ id: item.id, type: item.type, parent: item.parent })),
            consentCards(view),
            draftOwnership(state.draft, categories.state),
        );
        return (
            <div class="cookie-consent-scope">
                {overview.singleWebsite ? (
                    <MessageStrip
                        tone="success"
                        role="status"
                        action={{ label: t('cookie_consent.scope.continue'), onClick: navigation.continue }}
                    >
                        {t('cookie_consent.scope.single')}
                    </MessageStrip>
                ) : null}
                <ScopeCards
                    overview={overview}
                    tree={tree}
                    selected={scope.id}
                    locales={plugin.data.locales}
                    disabled={locked}
                    onSelect={select}
                    bannerState={parts.bannerState}
                />
            </div>
        );
    };
}
