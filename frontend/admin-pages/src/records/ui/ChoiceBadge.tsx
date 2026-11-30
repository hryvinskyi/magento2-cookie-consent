/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** A record's choice as a badge: its glyph and its word, the same badge for every choice. */
import type { JSX } from 'preact';
import { Badge } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { Method } from '../domain/model.ts';
import { METHOD_ICONS, METHOD_PHRASES } from './wording.ts';

export function ChoiceBadge({ method }: { readonly method: Method }): JSX.Element {
    const { t } = usePage().translator;
    return <Badge variant="source" icon={METHOD_ICONS[method]}>{t(METHOD_PHRASES[method])}</Badge>;
}
