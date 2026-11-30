/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The bar under the navigation: whose texts the page shows (the default texts, in their language, or a store view),
 * a line saying what that means, the revision every consent is given under with its date, and *View on the
 * storefront*, which opens the scope's cookie policy page, or its home page when it names none.
 */
import type { JSX } from 'preact';
import { Badge, ExternalLink, Icon, SelectInput, useKit } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import { DEFAULT_SCOPE, type Revision, type StoreView } from '../domain/model.ts';
import { languageName } from './language-name.ts';

const SELECT_ID = 'cookie-consent-declaration-scope';

export interface ScopeBarProps {
    readonly stores: readonly StoreView[];
    readonly scope: number;
    readonly defaultLocale: string;
    readonly revision: Revision;
    readonly storefront: ReadonlyMap<number, string>;
    readonly onChange: (scope: number) => void;
}

export function ScopeBar({ stores, scope, defaultLocale, revision, storefront, onChange }: ScopeBarProps): JSX.Element {
    const { locale } = useKit();
    const { translator: { t }, format } = usePage();
    const defaultLanguage = languageName(defaultLocale, locale);
    const store = stores.find((option) => option.id === scope) ?? null;
    const options = [
        { value: String(DEFAULT_SCOPE), label: t('declaration.lang.default', defaultLanguage) },
        ...stores.map((option) => ({ value: String(option.id), label: t('declaration.lang.store', option.name) })),
    ];
    const choose = (value: string): void => onChange(stores.find((option) => String(option.id) === value)?.id ?? DEFAULT_SCOPE);
    const link = storefront.get(scope) ?? storefront.get(DEFAULT_SCOPE) ?? null;
    return (
        <div class="cc-declaration__bar">
            <label class="cc-declaration__bar-label" for={SELECT_ID}>
                <Icon name="translate" size={18} />
                {t('declaration.lang.label')}
            </label>
            <SelectInput id={SELECT_ID} value={String(store === null ? DEFAULT_SCOPE : store.id)} options={options} onChange={choose} strong />
            <span class="cc-declaration__bar-line">
                {store === null
                    ? t('declaration.lang.defaultLine', defaultLanguage)
                    : t('declaration.lang.storeLine', store.name, store.locale, defaultLanguage)}
            </span>
            <span class="hui-actions cc-declaration__bar-actions">
                <Badge>
                    {revision.since === null
                        ? t('declaration.revision.number', revision.current)
                        : t('declaration.revision.since', revision.current, format.day(revision.since))}
                </Badge>
                {link === null ? null : <ExternalLink href={link} variant="quiet">{t('declaration.storefront')}</ExternalLink>}
            </span>
        </div>
    );
}
