<?php
/**
 * /blog, /blog/<post>, /blog/category/<key>, /blog/tag/<tag> -> kkblog/* actions.
 */

declare(strict_types=1);

namespace Kkkonrad\Blog\Controller;

use Kkkonrad\Blog\Model\Blog;
use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\Action\Forward;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\RouterInterface;
use Magento\Framework\UrlInterface;

class Router implements RouterInterface
{
    public function __construct(private readonly ActionFactory $actions)
    {
    }

    public function match(RequestInterface $request)
    {
        $path = trim((string)$request->getPathInfo(), '/');
        $parts = explode('/', $path);
        // A forwarded request (our own, or a 404 to cms/noroute) keeps the /blog path: leave it alone
        if ($parts[0] !== Blog::ROUTE || $request->getModuleName() === 'kkblog' || $request->getBeforeForwardInfo()) {
            return null;
        }
        $route = match (true) {
            count($parts) === 1 => ['index', []],
            count($parts) === 2 => ['post', ['key' => $parts[1]]],
            count($parts) === 3 && $parts[1] === 'category' => ['index', ['category' => $parts[2]]],
            count($parts) === 3 && $parts[1] === 'tag' => ['index', ['tag' => rawurldecode($parts[2])]],
            default => null,
        };
        if ($route === null) {
            return null;
        }
        [$controller, $params] = $route;
        $request->setModuleName('kkblog')
            ->setControllerName($controller)
            ->setActionName($controller === 'post' ? 'view' : 'index')
            ->setParams($params);
        $request->setAlias(UrlInterface::REWRITE_REQUEST_PATH_ALIAS, $path);
        return $this->actions->create(Forward::class);
    }
}
