<?php
/**
 * Everything the storefront asks of the blog, straight off the two tables.
 * Also the template view model (urls, images, dates, reading time).
 */

declare(strict_types=1);

namespace Kkkonrad\Blog\Model;

use Magento\Cms\Model\Template\FilterProvider;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

class Blog implements ArgumentInterface
{
    public const TABLES = ['post' => 'kkkonrad_blog_post', 'category' => 'kkkonrad_blog_category'];
    public const MEDIA_DIR = 'kk_blog';
    public const ROUTE = 'blog';
    /** First page: one featured post + a 3x3 grid; later pages: the grid only. */
    public const FIRST_PAGE = 10;
    public const PAGE = 9;

    private ?array $categories = null;

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly UrlInterface $url,
        private readonly TimezoneInterface $timezone,
        private readonly FilterProvider $filters
    ) {
    }

    public function row(string $entity, int $id): array
    {
        $connection = $this->resource->getConnection();
        return $connection->fetchRow(
            $connection->select()->from($this->resource->getTableName(self::TABLES[$entity]))
                ->where($entity . '_id = ?', $id)
        ) ?: [];
    }

    /** All categories by sort order, keyed by id, with `posts` = published post count. */
    public function categories(): array
    {
        if ($this->categories === null) {
            $connection = $this->resource->getConnection();
            $select = $connection->select()
                ->from(['c' => $this->resource->getTableName(self::TABLES['category'])])
                ->joinLeft(
                    ['p' => $this->published()],
                    'p.category_id = c.category_id',
                    ['posts' => new \Zend_Db_Expr('COUNT(p.post_id)')]
                )
                ->group('c.category_id')
                ->order(['c.sort_order', 'c.title']);
            $this->categories = [];
            foreach ($connection->fetchAll($select) as $row) {
                $this->categories[(int)$row['category_id']] = $row;
            }
        }
        return $this->categories;
    }

    public function category(string $urlKey): ?array
    {
        foreach ($this->categories() as $category) {
            if ($category['url_key'] === $urlKey) {
                return $category;
            }
        }
        return null;
    }

    public function categoryOf(array $post): ?array
    {
        return $this->categories()[(int)$post['category_id']] ?? null;
    }

    /** @return array{items: array, total: int, pages: int} */
    public function posts(?int $categoryId, ?string $tag, int $page): array
    {
        $connection = $this->resource->getConnection();
        $select = $this->published();
        if ($categoryId) {
            $select->where('category_id = ?', $categoryId);
        }
        if ($tag !== null) {
            $select->where("CONCAT(',', REPLACE(tags, ', ', ','), ',') LIKE ?", '%,' . addcslashes($tag, '%_') . ',%');
        }
        $total = (int)$connection->fetchOne(
            $connection->select()->from(['t' => $select], new \Zend_Db_Expr('COUNT(*)'))
        );
        $page = max(1, $page);
        $select->order('published_at DESC')->order('post_id DESC');
        $page === 1
            ? $select->limit(self::FIRST_PAGE)
            : $select->limit(self::PAGE, self::FIRST_PAGE + ($page - 2) * self::PAGE);

        return [
            'items' => $connection->fetchAll($select),
            'total' => $total,
            'pages' => 1 + (int)ceil(max(0, $total - self::FIRST_PAGE) / self::PAGE),
        ];
    }

    public function post(string $urlKey): ?array
    {
        $connection = $this->resource->getConnection();
        return $connection->fetchRow($this->published()->where('url_key = ?', $urlKey)) ?: null;
    }

    /** Same category first, topped up with the newest posts. */
    public function related(array $post, int $count = 3): array
    {
        $connection = $this->resource->getConnection();
        $select = $this->published()
            ->where('post_id != ?', (int)$post['post_id'])
            ->order(new \Zend_Db_Expr($connection->quoteInto('category_id <=> ? DESC', $post['category_id'])))
            ->order('published_at DESC')
            ->limit($count);
        return $connection->fetchAll($select);
    }

    public function blogUrl(int $page = 1): string
    {
        return $this->direct(self::ROUTE, $page);
    }

    public function postUrl(array $post): string
    {
        return $this->direct(self::ROUTE . '/' . $post['url_key']);
    }

    public function categoryUrl(array $category, int $page = 1): string
    {
        return $this->direct(self::ROUTE . '/category/' . $category['url_key'], $page);
    }

    public function tagUrl(string $tag, int $page = 1): string
    {
        return $this->direct(self::ROUTE . '/tag/' . rawurlencode($tag), $page);
    }

    public function imageUrl(array $post): ?string
    {
        return $post['image']
            ? $this->url->getBaseUrl(['_type' => UrlInterface::URL_TYPE_MEDIA]) . $post['image']
            : null;
    }

    public function tags(array $post): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string)$post['tags'])), 'strlen'));
    }

    public function date(array $post): string
    {
        return $this->timezone->formatDate($post['published_at'], \IntlDateFormatter::LONG);
    }

    public function minutes(array $post): int
    {
        return max(1, (int)ceil(count(preg_split('/\s+/u', trim(strip_tags((string)$post['content'])), -1, PREG_SPLIT_NO_EMPTY)) / 200));
    }

    public function content(array $post): string
    {
        return $this->filters->getPageFilter()->filter((string)$post['content']);
    }

    public function initials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        return mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice($words, 0, 2))));
    }

    private function published(): Select
    {
        return $this->resource->getConnection()->select()
            ->from($this->resource->getTableName(self::TABLES['post']))
            ->where('is_active = 1')
            ->where('published_at <= ?', (new \DateTime())->format('Y-m-d H:i:s'));
    }

    private function direct(string $path, int $page = 1): string
    {
        return $this->url->getUrl('', ['_direct' => $path, '_query' => $page > 1 ? ['p' => $page] : []]);
    }
}
