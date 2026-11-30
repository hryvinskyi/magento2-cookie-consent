/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Text help as a page's document describes it, and what a drawer offers for one of its actions: nothing, the
 * action's button with the implementation's labels, the button held back with the implementation's reason and the
 * link to where the pause is lifted, if it offers one, or the line that says where to set it up. Every word comes from
 * the implementation: a page names nobody.
 *
 * An action the implementation does not report, or whose label it does not give, is not drawn.
 */

export const HELP_ACTIONS = ['suggest', 'translate'] as const;
export type HelpAction = (typeof HELP_ACTIONS)[number];

/** A link a page prints for text help: the implementation's label and the admin address, secret key included. */
export interface HelpLink {
    readonly label: string;
    readonly url: string;
}

/**
 * One action's state, as the implementation reports it: `available`, `paused` or `not_configured`; a paused one may
 * carry a reason and a link to where the pause is lifted.
 */
export interface TextHelpState {
    readonly state: string;
    readonly reason: string;
    readonly link: HelpLink | null;
}

/** Text help that is there: its words, where it is set up, and the state of each action it reports. */
export interface PresentTextHelp {
    readonly present: true;
    readonly presentation: ReadonlyMap<string, string>;
    readonly setUp: HelpLink | null;
    readonly availability: ReadonlyMap<string, TextHelpState>;
}

/** Text help on a page: absent, or the words and states the implementation gives. */
export type TextHelp = { readonly present: false } | PresentTextHelp;

/** Where a drawer's text help stands for the field. */
export type Progress = 'idle' | 'busy' | 'applied';

interface Controls {
    hidden: Record<never, never>;
    button: { readonly action: HelpAction; readonly label: string; readonly busy: boolean };
    paused: { readonly action: HelpAction; readonly label: string; readonly reason: string; readonly link: HelpLink | null };
    setUp: { readonly text: string; readonly link: HelpLink | null };
}

export type HelpControl<K extends keyof Controls = keyof Controls> = { [P in K]: { readonly kind: P } & Controls[P] }[K];

/** The implementation's words for the action's button: the busy one while it works, *Suggest another* after one. */
function labelOf(help: PresentTextHelp, action: HelpAction, progress: Progress): string | undefined {
    if (progress === 'busy') {
        return help.presentation.get('busyLabel');
    }
    if (action === 'translate') {
        return help.presentation.get('translateLabel');
    }
    return help.presentation.get(progress === 'applied' ? 'suggestAgainLabel' : 'suggestLabel');
}

export function controlOf(help: TextHelp, action: HelpAction, progress: Progress): HelpControl {
    if (!help.present) {
        return { kind: 'hidden' };
    }
    const label = labelOf(help, action, progress);
    const availability = help.availability.get(action);
    if (label === undefined || availability === undefined) {
        return { kind: 'hidden' };
    }
    if (availability.state === 'not_configured') {
        const text = help.presentation.get('notSetUpText');
        return text === undefined ? { kind: 'hidden' } : { kind: 'setUp', text, link: help.setUp };
    }
    if (availability.state === 'available') {
        return { kind: 'button', action, label, busy: progress === 'busy' };
    }
    return { kind: 'paused', action, label, reason: availability.reason, link: availability.link };
}
