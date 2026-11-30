/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Texts step's "Preview at real size": the storefront's own banner as a phone shows it, in the corner box — the
 * narrowest layout — with the look of the scope being edited and the texts as they are typed. A text that fits here
 * fits the bar and the dialog, which the note under it says.
 */
import type { ComponentType, JSX } from 'preact';
import { useMemo } from 'preact/hooks';
import { Panel, useT } from '@hryvinskyi/admin-setup-wizard';
import type { PreviewScene } from '../../adapters/preview-host.ts';
import { BannerPreviewStage } from '../shared/BannerPreviewStage.tsx';
import type { ConsentPlugin } from '../shared/plugin.ts';
import { usePreviewOptions } from '../shared/use-preview-options.ts';

const PHONE_SCENE: PreviewScene = Object.freeze({ view: 'banner', device: 'phone', shop: 'light', backdrop: 'skeleton' });

export function createTextsPreview(plugin: ConsentPlugin): ComponentType {
    return function TextsPreview(): JSX.Element {
        const { t } = useT();
        const { options, wording } = usePreviewOptions(plugin);
        const boxed = useMemo(() => Object.freeze({ ...options, layout: 'box' }), [options]);
        return (
            <Panel icon="visibility" title={t('cookie_consent.texts.preview.title')}>
                <BannerPreviewStage
                    open={plugin.preview}
                    templates={wording?.templates ?? null}
                    options={boxed}
                    scene={PHONE_SCENE}
                    failureText={t('cookie_consent.banner.preview.failure')}
                    padding="14px"
                />
                <p class="hui-muted" style={{ fontSize: '12px', lineHeight: 1.45 }}>{t('cookie_consent.texts.preview.note')}</p>
            </Panel>
        );
    };
}
