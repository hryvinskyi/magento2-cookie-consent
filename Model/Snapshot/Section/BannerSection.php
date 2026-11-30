<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot\Section;

use Hryvinskyi\CookieConsent\Api\BannerTextsInterface;
use Hryvinskyi\CookieConsent\Api\SnapshotSectionInterface;

/**
 * The banner's section of a snapshot: the wording the visitor read and where the privacy link led
 *
 * `{"privacyUrl":"…","texts":{"accept":"…","choose":"…","link":"…","message":"…","reject":"…",
 * "renewalMessage":"…","renewalTitle":"…","saved":"…","signalNotice":"…","title":"…"}}` — fixed keys only, so the
 * section never holds an empty map. The look, the layout and the colours are presentation and stay out: they change
 * how the banner is drawn, not what the visitor was asked. Built by the uncached reader, so a text saved in the
 * configuration, a page linked instead of another or a translation that arrived changes the snapshot, and with it
 * the policy hash. Wording that cannot be built throws, and the snapshot is unavailable with it as the cause.
 */
class BannerSection implements SnapshotSectionInterface
{
    public const CODE = 'banner';

    /**
     * @param BannerTextsInterface $texts
     */
    public function __construct(private readonly BannerTextsInterface $texts)
    {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     *
     * @return array{privacyUrl: string, texts: array<string, string>}
     */
    public function build(int $storeId): array
    {
        $texts = $this->texts->forStore($storeId);

        return [
            'privacyUrl' => $texts->getPrivacyUrl(),
            'texts' => [
                'title' => $texts->getTitle(),
                'message' => $texts->getMessage(),
                'accept' => $texts->getAcceptLabel(),
                'reject' => $texts->getRejectLabel(),
                'choose' => $texts->getChooseLabel(),
                'link' => $texts->getLinkText(),
                'renewalTitle' => $texts->getRenewalTitle(),
                'renewalMessage' => $texts->getRenewalMessage(),
                'signalNotice' => $texts->getSignalNotice(),
                'saved' => $texts->getSavedMessage(),
            ],
        ];
    }
}
