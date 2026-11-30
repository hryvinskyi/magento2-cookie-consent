<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Block\Adminhtml\System\Config\Field;

use Hryvinskyi\CookieConsent\Model\Config\Source\UnlistedOptionLabelInterface;
use Hryvinskyi\CookieConsent\Model\Config\Source\UnlistedStoredOption;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\View\Helper\SecureHtmlRenderer;

/**
 * Draws a select setting with its stored value selected even when no option lists it
 *
 * Each select that needs it is a virtual type of this renderer that names the source model wording the extra option.
 */
class KeepStoredOption extends Field
{
    /**
     * @param Context $context
     * @param UnlistedOptionLabelInterface $labels
     * @param UnlistedStoredOption $unlisted
     * @param array<string,mixed> $data
     * @param SecureHtmlRenderer|null $secureRenderer
     */
    public function __construct(
        Context $context,
        private readonly UnlistedOptionLabelInterface $labels,
        private readonly UnlistedStoredOption $unlisted,
        array $data = [],
        ?SecureHtmlRenderer $secureRenderer = null
    ) {
        parent::__construct($context, $data, $secureRenderer);
    }

    /**
     * The select, with the stored value as one more selected option when none of its options holds it
     *
     * @param AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $options = $element->getData('values');
        $element->setData(
            'values',
            $this->unlisted->keep(is_array($options) ? $options : [], $element->getData('value'), $this->labels)
        );

        return parent::_getElementHtml($element);
    }
}
