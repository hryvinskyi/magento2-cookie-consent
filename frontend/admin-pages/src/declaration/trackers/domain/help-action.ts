/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Which text-help action the tracker drawer offers for the purpose: a default text is suggested; a store view's
 * text is translated from the default text, or suggested where the default text is empty, since there is nothing to
 * translate.
 */
import type { HelpAction } from '../../../shared/domain/text-help.ts';
import { DEFAULT_SCOPE } from './tracker-model.ts';

export const actionFor = (scope: number, reference: string): HelpAction =>
    scope !== DEFAULT_SCOPE && reference.trim() !== '' ? 'translate' : 'suggest';
