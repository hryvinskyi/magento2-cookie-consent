/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Records page with what its components read: the page's wording in the admin's locale (the kit's), its
 * formatting and record times in that locale and the configured time zone, the store views by id, the addresses of
 * its downloads, the clipboard and the clock.
 */
import type { JSX } from 'preact';
import { useMemo } from 'preact/hooks';
import { useKit, type Logger } from '@hryvinskyi/admin-ui';
import { createFormat } from '../../shared/format.ts';
import { createPageTranslator } from '../../shared/page-translator.ts';
import { PageProvider, type Clock } from '../../shared/ui/page-context.tsx';
import { createRecordTime } from '../adapters/record-time.ts';
import type { RecordsDocument } from '../adapters/records-document.ts';
import type { RecordsAddresses, RecordsEndpoints } from '../adapters/records-endpoints.ts';
import type { Clipboard, Scheduler, Visibility } from '../application/ports.ts';
import { RecordsEnvProvider } from './records-context.tsx';
import { RecordsPage } from './RecordsPage.tsx';

export interface RecordsIslandProps {
    readonly document: RecordsDocument;
    readonly endpoints: RecordsEndpoints;
    readonly addresses: RecordsAddresses;
    readonly clipboard: Clipboard;
    readonly scheduler: Scheduler;
    readonly visibility: Visibility;
    readonly logger: Logger;
    readonly clock: Clock;
}

export function RecordsIsland(props: RecordsIslandProps): JSX.Element {
    const { document, logger, clock, addresses, clipboard } = props;
    const { locale } = useKit();
    const page = useMemo(() => ({
        translator: createPageTranslator(locale, document.phrases, logger),
        format: createFormat(locale, document.timeZone),
        clock,
    }), [locale, document, logger, clock]);
    const env = useMemo(() => ({
        time: createRecordTime(locale, document.timeZone),
        stores: new Map(document.data.stores.map((store) => [store.id, store])),
        addresses,
        clipboard,
    }), [locale, document, addresses, clipboard]);
    return (
        <PageProvider page={page}>
            <RecordsEnvProvider env={env}>
                <RecordsPage
                    data={document.data}
                    endpoints={props.endpoints}
                    scheduler={props.scheduler}
                    visibility={props.visibility}
                    logger={logger}
                />
            </RecordsEnvProvider>
        </PageProvider>
    );
}
