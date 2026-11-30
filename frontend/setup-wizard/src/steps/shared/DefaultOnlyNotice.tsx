/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The note a step that is the same for every website shows when a website or store view is being edited: it says
 * so, and offers to switch to the default scope. Shows nothing at the default scope.
 */
import type { JSX } from 'preact';
import { DEFAULT_SCOPE, Notice, useEditLock, useScope, useT } from '@hryvinskyi/admin-setup-wizard';

export function DefaultOnlyNotice(): JSX.Element | null {
    const { scope, select } = useScope();
    const locked = useEditLock();
    const { t } = useT();
    if (scope.id === DEFAULT_SCOPE) {
        return null;
    }
    return (
        <Notice
            tone="info"
            muted
            icon="lock"
            action={locked ? undefined : { label: t('cookie_consent.locked.to_default'), onClick: () => select(DEFAULT_SCOPE) }}
        >
            {t('cookie_consent.locked.notice')}
        </Notice>
    );
}
