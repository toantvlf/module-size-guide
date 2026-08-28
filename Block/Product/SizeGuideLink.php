<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Block\Product;

use Magento\Catalog\Model\Product;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use TVTCommerce\SizeGuide\Model\CategoryAssignment\GuideCategoryStore;
use TVTCommerce\SizeGuide\Model\Config;
use TVTCommerce\SizeGuide\Model\Guide\Guide as GuideModel;
use TVTCommerce\SizeGuide\Model\Guide\GuideFactory;
use TVTCommerce\SizeGuide\Model\Resolver\CategoryGuideResolver;

/**
 * Renders the "Size Guide" link near the product options (see
 * view/frontend/layout/catalog_product_view.xml, which places this block as a child of
 * Magento\Catalog\Block\Product\View's "product.info.options.wrapper", right after
 * "product.info.options" — that wrapper's template (Magento_Catalog::product/view/options/
 * wrapper.phtml) calls $block->getChildHtml('', true), rendering every child block it has, so no
 * further layout wiring is needed for this block's HTML to actually appear on the page).
 *
 * Renders nothing at all (see _toHtml()) when the module is disabled, the current product has no
 * categories, or none of its categories has an assigned active guide — same "no link at all, not
 * even a disabled one" behavior the spec calls for.
 */
class SizeGuideLink extends Template
{
    private bool $resolved = false;
    private ?GuideModel $resolvedGuide = null;

    public function __construct(
        Context $context,
        private readonly Registry $coreRegistry,
        private readonly Config $config,
        private readonly GuideCategoryStore $guideCategoryStore,
        private readonly CategoryGuideResolver $categoryGuideResolver,
        private readonly GuideFactory $guideFactory,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * The single active guide (if any) that applies to the current product, resolved once per
     * block instance and memoized — getGuide() is called both by _toHtml() (to decide whether to
     * render at all) and by the template (to read title/content), and must not re-run the
     * DB lookups on every call.
     */
    public function getGuide(): ?GuideModel
    {
        if ($this->resolved) {
            return $this->resolvedGuide;
        }
        $this->resolved = true;

        if (!$this->config->isEnabled()) {
            return null;
        }

        $product = $this->coreRegistry->registry('product');
        if (!$product instanceof Product) {
            return null;
        }

        $categoryIds = array_map('intval', $product->getCategoryIds());
        if ($categoryIds === []) {
            return null;
        }

        $guideId = $this->categoryGuideResolver->resolve($categoryIds, $this->guideCategoryStore->fetchGuideCategoryMap());
        if ($guideId === null) {
            return null;
        }

        $guide = $this->guideFactory->create();
        $guide->load($guideId);
        // Re-check is_active here too: fetchGuideCategoryMap() already includes it in the data
        // CategoryGuideResolver bases its decision on, but a defensive re-check costs nothing and
        // protects against the guide being deactivated between the two calls.
        if (!$guide->getId() || !$guide->getData('is_active')) {
            return null;
        }

        $this->resolvedGuide = $guide;

        return $guide;
    }

    /**
     * @inheritDoc
     */
    protected function _toHtml(): string
    {
        return $this->getGuide() !== null ? parent::_toHtml() : '';
    }
}
