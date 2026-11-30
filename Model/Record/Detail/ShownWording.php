<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Detail;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\PolicySnapshotInterface;
use Hryvinskyi\CookieConsent\Api\Data\ShownBannerInterface;
use Hryvinskyi\CookieConsent\Model\Snapshot\Section\BannerSection;
use Hryvinskyi\CookieConsent\Model\Snapshot\Section\DeclarationSection;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotDocument;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;

/**
 * Reads what a visitor was shown from the banner's and the declaration's sections of a stored snapshot
 *
 * A decision a browser privacy signal made was preceded by the notice, not the banner: its text is the notice's,
 * and its buttons are the storefront's fixed phrases, so no label is read. Any other decision was preceded by the
 * banner: its title, its message and the labels of accept all, reject all and let me choose. A document is parsed,
 * never cast, and read only when its bytes still hash to the snapshot's hash: a section that is missing or not of
 * its shape — a snapshot stored before the banner's wording was kept — reads as absent, never as an error.
 */
class ShownWording
{
    /** Deep enough for any section a module may add */
    private const DEPTH = 64;

    private const TEXTS = 'texts';
    private const CATEGORIES = 'categories';
    private const TRACKERS = 'trackers';

    /** The banner texts read, in the order their buttons are drawn after the title and the message */
    private const BUTTONS = ['accept', 'reject', 'choose'];
    private const TITLE = 'title';
    private const MESSAGE = 'message';
    private const SIGNAL_NOTICE = 'signalNotice';

    /**
     * @param SnapshotHash $hash
     * @param RecordDetailFactoryInterface $details
     */
    public function __construct(
        private readonly SnapshotHash $hash,
        private readonly RecordDetailFactoryInterface $details
    ) {
    }

    /**
     * What the visitor was shown before a decision of the method, under the snapshot
     *
     * @param PolicySnapshotInterface|null $snapshot null when the record's snapshot is not stored
     * @param DecisionMethod $method
     * @return ShownBannerInterface
     */
    public function of(?PolicySnapshotInterface $snapshot, DecisionMethod $method): ShownBannerInterface
    {
        $sections = $snapshot === null ? [] : $this->sections($snapshot);
        $texts = $this->texts($sections[BannerSection::CODE] ?? null);
        $trackerCounts = $this->trackerCounts($sections[DeclarationSection::CODE] ?? null);
        $notice = $method === DecisionMethod::PrivacySignal;

        $title = '';
        $message = '';
        $buttons = [];
        if ($texts !== null) {
            $title = $notice ? '' : $texts[self::TITLE];
            $message = $notice ? $texts[self::SIGNAL_NOTICE] : $texts[self::MESSAGE];
            $buttons = $notice ? [] : array_map(static fn (string $key): string => $texts[$key], self::BUTTONS);
        }

        return $this->details->shown(
            $texts !== null,
            $notice,
            $title,
            $message,
            $buttons,
            $trackerCounts !== null,
            $trackerCounts === null ? 0 : array_sum($trackerCounts),
            $trackerCounts === null ? 0 : count($trackerCounts)
        );
    }

    /**
     * The sections of the snapshot's document by code; empty for bytes that do not read back as a document
     *
     * @param PolicySnapshotInterface $snapshot
     * @return array<mixed>
     */
    private function sections(PolicySnapshotInterface $snapshot): array
    {
        $document = $snapshot->getDocument();
        if ($this->hash->of($document) !== $snapshot->getHash()) {
            return [];
        }
        try {
            $data = json_decode($document, true, self::DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }
        $sections = is_array($data) ? $data[SnapshotDocument::SECTIONS_KEY] ?? null : null;

        return is_array($sections) ? $sections : [];
    }

    /**
     * The banner texts this reader needs, each a string; null when the section does not hold them all
     *
     * @param mixed $section
     * @return array<string, string>|null
     */
    private function texts(mixed $section): ?array
    {
        $texts = is_array($section) ? $section[self::TEXTS] ?? null : null;
        if (!is_array($texts)) {
            return null;
        }
        $read = [];
        foreach ([self::TITLE, self::MESSAGE, self::SIGNAL_NOTICE, ...self::BUTTONS] as $key) {
            $text = $texts[$key] ?? null;
            if (!is_string($text)) {
                return null;
            }
            $read[$key] = $text;
        }

        return $read;
    }

    /**
     * How many trackers each category of the declaration listed; null when the section is not of its shape
     *
     * @param mixed $section
     * @return list<int>|null
     */
    private function trackerCounts(mixed $section): ?array
    {
        $categories = is_array($section) ? $section[self::CATEGORIES] ?? null : null;
        if (!is_array($categories) || !array_is_list($categories)) {
            return null;
        }
        $counts = [];
        foreach ($categories as $category) {
            $trackers = is_array($category) ? $category[self::TRACKERS] ?? null : null;
            if (!is_array($trackers) || !array_is_list($trackers)) {
                return null;
            }
            $counts[] = count($trackers);
        }

        return $counts;
    }
}
