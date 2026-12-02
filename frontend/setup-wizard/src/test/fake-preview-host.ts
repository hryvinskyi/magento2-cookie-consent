/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * A preview host for tests that notes what the steps ask of it: the specifier it is loaded by, the params of each
 * preview it creates, and every `update`, `show` and `destroy` of each. It draws nothing. Every preview's `issues`
 * answers what the test last handed `answerIssues` (none until then), as it stands when it is asked.
 */
import type { ModuleLoader } from '../adapters/preview-host.ts';

export interface PreviewNote {
    readonly params: Readonly<Record<string, unknown>>;
    readonly updates: unknown[];
    readonly shows: unknown[];
    destroyed: boolean;
}

export interface FakePreviewHost {
    readonly load: ModuleLoader;
    readonly loaded: string[];
    readonly previews: PreviewNote[];
    /** What every preview's `issues` answers from now on. */
    answerIssues(answer: unknown): void;
}

export function fakePreviewHost(): FakePreviewHost {
    const loaded: string[] = [];
    const previews: PreviewNote[] = [];
    let issues: unknown = [];
    const createBannerPreview = async (params: Readonly<Record<string, unknown>>): Promise<unknown> => {
        const note: PreviewNote = { params, updates: [], shows: [], destroyed: false };
        previews.push(note);
        return {
            update: (options: unknown) => {
                note.updates.push(options);
            },
            show: async (choice: unknown) => {
                note.shows.push(choice);
            },
            destroy: () => {
                note.destroyed = true;
            },
            issues: (): unknown => issues,
        };
    };
    return {
        load: async (specifier) => {
            loaded.push(specifier);
            return { createBannerPreview };
        },
        loaded,
        previews,
        answerIssues: (answer) => {
            issues = answer;
        },
    };
}
