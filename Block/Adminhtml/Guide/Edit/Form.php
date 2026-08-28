<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Block\Adminhtml\Guide\Edit;

use Magento\Backend\Block\Widget\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Cms\Model\Wysiwyg\Config as WysiwygConfig;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;
use TVTCommerce\SizeGuide\Model\CategoryAssignment\GuideCategoryStore;
use TVTCommerce\SizeGuide\Model\Guide\Guide;
use TVTCommerce\SizeGuide\Model\Source\CategoryOptions;
use TVTCommerce\SizeGuide\Model\Source\Status as StatusSource;

class Form extends Generic
{
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        private readonly StatusSource $statusSource,
        private readonly WysiwygConfig $wysiwygConfig,
        private readonly CategoryOptions $categoryOptions,
        private readonly GuideCategoryStore $guideCategoryStore,
        array $data = []
    ) {
        parent::__construct($context, $registry, $formFactory, $data);
    }

    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('tvt_sizeguide_guide_form');
    }

    protected function _prepareForm(): static
    {
        /** @var Guide $model */
        $model = $this->_coreRegistry->registry('tvt_sizeguide_guide');

        $form = $this->_formFactory->create([
            'data' => [
                'id' => 'edit_form',
                'action' => $this->getUrl('*/*/save', ['_current' => true]),
                'method' => 'post',
            ],
        ]);
        // Magento\Framework\Data\Form::toHtml() only emits the actual <form> tag when this is
        // true (default is false/unset) — nothing in Generic/Widget\Form/Form\Container sets it
        // for you. Without it, the fields render as bare fieldsets with no wrapping <form id=
        // "edit_form">, so the Save/Delete buttons (which target #edit_form by that id) find
        // nothing to submit and silently do nothing. Caught live: the grid stayed empty because
        // every "New Size Guide" save was a no-op, not because no one had added one yet.
        $form->setUseContainer(true);

        $this->addContentFieldset($form, $model);
        $this->addCategoriesFieldset($form, $model);

        $formData = $model->getData();
        if ($model->getId()) {
            $formData['category_ids'] = $this->guideCategoryStore->fetchCategoryIds((int) $model->getId());
        }
        $form->setValues($formData);
        $this->setForm($form);

        return parent::_prepareForm();
    }

    private function addContentFieldset(\Magento\Framework\Data\Form $form, Guide $model): void
    {
        $fieldset = $form->addFieldset('base_fieldset', ['legend' => __('Size Guide Information')]);

        if ($model->getId()) {
            $fieldset->addField('guide_id', 'hidden', ['name' => 'guide_id']);
        }

        $fieldset->addField('title', 'text', [
            'name' => 'title',
            'label' => __('Title'),
            'title' => __('Title'),
            'required' => true,
            'note' => __('Shown in the grid and as the modal window title on the storefront.'),
        ]);

        // Same WYSIWYG element CMS pages/blocks use (Magento\Framework\Data\Form\Element\Editor +
        // Magento\Cms\Model\Wysiwyg\Config) — Content is trusted rich HTML rendered as-is inside
        // the storefront modal (see Block/Product/SizeGuideLink.php, README.md "Trust model" for
        // why this is intentional and matches CMS block content).
        $fieldset->addField('content', 'editor', [
            'name' => 'content',
            'label' => __('Content'),
            'title' => __('Content'),
            'note' => __('E.g. a size conversion table. Rendered inside the storefront modal exactly as written here.'),
            'style' => 'height:300px;',
            'config' => $this->wysiwygConfig->getConfig(),
        ]);

        $fieldset->addField('is_active', 'select', [
            'name' => 'is_active',
            'label' => __('Status'),
            'title' => __('Status'),
            'values' => $this->statusSource->toOptionArray(),
            'value' => $model->getId() ? $model->getData('is_active') : 1,
            'note' => __('Inactive guides never show on the storefront even if assigned to a category below.'),
        ]);
    }

    private function addCategoriesFieldset(\Magento\Framework\Data\Form $form, Guide $model): void
    {
        $fieldset = $form->addFieldset('categories_fieldset', ['legend' => __('Category Assignment')]);

        $fieldset->addField('category_ids', 'multiselect', [
            'name' => 'category_ids[]',
            'label' => __('Categories'),
            'title' => __('Categories'),
            'values' => $this->categoryOptions->toOptionArray(),
            'note' => __(
                'This guide shows on the product page for every product assigned to any of the '
                . 'selected categories. Leave every option unchecked to show this guide nowhere.'
            ),
        ]);
    }
}
