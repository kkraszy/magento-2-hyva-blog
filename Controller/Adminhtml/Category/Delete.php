<?php
declare(strict_types=1);

namespace Kkkonrad\Blog\Controller\Adminhtml\Category;

use Kkkonrad\Blog\Controller\Adminhtml\Entity;
use Magento\Framework\App\Action\HttpPostActionInterface;

/** Posts of a deleted category stay, uncategorised (foreign key SET NULL). */
class Delete extends Entity implements HttpPostActionInterface
{
    public function execute()
    {
        $this->resource->getConnection()->delete(
            $this->table(),
            [$this->idField() . ' = ?' => (int)$this->getRequest()->getParam('id')]
        );
        $this->cleanCache();
        $this->messageManager->addSuccessMessage(__('Deleted.'));
        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
