/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the drawer takes from text help's answer: it replaces the purpose when it holds a text, and fills the category
 * only while the person has chosen none.
 */
import type { Category, HelpAnswer } from './model.ts';

/** Whether an answer holds a purpose the drawer can take. */
export const isAnswered = (answer: HelpAnswer): boolean => answer.outcome === 'answered' && answer.text.trim() !== '';

/** The category the drawer holds after an answer: the person's own, else the answer's when the shop has it. */
export function categoryAfter(current: string, answer: HelpAnswer, categories: readonly Category[]): string {
    if (current !== '') {
        return current;
    }
    return categories.some((category) => category.code === answer.category) ? answer.category : '';
}
