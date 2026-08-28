<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Controller\Adminhtml\Guide;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use TVTCommerce\SizeGuide\Model\Guide\GuideFactory;

class Edit extends Action
{
    public const ADMIN_RESOURCE = 'TVTCommerce_SizeGuide::guide';

    public function __construct(
        Context $context,
        private readonly PageFactory $resultPageFactory,
        private readonly Registry $coreRegistry,
        private readonly GuideFactory $guideFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        $id = (int) $this->getRequest()->getParam('guide_id');
        $model = $this->guideFactory->create();

        if ($id) {
            $model->load($id);
            if (!$model->getId()) {
                $this->messageManager->addErrorMessage(__('This size guide no longer exists.'));
                $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

                return $resultRedirect->setPath('*/*/');
            }
        }

        $this->coreRegistry->register('tvt_sizeguide_guide', $model);

        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('TVTCommerce_SizeGuide::guide');
        $resultPage->getConfig()->getTitle()->prepend(__('Size Guides'));
        $resultPage->getConfig()->getTitle()->prepend(
            $model->getId() ? $model->getData('title') : __('New Size Guide')
        );

        return $resultPage;
    }
}
