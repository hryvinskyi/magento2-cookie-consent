/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The line at the top of the page: whether names are collected and from how many visits ("Collecting from 1 in 10
 * visits", "Not collecting"), and *Collection settings*, which opens the inbox's settings for an admin who may open
 * them.
 */
import type { JSX } from 'preact';
import { Badge, Icon } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { Collection } from '../domain/model.ts';
import { useObservedEnv } from './observed-env.tsx';
import { COLLECTING_PHRASES, sampleKindOf } from './observed-words.ts';

export function CollectionBar({ collection }: { readonly collection: Collection }): JSX.Element {
    const { t } = usePage().translator;
    const { links } = useObservedEnv();
    return (
        <div class="cc-observed__bar">
            <Badge variant={collection.on ? 'on' : 'off'}>
                {collection.on
                    ? t(COLLECTING_PHRASES[sampleKindOf(collection.sampleEvery)], collection.sampleEvery)
                    : t('observed.collecting.off')}
            </Badge>
            {links.settings === null ? null : (
                <a class="hui-button hui-button--quiet hui-button--anchor" href={links.settings}>
                    <Icon name="tune" size={18} />
                    {t('observed.settings')}
                </a>
            )}
        </div>
    );
}
