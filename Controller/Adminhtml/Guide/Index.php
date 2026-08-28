<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Controller\Adminhtml\Guide;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

/**
 * Renders the size guides grid (view/adminhtml/ui_component/tvt_sizeguide_guide_listing.xml).
 */
class Index extends Action
{
    public const ADMIN_RESOURCE = 'TVTCommerce_SizeGuide::guide';

    public function __construct(
        Context $context,
        private readonly PageFactory $resultPageFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): Page
    {
        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('TVTCommerce_SizeGuide::guide');
        $resultPage->getConfig()->getTitle()->prepend(__('Size Guides'));

        return $resultPage;
    }
}
