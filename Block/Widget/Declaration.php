<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Block\Widget;

use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Block\PolicyTemplate;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Hryvinskyi\CookieConsent\ViewModel\Declaration as DeclarationViewModel;
use Magento\Framework\View\Element\Template\Context;
use Magento\Widget\Block\BlockInterface;

/**
 * The cookie declaration widget: the store's categories with their trackers, and the card where the visitor sees and
 * changes their own choice
 *
 * A thin block. It hands its template the declaration's view model, and prints the categories through the template
 * the declaration fragment is served by, so both show the same table. Its identity is the store's policy tag, which
 * the page cache stores a content page that holds the widget by: the one clean that follows a change of the
 * declaration reaches every such page. Nothing about the visitor is printed; the card is filled in the browser.
 */
class Declaration extends PolicyTemplate implements BlockInterface
{
    private const CATEGORIES_TEMPLATE = 'Hryvinskyi_CookieConsent::declaration/list.phtml';

    /**
     * @var string
     */
    protected $_template = 'Hryvinskyi_CookieConsent::widget/declaration.phtml';

    /**
     * @param Context $context
     * @param PolicyCacheTagInterface $policyCacheTag
     * @param CurrentStoreInterface $currentStore
     * @param DeclarationViewModel $declaration
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        PolicyCacheTagInterface $policyCacheTag,
        CurrentStoreInterface $currentStore,
        private readonly DeclarationViewModel $declaration,
        array $data = []
    ) {
        parent::__construct($context, $policyCacheTag, $currentStore, array_merge($data, [
            'declaration' => $declaration,
        ]));
    }

    /**
     * The categories of the declaration, as the fragment prints them
     *
     * Every active category with its name, its description and its tracker table: the declaration fragment's
     * markup, with the description printed as well.
     *
     * @return string
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function categoriesHtml(): string
    {
        return $this->getLayout()->createBlock(PolicyTemplate::class, '', ['data' => [
            'template' => self::CATEGORIES_TEMPLATE,
            'declaration' => $this->declaration,
            'describe' => true,
        ]])->toHtml();
    }
}
