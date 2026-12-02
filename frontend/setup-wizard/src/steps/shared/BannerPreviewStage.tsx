/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The stage the banner preview is drawn on: a grey ground with the preview's box centred on it, scaled down when the
 * place is narrower than the box. The preview is the storefront's own banner, drawn by the preview host in a frame
 * of its own; this component only gives it the element, the options and the scene. When the preview cannot be
 * opened, the stage says so in the same words the host uses for a failure inside its frame. A step that tells the
 * person which own colours gave way draws that under the preview, from the issues the preview answered.
 */
import type { ComponentChildren, JSX } from 'preact';
import { Notice } from '@hryvinskyi/admin-setup-wizard';
import type { OpenPreview, PaletteIssue, PreviewScene } from '../../adapters/preview-host.ts';
import type { PreviewOptions } from '../../domain/preview-options.ts';
import { useBannerPreview } from './use-banner-preview.ts';
import { useFitWidth } from './use-fit-width.ts';

export interface BannerPreviewStageProps {
    readonly open: OpenPreview | null;
    readonly templates: string | null;
    readonly options: PreviewOptions;
    readonly scene: PreviewScene;
    /** Translated. */
    readonly failureText: string;
    /** The stage's padding, in CSS. */
    readonly padding: string;
    /** What is drawn under the preview from the own colours that gave way in it; nothing when left out. */
    readonly issuesNote?: ((issues: readonly PaletteIssue[]) => ComponentChildren) | undefined;
}

export function BannerPreviewStage(props: BannerPreviewStageProps): JSX.Element {
    const preview = useBannerPreview(props);
    const fit = useFitWidth();
    return (
        <div
            data-role="banner-preview"
            ref={fit.place}
            style={{
                display: 'flex',
                flexDirection: 'column',
                alignItems: 'center',
                gap: '12px',
                padding: props.padding,
                overflow: 'hidden',
                background: 'var(--hui-neutral)',
            }}
        >
            {preview.failed ? <Notice tone="warning" role="status">{props.failureText}</Notice> : null}
            <div style={fit.height === null ? undefined : { height: `${fit.height}px` }}>
                <div
                    ref={fit.box}
                    style={{ width: 'max-content', transform: `scale(${fit.scale})`, transformOrigin: 'top center' }}
                >
                    <div data-role="banner-preview-frame" ref={preview.container} />
                </div>
            </div>
            {props.issuesNote?.(preview.issues)}
        </div>
    );
}
