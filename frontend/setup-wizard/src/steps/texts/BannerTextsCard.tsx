/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The banner texts card of the Texts step: the title, the message (counted against its limit), the three button
 * texts, and the privacy link with the page it opens. Its head says where the texts come from at this scope and
 * offers to override or inherit them all. A text the text help suggested keeps the help's attribution line until
 * the merchant edits it.
 */
import type { ComponentChildren, JSX } from 'preact';
import { characterCount, TextArea } from '@hryvinskyi/admin-ui';
import {
    Card,
    OriginLine,
    SelectInput,
    TextInput,
    textOf,
    useScope,
    useSetting,
    useT,
    type ScopeType,
    type SettingBinding,
    type SettingKey,
    type Translator,
} from '@hryvinskyi/admin-setup-wizard';
import type { ConsentData, ScopeLocale } from '../../data/consent-data.ts';
import { CardField } from '../shared/CardField.tsx';
import type { CardBinding } from '../shared/use-card.ts';
import { isSuggested, type SuggestionMarks } from './suggestion-marks.ts';
import {
    limitOf,
    PRIVACY_PAGE,
    TEXT_ACCEPT,
    TEXT_CHOOSE,
    TEXT_LINK,
    TEXT_MESSAGE,
    TEXT_REJECT,
    TEXT_TITLE,
} from './texts-settings.ts';

export interface BannerTextsCardProps {
    readonly data: ConsentData;
    readonly card: CardBinding;
    readonly marks: SuggestionMarks;
    /** The text help's attribution line and its note; null when the shop has no text help. */
    readonly attribution: string | null;
}

interface TextFieldProps {
    readonly setting: SettingBinding;
    readonly label: string;
    readonly limit: number | null;
    readonly multiline?: boolean;
    readonly help?: string | undefined;
    readonly suggested: boolean;
    readonly attribution: string | null;
}

function TextField({ setting, label, limit, multiline = false, help, suggested, attribution }: TextFieldProps): JSX.Element {
    const { t, n } = useT();
    const value = textOf(setting.value);
    const problems = limit !== null && characterCount(value) > limit ? [t('cookie_consent.texts.too_long', n(limit))] : [];
    const lines = [help, suggested && attribution !== null ? attribution : undefined].filter(
        (line): line is string => line !== undefined,
    );
    return (
        <CardField
            setting={setting}
            label={label}
            help={lines.length > 0 ? lines.join(' ') : undefined}
            problems={problems}
        >
            {(control) => (multiline ? (
                <TextArea
                    id={control.id}
                    value={value}
                    onInput={(next) => setting.set(next)}
                    onBlur={control.onBlur}
                    rows={6}
                    max={limit ?? undefined}
                    disabled={control.disabled}
                    invalid={control.invalid}
                    describedBy={control.describedBy}
                />
            ) : (
                <TextInput
                    id={control.id}
                    value={value}
                    onInput={(next) => setting.set(next)}
                    onBlur={control.onBlur}
                    disabled={control.disabled}
                    invalid={control.invalid}
                    describedBy={control.describedBy}
                    width="full"
                />
            ))}
        </CardField>
    );
}

type Subtitle = (t: Translator['t'], name: string, language: ScopeLocale | undefined) => string;

/** What the card's line says the texts are for, by the kind of scope being edited. */
const SUBTITLES: { readonly [K in ScopeType]: Subtitle } = {
    default: (t, _name, language) => t('cookie_consent.texts.card.default', language?.language ?? ''),
    website: (t, name) => t('cookie_consent.texts.card.website', name),
    store: (t, name, language) => t('cookie_consent.texts.card.store', name, language?.locale ?? ''),
};

function Row({ children }: { readonly children: ComponentChildren }): JSX.Element {
    return (
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(160px, 1fr))', gap: '10px' }}>
            {children}
        </div>
    );
}

export function BannerTextsCard({ data, card, marks, attribution }: BannerTextsCardProps): JSX.Element {
    const { t } = useT();
    const { scope } = useScope();
    const settings: Readonly<Record<string, SettingBinding>> = {
        [TEXT_TITLE]: useSetting(TEXT_TITLE),
        [TEXT_MESSAGE]: useSetting(TEXT_MESSAGE),
        [TEXT_ACCEPT]: useSetting(TEXT_ACCEPT),
        [TEXT_REJECT]: useSetting(TEXT_REJECT),
        [TEXT_CHOOSE]: useSetting(TEXT_CHOOSE),
        [TEXT_LINK]: useSetting(TEXT_LINK),
    };
    const page = useSetting(PRIVACY_PAGE);
    const language = data.locales.get(scope.id);
    const subtitle = SUBTITLES[scope.type](t, scope.name, language);
    const field = (key: SettingKey, label: string, extra: Partial<TextFieldProps> = {}): JSX.Element | null => {
        const setting = settings[key];
        return setting === undefined ? null : (
            <TextField
                setting={setting}
                label={label}
                limit={limitOf(data, key)}
                suggested={isSuggested(marks, scope.id, key, textOf(setting.value))}
                attribution={attribution}
                {...extra}
            />
        );
    };
    return (
        <Card
            icon="translate"
            title={t('cookie_consent.texts.card.title')}
            aside={card.settable ? (
                <OriginLine origin={card.origin} onOverride={card.override} onInherit={card.inherit} />
            ) : undefined}
        >
            <p class="hui-muted">{subtitle}</p>
            {field(TEXT_TITLE, t('cookie_consent.texts.field.title'))}
            {field(TEXT_MESSAGE, t('cookie_consent.texts.field.message'), { multiline: true })}
            <fieldset style={{ border: 0, margin: 0, padding: 0 }}>
                <legend class="hui-field__label">{t('cookie_consent.texts.field.buttons')}</legend>
                <Row>
                    {field(TEXT_ACCEPT, t('cookie_consent.texts.field.accept'))}
                    {field(TEXT_REJECT, t('cookie_consent.texts.field.reject'))}
                    {field(TEXT_CHOOSE, t('cookie_consent.texts.field.choose'))}
                </Row>
                <p class="hui-muted">{t('cookie_consent.texts.field.buttons_help')}</p>
            </fieldset>
            <Row>
                {field(TEXT_LINK, t('cookie_consent.texts.field.link'), { help: t('cookie_consent.texts.field.link_help') })}
                <CardField setting={page} label={t('cookie_consent.texts.field.link_page')}>
                    {(control) => (
                        <SelectInput
                            id={control.id}
                            value={textOf(page.value)}
                            options={page.definition.options}
                            onChange={(next) => page.set(next)}
                            disabled={control.disabled}
                            describedBy={control.describedBy}
                            width="full"
                        />
                    )}
                </CardField>
            </Row>
        </Card>
    );
}
