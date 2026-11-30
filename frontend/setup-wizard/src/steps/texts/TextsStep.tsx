/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Texts step: the banner texts card and the category texts under it; beside them the banner's real-size preview
 * (when the registration gives one) and the Languages panel.
 */
import type { ComponentType, JSX } from 'preact';
import {
    Columns,
    useDraftItem,
    useWizard,
} from '@hryvinskyi/admin-setup-wizard';
import { cardOf, cardSpecOf } from '../../domain/card-ownership.ts';
import { draftTextFacts } from '../shared/draft-facts.ts';
import type { ConsentPlugin } from '../shared/plugin.ts';
import { useCard } from '../shared/use-card.ts';
import { useDataFaults } from '../shared/use-data-faults.ts';
import { TEXTS_STEP } from '../step-ids.ts';
import { BannerTextsCard } from './BannerTextsCard.tsx';
import { CategoryTexts } from './CategoryTexts.tsx';
import { LanguagesPanel } from './LanguagesPanel.tsx';
import { useSuggestions } from './use-suggestions.ts';
import { useTranslationRun } from './use-translation-run.ts';

const TEXTS_CARD = cardSpecOf(TEXTS_STEP);

/** What the step's side column may show above the Languages panel. */
export interface TextsStepParts {
    /** The banner at real size, with the texts of the scope being edited; left out, the place stays empty. */
    readonly preview?: ComponentType | undefined;
}

export function createTextsStep(plugin: ConsentPlugin, parts: TextsStepParts = {}): ComponentType {
    return function TextsStep(): JSX.Element {
        useDataFaults(plugin.faults);
        const { state, view } = useWizard();
        const categories = useDraftItem(plugin.categories);
        const card = useCard(cardOf(TEXTS_CARD, view.definitions().map(({ key, step }) => ({ key, step }))), plugin);
        const marks = useSuggestions(plugin.suggestions);
        const textHelp = plugin.data.textHelp;
        const run = useTranslationRun(plugin, textHelp.present ? textHelp.endpoint : null);
        const attribution = textHelp.present
            ? [textHelp.presentation.attribution, textHelp.presentation.attributionNote].filter((line) => line !== '').join(' ')
            : null;
        const Preview = parts.preview;
        return (
            <Columns
                aside={(
                    <>
                        {Preview === undefined ? null : <Preview />}
                        <LanguagesPanel
                            facts={draftTextFacts(state.draft, view, categories.state, plugin.data)}
                            locales={plugin.data.locales}
                            cardKeys={card.keys}
                            textHelp={textHelp}
                            run={run}
                        />
                    </>
                )}
            >
                <BannerTextsCard data={plugin.data} card={card} marks={marks} attribution={attribution} />
                <CategoryTexts
                    item={plugin.categories}
                    editable={view.scope.type === 'default' || card.owned}
                    descriptionLimit={plugin.data.limits.categoryDescription}
                    marks={marks}
                    attribution={attribution}
                />
            </Columns>
        );
    };
}
