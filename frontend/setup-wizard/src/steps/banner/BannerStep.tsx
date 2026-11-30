/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Banner step: the live preview of the storefront's own banner at the top, the Banner card under it. Every edit
 * of the card redraws the preview with the values of the scope being edited; the preview never reaches the step's
 * state.
 */
import type { ComponentType, JSX } from 'preact';
import { Columns } from '@hryvinskyi/admin-setup-wizard';
import type { ConsentPlugin } from '../shared/plugin.ts';
import { useDataFaults } from '../shared/use-data-faults.ts';
import { BannerCard } from './BannerCard.tsx';
import { PreviewCard } from './PreviewCard.tsx';

export function createBannerStep(plugin: ConsentPlugin): ComponentType {
    return function BannerStep(): JSX.Element {
        useDataFaults(plugin.faults);
        return (
            <Columns>
                <PreviewCard plugin={plugin} />
                <BannerCard plugin={plugin} />
            </Columns>
        );
    };
}
