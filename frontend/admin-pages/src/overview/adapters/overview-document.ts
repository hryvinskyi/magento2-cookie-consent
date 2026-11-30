/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The Overview's page document: its two endpoints, `choices` and `status`, and its first state. */
import { parsePageDocument, type PageDocument } from '../../shared/page-document.ts';
import type { OverviewData } from '../domain/model.ts';
import { parseOverviewData } from './overview-data.ts';

export type OverviewEndpointName = 'choices' | 'status';

export type OverviewDocument = PageDocument<OverviewEndpointName, OverviewData>;

export const parseOverviewDocument = (value: unknown): OverviewDocument =>
    parsePageDocument(value, { urls: ['choices', 'status'], data: parseOverviewData });
