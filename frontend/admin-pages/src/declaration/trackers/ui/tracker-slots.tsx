/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What fills the Declaration's slots: above the tabs, the part that keeps the Trackers state in step with the page
 * and the change strip with the last change's message; in the Trackers tab, its panel. The page hands each slot its
 * frame; both read the one state the store holds.
 */
import type { DeclarationSlots } from '../../ui/DeclarationPage.tsx';
import { ChangeStrip } from './ChangeStrip.tsx';
import type { TrackersEnv } from './tracker-env.ts';
import { TrackersPanel } from './TrackersPanel.tsx';
import { TrackersSync } from './TrackersSync.tsx';

export function trackerSlots(env: TrackersEnv): DeclarationSlots {
    return {
        strip: (frame) => (
            <>
                <TrackersSync env={env} frame={frame} />
                <ChangeStrip env={env} frame={frame} />
            </>
        ),
        trackers: (frame) => <TrackersPanel env={env} frame={frame} />,
    };
}
