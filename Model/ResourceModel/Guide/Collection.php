<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Model\ResourceModel\Guide;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use TVTCommerce\SizeGuide\Model\Guide\Guide as GuideModel;
use TVTCommerce\SizeGuide\Model\ResourceModel\Guide as GuideResource;

/**
 * Real collection (real Guide model items) — used by Controller\Adminhtml\Guide\MassDelete
 * and anywhere else the module needs actual Guide model instances. The admin grid does NOT
 * use this class; it uses the dedicated Grid\Collection sibling instead (see that class for
 * why — same 3-layer fix as TVTCommerce_AdminAuditLog / TVTCommerce_TopBar).
 */
class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(GuideModel::class, GuideResource::class);
    }
}
