<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Model\Source;

use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Flat, indented list of every category (except the invisible technical root and each store's
 * own root category, level <= 1 — see Magento\Catalog\Model\ResourceModel\Category\Collection::
 * addRootLevelFilter() for the same level convention) for the Edit form's "Categories"
 * multiselect (Block/Adminhtml/Guide/Edit/Form.php). Deliberately a plain indented flat list
 * rather than a JS tree-picker component: this module has no way to verify a tree-picker's exact
 * markup/JS wiring against a real Magento instance from this repo, and a flat multiselect is the
 * same mechanism core's own Magento\Catalog\Model\Config\Source\Category uses for a comparable
 * "pick one or more categories" admin field.
 */
class CategoryOptions implements OptionSourceInterface
{
    public function __construct(
        private readonly CategoryCollectionFactory $categoryCollectionFactory
    ) {
    }

    public function toOptionArray(): array
    {
        $collection = $this->categoryCollectionFactory->create();
        $collection->addNameToResult()
            ->addFieldToFilter('level', ['gt' => 1])
            ->addOrderField('path');

        $options = [];
        foreach ($collection as $category) {
            $level = (int) $category->getData('level');
            $indent = str_repeat('— ', max(0, $level - 2));

            $options[] = [
                'value' => (string) $category->getId(),
                'label' => $indent . $category->getName(),
            ];
        }

        return $options;
    }
}
