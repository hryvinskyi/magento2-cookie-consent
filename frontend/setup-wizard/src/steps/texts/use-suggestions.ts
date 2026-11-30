/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** Renders the component again whenever the text help marks another suggested text. */
import { useEffect, useState } from 'preact/hooks';
import type { SuggestionMarks } from './suggestion-marks.ts';

export function useSuggestions(marks: SuggestionMarks): SuggestionMarks {
    const [, setVersion] = useState(0);
    useEffect(() => marks.subscribe(() => setVersion((version) => version + 1)), [marks]);
    return marks;
}
