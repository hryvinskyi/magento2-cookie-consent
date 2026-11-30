/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the panel shown once everything is saved says for the banner: whether it is live now or stays off at the scope
 * the switch was saved at (read from the switch as the save stored it), the name of that scope, the consent revision
 * as stored, and the places to look next — the declaration, the trackers the storefront reports, and how visitors
 * choose. A place whose page is not there, or that the admin
 * may not open, is left out, and the line above the list counts the ones that are.
 */
import type { SavedFact, SavedLink, SavedLinks, SavedPanelContext, SavedPanelContribution } from '@hryvinskyi/admin-setup-wizard';
import type { AdminLinks } from '../../data/check-data.ts';
import { liveAtTarget } from '../../domain/live-switch.ts';
import type { ConsentPlugin } from '../shared/plugin.ts';

const KEY = 'cookie_consent.saved';

/** The places, in the order the panel lists them. */
const PLACES = ['declaration', 'observed', 'overview'] as const satisfies readonly (keyof AdminLinks)[];

/** The line above the list, by how many places it holds. */
const SUBTITLES: Readonly<Record<number, string>> = {
    1: `${KEY}.next.subtitle.one`,
    2: `${KEY}.next.subtitle.two`,
    3: `${KEY}.next.subtitle.three`,
};

/** The name of the scope the switch was saved at: the scope the wizard works on. */
const reach = (context: SavedPanelContext): string => context.view.scope.name;

export function savedPanel(plugin: ConsentPlugin): SavedPanelContribution {
    const live = (context: SavedPanelContext): boolean => liveAtTarget(context.itemState(plugin.live));
    return {
        title: (context) => context.t.t(live(context) ? `${KEY}.title.live` : `${KEY}.title.off`),
        text: (context) => context.t.t(live(context) ? `${KEY}.text.live` : `${KEY}.text.off`),
        facts: (context): readonly SavedFact[] => [
            { label: context.t.t(`${KEY}.fact.revision`), value: context.t.n(context.itemState(plugin.revision).current) },
            {
                label: context.t.t(`${KEY}.fact.banner`),
                value: context.t.t(live(context) ? 'cookie_consent.review.banner.shown' : 'cookie_consent.review.banner.off'),
            },
            { label: context.t.t(`${KEY}.fact.banner_reach`), value: reach(context) },
        ],
        links: (context): SavedLinks | null => {
            const items = PLACES.flatMap((place): SavedLink[] => {
                const href = plugin.data.links[place];
                return href === null ? [] : [{
                    title: context.t.t(`${KEY}.next.${place}.title`),
                    meta: context.t.t(`${KEY}.next.${place}.meta`),
                    href,
                    action: context.t.t(`${KEY}.next.${place}.action`),
                }];
            });
            const subtitle = SUBTITLES[items.length];
            if (subtitle === undefined) {
                return null;
            }
            return { heading: context.t.t(`${KEY}.next.title`), subtitle: context.t.t(subtitle), icon: 'rocket_launch', items };
        },
    };
}
