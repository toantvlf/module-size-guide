<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Guide extends AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('tvt_sizeguide', 'guide_id');
    }
}
