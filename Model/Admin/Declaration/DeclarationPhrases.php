<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\ViewModel\Admin\PagePhrasesInterface;
use Magento\Framework\Phrase;

/**
 * The Declaration island's wording, translated when read
 *
 * Exactly the keys the island asks for: its own, and one per reason a category write can be refused for
 * (`declaration.refused.<reason>`, from the refusal phrases). A text that depends on a count has a key per plural form
 * (`.one`, `.other`); a translation adds the forms its language needs. `%1` … `%n` are filled by the island.
 */
class DeclarationPhrases implements PagePhrasesInterface
{
    /**
     * @param CategoryRefusalPhrases $refusals
     */
    public function __construct(private readonly CategoryRefusalPhrases $refusals)
    {
    }

    /**
     * @inheritDoc
     */
    public function getPhrases(): array
    {
        $phrases = [
            'declaration.categories.add' => __('Add category'),
            'declaration.category.alwaysOn' => __('Always on'),
            'declaration.category.close' => __('Close'),
            'declaration.category.code' => __('Code: %1'),
            'declaration.category.delete' => __('Delete category'),
            'declaration.category.description' => __('Description'),
            'declaration.category.descriptionLong' => __(
                'A long description is hard to read in the cookie settings. Under %1 characters reads best.'
            ),
            'declaration.category.descriptionRequired' => __(
                'Enter a description. Visitors read it in the cookie settings.'
            ),
            'declaration.category.descriptionTooLong' => __('Keep the description to %1 characters at most.'),
            'declaration.category.done' => __('Done'),
            'declaration.category.edit' => __('Edit'),
            'declaration.category.inUse' => __(
                'Trackers or rules still use this category: %1. Give them another category before you delete it.'
            ),
            'declaration.category.moveDown' => __('Move %1 down'),
            'declaration.category.moveUp' => __('Move %1 up'),
            'declaration.category.name' => __('Name'),
            'declaration.category.nameRequired' => __('Enter a name. Visitors see it in the cookie settings.'),
            'declaration.category.nameTooLong' => __('Keep the name to %1 characters at most.'),
            'declaration.category.newCode' => __('Code: %1. It is fixed once the category is saved.'),
            'declaration.category.notOffered' => __('Not offered'),
            'declaration.category.offer' => __('Offer %1'),
            'declaration.category.offered' => __('Offered'),
            'declaration.category.rules.one' => __('%1 blocking rule'),
            'declaration.category.rules.other' => __('%1 blocking rules'),
            'declaration.category.saving' => __('Saving…'),
            'declaration.category.showThem' => __('Show them'),
            'declaration.category.showsDefault' => __('Shows the %1 text'),
            'declaration.category.storeEmpty' => __('Empty: %1 shows the default text.'),
            'declaration.category.trackers.one' => __('%1 tracker'),
            'declaration.category.trackers.other' => __('%1 trackers'),
            'declaration.category.untitled' => __('Untitled'),
            'declaration.confirm.add' => __(
                'Add “%1”? Every visitor is asked again, also those who already chose.'
            ),
            'declaration.confirm.askAgain' => __('Ask everyone again'),
            'declaration.confirm.cancel' => __('Cancel'),
            'declaration.confirm.deleteIt' => __('Delete'),
            'declaration.confirm.deleteNotOffered' => __(
                'Delete “%1”? It is not offered, so nobody is asked again.'
            ),
            'declaration.confirm.deleteOffered' => __(
                'Delete “%1”? Every visitor is asked again, also those who already chose.'
            ),
            'declaration.confirm.offerOff' => __(
                'Stop offering “%1”? Every visitor is asked again, also those who already chose.'
            ),
            'declaration.confirm.offerOn' => __(
                'Offer “%1” to visitors? Every visitor is asked again, also those who already chose.'
            ),
            'declaration.dismiss' => __('Dismiss'),
            'declaration.done.added' => __('“%1” was added. Every visitor is asked again under revision %2.'),
            'declaration.done.deleted' => __('The category was deleted.'),
            'declaration.done.deletedAsked' => __(
                'The category was deleted. Every visitor is asked again under revision %1.'
            ),
            'declaration.done.notOffered' => __(
                '“%1” is no longer offered. Every visitor is asked again under revision %2.'
            ),
            'declaration.done.offered' => __(
                '“%1” is offered now. Every visitor is asked again under revision %2.'
            ),
            'declaration.done.texts' => __('The texts of “%1” were saved. The storefront shows them at once.'),
            'declaration.failed.order' => __(
                'The new order could not be saved, so the categories are back in their saved order.'
            ),
            'declaration.failed.text' => __('The storefront keeps showing the last saved version.'),
            'declaration.failed.title' => __('The declaration could not be loaded'),
            'declaration.failed.write' => __('The change could not be saved. The list shows what is stored.'),
            'declaration.lang.default' => __('Default · %1'),
            'declaration.lang.defaultLine' => __('%1 is the default: every store view without its own text shows it.'),
            'declaration.lang.label' => __('Texts for'),
            'declaration.lang.store' => __('Store view · %1'),
            'declaration.lang.storeLine' => __('%1 (%2). A text left empty shows the %3 one.'),
            'declaration.loading' => __('Loading the categories…'),
            'declaration.preview.alwaysOn' => __('Always on'),
            'declaration.preview.count' => __('· %1'),
            'declaration.preview.label' => __('In the cookie settings'),
            'declaration.preview.note' => __(
                "The same categories, in this order, head the declaration widget's tables on your cookie policy page."
            ),
            'declaration.preview.title' => __('Cookie settings'),
            'declaration.retry' => __('Try again'),
            'declaration.revision.number' => __('Revision %1'),
            'declaration.revision.since' => __('Revision %1, since %2'),
            'declaration.storefront' => __('View on the storefront'),
            'declaration.tabs.categories' => __('Categories'),
            'declaration.tabs.label' => __('Declaration'),
            'declaration.tabs.trackers' => __('Trackers'),
            'page.failure.expired' => __('Your admin session has ended. Reload the page and sign in again.'),
            'page.failure.forbidden' => __('Your role does not allow this.'),
        ];
        foreach ($this->refusals->phrases() as $reason => $phrase) {
            $phrases[CategoryRefusalPhrases::KEY_PREFIX . $reason] = $phrase;
        }
        ksort($phrases, SORT_STRING);

        return array_map(static fn (Phrase $phrase): string => $phrase->render(), $phrases);
    }
}
