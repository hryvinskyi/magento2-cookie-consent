/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * "Banner on" or "Banner off", as stored, never as chosen: in the frame's header for the scope the wizard works on,
 * and on each scope card of the Scope step, where a scope reads its own value or the one it inherits.
 */
import type { ComponentType, JSX } from 'preact';
import { Badge, useDraftItem, useT, type HeaderBadge, type ScopeId } from '@hryvinskyi/admin-setup-wizard';
import { bannerAt } from '../../domain/live-switch.ts';
import type { ConsentPlugin } from '../shared/plugin.ts';

const badgeKey = (on: boolean): string => (on ? 'cookie_consent.badge.on' : 'cookie_consent.badge.off');

export function bannerHeaderBadge(plugin: ConsentPlugin): HeaderBadge {
    return {
        badge: (context) => {
            const on = bannerAt(context.itemState(plugin.live), context.view.scope.id);
            return { variant: on ? 'on' : 'off', text: context.t.t(badgeKey(on)) };
        },
    };
}

export function createBannerState(plugin: ConsentPlugin): ComponentType<{ readonly scope: ScopeId }> {
    return function BannerState({ scope }: { readonly scope: ScopeId }): JSX.Element {
        const live = useDraftItem(plugin.live);
        const { t } = useT();
        const on = bannerAt(live.state, scope);
        return <Badge variant={on ? 'on' : 'off'}>{t(badgeKey(on))}</Badge>;
    };
}
