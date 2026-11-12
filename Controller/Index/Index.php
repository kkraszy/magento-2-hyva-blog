<?php
declare(strict_types=1);

namespace Kkkonrad\Blog\Controller\Index;

use Kkkonrad\Blog\Controller\Page;

/** The blog home, a category or a tag: the same list. */
class Index extends Page
{
    public function execute()
    {
        $pageNo = max(1, (int)$this->request->getParam('p', 1));
        $category = null;
        $tag = $this->request->getParam('tag');
        if ($key = $this->request->getParam('category')) {
            $category = $this->blog->category((string)$key);
            if (!$category) {
                return $this->notFound();
            }
        }
        $tag = $tag === null ? null : trim((string)$tag);
        $list = $this->blog->posts($category ? (int)$category['category_id'] : null, $tag ?: null, $pageNo);
        if ($pageNo > $list['pages'] || ($tag !== null && !$list['total'])) {
            return $this->notFound();
        }

        $blogTitle = (string)__('Blog');
        if ($category) {
            $heading = $category['title'];
            $title = $category['meta_title'] ?: $category['title'] . ' | ' . $blogTitle;
            $description = $category['meta_description'] ?: $category['description'];
            $canonical = $this->blog->categoryUrl($category, $pageNo);
            $crumbs = [$blogTitle => $this->blog->blogUrl(), $category['title'] => null];
        } elseif ($tag) {
            $heading = '#' . $tag;
            $title = $tag . ' | ' . $blogTitle;
            $description = null;
            $canonical = $this->blog->tagUrl($tag, $pageNo);
            $crumbs = [$blogTitle => $this->blog->blogUrl(), '#' . $tag => null];
        } else {
            $heading = (string)__('Stories, tips and news');
            $title = $blogTitle;
            $description = (string)__('Inspiration, guides and news from our store.');
            $canonical = $this->blog->blogUrl($pageNo);
            $crumbs = [$blogTitle => null];
        }
        if ($pageNo > 1) {
            $title .= ' - ' . __('Page %1', $pageNo);
        }

        $page = $this->page($title, $description, $canonical, $crumbs);
        $page->getLayout()->getBlock('kkblog.list')->addData([
            'list' => $list, 'page_no' => $pageNo, 'heading' => $heading,
            'description' => $category ? $category['description'] : ($tag ? null : $description),
            'category' => $category, 'tag' => $tag,
            'eyebrow' => $category ? __('Category') : ($tag ? __('Tag') : __('Blog')),
        ]);
        return $page;
    }
}
