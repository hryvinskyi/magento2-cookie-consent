/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The settings of the Banner card by the keys the module's wizard declares them under, the card's form as a view of
 * the draft reads it, what holds the step back, and its summary line ("Ink, bar").
 *
 * The accent colour is checked through the look rules: only while its field shows, and with the store's own format
 * as the server describes it. A hidden accent never holds the step back; the step does not send it. The banner's own
 * background, text and button text colours show with every look, so they are checked like any other setting of the
 * step: empty passes (the look's colour), anything else must be a six-digit hex colour.
 */
import {
    requireSettingKey,
    stepIssues,
    textOf,
    type RequirementRegistry,
    type SettingDefinition,
    type SettingIssue,
    type SettingsView,
    type StepSummaryContext,
} from '@hryvinskyi/admin-setup-wizard';
import { accentIssue, bannerChoiceOf, bannerForm, type BannerChoice, type BannerForm, type Layout } from '../../domain/banner-look.ts';
import { BANNER_STEP } from '../step-ids.ts';

export const BANNER_LOOK = requireSettingKey('banner_look');
export const BANNER_LAYOUT = requireSettingKey('banner_layout');
export const BANNER_POSITION = requireSettingKey('banner_position');
export const BANNER_CORNER = requireSettingKey('banner_corner');
export const BANNER_SCHEME = requireSettingKey('banner_scheme');
export const BANNER_CORNERS = requireSettingKey('banner_corners');
export const BANNER_BUTTONS = requireSettingKey('banner_buttons');
export const BANNER_ACCENT = requireSettingKey('banner_accent');
export const BANNER_TRIGGER = requireSettingKey('banner_trigger');
export const BANNER_BACKGROUND = requireSettingKey('banner_background');
export const BANNER_TEXT = requireSettingKey('banner_text');
export const BANNER_BUTTON_TEXT = requireSettingKey('banner_button_text');

/** The look, layout and buttons the view's values make. */
export const choiceIn = (view: SettingsView): BannerChoice => bannerChoiceOf(
    textOf(view.value(BANNER_LOOK)),
    textOf(view.value(BANNER_LAYOUT)),
    textOf(view.value(BANNER_BUTTONS)),
);

/** Whether a text passes the setting's format, as the server describes it; any text when it describes none. */
export const acceptsFormat = (definition: SettingDefinition | undefined) => (text: string): boolean =>
    definition?.pattern === undefined || definition.pattern.test(text);

/** The accent's issues in the view, as the look rules see them. */
function accentIssues(view: SettingsView, form: BannerForm): readonly SettingIssue[] {
    if (view.definition(BANNER_ACCENT) === undefined || !view.isEditable(BANNER_ACCENT)) {
        return [];
    }
    const code = accentIssue(form, textOf(view.value(BANNER_ACCENT)), acceptsFormat(view.definition(BANNER_ACCENT)));
    return code === null ? [] : [{ key: BANNER_ACCENT, code }];
}

/** What holds the step back: its settings' own issues, the accent's as the look rules see them. */
export const bannerIssues = (view: SettingsView, requirements: RequirementRegistry): readonly SettingIssue[] => [
    ...stepIssues(BANNER_STEP, view, requirements).filter((issue) => issue.key !== BANNER_ACCENT),
    ...accentIssues(view, bannerForm(choiceIn(view))),
];

/** The layout as the summary words it, after the look. */
const LAYOUT_WORDS = {
    bar: 'cookie_consent.banner.summary.bar',
    box: 'cookie_consent.banner.summary.box',
    dialog: 'cookie_consent.banner.summary.dialog',
} as const satisfies { readonly [K in Layout]: string };

/** "Ink, bar": the look as its option is labelled, then the layout. */
export function bannerSummary(context: StepSummaryContext): string {
    const choice = choiceIn(context.view);
    const look = context.view.definition(BANNER_LOOK)?.options.find((option) => option.value === choice.look)?.label
        ?? choice.look;
    return context.t.t('cookie_consent.banner.summary', look, context.t.t(LAYOUT_WORDS[choice.layout]));
}
