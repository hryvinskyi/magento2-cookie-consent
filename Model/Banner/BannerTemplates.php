<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Banner;

use Hryvinskyi\CookieConsent\Model\Text\StorefrontWordingInterface;
use Hryvinskyi\CookieConsent\ViewModel\UiTemplates;
use Magento\Framework\View\Element\TemplateFactory;

/**
 * Renders the banner's and the trigger's templates through the same block class and arguments the storefront uses
 *
 * The templates are resolved in the area of the request, so a theme's own copy of a template is not what an admin
 * preview shows; the module's templates are.
 */
class BannerTemplates implements BannerTemplatesInterface
{
    private const TEMPLATES = [
        'Hryvinskyi_CookieConsent::ui/banner.phtml',
        'Hryvinskyi_CookieConsent::ui/trigger.phtml',
    ];

    /**
     * @param TemplateFactory $blocks
     * @param UiTemplates $templates the view model the storefront's layout hands the templates
     * @param StorefrontWordingInterface $wording
     */
    public function __construct(
        private readonly TemplateFactory $blocks,
        private readonly UiTemplates $templates,
        private readonly StorefrontWordingInterface $wording
    ) {
    }

    /**
     * @inheritDoc
     */
    public function markup(int $storeId): string
    {
        return $this->wording->render($storeId, function (): string {
            $markup = '';
            foreach (self::TEMPLATES as $template) {
                $markup .= $this->blocks->create([
                    'data' => ['template' => $template, 'templates' => $this->templates],
                ])->toHtml();
            }

            return $markup;
        });
    }
}
