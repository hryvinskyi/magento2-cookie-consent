<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Block\Adminhtml\System\Config;

use Hryvinskyi\CookieConsent\ViewModel\Admin\BannerPreview as PreviewViewModel;
use Magento\Backend\Block\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Config\Block\System\Config\Form\Fieldset;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\TemplateFactory;
use Magento\Framework\View\Helper\Js;
use Magento\Framework\View\Helper\SecureHtmlRenderer;

/**
 * The Banner fieldset of the configuration page: the live preview of the storefront banner, then the stock rows
 *
 * The preview is printed by its own template between the fieldset's legend and its rows; what it prints comes from
 * the view model. When the preview cannot be prepared (a store view's language that cannot be entered, a file that
 * cannot be resolved), the reason is logged and a one-line notice stands in its place, so the settings stay usable.
 * Everything else is the stock fieldset.
 */
class BannerPreview extends Fieldset
{
    private const TEMPLATE = 'Hryvinskyi_CookieConsent::system/config/banner-preview.phtml';

    /**
     * @param Context $context
     * @param Session $authSession
     * @param Js $jsHelper
     * @param TemplateFactory $templates
     * @param PreviewViewModel $preview
     * @param array<string,mixed> $data
     * @param SecureHtmlRenderer|null $secureRenderer
     */
    public function __construct(
        Context $context,
        Session $authSession,
        Js $jsHelper,
        private readonly TemplateFactory $templates,
        private readonly PreviewViewModel $preview,
        array $data = [],
        ?SecureHtmlRenderer $secureRenderer = null
    ) {
        parent::__construct($context, $authSession, $jsHelper, $data, $secureRenderer);
    }

    /**
     * The fieldset's comment, then the preview
     *
     * @param AbstractElement $element
     * @return string
     */
    protected function _getHeaderCommentHtml($element)
    {
        return parent::_getHeaderCommentHtml($element) . $this->previewHtml();
    }

    /**
     * The preview, or the notice that stands in for it
     *
     * @return string
     */
    private function previewHtml(): string
    {
        try {
            return $this->templates->create([
                'data' => ['template' => self::TEMPLATE, 'preview' => $this->preview],
            ])->toHtml();
        } catch (\RuntimeException | LocalizedException $e) {
            $this->_logger->error('The banner preview could not be prepared.', ['exception' => $e]);

            return '<div class="message message-warning"><div>'
                . $this->escapeHtml(__('The preview could not be drawn. The settings below work as usual.'))
                . '</div></div>';
        }
    }
}
