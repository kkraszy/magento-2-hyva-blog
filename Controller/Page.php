<?php
declare(strict_types=1);

namespace Kkkonrad\Blog\Controller;

use Kkkonrad\Blog\Model\Blog;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Result\Page as ResultPage;
use Magento\Framework\View\Result\PageFactory;

abstract class Page implements HttpGetActionInterface
{
    public function __construct(
        protected readonly RequestInterface $request,
        protected readonly PageFactory $pages,
        protected readonly ForwardFactory $forwards,
        protected readonly Blog $blog,
        private readonly UrlInterface $url
    ) {
    }

    protected function notFound()
    {
        // A bare forward('noroute') stays in module kkblog and loops the routers until the 100-iteration limit
        return $this->forwards->create()->setModule('cms')->setController('noroute')->forward('index');
    }

    /**
     * Title, description, canonical, Open Graph and breadcrumbs.
     * $crumbs: [label => url|null], after Home.
     */
    protected function page(string $title, ?string $description, string $canonical, array $crumbs, ?string $image = null): ResultPage
    {
        $page = $this->pages->create();
        $config = $page->getConfig();
        $config->getTitle()->set($title);
        if ($description) {
            $config->setDescription($description);
        }
        $config->addRemotePageAsset($canonical, 'canonical', ['attributes' => ['rel' => 'canonical']]);

        $layout = $page->getLayout();
        $layout->getBlock('kkblog.og')?->addData([
            'title' => $title, 'description' => $description, 'url' => $canonical, 'image' => $image,
        ]);
        if ($breadcrumbs = $layout->getBlock('breadcrumbs')) {
            $breadcrumbs->addCrumb('home', ['label' => __('Home'), 'title' => __('Home'), 'link' => $this->url->getBaseUrl()]);
            foreach ($crumbs as $label => $link) {
                $breadcrumbs->addCrumb(md5($label), ['label' => $label, 'title' => $label, 'link' => $link]);
            }
        }
        return $page;
    }
}
