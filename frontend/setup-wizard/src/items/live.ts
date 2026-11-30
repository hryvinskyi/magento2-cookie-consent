/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Whether visitors see the banner, as a draft item saved after everything else (`last`): the frame sends it only once
 * the settings and every other item were stored, so the banner is switched on for stored settings, never for some
 * of them; otherwise its row stays pending, marked as held back, for the next save.
 *
 * The one edit is the merchant's choice. The item is pending while the choice differs from what is stored, and while
 * setup is not finished, so the first complete save sends it whatever the choice — that save finishes setup. Its one
 * review row reads "Banner · Off → Shown to visitors", or "Banner · Off → Stays off" for a save that only finishes
 * setup.
 *
 * Saving sends `{on, scope}`; the endpoint stores the choice at that scope alone — the default scope, the website or
 * the store view the wizard works on — and answers the item's new slice with the outcome. The review row names that scope. A refusal (the switch is locked, the field refused it, the
 * admin may not change it) keeps the choice pending and puts the server's reason on the row. The same body sent again
 * stores nothing new.
 */
import {
    at,
    bool,
    DEFAULT_SCOPE,
    defineDraftItem,
    isScopeId,
    filledText,
    items,
    optional,
    record,
    requireDraftItemId,
    success,
    text,
    type ItemReviewRow,
    type ItemRowRefusal,
    type JsonObject,
    type RegisteredDraftItem,
    type Translator,
} from '@hryvinskyi/admin-setup-wizard';
import {
    DEFAULT_SWITCH_SCOPE,
    isLivePending,
    reviewValues,
    settled,
    type LiveEdit,
    type LiveState,
    type ScopeSwitch,
} from '../domain/live-switch.ts';
import { BANNER_STEP } from '../steps/step-ids.ts';

export const LIVE_ITEM = requireDraftItemId('live');
export const LIVE_ROW = 'live';

/** What is stored, as the slice and the endpoint's answer give it. */
interface StoredSwitch {
    readonly stored: boolean;
    readonly setupFinished: boolean;
    readonly scopes: readonly ScopeSwitch[];
}

export interface LiveAnswer extends StoredSwitch {
    /** The choice was refused: why, and the server's sentence for the person saving. */
    readonly refusal: ItemRowRefusal | null;
}

function readStored(value: unknown, path: string): StoredSwitch {
    const fields = record(value, path);
    return {
        stored: bool(fields['stored'], at(path, 'stored')),
        setupFinished: bool(fields['setupFinished'], at(path, 'setupFinished')),
        scopes: items(fields['scopes'], at(path, 'scopes'), (item, itemPath): ScopeSwitch => {
            const scope = record(item, itemPath);
            return {
                id: filledText(scope['id'], at(itemPath, 'id')),
                name: text(scope['name'], at(itemPath, 'name')),
                own: bool(scope['own'], at(itemPath, 'own')),
                value: bool(scope['value'], at(itemPath, 'value')),
            };
        }),
    };
}

/** The state a page starts from: the default scope's stored choice, and setup still to finish unless it is. */
export function readLiveState(value: unknown, path: string): LiveState {
    const stored = readStored(value, path);
    return { ...stored, target: DEFAULT_SWITCH_SCOPE, on: stored.stored, finish: !stored.setupFinished };
}

/** The endpoint's answer: the new slice, and the refusal when the choice was not stored. */
export function readLiveAnswer(value: unknown): LiveAnswer {
    const fields = record(value, '$');
    const outcome = filledText(fields['outcome'], at('$', 'outcome'));
    if (outcome !== 'saved' && outcome !== 'refused') {
        throw new RangeError(`${at('$', 'outcome')}: expected saved or refused`);
    }
    return {
        ...readStored(value, '$'),
        refusal: outcome === 'refused'
            ? {
                reason: filledText(fields['reason'], at('$', 'reason')),
                message: optional(fields, 'message', '$', text) ?? null,
            }
            : null,
    };
}

export function createLiveItem(translator: Translator): RegisteredDraftItem<LiveState, LiveEdit> {
    const rows = (state: LiveState): readonly ItemReviewRow[] => {
        if (!isLivePending(state)) {
            return [];
        }
        const values = reviewValues(state);
        return [{
            key: LIVE_ROW,
            step: BANNER_STEP,
            label: translator.t('cookie_consent.review.banner'),
            current: translator.t(values.current),
            next: translator.t(values.next),
            scope: isScopeId(state.target) ? state.target : DEFAULT_SCOPE,
        }];
    };
    return defineDraftItem<LiveState, LiveEdit, LiveAnswer>({
        id: LIVE_ITEM,
        saveOrder: 'last',
        read: (slice: JsonObject, path: string): LiveState => readLiveState(slice, path),
        edit: (state, edit) => success({ ...state, on: edit.on, target: edit.target }),
        isPending: isLivePending,
        reviewRows: rows,
        discard: settled,
        discardRow: (state, row) => (row === LIVE_ROW ? settled(state) : state),
        save: async (state, transport, signal) =>
            readLiveAnswer(await transport.post('save', { on: state.on, scope: state.target }, signal)),
        rebase: (current, sent, answer) => {
            const stored: StoredSwitch = { stored: answer.stored, setupFinished: answer.setupFinished, scopes: answer.scopes };
            if (answer.refusal !== null) {
                return {
                    state: { ...current, ...stored, on: current.on, finish: current.finish },
                    refused: new Map([[LIVE_ROW, answer.refusal]]),
                };
            }
            const next: LiveState = { ...stored, target: current.target, on: current.on, finish: false };
            const unchanged = current.on === sent.on && current.target === sent.target;
            return { state: unchanged ? settled(next) : next, refused: new Map() };
        },
    });
}
