<?php
declare(strict_types=1);

namespace Kkkonrad\Blog\Controller\Adminhtml\Category;

use Kkkonrad\Blog\Controller\Adminhtml\Entity;
use Magento\Framework\App\Action\HttpGetActionInterface;

/** New and edit in one: no `id` is a new one. The form block reads the row itself. */
class Edit extends Entity implements HttpGetActionInterface
{
    public function execute()
    {
        return $this->page($this->getRequest()->getParam('id') ? 'Edit' : 'New');
    }
}
