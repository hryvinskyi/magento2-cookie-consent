/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The Declaration's page document: its endpoints and its first state. */
import { parsePageDocument, type PageDocument } from '../../shared/page-document.ts';
import type { DeclarationData } from '../domain/model.ts';
import { parseDeclarationData } from './declaration-data.ts';
import type { DeclarationEndpointName, DeclarationUrls } from './declaration-endpoints.ts';

export type DeclarationDocument = PageDocument<DeclarationEndpointName, DeclarationData>;

const ENDPOINTS: readonly DeclarationEndpointName[] = ['categories', 'add', 'texts', 'offered', 'reorder', 'delete', 'raise'];

export const parseDeclarationDocument = (value: unknown): DeclarationDocument =>
    parsePageDocument(value, { urls: ENDPOINTS, data: parseDeclarationData });

/** Every endpoint's address, by name. */
export const declarationUrls = (document: DeclarationDocument): DeclarationUrls => ({
    categories: document.url('categories'),
    add: document.url('add'),
    texts: document.url('texts'),
    offered: document.url('offered'),
    reorder: document.url('reorder'),
    delete: document.url('delete'),
    raise: document.url('raise'),
});
