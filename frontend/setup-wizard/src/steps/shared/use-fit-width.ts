/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Scales a box down to the width its place has, keeping its proportions: the preview is drawn at a fixed size, and
 * on a narrow page (900 px) it would otherwise run out of its card. It is never scaled up.
 *
 * The place and the box are measured whenever either changes size; where the browser offers no way to watch sizes,
 * the box stays as it is.
 */
import type { RefObject } from 'preact';
import { useEffect, useRef, useState } from 'preact/hooks';

export interface FitBinding {
    /** The element whose width the box fits into. */
    readonly place: RefObject<HTMLDivElement>;
    /** The box that is scaled. */
    readonly box: RefObject<HTMLDivElement>;
    /** The factor the box is drawn at, at most 1. */
    readonly scale: number;
    /** The height the scaled box takes; null while not scaled. */
    readonly height: number | null;
}

/** The factor that fits a natural width into an available one; 1 when it fits or cannot be measured. */
export const fitScale = (available: number, natural: number): number =>
    (available <= 0 || natural <= 0 || natural <= available ? 1 : available / natural);

export function useFitWidth(): FitBinding {
    const place = useRef<HTMLDivElement>(null);
    const box = useRef<HTMLDivElement>(null);
    const [fit, setFit] = useState<{ readonly scale: number; readonly height: number | null }>({ scale: 1, height: null });

    useEffect(() => {
        const outer = place.current;
        const inner = box.current;
        if (outer === null || inner === null || typeof ResizeObserver === 'undefined') {
            return undefined;
        }
        const measure = (): void => {
            const scale = fitScale(outer.clientWidth, inner.offsetWidth);
            setFit({ scale, height: scale === 1 ? null : inner.offsetHeight * scale });
        };
        const observer = new ResizeObserver(measure);
        observer.observe(outer);
        observer.observe(inner);
        measure();
        return () => observer.disconnect();
    }, []);

    return { place, box, scale: fit.scale, height: fit.height };
}
