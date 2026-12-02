/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Banner step's preview card: the storefront's own banner, drawn with the settings of the scope being edited,
 * and four choices of what it is shown on — the first visit or after a choice, a desktop or a phone, a light or a
 * dark page, a neutral skeleton page or a sample shop. The choices are the person's view of the preview only; they
 * are not settings and are never saved.
 *
 * Under the preview, a warning for each of the banner's own colours that gave way to one that reads better, as the
 * preview worked it out for the values being edited; saving is never held back by it.
 *
 * Two notes under it: the storefront draws the banner in the theme's own font, and a theme's own changes to the
 * banner's templates are not shown here, since the preview renders the module's templates.
 */
import type { JSX } from 'preact';
import { useState } from 'preact/hooks';
import { SegmentedControl } from '@hryvinskyi/admin-ui';
import { Card, Notice, textOf, useSetting, useT } from '@hryvinskyi/admin-setup-wizard';
import type { PreviewBackdrop, PreviewDevice, PreviewScene, PreviewShop, PreviewView } from '../../adapters/preview-host.ts';
import { BannerPreviewStage } from '../shared/BannerPreviewStage.tsx';
import type { ConsentPlugin } from '../shared/plugin.ts';
import { usePreviewOptions } from '../shared/use-preview-options.ts';
import { BANNER_SCHEME } from './banner-settings.ts';
import { paletteWarning } from './palette-warnings.ts';

/** What the preview shows when the step opens. */
export const FIRST_SCENE: PreviewScene = Object.freeze({ view: 'banner', device: 'desktop', shop: 'light', backdrop: 'skeleton' });

const VIEWS: readonly PreviewView[] = ['banner', 'after'];
const DEVICES: readonly PreviewDevice[] = ['desktop', 'phone'];
const SHOPS: readonly PreviewShop[] = ['light', 'dark'];
const BACKDROPS: readonly PreviewBackdrop[] = ['skeleton', 'shop'];

const isOneOf = <T extends string>(values: readonly T[], raw: string): raw is T => values.some((value) => value === raw);

interface Group<T extends string> {
    readonly label: string;
    readonly values: readonly T[];
    readonly value: T;
    readonly phrase: (value: T) => string;
    readonly pick: (value: T) => void;
}

function SceneChoice<T extends string>({ group }: { readonly group: Group<T> }): JSX.Element {
    const { t } = useT();
    return (
        <SegmentedControl
            label={group.label}
            value={group.value}
            options={group.values.map((value) => ({ value, label: t(group.phrase(value)) }))}
            onChange={(next) => {
                if (isOneOf(group.values, next)) {
                    group.pick(next);
                }
            }}
        />
    );
}

export function PreviewCard({ plugin }: { readonly plugin: ConsentPlugin }): JSX.Element {
    const { t } = useT();
    const [scene, setScene] = useState<PreviewScene>(FIRST_SCENE);
    const { options, wording } = usePreviewOptions(plugin);
    const scheme = textOf(useSetting(BANNER_SCHEME).value);
    const choose = (change: Partial<PreviewScene>): void => setScene((now) => ({ ...now, ...change }));
    return (
        <Card
            icon="visibility"
            title={t('cookie_consent.banner.preview.title')}
            aside={(
                <span style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
                    <SceneChoice group={{
                        label: t('cookie_consent.banner.preview.view'),
                        values: VIEWS,
                        value: scene.view,
                        phrase: (value) => `cookie_consent.banner.preview.view.${value}`,
                        pick: (view) => choose({ view }),
                    }}
                    />
                    <SceneChoice group={{
                        label: t('cookie_consent.banner.preview.device'),
                        values: DEVICES,
                        value: scene.device,
                        phrase: (value) => `cookie_consent.banner.preview.device.${value}`,
                        pick: (device) => choose({ device }),
                    }}
                    />
                    <SceneChoice group={{
                        label: t('cookie_consent.banner.preview.page'),
                        values: SHOPS,
                        value: scene.shop,
                        phrase: (value) => `cookie_consent.banner.preview.page.${value}`,
                        pick: (shop) => choose({ shop }),
                    }}
                    />
                    <SceneChoice group={{
                        label: t('cookie_consent.banner.preview.backdrop'),
                        values: BACKDROPS,
                        value: scene.backdrop,
                        phrase: (value) => `cookie_consent.banner.preview.backdrop.${value}`,
                        pick: (backdrop) => choose({ backdrop }),
                    }}
                    />
                </span>
            )}
        >
            <BannerPreviewStage
                open={plugin.preview}
                templates={wording?.templates ?? null}
                options={options}
                scene={scene}
                failureText={t('cookie_consent.banner.preview.failure')}
                padding="20px"
                issuesNote={(issues) => issues.map((issue) => (
                    <Notice key={`${issue.pair}:${issue.schemes.join('+')}`} tone="warning" role="status">
                        {paletteWarning(issue, scheme, t)}
                    </Notice>
                ))}
            />
            <p class="hui-muted" style={{ fontSize: '12px' }}>{t('cookie_consent.banner.preview.font_note')}</p>
            <p class="hui-muted" style={{ fontSize: '12px' }}>{t('cookie_consent.banner.preview.theme_note')}</p>
        </Card>
    );
}
