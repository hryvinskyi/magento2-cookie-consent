/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Tells the page's memory of storefront checks when the wizard starts a save, from wherever the save is started (the
 * Check step's "Save them now", the Review's "Save all"), so a check that finished before it reads as possibly
 * outdated.
 */
import { useEffect, useRef } from 'preact/hooks';
import { useWizard } from '@hryvinskyi/admin-setup-wizard';
import type { CheckMemory } from '../../application/check-memory.ts';

export function useSaveWatch(checks: CheckMemory): void {
    const status = useWizard().state.save.status;
    const seen = useRef(status);
    useEffect(() => {
        if (status === 'saving' && seen.current !== 'saving') {
            checks.noteSave();
        }
        seen.current = status;
    }, [checks, status]);
}
