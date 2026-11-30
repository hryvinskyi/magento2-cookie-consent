/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Observed page with what its components read: the page's wording in the admin's locale (the kit's), its
 * formatting and dates in that locale and the configured time zone, the store views and categories by their codes,
 * the pages it links to, what the admin may do, text help, and the clock.
 */
import type { JSX } from 'preact';
import { useMemo } from 'preact/hooks';
import { useKit, type Logger } from '@hryvinskyi/admin-ui';
import { createFormat } from '../../shared/format.ts';
import { createPageTranslator } from '../../shared/page-translator.ts';
import { PageProvider, type Clock } from '../../shared/ui/page-context.tsx';
import type { ObservedDocument } from '../adapters/observed-document.ts';
import { createObservedTime } from '../adapters/observed-time.ts';
import type { ObservedEndpoints, Scheduler } from '../application/ports.ts';
import { ObservedEnvProvider, type ObservedEnv } from './observed-env.tsx';
import { ObservedPage } from './ObservedPage.tsx';

export interface ObservedIslandProps {
    readonly document: ObservedDocument;
    readonly endpoints: ObservedEndpoints;
    readonly scheduler: Scheduler;
    readonly logger: Logger;
    readonly clock: Clock;
    /** What a link's address resolves against: the page's own address. */
    readonly base: string;
}

/** The Declaration's address with `?tracker=<id>`, the server's own parameters and secret key kept. */
export function trackerLink(declaration: string | null, base: string): (trackerId: number) => string | null {
    return (trackerId: number): string | null => {
        if (declaration === null) {
            return null;
        }
        const target = new URL(declaration, base);
        target.searchParams.set('tracker', String(trackerId));
        return target.href;
    };
}

export function observedEnv(document: ObservedDocument, locale: string, base: string): ObservedEnv {
    const data = document.data;
    return {
        time: createObservedTime(locale, document.timeZone),
        stores: new Map(data.stores.map((store) => [store.id, store.name])),
        categories: data.categories,
        categoryNames: new Map(data.categories.map((category) => [category.code, category.name])),
        links: data.links,
        permissions: data.permissions,
        textHelp: data.textHelp,
        pageSize: data.pageSize,
        trackerUrl: trackerLink(data.links.declaration, base),
    };
}

export function ObservedIsland(props: ObservedIslandProps): JSX.Element {
    const { document, logger, clock, base } = props;
    const { locale } = useKit();
    const page = useMemo(() => ({
        translator: createPageTranslator(locale, document.phrases, logger),
        format: createFormat(locale, document.timeZone),
        clock,
    }), [locale, document, logger, clock]);
    const env = useMemo(() => observedEnv(document, locale, base), [document, locale, base]);
    return (
        <PageProvider page={page}>
            <ObservedEnvProvider env={env}>
                <ObservedPage data={document.data} endpoints={props.endpoints} scheduler={props.scheduler} logger={logger} />
            </ObservedEnvProvider>
        </PageProvider>
    );
}
