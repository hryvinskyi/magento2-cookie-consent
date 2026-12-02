/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Banner card: where the banner sits and how it looks, with the card's origin and the actions that override or
 * inherit the whole card. The look rules decide which of its fields show and which are fixed; this card only binds
 * the settings and draws them.
 *
 * - Look: three cards with a miniature each. Picking one also sets Corners to the look's own shape, so the review
 *   lists both changes.
 * - Layout: Bar, Corner box or Centred dialog; the dialog warns that the page cannot be used until the visitor
 *   chooses.
 * - Bar position (for the bar only), Corner, Colour scheme and Corners: segmented choices.
 * - "Cookie settings" after a choice: a floating button or a link in the footer.
 * - Buttons: a choice for Ink, fixed by the look for Contrast, absent for Paper. The accent colour shows for Paper
 *   and for Ink with "Your colour"; while hidden it keeps its stored value.
 * - Banner background, Text colour and Button text colour: shown for every look, each may be left empty to take the
 *   look's own colour, which the empty input says. Each takes a colour typed or picked.
 * - Every colour's picker is named for its field, so the pickers of the card are told apart.
 *
 * Choices are offered with the labels the server gives their options.
 */
import type { JSX } from 'preact';
import {
    Badge,
    Card,
    Notice,
    OriginLine,
    RadioCards,
    textOf,
    useSetting,
    useT,
    useWizard,
    type SettingBinding,
} from '@hryvinskyi/admin-setup-wizard';
import { ColourInput, SegmentedControl } from '@hryvinskyi/admin-ui';
import {
    bannerChoiceOf,
    bannerForm,
    LAYOUTS,
    lookOf,
    lookReset,
    LOOKS,
    type Layout,
    type Look,
} from '../../domain/banner-look.ts';
import { cardOf, cardSpecOf } from '../../domain/card-ownership.ts';
import { CardField } from '../shared/CardField.tsx';
import type { ConsentPlugin } from '../shared/plugin.ts';
import { useCard } from '../shared/use-card.ts';
import { BANNER_STEP } from '../step-ids.ts';
import { LayoutPicture, LookPicture } from './banner-pictures.tsx';
import {
    BANNER_ACCENT,
    BANNER_BACKGROUND,
    BANNER_BUTTON_TEXT,
    BANNER_BUTTONS,
    BANNER_CORNER,
    BANNER_CORNERS,
    BANNER_LAYOUT,
    BANNER_LOOK,
    BANNER_POSITION,
    BANNER_SCHEME,
    BANNER_TEXT,
    BANNER_TRIGGER,
} from './banner-settings.ts';
import { PictureRadios } from './PictureRadios.tsx';

const BANNER_CARD = cardSpecOf(BANNER_STEP);

const LOOK_DESCRIPTIONS = {
    ink: 'cookie_consent.banner.look.ink',
    contrast: 'cookie_consent.banner.look.contrast',
    paper: 'cookie_consent.banner.look.paper',
} as const satisfies { readonly [K in Look]: string };

const LAYOUT_DESCRIPTIONS = {
    bar: 'cookie_consent.banner.layout.bar',
    box: 'cookie_consent.banner.layout.box',
    dialog: 'cookie_consent.banner.layout.dialog',
} as const satisfies { readonly [K in Layout]: string };

/** The descriptions of the "Cookie settings" choices and of the button styles, by option value. */
const TRIGGER_DESCRIPTIONS: Readonly<Record<string, string>> = {
    float: 'cookie_consent.banner.trigger.float',
    footer: 'cookie_consent.banner.trigger.footer',
};
const BUTTON_DESCRIPTIONS: Readonly<Record<string, string>> = {
    ink: 'cookie_consent.banner.buttons.ink',
    own: 'cookie_consent.banner.buttons.own',
};

/** The phrase key a map gives an option's description, if any. */
const descriptionOf = (descriptions: Readonly<Record<string, string>>, value: string): string | undefined =>
    descriptions[value];

/** The label the server gives an option of the setting; the value itself when it gives none. */
const optionLabel = (setting: SettingBinding, value: string): string =>
    setting.definition.options.find((option) => option.value === value)?.label ?? value;

function Segments({ setting, label, help }: {
    readonly setting: SettingBinding;
    readonly label: string;
    readonly help?: string | undefined;
}): JSX.Element {
    return (
        <CardField setting={setting} label={label} help={help} labelFor={false}>
            {(control) => (
                <SegmentedControl
                    label={label}
                    value={textOf(setting.value)}
                    options={setting.definition.options.map((option) => ({ value: option.value, label: option.label }))}
                    onChange={(next) => setting.set(next)}
                    disabled={control.disabled}
                    describedBy={control.describedBy}
                />
            )}
        </CardField>
    );
}

function AccentInput({ setting, id, label, fieldName, disabled, describedBy }: {
    readonly setting: SettingBinding;
    readonly id: string;
    readonly label?: string | undefined;
    readonly fieldName: string;
    readonly disabled: boolean;
    readonly describedBy: string | undefined;
}): JSX.Element {
    return (
        <ColourInput
            id={id}
            value={textOf(setting.value)}
            onInput={(next) => setting.set(next)}
            onBlur={setting.touch}
            disabled={disabled}
            describedBy={describedBy}
            label={label}
            fieldName={fieldName}
        />
    );
}

/** The label and help of each of the banner's own colours. */
const OWN_COLOUR_PHRASES = {
    background: { label: 'cookie_consent.banner.background.label', help: 'cookie_consent.banner.background.help' },
    text: { label: 'cookie_consent.banner.text.label', help: 'cookie_consent.banner.text.help' },
    buttonText: { label: 'cookie_consent.banner.button_text.label', help: 'cookie_consent.banner.button_text.help' },
} as const;

/** One of the banner's own colours: empty takes the look's colour, which the input says while it is empty. */
function OwnColourField({ setting, label, help, emptyLabel }: {
    readonly setting: SettingBinding;
    readonly label: string;
    readonly help: string;
    readonly emptyLabel: string;
}): JSX.Element {
    return (
        <CardField setting={setting} label={label} help={help}>
            {(control) => (
                <ColourInput
                    id={control.id}
                    value={textOf(setting.value)}
                    onInput={(next) => setting.set(next)}
                    onBlur={setting.touch}
                    disabled={control.disabled}
                    describedBy={control.describedBy}
                    optional
                    emptyLabel={emptyLabel}
                    fieldName={label}
                />
            )}
        </CardField>
    );
}

export function BannerCard({ plugin }: { readonly plugin: ConsentPlugin }): JSX.Element {
    const { view } = useWizard();
    const { t } = useT();
    const card = useCard(cardOf(BANNER_CARD, view.definitions().map(({ key, step }) => ({ key, step }))), plugin);
    const look = useSetting(BANNER_LOOK);
    const layout = useSetting(BANNER_LAYOUT);
    const position = useSetting(BANNER_POSITION);
    const corner = useSetting(BANNER_CORNER);
    const scheme = useSetting(BANNER_SCHEME);
    const corners = useSetting(BANNER_CORNERS);
    const buttons = useSetting(BANNER_BUTTONS);
    const accent = useSetting(BANNER_ACCENT);
    const trigger = useSetting(BANNER_TRIGGER);
    const ownColours = [
        { setting: useSetting(BANNER_BACKGROUND), ...OWN_COLOUR_PHRASES.background },
        { setting: useSetting(BANNER_TEXT), ...OWN_COLOUR_PHRASES.text },
        { setting: useSetting(BANNER_BUTTON_TEXT), ...OWN_COLOUR_PHRASES.buttonText },
    ] as const;
    const choice = bannerChoiceOf(textOf(look.value), textOf(layout.value), textOf(buttons.value));
    const form = bannerForm(choice);

    const described = (descriptions: Readonly<Record<string, string>>, value: string): string | undefined => {
        const key = descriptionOf(descriptions, value);
        return key === undefined ? undefined : t(key);
    };

    const pickLook = (value: string): void => {
        look.set(value);
        const reset = lookReset(lookOf(value));
        if (corners.editable && textOf(corners.value) !== reset.corners) {
            corners.set(reset.corners);
        }
    };

    return (
        <Card
            icon="tune"
            title={t('cookie_consent.banner.card.title')}
            aside={card.settable ? (
                <OriginLine origin={card.origin} onOverride={card.override} onInherit={card.inherit} />
            ) : undefined}
        >
            <p class="hui-muted">{t('cookie_consent.banner.card.subtitle')}</p>
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))', gap: '22px 28px', alignItems: 'start' }}>
                <div style={{ gridColumn: '1 / -1', paddingBottom: '22px', borderBottom: '1px solid var(--hui-line-faint)' }}>
                    <CardField setting={look} label={t('cookie_consent.banner.look.label')} labelFor={false}>
                        {(control) => (
                            <PictureRadios
                                name="cookie-consent-banner-look"
                                label={t('cookie_consent.banner.look.label')}
                                value={choice.look}
                                columns="repeat(auto-fit, minmax(220px, 1fr))"
                                disabled={control.disabled}
                                describedBy={control.describedBy}
                                onChange={pickLook}
                                options={LOOKS.map((value) => ({
                                    value,
                                    label: optionLabel(look, value),
                                    description: t(LOOK_DESCRIPTIONS[value]),
                                    picture: <LookPicture look={value} />,
                                    badge: value === 'ink' ? t('cookie_consent.banner.look.default') : undefined,
                                }))}
                            />
                        )}
                    </CardField>
                </div>
                <div class="hui-stack">
                    <CardField setting={layout} label={t('cookie_consent.banner.layout.label')} labelFor={false}>
                        {(control) => (
                            <PictureRadios
                                name="cookie-consent-banner-layout"
                                label={t('cookie_consent.banner.layout.label')}
                                value={choice.layout}
                                columns="minmax(0, 1fr)"
                                disabled={control.disabled}
                                describedBy={control.describedBy}
                                onChange={(next) => layout.set(next)}
                                options={LAYOUTS.map((value) => ({
                                    value,
                                    label: optionLabel(layout, value),
                                    description: t(LAYOUT_DESCRIPTIONS[value]),
                                    picture: <LayoutPicture layout={value} />,
                                }))}
                            />
                        )}
                    </CardField>
                    {choice.layout === 'dialog'
                        ? <Notice tone="warning">{t('cookie_consent.banner.layout.dialog_warning')}</Notice>
                        : null}
                </div>
                <div class="hui-stack">
                    {form.barPosition === 'shown'
                        ? <Segments setting={position} label={t('cookie_consent.banner.position.label')} />
                        : null}
                    <Segments
                        setting={corner}
                        label={t('cookie_consent.banner.corner.label')}
                        help={t('cookie_consent.banner.corner.help')}
                    />
                    <Segments
                        setting={scheme}
                        label={t('cookie_consent.banner.scheme.label')}
                        help={form.schemeIsShops ? t('cookie_consent.banner.scheme.shops') : undefined}
                    />
                    <Segments setting={corners} label={t('cookie_consent.banner.corners.label')} />
                </div>
                <div class="hui-stack">
                    <CardField
                        setting={trigger}
                        label={t('cookie_consent.banner.trigger.label')}
                        help={t('cookie_consent.banner.trigger.help')}
                        labelFor={false}
                    >
                        {(control) => (
                            <RadioCards
                                name="cookie-consent-banner-trigger"
                                label={t('cookie_consent.banner.trigger.label')}
                                variant="plain"
                                direction="column"
                                value={textOf(trigger.value)}
                                disabled={control.disabled}
                                describedBy={control.describedBy}
                                onChange={(next) => trigger.set(next)}
                                options={trigger.definition.options.map((option) => ({
                                    value: option.value,
                                    label: option.label,
                                    description: described(TRIGGER_DESCRIPTIONS, option.value),
                                }))}
                            />
                        )}
                    </CardField>
                    {form.buttons === 'shown' ? (
                        <CardField setting={buttons} label={t('cookie_consent.banner.buttons.label')} labelFor={false}>
                            {(control) => (
                                <>
                                    <RadioCards
                                        name="cookie-consent-banner-buttons"
                                        label={t('cookie_consent.banner.buttons.label')}
                                        variant="plain"
                                        direction="column"
                                        value={choice.buttons}
                                        disabled={control.disabled}
                                        describedBy={control.describedBy}
                                        onChange={(next) => buttons.set(next)}
                                        options={buttons.definition.options.map((option) => ({
                                            value: option.value,
                                            label: option.label,
                                            badge: option.value === 'ink' ? t('cookie_consent.banner.buttons.recommended') : undefined,
                                            description: described(BUTTON_DESCRIPTIONS, option.value),
                                        }))}
                                    />
                                    {form.accent === 'shown' ? (
                                        <div style={{ paddingLeft: '28px' }}>
                                            <AccentInput
                                                setting={accent}
                                                id={`${control.id}-colour`}
                                                label={t('cookie_consent.banner.buttons.colour')}
                                                fieldName={t('cookie_consent.banner.buttons.colour')}
                                                disabled={control.disabled || !accent.editable}
                                                describedBy={undefined}
                                            />
                                        </div>
                                    ) : null}
                                </>
                            )}
                        </CardField>
                    ) : null}
                    {form.buttons === 'locked' ? (
                        <CardField
                            setting={buttons}
                            label={t('cookie_consent.banner.buttons.label')}
                            help={t('cookie_consent.banner.buttons.locked_help')}
                            labelFor={false}
                        >
                            {() => (
                                <span style={{ alignSelf: 'flex-start' }}>
                                    <Badge variant="fixed" icon="lock">{t('cookie_consent.banner.buttons.locked')}</Badge>
                                </span>
                            )}
                        </CardField>
                    ) : null}
                    {form.buttons === 'hidden' && form.accent === 'shown' ? (
                        <CardField
                            setting={accent}
                            label={t('cookie_consent.banner.accent.label')}
                            help={t('cookie_consent.banner.accent.help')}
                        >
                            {(control) => (
                                <AccentInput
                                    setting={accent}
                                    id={control.id}
                                    fieldName={t('cookie_consent.banner.accent.label')}
                                    disabled={control.disabled}
                                    describedBy={control.describedBy}
                                />
                            )}
                        </CardField>
                    ) : null}
                    {ownColours.map(({ setting, label, help }) => (
                        <OwnColourField
                            key={setting.definition.key}
                            setting={setting}
                            label={t(label)}
                            help={t(help)}
                            emptyLabel={t('cookie_consent.banner.colour.empty')}
                        />
                    ))}
                </div>
            </div>
        </Card>
    );
}
