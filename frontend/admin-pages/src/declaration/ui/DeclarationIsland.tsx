/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Declaration with what its components read: the page's wording in the admin's locale (the kit's), its formatting
 * in that locale and the configured time zone, and the clock.
 */
import type { JSX } from 'preact';
import { useMemo } from 'preact/hooks';
import { useKit, type Logger } from '@hryvinskyi/admin-ui';
import { createFormat } from '../../shared/format.ts';
import { createPageTranslator } from '../../shared/page-translator.ts';
import { PageProvider, type Clock } from '../../shared/ui/page-context.tsx';
import type { DeclarationDocument } from '../adapters/declaration-document.ts';
import type { DeclarationEndpoints } from '../adapters/declaration-endpoints.ts';
import { DeclarationPage, type DeclarationSlots } from './DeclarationPage.tsx';

export interface DeclarationIslandProps {
    readonly document: DeclarationDocument;
    readonly endpoints: DeclarationEndpoints;
    readonly logger: Logger;
    readonly clock: Clock;
    readonly slots?: DeclarationSlots | undefined;
}

export function DeclarationIsland({ document, endpoints, logger, clock, slots }: DeclarationIslandProps): JSX.Element {
    const { locale } = useKit();
    const page = useMemo(() => ({
        translator: createPageTranslator(locale, document.phrases, logger),
        format: createFormat(locale, document.timeZone),
        clock,
    }), [locale, document, logger, clock]);
    return (
        <PageProvider page={page}>
            <DeclarationPage data={document.data} endpoints={endpoints} logger={logger} slots={slots} />
        </PageProvider>
    );
}
