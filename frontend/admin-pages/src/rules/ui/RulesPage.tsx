/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Blocking rules page: the link that runs the storefront check, what the last save or delete came to, and one
 * card with *Add a rule* and the rules — the merchant's own, then those other modules contribute — beside the hosts
 * that set trackers without a rule and how it all works (under them on a narrow page). A rule opens in the drawer.
 *
 * The card's sub-line counts the rules that are on and off, leaving out the rows another module loads the tags of.
 * The side column's hosts and the sub-line wait for the rules to load.
 */
import type { JSX } from 'preact';
import { Button, Columns, Icon, MessageStrip, type Logger } from '@hryvinskyi/admin-ui';
import { CardFrame } from '../../shared/ui/CardFrame.tsx';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { RulesEndpoints } from '../adapters/rules-endpoints.ts';
import { listingIn } from '../application/rules-state.ts';
import { useRules } from '../application/use-rules.ts';
import type { RulesData } from '../domain/model.ts';
import { countsOf } from '../domain/rule-view.ts';
import { RuleDrawer } from './RuleDrawer.tsx';
import { RulesList } from './RulesList.tsx';
import { toastText } from './rules-words.ts';
import { HowItWorksPanel, UncoveredPanel } from './SidePanels.tsx';

export interface RulesPageProps {
    readonly data: RulesData;
    readonly endpoints: RulesEndpoints;
    readonly logger: Logger;
}

export function RulesPage({ data, endpoints, logger }: RulesPageProps): JSX.Element {
    const { translator } = usePage();
    const { t } = translator;
    const controls = useRules(endpoints, data, logger);
    const { state } = controls;
    const listing = listingIn(state);
    const busy = state.writing !== null;
    const counts = listing === null ? null : countsOf(listing);
    const subtitle = ((): string => {
        if (state.listing.kind === 'loading') {
            return t('rules.sub.loading');
        }
        if (counts === null) {
            return t('rules.sub.failed');
        }
        if (counts.on + counts.off === 0) {
            return t('rules.sub.none');
        }
        return counts.off === 0 ? t('rules.sub.on', counts.on) : t('rules.sub.mixed', counts.on, counts.off);
    })();
    const drawer = state.drawer;
    const openRule = drawer === null || drawer.draft.id === null || listing === null
        ? null
        : listing.rules.find((rule) => rule.id === drawer.draft.id) ?? null;
    return (
        <div class="cc-rules">
            {data.links.setup === null ? null : (
                <div class="cc-rules__bar">
                    <a class="hui-button hui-button--quiet hui-button--anchor" href={data.links.setup}>
                        <Icon name="fact_check" size={18} />
                        {t('rules.check')}
                    </a>
                </div>
            )}
            {state.toast === null ? null : (
                <MessageStrip tone="success" role="status" action={{ label: t('rules.dismiss'), onClick: controls.dismissToast }}>
                    {toastText(state.toast, translator)}
                </MessageStrip>
            )}
            <Columns
                aside={(
                    <>
                        <UncoveredPanel listing={state.listing} links={data.links} busy={busy} onAdd={controls.openForHost} />
                        <HowItWorksPanel lines={listing === null ? [] : listing.howItWorks} />
                    </>
                )}
            >
                <CardFrame
                    icon="block"
                    title={t('rules.title')}
                    subtitle={subtitle}
                    busy={state.listing.kind === 'loading'}
                    aside={(
                        <Button variant="secondary" disabled={listing === null || busy} onClick={controls.openNew}>
                            {t('rules.add')}
                        </Button>
                    )}
                >
                    <RulesList
                        listing={state.listing}
                        added={state.added}
                        openId={drawer === null ? null : drawer.draft.id}
                        busy={busy}
                        rowProblem={state.rowProblem}
                        onOpen={(id) => {
                            const rule = listing?.rules.find((candidate) => candidate.id === id);
                            if (rule !== undefined) {
                                controls.openRule(rule);
                            }
                        }}
                        onToggle={(id, on) => {
                            const rule = listing?.rules.find((candidate) => candidate.id === id);
                            if (rule !== undefined) {
                                controls.toggle(rule, on);
                            }
                        }}
                        onCategory={(id, category) => {
                            const rule = listing?.rules.find((candidate) => candidate.id === id);
                            if (rule !== undefined) {
                                controls.changeCategory(rule, category);
                            }
                        }}
                        onDismissProblem={controls.dismissProblem}
                        onRetry={controls.retry}
                    />
                </CardFrame>
            </Columns>
            {drawer === null || listing === null ? null : (
                <RuleDrawer
                    drawer={drawer}
                    categories={listing.categories}
                    rule={openRule}
                    days={listing.days}
                    staleDays={listing.staleDays}
                    busy={busy}
                    onChange={controls.changeDraft}
                    onClose={controls.closeDrawer}
                    onSave={controls.save}
                    onAskDelete={controls.askDelete}
                    onKeep={controls.keepRule}
                    onDelete={controls.deleteRule}
                />
            )}
        </div>
    );
}
