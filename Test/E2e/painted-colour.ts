/**
 * A colour as the browser reports it in a computed style, each channel from 0 to 1, and how readable text is on what
 * a page paints from layers of such colours.
 */
export interface PaintedColour {
    readonly red: number;
    readonly green: number;
    readonly blue: number;
    readonly alpha: number;
}

const LEGACY = /^rgba?\(\s*([\d.]+),\s*([\d.]+),\s*([\d.]+)(?:,\s*([\d.]+))?\s*\)$/;
const SRGB = /^color\(srgb\s+([\d.e-]+)\s+([\d.e-]+)\s+([\d.e-]+)(?:\s*\/\s*([\d.]+))?\s*\)$/;

/**
 * Reads a computed colour: `rgb()`/`rgba()` with 0–255 channels, or `color(srgb …)` with 0–1 channels, the form a
 * browser reports for a colour mixed in sRGB. Anything else fails the test, naming it.
 */
export function parsePaintedColour(value: string): PaintedColour {
    const legacy = LEGACY.exec(value);
    if (legacy !== null) {
        return {
            red: Number(legacy[1]) / 255,
            green: Number(legacy[2]) / 255,
            blue: Number(legacy[3]) / 255,
            alpha: legacy[4] === undefined ? 1 : Number(legacy[4]),
        };
    }
    const srgb = SRGB.exec(value);
    if (srgb !== null) {
        return {
            red: Number(srgb[1]),
            green: Number(srgb[2]),
            blue: Number(srgb[3]),
            alpha: srgb[4] === undefined ? 1 : Number(srgb[4]),
        };
    }

    throw new Error(`The browser reported a colour this test cannot read: ${value}`);
}

/** The colour a translucent layer paints over an opaque one */
export function paintedOver(layer: PaintedColour, ground: PaintedColour): PaintedColour {
    const mix = (top: number, under: number): number => top * layer.alpha + under * (1 - layer.alpha);

    return {
        red: mix(layer.red, ground.red),
        green: mix(layer.green, ground.green),
        blue: mix(layer.blue, ground.blue),
        alpha: 1,
    };
}

const luminance = (colour: PaintedColour): number => {
    const linear = (channel: number): number =>
        channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4;

    return 0.2126 * linear(colour.red) + 0.7152 * linear(colour.green) + 0.0722 * linear(colour.blue);
};

/** The WCAG 2 contrast ratio of two opaque colours, unrounded */
export function contrastRatio(first: PaintedColour, second: PaintedColour): number {
    const one = luminance(first);
    const other = luminance(second);

    return (Math.max(one, other) + 0.05) / (Math.min(one, other) + 0.05);
}
