/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The page's wording for tests of the items: the contribution's phrases in source English; any other key fails. */
import { createTranslator, type Translator } from '@hryvinskyi/admin-setup-wizard';
import { contractPhrases } from './contract.ts';

export function contractTranslator(): Translator {
    return createTranslator({
        locale: 'en_US',
        phrases: new Map(Object.entries(contractPhrases())),
        onMissing: (key: string): void => {
            throw new Error(`The page sends no phrase ${key}`);
        },
    });
}
