/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The banner preview as the steps open it, over the module's preview host: the ES module the page's import map
 * names by the specifier the plug-in's data gives. The host draws the storefront's own banner module in a frame of
 * its own, so the admin shows what visitors get; it reaches nothing of the page but the element it is handed.
 *
 * The host module is loaded the first time a preview is opened and kept for the page; one that does not load, or
 * exports no `createBannerPreview`, fails that opening (the next one tries again). What the host answers is checked
 * before it is used, so a host of another shape fails loudly rather than half-drawing.
 *
 * A preview also tells which of the banner's own colours gave way for the options it last drew: the pair that read
 * poorly, its contrast ratio, the colour shown instead and the colour scheme variants it happens in. Only entries of
 * that shape are handed on; a host that does not tell them answers none, and its preview works as before.
 */
import type { PreviewOptions } from '../domain/preview-options.ts';

/** Loads an ES module by its specifier, as the page resolves it. */
export type ModuleLoader = (specifier: string) => Promise<unknown>;

export type PreviewView = 'banner' | 'after';
export type PreviewDevice = 'desktop' | 'phone';
export type PreviewShop = 'light' | 'dark';
export type PreviewBackdrop = 'shop' | 'skeleton';

/** What the preview shows: the visitor's first view or the one after a choice, on which device, page and backdrop. */
export interface PreviewScene {
    readonly view: PreviewView;
    readonly device: PreviewDevice;
    readonly shop: PreviewShop;
    readonly backdrop: PreviewBackdrop;
}

export interface PreviewSetup extends PreviewScene {
    /** Where the preview's box is added. */
    readonly container: HTMLElement;
    /** The markup of the banner's and the trigger's templates, in the language of the scope being edited. */
    readonly templates: string;
    readonly options: PreviewOptions;
    /** The one line the host shows when it cannot draw; translated. */
    readonly failureText: string;
}

/** The text pair of the banner that read poorly: on the banner, on the buttons, on the main button. */
export type PalettePair = 'text' | 'buttons' | 'primary';

/** A variant of the colour scheme. */
export type PaletteScheme = 'light' | 'dark';

/** An own colour that gave way: its pair, the pair's contrast ratio, the colour shown instead, and where. */
export interface PaletteIssue {
    readonly pair: PalettePair;
    readonly ratio: number;
    /** `#rrggbb`, in lower case. */
    readonly used: string;
    readonly schemes: readonly PaletteScheme[];
}

export interface PreviewHandle {
    /** Redraws the banner with these options. */
    update(options: PreviewOptions): void;
    /** Shows another view, device, page or backdrop; settles once drawn. */
    show(scene: PreviewScene): Promise<void>;
    /** Removes the preview; it does nothing afterwards. */
    destroy(): void;
    /** The own colours that gave way for the options last handed in; none while every pair reads well. */
    issues(): readonly PaletteIssue[];
}

/** Opens a preview; rejects when the host cannot be loaded or answers in a shape it should not. */
export type OpenPreview = (setup: PreviewSetup) => Promise<PreviewHandle>;

/** Where the host is and the storefront files it draws with. */
export interface PreviewFiles {
    readonly host: string;
    readonly banner: string;
    readonly trigger: string;
    readonly styles: string;
}

export class PreviewHostError extends Error {
    constructor(message: string, options?: ErrorOptions) {
        super(message, options);
        this.name = 'PreviewHostError';
    }
}

function functionOf(owner: unknown, name: string, what: string): (...args: readonly unknown[]) => unknown {
    const member: unknown = typeof owner === 'object' && owner !== null ? Reflect.get(owner, name) : undefined;
    if (typeof member !== 'function') {
        throw new PreviewHostError(`${what} has no function ${name}`);
    }
    return (...args: readonly unknown[]): unknown => {
        const answer: unknown = Reflect.apply(member, owner, args);
        return answer;
    };
}

const PAIRS: readonly PalettePair[] = ['text', 'buttons', 'primary'];
const SCHEMES: readonly PaletteScheme[] = ['light', 'dark'];
const COLOUR = /^#[0-9a-f]{6}$/;

const isOneOf = <T extends string>(values: readonly T[], raw: unknown): raw is T => values.some((value) => value === raw);

/** One entry of the host's answer as an issue; null for an entry of another shape. */
function issueOf(raw: unknown): PaletteIssue | null {
    if (typeof raw !== 'object' || raw === null) {
        return null;
    }
    const pair: unknown = Reflect.get(raw, 'pair');
    const ratio: unknown = Reflect.get(raw, 'ratio');
    const used: unknown = Reflect.get(raw, 'used');
    const listed: unknown = Reflect.get(raw, 'schemes');
    if (!isOneOf(PAIRS, pair) || typeof ratio !== 'number' || !Number.isFinite(ratio)
        || typeof used !== 'string' || !COLOUR.test(used) || !Array.isArray(listed) || listed.length === 0) {
        return null;
    }
    const schemes = listed.filter((scheme: unknown): scheme is PaletteScheme => isOneOf(SCHEMES, scheme));
    return schemes.length === listed.length ? { pair, ratio, used, schemes } : null;
}

/** The issues of the host's answer; none for an answer that is not a list. */
function issuesOf(answer: unknown): readonly PaletteIssue[] {
    if (!Array.isArray(answer)) {
        return [];
    }
    return answer.flatMap((entry: unknown) => {
        const issue = issueOf(entry);
        return issue === null ? [] : [issue];
    });
}

/** The preview's `issues`, or one that answers none when the preview does not tell them. */
function issuesReader(raw: unknown): () => unknown {
    const member: unknown = typeof raw === 'object' && raw !== null ? Reflect.get(raw, 'issues') : undefined;
    return typeof member === 'function' ? functionOf(raw, 'issues', 'The preview') : () => [];
}

function handleOf(raw: unknown): PreviewHandle {
    const update = functionOf(raw, 'update', 'The preview');
    const show = functionOf(raw, 'show', 'The preview');
    const destroy = functionOf(raw, 'destroy', 'The preview');
    const issues = issuesReader(raw);
    return {
        update: (options) => {
            update(options);
        },
        show: async (scene) => {
            await show({ view: scene.view, device: scene.device, shop: scene.shop, backdrop: scene.backdrop });
        },
        destroy: () => {
            destroy();
        },
        issues: () => issuesOf(issues()),
    };
}

export function previewHost(files: PreviewFiles, load: ModuleLoader): OpenPreview {
    let loading: Promise<(...args: readonly unknown[]) => unknown> | null = null;

    const create = (): Promise<(...args: readonly unknown[]) => unknown> => {
        loading ??= load(files.host)
            .then((module) => functionOf(module, 'createBannerPreview', `The preview host ${files.host}`))
            .catch((cause: unknown) => {
                loading = null;
                throw cause instanceof PreviewHostError
                    ? cause
                    : new PreviewHostError(`The preview host ${files.host} could not be loaded`, { cause });
            });
        return loading;
    };

    return async (setup) => {
        const createBannerPreview = await create();
        const preview: unknown = await createBannerPreview({
            container: setup.container,
            modules: { banner: files.banner, trigger: files.trigger },
            styles: files.styles,
            templates: setup.templates,
            options: setup.options,
            view: setup.view,
            device: setup.device,
            shop: setup.shop,
            backdrop: setup.backdrop,
            failureText: setup.failureText,
        });
        return handleOf(preview);
    };
}
