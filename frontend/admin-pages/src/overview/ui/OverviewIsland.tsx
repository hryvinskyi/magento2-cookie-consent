/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Overview with what its components read: the page's wording in the admin's locale (the kit's), its formatting
 * in that locale and the configured time zone, and the clock.
 */
import type { JSX } from 'preact';
import { useMemo } from 'preact/hooks';
import { useKit, type Logger } from '@hryvinskyi/admin-ui';
import { createFormat } from '../../shared/format.ts';
import { createPageTranslator } from '../../shared/page-translator.ts';
import { PageProvider, type Clock } from '../../shared/ui/page-context.tsx';
import type { OverviewDocument } from '../adapters/overview-document.ts';
import type { OverviewEndpoints } from '../adapters/overview-endpoints.ts';
import { OverviewPage } from './OverviewPage.tsx';

export interface OverviewIslandProps {
    readonly document: OverviewDocument;
    readonly endpoints: OverviewEndpoints;
    readonly logger: Logger;
    readonly clock: Clock;
}

export function OverviewIsland({ document, endpoints, logger, clock }: OverviewIslandProps): JSX.Element {
    const { locale } = useKit();
    const page = useMemo(() => ({
        translator: createPageTranslator(locale, document.phrases, logger),
        format: createFormat(locale, document.timeZone),
        clock,
    }), [locale, document, logger, clock]);
    return (
        <PageProvider page={page}>
            <OverviewPage data={document.data} endpoints={endpoints} logger={logger} />
        </PageProvider>
    );
}
