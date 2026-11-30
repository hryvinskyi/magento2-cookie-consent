/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The banner's switch as the wizard edits it: what the default scope stores, whether setup was finished, the websites
 * and store views with the values they read, the merchant's choice, the scope the choice is saved at, and whether the
 * next save still has to finish setup.
 *
 * The switch is held at the default scope, per website and per store view: the choice is saved at the scope the
 * wizard works on and nowhere else. A scope below it with a value of its own keeps it; the scopes above it and beside
 * it stay as they are.
 *
 * Switching on is saved after everything else, so the banner goes live only for settings that are stored. The first
 * complete save always sends the switch, even when the choice is the stored one, because that save is what finishes
 * setup; once the merchant discards that row the save leaves it out.
 */

/** The default scope's id, as the wizard spells it. */
export const DEFAULT_SWITCH_SCOPE = 'default';

export interface ScopeSwitch {
    /** The website's or store view's scope id. */
    readonly id: string;
    readonly name: string;
    /** The scope holds a value of its own, which a switch saved above it does not change. */
    readonly own: boolean;
    /** The value the scope reads. */
    readonly value: boolean;
}

export interface LiveState {
    /** The switch at the default scope, as stored. */
    readonly stored: boolean;
    readonly setupFinished: boolean;
    /** Every website and store view, in tree order. */
    readonly scopes: readonly ScopeSwitch[];
    /** Where the choice is saved: the default scope, a website or a store view, by scope id. */
    readonly target: string;
    /** The merchant's choice for the target. */
    readonly on: boolean;
    /** The next save sends the switch to finish setup, even unchanged. */
    readonly finish: boolean;
}

/** The merchant's choice, for the scope the wizard works on. */
export type LiveEdit = { readonly type: 'choose'; readonly on: boolean; readonly target: string };

/** Whether visitors of a scope see the banner as stored: the value it reads, or the default scope's for one not listed. */
export function bannerAt(state: LiveState, scope: string): boolean {
    const found = state.scopes.find((candidate) => candidate.id === scope);
    return found === undefined ? state.stored : found.value;
}

/** What the target reads as stored. */
const storedAtTarget = (state: LiveState): boolean => bannerAt(state, state.target);

/** The choice the card shows for a target: the pending one when it is for that target, else what it reads. */
export const choiceAt = (state: LiveState, target: string): boolean =>
    (state.target === target ? state.on : bannerAt(state, target));

export const isLivePending = (state: LiveState): boolean => state.on !== storedAtTarget(state) || state.finish;

/** Whether saving would switch the banner on for visitors. */
export const switchesOn = (state: LiveState): boolean => state.on && !storedAtTarget(state);

/** The state with no pending change: the stored choice, and nothing left to finish. */
export const settled = (state: LiveState): LiveState => ({ ...state, on: storedAtTarget(state), finish: false });

/** The primary button's label while saving would switch the banner on; null for the frame's own. */
export const saveLabelKey = (state: LiveState): string | null =>
    (switchesOn(state) ? 'cookie_consent.review.save_switch_on' : null);

const SHOWN = 'cookie_consent.review.banner.shown';
const OFF = 'cookie_consent.review.banner.off';

/** The review row's two sides, as phrase keys: what the target stores, and what saving stores there. */
export function reviewValues(state: LiveState): { readonly current: string; readonly next: string } {
    const stored = storedAtTarget(state);
    const current = stored ? SHOWN : OFF;
    if (state.on !== stored) {
        return { current, next: state.on ? SHOWN : OFF };
    }
    return { current, next: state.on ? 'cookie_consent.review.banner.stays_shown' : 'cookie_consent.review.banner.stays_off' };
}

/** Whether the banner reads on at the target, as stored. */
export const liveAtTarget = (state: LiveState): boolean => storedAtTarget(state);

/**
 * The scopes below a scope that hold a value of their own, which a switch saved there leaves as they are
 *
 * @param isBelow whether a scope sits below the scope the switch is saved at
 */
export const keepingTheirOwn = (state: LiveState, isBelow: (scope: string) => boolean): readonly ScopeSwitch[] =>
    state.scopes.filter((scope) => scope.own && isBelow(scope.id));
