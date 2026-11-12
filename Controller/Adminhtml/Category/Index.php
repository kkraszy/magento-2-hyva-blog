<?php
declare(strict_types=1);

namespace Kkkonrad\Blog\Controller\Adminhtml\Category;

use Kkkonrad\Blog\Controller\Adminhtml\Entity;
use Magento\Framework\App\Action\HttpGetActionInterface;

class Index extends Entity implements HttpGetActionInterface
{
    public function execute()
    {
        return $this->page('Blog categories');
    }
}
