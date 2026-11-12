<?php
/**
 * Shared by the post and category admin pages. Which one is taken from the
 * controller name (post / category), so each concrete controller is empty.
 */

declare(strict_types=1);

namespace Kkkonrad\Blog\Controller\Adminhtml;

use Kkkonrad\Blog\Model\Blog;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Filter\TranslitUrl;

abstract class Entity extends Action
{
    public const ADMIN_RESOURCE = 'Kkkonrad_Blog::blog';

    public function __construct(
        Context $context,
        protected readonly ResourceConnection $resource,
        private readonly TypeListInterface $cacheTypeList,
        private readonly TranslitUrl $translit
    ) {
        parent::__construct($context);
    }

    protected function entity(): string
    {
        return $this->getRequest()->getControllerName() === 'category' ? 'category' : 'post';
    }

    protected function table(): string
    {
        return $this->resource->getTableName(Blog::TABLES[$this->entity()]);
    }

    protected function idField(): string
    {
        return $this->entity() . '_id';
    }

    protected function page(string $title): ResultInterface
    {
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu($this->entity() === 'post' ? 'Kkkonrad_Blog::posts' : 'Kkkonrad_Blog::categories');
        $page->getConfig()->getTitle()->prepend(__($title));
        return $page;
    }

    /** Insert or update; null when the URL key is taken (message already added). */
    protected function write(int $id, array $row): ?int
    {
        $row['url_key'] = $this->translit->filter(trim((string)($row['url_key'] ?: $row['title'])));
        $connection = $this->resource->getConnection();
        try {
            if ($id) {
                $connection->update($this->table(), $row, [$this->idField() . ' = ?' => $id]);
            } else {
                $connection->insert($this->table(), $row);
                $id = (int)$connection->lastInsertId($this->table());
            }
        } catch (\Zend_Db_Statement_Exception | AlreadyExistsException $e) {
            if (!str_contains($e->getMessage(), 'Duplicate')) {
                throw $e;
            }
            $this->messageManager->addErrorMessage(__('URL key "%1" is already used.', $row['url_key']));
            return null;
        }
        $this->cleanCache();
        return $id;
    }

    protected function cleanCache(): void
    {
        // ponytail: whole page cache; blog pages carry no cache tags yet
        $this->cacheTypeList->cleanType('full_page');
    }

    protected function back(int $id): ResultInterface
    {
        $redirect = $this->resultRedirectFactory->create();
        return $this->getRequest()->getParam('back') || !$id
            ? $redirect->setPath('*/*/edit', $id ? ['id' => $id] : [])
            : $redirect->setPath('*/*/');
    }
}
