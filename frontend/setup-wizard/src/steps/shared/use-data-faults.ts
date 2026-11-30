/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Reports the parts of the plug-in's data that could not be read to the page's fault log. The registration reads the
 * data before any step renders and has no log of its own, so each step reports what it was handed; the fault log
 * writes each message once for the page however often it is reported.
 */
import { useEffect } from 'preact/hooks';
import { useFaultLog } from '@hryvinskyi/admin-setup-wizard';
import type { DataFault } from '../../data/consent-data.ts';

export function useDataFaults(faults: readonly DataFault[]): void {
    const log = useFaultLog();
    useEffect(() => {
        faults.forEach((fault) => log.report(fault.message, fault.detail));
    }, [log, faults]);
}
