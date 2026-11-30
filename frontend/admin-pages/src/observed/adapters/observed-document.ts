/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The Observed page's document: its ten endpoints and its first state. */
import { parsePageDocument, type PageDocument } from '../../shared/page-document.ts';
import type { ObservedData } from '../domain/model.ts';
import { parseObservedData } from './observed-data.ts';

export const OBSERVED_ENDPOINTS = [
    'list',
    'declare',
    'declareMany',
    'ignore',
    'restore',
    'undo',
    'review',
    'startCollecting',
    'suggest',
    'raise',
] as const;

export type ObservedEndpointName = (typeof OBSERVED_ENDPOINTS)[number];

export type ObservedDocument = PageDocument<ObservedEndpointName, ObservedData>;

export const parseObservedDocument = (value: unknown): ObservedDocument =>
    parsePageDocument(value, { urls: OBSERVED_ENDPOINTS, data: parseObservedData });
