<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Controller\Adminhtml\Guide;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use TVTCommerce\SizeGuide\Model\Guide\GuideFactory;

class Delete extends Action
{
    public const ADMIN_RESOURCE = 'TVTCommerce_SizeGuide::guide_delete';

    public function __construct(
        Context $context,
        private readonly GuideFactory $guideFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): Redirect
    {
        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $id = (int) $this->getRequest()->getParam('guide_id');

        if (!$id) {
            $this->messageManager->addErrorMessage(__('We can\'t find a size guide to delete.'));

            return $resultRedirect->setPath('*/*/');
        }

        try {
            $model = $this->guideFactory->create();
            $model->load($id);

            if (!$model->getId()) {
                $this->messageManager->addErrorMessage(__('This size guide no longer exists.'));

                return $resultRedirect->setPath('*/*/');
            }

            // The tvt_sizeguide_category link rows for this guide are removed automatically by
            // the ON DELETE CASCADE foreign key (etc/db_schema.xml) — no explicit cleanup here.
            $model->delete();
            $this->messageManager->addSuccessMessage(__('You deleted the size guide.'));

            return $resultRedirect->setPath('*/*/');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $resultRedirect->setPath('*/*/edit', ['guide_id' => $id]);
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage(
                $e,
                __('Something went wrong while deleting the size guide.')
            );

            return $resultRedirect->setPath('*/*/edit', ['guide_id' => $id]);
        }
    }
}
