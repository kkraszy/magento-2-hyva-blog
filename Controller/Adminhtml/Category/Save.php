<?php
declare(strict_types=1);

namespace Kkkonrad\Blog\Controller\Adminhtml\Category;

use Kkkonrad\Blog\Controller\Adminhtml\Entity;
use Magento\Framework\App\Action\HttpPostActionInterface;

class Save extends Entity implements HttpPostActionInterface
{
    public function execute()
    {
        $post = $this->getRequest()->getPostValue();
        $id = (int)($post['category_id'] ?? 0);
        $row = [
            'title' => trim((string)($post['title'] ?? '')),
            'url_key' => (string)($post['url_key'] ?? ''),
            'description' => trim((string)($post['description'] ?? '')) ?: null,
            'meta_title' => trim((string)($post['meta_title'] ?? '')) ?: null,
            'meta_description' => trim((string)($post['meta_description'] ?? '')) ?: null,
            'sort_order' => (int)($post['sort_order'] ?? 0),
        ];
        if ($row['title'] === '') {
            $this->messageManager->addErrorMessage(__('Title is required.'));
            return $this->back($id);
        }
        $saved = $this->write($id, $row);
        if ($saved) {
            $this->messageManager->addSuccessMessage(__('Saved.'));
        }
        return $this->back($saved ?? $id);
    }
}
