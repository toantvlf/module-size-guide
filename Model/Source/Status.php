<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Shared between the grid's Status column and the Edit form's Status field so both
 * always show the same labels for the same underlying is_active 1/0 value.
 */
class Status implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => '1', 'label' => __('Active')],
            ['value' => '0', 'label' => __('Inactive')],
        ];
    }
}
