/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Observed page needs from the outside, each built at the page's composition root and faked in tests: its
 * endpoints, as the page asks them, and a timer that lets a person finish typing before the list is asked again.
 */
import type { DeclareCommand } from '../domain/declare-draft.ts';
import type {
    Counts,
    DeclareOutcome,
    HelpAnswer,
    ListAnswer,
    StartAnswer,
    Status,
    SuggestRequest,
} from '../domain/model.ts';

/** What one read of the list asks for. */
export interface ListQuery {
    readonly tab: Status;
    readonly search: string;
    /** Only the waiting names set without consent. */
    readonly flagged: boolean;
    /** How many rows of the tab come before the ones asked for. */
    readonly offset: number;
}

export interface ObservedEndpoints {
    list(query: ListQuery, signal: AbortSignal): Promise<ListAnswer>;
    declare(command: DeclareCommand, signal: AbortSignal): Promise<{ readonly outcome: DeclareOutcome; readonly counts: Counts }>;
    declareMany(
        ids: readonly number[],
        category: string,
        signal: AbortSignal,
    ): Promise<{ readonly outcomes: readonly DeclareOutcome[]; readonly counts: Counts }>;
    ignore(ids: readonly number[], signal: AbortSignal): Promise<Counts>;
    restore(id: number, signal: AbortSignal): Promise<Counts>;
    undo(trackerId: number, signal: AbortSignal): Promise<Counts>;
    review(trackerId: number, signal: AbortSignal): Promise<Counts>;
    startCollecting(signal: AbortSignal): Promise<StartAnswer>;
    suggest(request: SuggestRequest, signal: AbortSignal): Promise<HelpAnswer>;
    /** Asks every visitor again from the revision the page shows; answers the revision after it. */
    raise(seen: number, signal: AbortSignal): Promise<number>;
}

export interface Scheduler {
    /** Runs `work` once after `ms`; the returned function cancels it if it has not run. */
    after(ms: number, work: () => void): () => void;
}
