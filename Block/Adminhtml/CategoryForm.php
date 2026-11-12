<?php
declare(strict_types=1);

namespace Kkkonrad\Blog\Block\Adminhtml;

use Kkkonrad\Blog\Model\Blog;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;

class CategoryForm extends Generic
{
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        private readonly Blog $blog,
        array $data = []
    ) {
        parent::__construct($context, $registry, $formFactory, $data);
    }

    protected function _prepareForm()
    {
        $id = (int)$this->getRequest()->getParam('id');
        $row = $id ? $this->blog->row('category', $id) : [];

        $form = $this->_formFactory->create(['data' => [
            'id' => 'edit_form', 'action' => $this->getUrl('*/*/save'), 'method' => 'post', 'use_container' => true,
        ]]);
        $form->setHtmlIdPrefix('category_');
        $main = $form->addFieldset('main', ['legend' => __('Category')]);
        if ($row) {
            $main->addField('category_id', 'hidden', ['name' => 'category_id']);
        }
        $main->addField('title', 'text', ['name' => 'title', 'label' => __('Title'), 'required' => true]);
        $main->addField('url_key', 'text', ['name' => 'url_key', 'label' => __('URL key'), 'note' => __('Empty = from the title.')]);
        $main->addField('description', 'textarea', [
            'name' => 'description', 'label' => __('Description'), 'style' => 'height:5em',
            'note' => __('Plain text under the category heading.'),
        ]);
        $main->addField('sort_order', 'text', ['name' => 'sort_order', 'label' => __('Sort order'), 'class' => 'validate-number']);
        $main->addField('meta_title', 'text', ['name' => 'meta_title', 'label' => __('Meta title')]);
        $main->addField('meta_description', 'textarea', ['name' => 'meta_description', 'label' => __('Meta description'), 'style' => 'height:4em']);

        $form->setValues($row + ['sort_order' => 0]);
        $this->setForm($form);
        return parent::_prepareForm();
    }
}
