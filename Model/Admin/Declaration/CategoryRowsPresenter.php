<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\CategoryEditorRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryTextInterface;

/**
 * The categories as the Declaration page's island reads them, one plain row each, in the order given
 *
 * A row is `{"code", "essential", "offered", "sortOrder", "namePhrase", "descriptionPhrase", "defaultText",
 * "storeText", "ownText", "fallback", "trackers", "rules"}`; a text is `{"name", "description"}` or null when none is
 * typed. Texts are plain text: the island renders them as text.
 *
 * @phpstan-type Text array{name: string, description: string}
 * @phpstan-type Row array{code: string, essential: bool, offered: bool, sortOrder: int, namePhrase: string,
 *     descriptionPhrase: string, defaultText: Text|null, storeText: Text|null, ownText: bool, fallback: Text,
 *     trackers: int, rules: int}
 */
class CategoryRowsPresenter
{
    /**
     * The rows
     *
     * @param list<CategoryEditorRowInterface> $rows
     * @return list<Row>
     */
    public function present(array $rows): array
    {
        return array_map(
            fn (CategoryEditorRowInterface $row): array => [
                'code' => $row->getCode(),
                'essential' => $row->isEssential(),
                'offered' => $row->isOffered(),
                'sortOrder' => $row->getSortOrder(),
                'namePhrase' => $row->getNamePhrase(),
                'descriptionPhrase' => $row->getDescriptionPhrase(),
                'defaultText' => $this->text($row->getDefaultText()),
                'storeText' => $this->text($row->getStoreText()),
                'ownText' => $row->hasOwnText(),
                'fallback' => ['name' => $row->getFallbackName(), 'description' => $row->getFallbackDescription()],
                'trackers' => $row->getTrackerCount(),
                'rules' => $row->getRuleCount(),
            ],
            $rows
        );
    }

    /**
     * A typed text, or null for none
     *
     * @param CategoryTextInterface|null $text
     * @return Text|null
     */
    private function text(?CategoryTextInterface $text): ?array
    {
        return $text === null ? null : ['name' => $text->getName(), 'description' => $text->getDescription()];
    }
}
