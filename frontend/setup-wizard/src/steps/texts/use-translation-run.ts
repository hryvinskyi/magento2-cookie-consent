/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Runs the text help over one store view's texts from the Languages panel: it gathers the texts the store view shows
 * now — the banner texts and each category's name and description — sends them one by one, and puts each answer into
 * the draft at that store view as the store view's own value, marked as suggested until the merchant edits it.
 *
 * One run at a time; leaving the step or pressing Stop aborts the run, and nothing more is sent.
 */
import { useEffect, useRef, useState } from 'preact/hooks';
import {
    effectiveAt,
    itemEdit,
    parseScopeId,
    useDraftItem,
    useJsonClient,
    useLogger,
    textOf,
    useWizard,
    type ScopeId,
    type SettingKey,
} from '@hryvinskyi/admin-setup-wizard';
import { createTextHelpClient } from '../../adapters/text-help-client.ts';
import {
    translateTexts,
    type RunEnd,
    type TranslationJob,
    type UnansweredReason,
} from '../../application/translate-texts.ts';
import { DEFAULT_STORE, inheritedText } from '../../domain/category-draft.ts';
import { textKeys } from '../shared/draft-facts.ts';
import type { ConsentPlugin } from '../shared/plugin.ts';
import { storeOf } from '../shared/scope-stores.ts';
import { categoryField } from './category-fields.ts';

/** Where one answer goes: a banner text setting, or a category's name or description. */
export type TextTarget =
    | { readonly kind: 'setting'; readonly key: SettingKey }
    | { readonly kind: 'category'; readonly category: string; readonly field: 'name' | 'description' };

export const CATEGORY_NAME_KIND = 'category_name';
export const CATEGORY_DESCRIPTION_KIND = 'category_description';

export type TranslationRun =
    | { readonly status: 'idle' }
    | { readonly status: 'running'; readonly store: string; readonly done: number; readonly total: number }
    | {
        readonly status: 'ended';
        readonly store: string;
        readonly end: RunEnd;
        readonly unanswered: readonly UnansweredReason[];
    };

/** The store view an answer goes to. */
interface Place {
    readonly scope: ScopeId;
    readonly store: number;
}

type TargetKind = TextTarget['kind'];
type TargetHandlers = {
    readonly [K in TargetKind]: (target: Extract<TextTarget, { readonly kind: K }>, text: string, place: Place) => void;
};

function applyAnswer<K extends TargetKind>(
    handlers: TargetHandlers,
    target: Extract<TextTarget, { readonly kind: K }>,
    text: string,
    place: Place,
): void {
    const handler: TargetHandlers[K] = handlers[target.kind];
    handler(target, text, place);
}

export interface TranslationRunBinding {
    readonly run: TranslationRun;
    start(store: string): void;
    stop(): void;
}

export function useTranslationRun(plugin: ConsentPlugin, endpoint: string | null): TranslationRunBinding {
    const { state, dispatch, view } = useWizard();
    const categories = useDraftItem(plugin.categories);
    const client = useJsonClient();
    const logger = useLogger();
    const [run, setRun] = useState<TranslationRun>({ status: 'idle' });
    const inFlight = useRef<AbortController | null>(null);
    useEffect(() => () => inFlight.current?.abort(), []);

    const jobsFor = (scope: string, store: number): readonly TranslationJob<TextTarget>[] => {
        const scopeId = parseScopeId(scope);
        if (scopeId === null) {
            return [];
        }
        const settings = textKeys(plugin.data, view).flatMap((key): TranslationJob<TextTarget>[] => {
            const kind = plugin.data.limits.texts.get(key)?.kind;
            return kind === undefined
                ? []
                : [{ target: { kind: 'setting', key }, text: textOf(effectiveAt(state.draft, scopeId, key)), kind }];
        });
        const texts = categories.state.current.flatMap((category): TranslationJob<TextTarget>[] => {
            const source = inheritedText(category, store, scope);
            return [
                { target: { kind: 'category', category: category.key, field: 'name' }, text: source.name, kind: CATEGORY_NAME_KIND },
                {
                    target: { kind: 'category', category: category.key, field: 'description' },
                    text: source.description,
                    kind: CATEGORY_DESCRIPTION_KIND,
                },
            ];
        });
        return [...settings, ...texts];
    };

    const apply: TargetHandlers = {
        setting: (target, text, place) => {
            dispatch({ type: 'set', scope: place.scope, key: target.key, value: text });
            plugin.suggestions.mark(place.scope, target.key, text);
        },
        category: (target, text, place) => {
            const typed = target.field === 'name' ? { name: text } : { description: text };
            dispatch({
                type: 'editItem',
                edit: itemEdit(plugin.categories, { type: 'setText', store: place.store, category: target.category, ...typed }),
            });
            plugin.suggestions.mark(place.scope, categoryField(target.category, target.field), text);
        },
    };

    return {
        run,
        start: (scope: string) => {
            const store = storeOf(scope);
            const scopeId = parseScopeId(scope);
            if (endpoint === null || store === null || scopeId === null || run.status === 'running') {
                return;
            }
            const controller = new AbortController();
            inFlight.current = controller;
            const translator = createTextHelpClient(client, endpoint, logger);
            setRun({ status: 'running', store: scope, done: 0, total: 0 });
            translateTexts(
                translator,
                jobsFor(scope, store),
                { from: DEFAULT_STORE, to: store },
                {
                    answered: (target, text) => applyAnswer(apply, target, text, { scope: scopeId, store }),
                    progress: (done, total) => setRun({ status: 'running', store: scope, done, total }),
                },
                controller.signal,
            )
                .then((report) => {
                    if (inFlight.current === controller) {
                        inFlight.current = null;
                        setRun({ status: 'ended', store: scope, end: report.end, unanswered: report.unanswered });
                    }
                })
                .catch((error: unknown) => {
                    logger.error('The text help could not translate the texts', error);
                    if (inFlight.current === controller) {
                        inFlight.current = null;
                        setRun({ status: 'ended', store: scope, end: { kind: 'stopped' }, unanswered: [] });
                    }
                });
        },
        stop: () => inFlight.current?.abort(),
    };
}
