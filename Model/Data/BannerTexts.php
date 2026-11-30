<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Data;

use Hryvinskyi\CookieConsent\Api\Data\BannerTextsInterface;

/**
 * A banner's resolved wording, refused at creation when a text is empty
 *
 * Every text has fallen back to a built-in phrase before it gets here, so an empty one means the chain broke; the
 * banner would show an empty button or heading. The privacy policy address may be empty: the store links to none.
 */
class BannerTexts implements BannerTextsInterface
{
    /**
     * @param string $title
     * @param string $message
     * @param string $acceptLabel
     * @param string $rejectLabel
     * @param string $chooseLabel
     * @param string $linkText
     * @param string $privacyUrl
     * @param string $renewalTitle
     * @param string $renewalMessage
     * @param string $signalNotice
     * @param string $savedMessage
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly string $title,
        private readonly string $message,
        private readonly string $acceptLabel,
        private readonly string $rejectLabel,
        private readonly string $chooseLabel,
        private readonly string $linkText,
        private readonly string $privacyUrl,
        private readonly string $renewalTitle,
        private readonly string $renewalMessage,
        private readonly string $signalNotice,
        private readonly string $savedMessage
    ) {
        $texts = [
            'title' => $title,
            'message' => $message,
            'acceptLabel' => $acceptLabel,
            'rejectLabel' => $rejectLabel,
            'chooseLabel' => $chooseLabel,
            'linkText' => $linkText,
            'renewalTitle' => $renewalTitle,
            'renewalMessage' => $renewalMessage,
            'signalNotice' => $signalNotice,
            'savedMessage' => $savedMessage,
        ];
        foreach ($texts as $name => $text) {
            if (trim($text) === '') {
                throw new \InvalidArgumentException('The banner text "' . $name . '" is empty.');
            }
        }
    }

    /**
     * @inheritDoc
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * @inheritDoc
     */
    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * @inheritDoc
     */
    public function getAcceptLabel(): string
    {
        return $this->acceptLabel;
    }

    /**
     * @inheritDoc
     */
    public function getRejectLabel(): string
    {
        return $this->rejectLabel;
    }

    /**
     * @inheritDoc
     */
    public function getChooseLabel(): string
    {
        return $this->chooseLabel;
    }

    /**
     * @inheritDoc
     */
    public function getLinkText(): string
    {
        return $this->linkText;
    }

    /**
     * @inheritDoc
     */
    public function getPrivacyUrl(): string
    {
        return $this->privacyUrl;
    }

    /**
     * @inheritDoc
     */
    public function getRenewalTitle(): string
    {
        return $this->renewalTitle;
    }

    /**
     * @inheritDoc
     */
    public function getRenewalMessage(): string
    {
        return $this->renewalMessage;
    }

    /**
     * @inheritDoc
     */
    public function getSignalNotice(): string
    {
        return $this->signalNotice;
    }

    /**
     * @inheritDoc
     */
    public function getSavedMessage(): string
    {
        return $this->savedMessage;
    }
}
