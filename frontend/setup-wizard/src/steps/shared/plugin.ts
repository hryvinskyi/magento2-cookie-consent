/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the plug-in's registration hands every step it builds: the data the server sent (parsed once, with the parts
 * that could not be read), the draft items, the marks of the texts the text help suggested, the banner preview
 * (null when the data says nothing of it), what the page knows of each store view's storefront check, and the test
 * window and clock the check runs with.
 */
import type { RegisteredDraftItem } from '@hryvinskyi/admin-setup-wizard';
import type { OpenPreview } from '../../adapters/preview-host.ts';
import type { CheckMemory } from '../../application/check-memory.ts';
import type { Scheduler, TestWindowOpener } from '../../application/check-session.ts';
import type { CheckSlice } from '../../data/check-data.ts';
import type { ConsentData, DataFault } from '../../data/consent-data.ts';
import type { BlockingEdit, BlockingState } from '../../domain/blocking-draft.ts';
import type { CategoriesState, CategoryEdit } from '../../domain/category-draft.ts';
import type { LiveEdit, LiveState } from '../../domain/live-switch.ts';
import type { TrackerEdit, TrackersState } from '../../domain/tracker-draft.ts';
import type { CheckEdit } from '../../items/check.ts';
import type { RevisionEdit, RevisionState } from '../../items/revision.ts';
import type { SuggestionMarks } from '../texts/suggestion-marks.ts';

export interface ConsentPlugin {
    readonly data: ConsentData;
    readonly faults: readonly DataFault[];
    readonly categories: RegisteredDraftItem<CategoriesState, CategoryEdit>;
    readonly trackers: RegisteredDraftItem<TrackersState, TrackerEdit>;
    readonly blocking: RegisteredDraftItem<BlockingState, BlockingEdit>;
    readonly revision: RegisteredDraftItem<RevisionState, RevisionEdit>;
    readonly live: RegisteredDraftItem<LiveState, LiveEdit>;
    readonly check: RegisteredDraftItem<CheckSlice, CheckEdit>;
    readonly suggestions: SuggestionMarks;
    readonly preview: OpenPreview | null;
    readonly checks: CheckMemory;
    readonly testWindows: TestWindowOpener;
    readonly scheduler: Scheduler;
}
