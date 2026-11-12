<?php
/**
 * Classic widget form, like ProductLabels: the stock Widget\Form\Container
 * around it (edit layout) gives Back / Delete / Save.
 */

declare(strict_types=1);

namespace Kkkonrad\Blog\Block\Adminhtml;

use Kkkonrad\Blog\Model\Blog;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Cms\Model\Wysiwyg\Config as WysiwygConfig;
use Magento\Config\Model\Config\Source\Yesno;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;

class PostForm extends Generic
{
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        private readonly Blog $blog,
        private readonly Yesno $yesno,
        private readonly WysiwygConfig $wysiwyg,
        array $data = []
    ) {
        parent::__construct($context, $registry, $formFactory, $data);
    }

    protected function _prepareForm()
    {
        $id = (int)$this->getRequest()->getParam('id');
        $row = $id ? $this->blog->row('post', $id) : [];

        $form = $this->_formFactory->create(['data' => [
            'id' => 'edit_form',
            'action' => $this->getUrl('*/*/save'),
            'method' => 'post',
            'enctype' => 'multipart/form-data',
            'use_container' => true,
        ]]);
        $form->setHtmlIdPrefix('post_');

        $main = $form->addFieldset('main', ['legend' => __('Post')]);
        if ($row) {
            $main->addField('post_id', 'hidden', ['name' => 'post_id']);
        }
        $main->addField('title', 'text', ['name' => 'title', 'label' => __('Title'), 'required' => true]);
        $main->addField('is_active', 'select', [
            'name' => 'is_active', 'label' => __('Published'), 'values' => $this->yesno->toOptionArray(),
        ]);
        $main->addField('published_at', 'date', [
            'name' => 'published_at', 'label' => __('Publish date'), 'date_format' => 'yyyy-MM-dd',
            'note' => __('Newest first on the blog. A future date hides the post until then.'),
        ]);
        $categories = [['value' => '', 'label' => __('-- None --')]];
        foreach ($this->blog->categories() as $category) {
            $categories[] = ['value' => $category['category_id'], 'label' => $category['title']];
        }
        $main->addField('category_id', 'select', ['name' => 'category_id', 'label' => __('Category'), 'values' => $categories]);
        $main->addField('author', 'text', ['name' => 'author', 'label' => __('Author')]);
        $main->addField('tags', 'text', ['name' => 'tags', 'label' => __('Tags'), 'note' => __('Comma-separated.')]);
        $main->addField('image', 'image', [
            'name' => 'image', 'label' => __('Featured image'),
            'note' => __('Landscape, at least 1600 px wide. JPG, PNG or WebP.'),
        ]);
        $main->addField('excerpt', 'textarea', [
            'name' => 'excerpt', 'label' => __('Excerpt'), 'style' => 'height:5em',
            'note' => __('Plain text, shown on cards and under the title. Also the default meta description.'),
        ]);
        $main->addField('content', 'editor', [
            'name' => 'content', 'label' => __('Content'), 'wysiwyg' => true, 'style' => 'height:36em',
            'config' => $this->wysiwyg->getConfig(['add_variables' => false, 'add_widgets' => true]),
        ]);

        $seo = $form->addFieldset('seo', ['legend' => __('Search engines'), 'collapsable' => true]);
        $seo->addField('url_key', 'text', [
            'name' => 'url_key', 'label' => __('URL key'), 'note' => __('Empty = from the title.'),
        ]);
        $seo->addField('meta_title', 'text', ['name' => 'meta_title', 'label' => __('Meta title')]);
        $seo->addField('meta_description', 'textarea', [
            'name' => 'meta_description', 'label' => __('Meta description'), 'style' => 'height:4em',
        ]);

        if ($row) {
            $row['published_at'] = substr((string)$row['published_at'], 0, 10);
        }
        $form->setValues($row + ['is_active' => 1, 'published_at' => date('Y-m-d')]);
        $this->setForm($form);
        return parent::_prepareForm();
    }
}
