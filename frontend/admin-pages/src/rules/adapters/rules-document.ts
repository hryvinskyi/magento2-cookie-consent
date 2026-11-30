/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The Blocking rules page's document: its endpoints and its first state. */
import { parsePageDocument, type PageDocument } from '../../shared/page-document.ts';
import type { RulesData } from '../domain/model.ts';
import { parseRulesData } from './rules-data.ts';
import type { RulesEndpointName, RulesUrls } from './rules-endpoints.ts';

export type RulesDocument = PageDocument<RulesEndpointName, RulesData>;

const ENDPOINTS: readonly RulesEndpointName[] = ['list', 'save', 'toggle', 'category', 'delete'];

export const parseRulesDocument = (value: unknown): RulesDocument =>
    parsePageDocument(value, { urls: ENDPOINTS, data: parseRulesData });

/** Every endpoint's address, by name. */
export const rulesUrls = (document: RulesDocument): RulesUrls => ({
    list: document.url('list'),
    save: document.url('save'),
    toggle: document.url('toggle'),
    category: document.url('category'),
    delete: document.url('delete'),
});
