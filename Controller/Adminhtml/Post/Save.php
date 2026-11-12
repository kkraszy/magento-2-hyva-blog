<?php
declare(strict_types=1);

namespace Kkkonrad\Blog\Controller\Adminhtml\Post;

use Kkkonrad\Blog\Controller\Adminhtml\Entity;
use Kkkonrad\Blog\Model\Blog;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Filesystem;
use Magento\Framework\Filter\TranslitUrl;
use Magento\MediaStorage\Model\File\UploaderFactory;

class Save extends Entity implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        ResourceConnection $resource,
        TypeListInterface $cacheTypeList,
        TranslitUrl $translit,
        private readonly UploaderFactory $uploaders,
        private readonly Filesystem $filesystem
    ) {
        parent::__construct($context, $resource, $cacheTypeList, $translit);
    }

    public function execute()
    {
        $post = $this->getRequest()->getPostValue();
        $id = (int)($post['post_id'] ?? 0);
        $date = \DateTime::createFromFormat('!Y-m-d', (string)($post['published_at'] ?? ''));
        $tags = array_unique(array_filter(array_map('trim', explode(',', (string)($post['tags'] ?? ''))), 'strlen'));

        $row = [
            'title' => trim((string)($post['title'] ?? '')),
            'url_key' => (string)($post['url_key'] ?? ''),
            'category_id' => (int)($post['category_id'] ?? 0) ?: null,
            'author' => trim((string)($post['author'] ?? '')) ?: null,
            'tags' => $tags ? implode(', ', $tags) : null,
            'excerpt' => trim(strip_tags((string)($post['excerpt'] ?? ''))) ?: null,
            'content' => (string)($post['content'] ?? ''),
            'meta_title' => trim((string)($post['meta_title'] ?? '')) ?: null,
            'meta_description' => trim((string)($post['meta_description'] ?? '')) ?: null,
            'is_active' => (int)!empty($post['is_active']),
            'published_at' => ($date ?: new \DateTime())->format('Y-m-d H:i:s'),
        ];
        if ($row['title'] === '') {
            $this->messageManager->addErrorMessage(__('Title is required.'));
            return $this->back($id);
        }

        try {
            $image = $this->upload();
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('Image not saved: %1', $e->getMessage()));
            $image = null;
        }
        if ($image) {
            $row['image'] = $image;
        } elseif (!empty($post['image']['delete'])) {
            $row['image'] = null;
        }

        $saved = $this->write($id, $row);
        if ($saved) {
            $this->messageManager->addSuccessMessage(__('Saved.'));
        }
        return $this->back($saved ?? $id);
    }

    /** Path under pub/media, or null when nothing was uploaded. */
    private function upload(): ?string
    {
        $file = $this->getRequest()->getFiles('image');
        if (empty($file['name'])) {
            return null;
        }
        $uploader = $this->uploaders->create(['fileId' => 'image']);
        $uploader->setAllowedExtensions(['jpg', 'jpeg', 'png', 'webp', 'gif']);
        $uploader->setAllowRenameFiles(true);
        $uploader->setFilesDispersion(false);
        $result = $uploader->save(
            $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA)->getAbsolutePath(Blog::MEDIA_DIR)
        );
        return Blog::MEDIA_DIR . '/' . $result['file'];
    }
}
