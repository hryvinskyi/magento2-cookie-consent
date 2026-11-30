<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;

/**
 * The words of a record's sheet for what a visitor did and where: one phrase per method and per source
 *
 * A decision a browser privacy signal made is worded from its method, whatever source the browser named: no banner
 * was shown for it. The page is client text and is put into the phrase as it was stored.
 */
class DecisionWording
{
    /**
     * The choice as a word, such as "Own choice"
     *
     * @param DecisionMethod $method
     * @param LabelTranslatorInterface $labels
     * @return string
     */
    public function choice(DecisionMethod $method, LabelTranslatorInterface $labels): string
    {
        return $labels->translate(match ($method) {
            DecisionMethod::AcceptAll => 'Accept all',
            DecisionMethod::Custom => 'Own choice',
            DecisionMethod::RejectAll => 'Reject all',
            DecisionMethod::PrivacySignal => 'Privacy signal',
            DecisionMethod::Withdraw => 'Withdrawn',
        });
    }

    /**
     * When the decision was made, worded for its method, such as "Chosen on 13 November 2026, 20:41:55 (UTC+1)"
     *
     * @param DecisionMethod $method
     * @param string $time the time, already worded
     * @param LabelTranslatorInterface $labels
     * @return string
     */
    public function when(DecisionMethod $method, string $time, LabelTranslatorInterface $labels): string
    {
        return $labels->translate(match ($method) {
            DecisionMethod::PrivacySignal => 'Applied on %1',
            DecisionMethod::Withdraw => 'Withdrawn on %1',
            DecisionMethod::AcceptAll, DecisionMethod::Custom, DecisionMethod::RejectAll => 'Chosen on %1',
        }, [$time]);
    }

    /**
     * Where the decision was made, as a fact, such as "Cookie settings"
     *
     * @param ConsentRecordInterface $record
     * @param LabelTranslatorInterface $labels
     * @return string
     */
    public function madeIn(ConsentRecordInterface $record, LabelTranslatorInterface $labels): string
    {
        if ($record->getMethod() === DecisionMethod::PrivacySignal) {
            return $labels->translate('Browser signal (Global Privacy Control), no banner shown');
        }

        return $labels->translate(match ($record->getSource()) {
            DecisionSource::Banner => 'Banner',
            DecisionSource::Preferences => 'Cookie settings',
            DecisionSource::Declaration => 'Declaration page',
            DecisionSource::Embed => 'Embed placeholder',
            DecisionSource::Signal => 'Browser signal',
            DecisionSource::Api => 'Page script',
            DecisionSource::Unknown => 'Unknown',
        });
    }

    /**
     * Where the decision was made, as a phrase with the page, such as "In the banner on /bags.html"
     *
     * @param ConsentRecordInterface $record
     * @param LabelTranslatorInterface $labels
     * @return string
     */
    public function where(ConsentRecordInterface $record, LabelTranslatorInterface $labels): string
    {
        $page = $record->getPage() === '' ? $labels->translate('an unknown page') : $record->getPage();
        if ($record->getMethod() === DecisionMethod::PrivacySignal) {
            return $labels->translate('Applied from the browser’s signal on %1', [$page]);
        }

        return $labels->translate(match ($record->getSource()) {
            DecisionSource::Banner => 'In the banner on %1',
            DecisionSource::Preferences => 'In the cookie settings on %1',
            DecisionSource::Declaration => 'On the declaration page, %1',
            DecisionSource::Embed => 'In an embed placeholder on %1',
            DecisionSource::Signal => 'Applied from the browser’s signal on %1',
            DecisionSource::Api => 'By the page script on %1',
            DecisionSource::Unknown => 'On %1',
        }, [$page]);
    }

    /**
     * The page the decision was made on, as a fact; "Not known" when the record holds none
     *
     * @param ConsentRecordInterface $record
     * @param LabelTranslatorInterface $labels
     * @return string
     */
    public function page(ConsentRecordInterface $record, LabelTranslatorInterface $labels): string
    {
        return $record->getPage() === '' ? $labels->translate('Not known') : $record->getPage();
    }
}
