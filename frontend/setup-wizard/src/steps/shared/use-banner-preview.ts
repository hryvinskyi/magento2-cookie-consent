/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Binds the banner preview to a component: the preview is opened once in the element the component gives, with the
 * options and the scene of the moment it opens; every later change of the options is handed to its `update`, every
 * change of the scene to its `show`; it is destroyed when the component goes, or when the templates change (another
 * language), and then opened again with them.
 *
 * Changes made while the preview is still opening are applied once it is open. A preview that answers after its
 * component went is destroyed at once. A preview that cannot be opened at all is reported to the page's fault log,
 * and the component is told so it can say the preview could not be drawn; the host itself says so for a failure
 * inside its frame.
 *
 * The own colours that gave way are read from the preview once it is open, after each update and once each change of
 * the scene is drawn, and handed to the component; none while the preview is not open. A reading answered by a
 * preview that has since been destroyed is ignored.
 */
import type { RefObject } from 'preact';
import { useEffect, useRef, useState } from 'preact/hooks';
import { useFaultLog } from '@hryvinskyi/admin-setup-wizard';
import type { OpenPreview, PaletteIssue, PreviewHandle, PreviewScene } from '../../adapters/preview-host.ts';
import type { PreviewOptions } from '../../domain/preview-options.ts';

export interface PreviewRequest {
    readonly open: OpenPreview | null;
    readonly templates: string | null;
    readonly options: PreviewOptions;
    readonly scene: PreviewScene;
    readonly failureText: string;
}

export interface PreviewBinding {
    /** The element the preview is drawn in. */
    readonly container: RefObject<HTMLDivElement>;
    /** Whether the preview could not be opened, or there is nothing to open it with. */
    readonly failed: boolean;
    /** The own colours that gave way in what the preview last drew. */
    readonly issues: readonly PaletteIssue[];
}

const NO_ISSUES: readonly PaletteIssue[] = Object.freeze([]);

const sameScene = (a: PreviewScene, b: PreviewScene): boolean =>
    a.view === b.view && a.device === b.device && a.shop === b.shop && a.backdrop === b.backdrop;

export function useBannerPreview(request: PreviewRequest): PreviewBinding {
    const log = useFaultLog();
    const container = useRef<HTMLDivElement>(null);
    const handle = useRef<PreviewHandle | null>(null);
    const latest = useRef(request);
    latest.current = request;
    const [failed, setFailed] = useState(false);
    const [issues, setIssues] = useState(NO_ISSUES);
    const { open, templates, options, scene } = request;

    /** Reads the issues of the preview, unless it is no longer the one drawn. */
    const readIssues = (preview: PreviewHandle): void => {
        if (handle.current === preview) {
            setIssues(preview.issues());
        }
    };

    /** Shows the scene, then reads the issues of what was drawn. */
    const showScene = (preview: PreviewHandle, next: PreviewScene): void => {
        void preview.show(next).then(() => readIssues(preview));
    };

    useEffect(() => {
        const element = container.current;
        setIssues(NO_ISSUES);
        if (open === null || templates === null || element === null) {
            setFailed(true);
            return undefined;
        }
        setFailed(false);
        let gone = false;
        const first = latest.current;
        open({ container: element, templates, options: first.options, ...first.scene, failureText: first.failureText })
            .then((preview) => {
                if (gone) {
                    preview.destroy();
                    return;
                }
                handle.current = preview;
                const now = latest.current;
                if (now.options !== first.options) {
                    preview.update(now.options);
                }
                readIssues(preview);
                if (!sameScene(now.scene, first.scene)) {
                    showScene(preview, now.scene);
                }
            })
            .catch((cause: unknown) => {
                if (!gone) {
                    log.report('The banner preview could not be opened', cause);
                    setFailed(true);
                }
            });
        return () => {
            gone = true;
            handle.current?.destroy();
            handle.current = null;
        };
    }, [open, templates, log]);

    useEffect(() => {
        const preview = handle.current;
        if (preview !== null) {
            preview.update(options);
            readIssues(preview);
        }
    }, [options]);

    useEffect(() => {
        const preview = handle.current;
        if (preview !== null) {
            showScene(preview, scene);
        }
    }, [scene.view, scene.device, scene.shop, scene.backdrop]);

    return { container, failed, issues };
}
