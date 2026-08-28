<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Controller\Adminhtml\Guide;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use TVTCommerce\SizeGuide\Model\CategoryAssignment\GuideCategoryStore;
use TVTCommerce\SizeGuide\Model\Guide\GuideFactory;

class Save extends Action
{
    public const ADMIN_RESOURCE = 'TVTCommerce_SizeGuide::guide_save';

    public function __construct(
        Context $context,
        private readonly GuideFactory $guideFactory,
        private readonly GuideCategoryStore $guideCategoryStore
    ) {
        parent::__construct($context);
    }

    public function execute(): Redirect
    {
        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $data = $this->getRequest()->getPostValue();

        if (!$data) {
            return $resultRedirect->setPath('*/*/');
        }

        $id = (int) $this->getRequest()->getParam('guide_id');
        $model = $this->guideFactory->create();

        if ($id) {
            $model->load($id);
            if (!$model->getId()) {
                $this->messageManager->addErrorMessage(__('This size guide no longer exists.'));

                return $resultRedirect->setPath('*/*/');
            }
        }

        try {
            $data = $this->validateAndNormalize($data);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            $this->_getSession()->setFormData($data);

            return $resultRedirect->setPath('*/*/edit', ['guide_id' => $id]);
        }

        $categoryIds = $this->extractCategoryIds($data);
        unset($data['category_ids']);

        $model->setData($data);
        if ($id) {
            $model->setId($id);
        } else {
            $model->unsetData('guide_id');
        }

        try {
            $model->save();
            $this->guideCategoryStore->saveCategoryIds((int) $model->getId(), $categoryIds);
            $this->messageManager->addSuccessMessage(__('You saved the size guide.'));

            if ($this->getRequest()->getParam('back')) {
                return $resultRedirect->setPath('*/*/edit', ['guide_id' => $model->getId()]);
            }

            return $resultRedirect->setPath('*/*/');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, __('Something went wrong while saving the size guide.'));
        }

        $this->_getSession()->setFormData($data);

        return $resultRedirect->setPath('*/*/edit', ['guide_id' => $id]);
    }

    /**
     * @throws LocalizedException When Title is blank — the only required field.
     */
    private function validateAndNormalize(array $data): array
    {
        $data['title'] = trim((string) ($data['title'] ?? ''));
        if ($data['title'] === '') {
            throw new LocalizedException(__('Title is required.'));
        }

        $data['content'] = (string) ($data['content'] ?? '');
        $data['is_active'] = !empty($data['is_active']) ? 1 : 0;

        return $data;
    }

    /** @return int[] */
    private function extractCategoryIds(array $data): array
    {
        $categoryIds = $data['category_ids'] ?? [];

        return is_array($categoryIds) ? array_map('intval', $categoryIds) : [];
    }
}
