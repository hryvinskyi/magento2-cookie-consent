<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Overview;

use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStatusInterface;
use Hryvinskyi\CookieConsent\Api\Data\StatusFactInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;

/**
 * Writes the status card and the attention list as the Overview page reads them
 *
 * Times are unix seconds, or null when unknown; the page words them in the admin's locale and time zone. Facts and
 * items arrive worded and translated by the modules that contribute them. An item's action becomes an address here,
 * built by the admin URL builder with its secret key, so the browser never assembles one.
 *
 * @phpstan-type StatusShape array{
 *     live: bool,
 *     liveStoreViews: int,
 *     switchedOnAt: int|null,
 *     setUp: bool,
 *     setupFinishedAt: int|null,
 *     revision: int,
 *     revisionSince: int|null,
 *     facts: list<array{code: string, label: string, value: string}>
 * }
 * @phpstan-type AttentionShape array{
 *     code: string,
 *     severity: string,
 *     title: string,
 *     detail: string,
 *     action: array{label: string, url: string}
 * }
 */
class StatusPresenter
{
    /**
     * @param KeyedAdminUrlInterface $urlBuilder
     */
    public function __construct(private readonly KeyedAdminUrlInterface $urlBuilder)
    {
    }

    /**
     * The status card
     *
     * @param ConsentStatusInterface $status
     * @return StatusShape
     */
    public function status(ConsentStatusInterface $status): array
    {
        return [
            'live' => $status->isLive(),
            'liveStoreViews' => $status->getLiveStoreViews(),
            'switchedOnAt' => $status->getSwitchedOnAt(),
            'setUp' => $status->isSetUp(),
            'setupFinishedAt' => $status->getSetupFinishedAt(),
            'revision' => $status->getRevision(),
            'revisionSince' => $status->getRevisionSince(),
            'facts' => array_map(
                static fn (StatusFactInterface $fact): array => [
                    'code' => $fact->getCode(),
                    'label' => $fact->getLabel(),
                    'value' => $fact->getValue(),
                ],
                $status->getFacts()
            ),
        ];
    }

    /**
     * The attention list, in the order given: most urgent first
     *
     * @param list<AttentionItemInterface> $items
     * @return list<AttentionShape>
     */
    public function attention(array $items): array
    {
        return array_map(
            fn (AttentionItemInterface $item): array => [
                'code' => $item->getCode(),
                'severity' => $item->getSeverity()->value,
                'title' => $item->getTitle(),
                'detail' => $item->getDetail(),
                'action' => [
                    'label' => $item->getActionLabel(),
                    'url' => $this->urlBuilder->getUrl($item->getActionRoute(), $item->getActionParams()),
                ],
            ],
            $items
        );
    }
}
