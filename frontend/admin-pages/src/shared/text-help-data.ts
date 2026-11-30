/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Reads text help as a page's document prints it: `{"present": false}`, or `{"present": true, "presentation":
 * {name: words}, "setUp": link|null, "availability": {action: {"state", "reason", "link": link|null}}}`, where a link
 * is `{"label", "url"}`; a document that prints no `link` for an action offers none. A page whose document prints more
 * about it reads the rest itself. The first wrong field throws a `ContractError` naming its path.
 */
import { at, bool, filledText, keyed, optional, record, text } from '@hryvinskyi/admin-ui';
import type { HelpLink, TextHelp, TextHelpState } from './domain/text-help.ts';

const anyKey = { guard: (raw: string): raw is string => raw !== '', expected: 'a non-empty key' } as const;

function helpLink(value: unknown, path: string): HelpLink {
    const fields = record(value, path);
    return { label: text(fields['label'], at(path, 'label')), url: filledText(fields['url'], at(path, 'url')) };
}

function helpState(value: unknown, path: string): TextHelpState {
    const fields = record(value, path);
    return {
        state: filledText(fields['state'], at(path, 'state')),
        reason: text(fields['reason'], at(path, 'reason')),
        link: optional(fields, 'link', path, helpLink) ?? null,
    };
}

export function parseTextHelp(value: unknown, path: string): TextHelp {
    const fields = record(value, path);
    if (!bool(fields['present'], at(path, 'present'))) {
        return { present: false };
    }
    return {
        present: true,
        presentation: keyed(fields['presentation'], at(path, 'presentation'), anyKey, text),
        setUp: optional(fields, 'setUp', path, helpLink) ?? null,
        availability: keyed(fields['availability'], at(path, 'availability'), anyKey, helpState),
    };
}
