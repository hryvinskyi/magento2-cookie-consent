/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * A rule another module contributes, as a read-only row: a link icon, the source's label, its addresses, and what it
 * does in the source's own words — what it does, why, the category it waits for when it holds something back, the
 * store views when it applies to some only. A row whose tags another module loads carries that module's label as a
 * fixed badge. There is no switch, no select and no chevron: the module that contributes the row owns it.
 */
import type { JSX } from 'preact';
import { Badge, Icon } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { CategoryOption, ContributedRow } from '../domain/model.ts';
import { isLive, isManaged } from '../domain/rule-view.ts';
import { contributedText } from './rules-words.ts';

export interface ContributedRowItemProps {
    readonly row: ContributedRow;
    readonly categories: readonly CategoryOption[];
}

export function ContributedRowItem({ row, categories }: ContributedRowItemProps): JSX.Element {
    const { translator } = usePage();
    return (
        <li class="cc-rules__row" data-source={row.source} data-active={isLive(row) ? 'yes' : 'no'} data-contributed="yes">
            <div class="cc-rules__line">
                <span class="cc-rules__tile" aria-hidden="true"><Icon name="link" size={20} /></span>
                <span class="cc-rules__body">
                    <span class="cc-rules__head"><span class="cc-rules__label">{row.label}</span></span>
                    {row.addresses.length === 0 ? null : <span class="cc-rules__match">{row.addresses.join(' · ')}</span>}
                    <span class="cc-rules__meta">{contributedText(row, categories, translator)}</span>
                </span>
                <span class="hui-actions cc-rules__controls">
                    {isManaged(row) ? <Badge variant="fixed" icon="link">{row.managedBy}</Badge> : null}
                </span>
                <span class="cc-rules__chevron" aria-hidden="true" />
            </div>
        </li>
    );
}
