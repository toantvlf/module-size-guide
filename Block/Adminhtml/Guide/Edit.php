<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Block\Adminhtml\Guide;

use Magento\Backend\Block\Widget\Context;
use Magento\Backend\Block\Widget\Form\Container;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Phrase;
use Magento\Framework\Registry;

class Edit extends Container
{
    private readonly AuthorizationInterface $authorization;

    public function __construct(
        Context $context,
        private readonly Registry $coreRegistry,
        array $data = []
    ) {
        $this->authorization = $context->getAuthorization();
        parent::__construct($context, $data);
    }

    protected function _construct(): void
    {
        $this->_objectId = 'guide_id';
        $this->_blockGroup = 'TVTCommerce_SizeGuide';
        $this->_controller = 'adminhtml_guide';

        parent::_construct();

        $this->buttonList->update('save', 'label', __('Save Size Guide'));
        $this->buttonList->update('delete', 'label', __('Delete Size Guide'));
        $this->buttonList->add(
            'saveandcontinue',
            [
                'label' => __('Save and Continue Edit'),
                'class' => 'save',
                'data_attribute' => [
                    'mage-init' => [
                        'button' => ['event' => 'saveAndContinueEdit', 'target' => '#edit_form'],
                    ],
                ],
            ],
            -100
        );

        // Magento 2 has no _isAllowedAction() (that was a Magento 1 Widget\Container method,
        // never ported) — the real ACL check is AuthorizationInterface::isAllowed(), available
        // via Widget\Context::getAuthorization() since this block doesn't otherwise get a
        // reference to $context after construction. Same pattern as TVTCommerce_TopBar's
        // Block\Adminhtml\Item\Edit.
        if (!$this->authorization->isAllowed('TVTCommerce_SizeGuide::guide_save')) {
            $this->buttonList->remove('save');
            $this->buttonList->remove('saveandcontinue');
        }
        if (!$this->authorization->isAllowed('TVTCommerce_SizeGuide::guide_delete')) {
            $this->buttonList->remove('delete');
        }
    }

    public function getHeaderText(): Phrase
    {
        $guide = $this->coreRegistry->registry('tvt_sizeguide_guide');

        if ($guide && $guide->getId()) {
            return __('Edit Size Guide "%1"', $this->escapeHtml((string) $guide->getData('title')));
        }

        return __('New Size Guide');
    }
}
