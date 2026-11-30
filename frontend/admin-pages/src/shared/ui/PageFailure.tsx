/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The strip under a page's header saying that something the whole page needs could not be loaded, with *Try again*
 * when trying again can help. Announced the moment it appears.
 */
import type { JSX } from 'preact';
import { MessageStrip, type RequestFailure } from '@hryvinskyi/admin-ui';
import { canRetry, failureText } from '../failure.ts';
import { usePage } from './page-context.tsx';

export interface PageFailureProps {
    readonly failure: RequestFailure;
    /** What could not be loaded; translated. */
    readonly text: string;
    /** The label of the retry action; translated. */
    readonly retryLabel: string;
    readonly onRetry: () => void;
}

export function PageFailure({ failure, text, retryLabel, onRetry }: PageFailureProps): JSX.Element {
    const { t } = usePage().translator;
    return (
        <MessageStrip
            tone="error"
            role="alert"
            action={canRetry(failure) ? { label: retryLabel, onClick: onRetry } : undefined}
        >
            {failureText(failure, t, text)}
        </MessageStrip>
    );
}
