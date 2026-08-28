<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Model\Guide;

use Magento\Framework\Model\AbstractModel;
use TVTCommerce\SizeGuide\Model\ResourceModel\Guide as GuideResource;

/**
 * Data model for a single tvt_sizeguide row — backs both the admin grid/form
 * (see view/adminhtml/ui_component/tvt_sizeguide_guide_listing.xml,
 * Block/Adminhtml/Guide/Edit/Form.php) and the storefront modal (Block/Product/SizeGuideLink.php).
 */
class Guide extends AbstractModel
{
    public const CACHE_TAG = 'tvt_sizeguide';

    protected $_eventPrefix = 'tvt_sizeguide';

    protected function _construct(): void
    {
        $this->_init(GuideResource::class);
    }

    public function getIdentities(): array
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
    }
}
