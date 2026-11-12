<?php
declare(strict_types=1);

namespace Kkkonrad\Blog\Ui\Component\Listing\Column;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/** Edit link; the route comes from the `editUrl` config item, the id from `indexField`. */
class Actions extends Column
{
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private readonly UrlInterface $url,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    public function prepareDataSource(array $dataSource): array
    {
        if (empty($dataSource['data']['items'])) {
            return $dataSource;
        }
        $route = $this->getData('config/editUrl');
        $idField = $this->getData('config/indexField');
        // Not `?? []`: that yields a copy, and the by-reference loop would edit the copy
        foreach ($dataSource['data']['items'] as &$item) {
            $item[$this->getData('name')]['edit'] = [
                'href' => $this->url->getUrl($route, ['id' => $item[$idField]]),
                'label' => __('Edit'),
            ];
        }
        return $dataSource;
    }
}
