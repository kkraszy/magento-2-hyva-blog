<?php
declare(strict_types=1);

namespace Kkkonrad\Blog\Controller\Post;

use Kkkonrad\Blog\Controller\Page;

class View extends Page
{
    public function execute()
    {
        $post = $this->blog->post((string)$this->request->getParam('key'));
        if (!$post) {
            return $this->notFound();
        }
        $category = $this->blog->categoryOf($post);
        $crumbs = [(string)__('Blog') => $this->blog->blogUrl()];
        if ($category) {
            $crumbs[$category['title']] = $this->blog->categoryUrl($category);
        }
        $crumbs[$post['title']] = null;

        $page = $this->page(
            $post['meta_title'] ?: $post['title'],
            $post['meta_description'] ?: $post['excerpt'],
            $this->blog->postUrl($post),
            $crumbs,
            $this->blog->imageUrl($post)
        );
        $page->getLayout()->getBlock('kkblog.post')->setData('post', $post);
        return $page;
    }
}
