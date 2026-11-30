<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel\Admin;

use Hryvinskyi\AdminUi\Api\Page\IslandInterface;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * One consent admin page's island, as the page host prints it
 *
 * Each page is a virtual type of this class in the adminhtml `di.xml`, naming its island (`cookie-consent-<page>`),
 * its entry module and the page's own wording and content. Its document's page part is
 * `{"phrases": {key: text}, "urls": {name: address}, "timezone": "<the configured time zone>", "formKey": "<the admin
 * form key>", "data": {…}}`: the island formats every date in the admin's locale and the configured time zone, and
 * sends the form key with every write. The stylesheet the pages share is linked by their layout handle, so the
 * island names none of its own.
 *
 * @phpstan-import-type JsonObject from IslandInterface
 */
class AdminPage implements IslandInterface
{
    /**
     * @param PagePhrasesInterface $phrases
     * @param PageContentInterface $content
     * @param TimezoneInterface $timezone
     * @param FormKey $formKey
     * @param string $name The island's name, `cookie-consent-<page>`
     * @param string $entry The file id of the page's entry module
     * @param string $rootClass The root's own classes
     */
    public function __construct(
        private readonly PagePhrasesInterface $phrases,
        private readonly PageContentInterface $content,
        private readonly TimezoneInterface $timezone,
        private readonly FormKey $formKey,
        private readonly string $name = '',
        private readonly string $entry = '',
        private readonly string $rootClass = 'cookie-consent-page'
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getRootClass(): string
    {
        return $this->rootClass;
    }

    /**
     * @inheritDoc
     */
    public function getEntry(): string
    {
        return $this->entry;
    }

    /**
     * @inheritDoc
     */
    public function getImports(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getStyles(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     *
     * @throws \Magento\Framework\Exception\LocalizedException When no form key can be made
     */
    public function getConfig(): array
    {
        $phrases = $this->phrases->getPhrases();
        $urls = $this->content->getUrls();
        $data = $this->content->getData();

        return [
            'phrases' => $phrases === [] ? (object) [] : $phrases,
            'urls' => $urls === [] ? (object) [] : $urls,
            'timezone' => $this->timezone->getConfigTimezone(),
            'formKey' => $this->formKey->getFormKey(),
            'data' => $data === [] ? (object) [] : $data,
        ];
    }

    /**
     * @inheritDoc
     */
    public function getLoadingText(): string
    {
        return $this->content->getLoadingText();
    }

    /**
     * @inheritDoc
     */
    public function getFailedText(): string
    {
        return $this->content->getFailedText();
    }
}
