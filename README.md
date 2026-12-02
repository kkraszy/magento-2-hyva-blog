# Kkkonrad_Blog

A lightweight blog for Magento 2 storefronts built on Hyvä: posts, categories,
tags, SEO-friendly URLs and structured data. It takes colours and fonts from
the active theme's CSS tokens (`--color-fg`, `--color-line`, `--font-heading`,
…), so it matches the shop without per-theme templates.

![Blog index: featured post, category pills](docs/images/blog-index.png)

## Features

- `/blog` with a featured newest post, a 3×3 grid, category pills with post counts and a pager
- Post page: reading time, author byline, reading-progress bar (CSS scroll-driven, no JS),
  drop cap, tags, share links and "Read next"
- Category and tag listings
- SEO: meta title/description, canonical, Open Graph + Twitter card, `BlogPosting` JSON-LD, breadcrumbs
- Scheduling: a post with a future publish date stays hidden until then
- Content goes through the CMS filter, so `{{media url=…}}` and widgets work

![Post page](docs/images/blog-post.png)

## Requirements

- Magento 2.4, PHP 8.1+
- Hyvä theme (the storefront templates use Hyvä/Tailwind tokens)

## Installation

```bash
git clone https://github.com/kkraszy/magento-2-hyva-blog.git app/code/Kkkonrad/Blog
bin/magento module:enable Kkkonrad_Blog
bin/magento setup:upgrade
bin/magento cache:flush
```

In production mode also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## How to use

1. **Content → Blog → Categories → Add New.** Enter a name; leave the URL key empty to
   generate it from the name.
2. **Content → Blog → Posts → Add New** and fill in:
   - title, *Published* flag and publish date (a future date hides the post until then);
   - category, author name, comma-separated tags (`kawa, poradnik`);
   - featured image (uploaded to `pub/media/kk_blog`);
   - excerpt (used on the listing and as the meta description fallback) and content (WYSIWYG);
   - URL key and meta fields (optional).
3. Save. The post is live at `/blog/<url-key>`; saving clears the full page cache.
4. Add a link to `/blog` in your header or footer menu — the module does not touch
   navigation, because every theme builds its own.

## Storefront URLs

| URL | Page |
|---|---|
| `/blog` | Featured newest post + 3×3 grid, category pills, pager (`?p=2`) |
| `/blog/<url-key>` | Post |
| `/blog/category/<url-key>` | Category listing |
| `/blog/tag/<tag>` | Tag listing |

Content tip: wrap a paragraph in `<div class="kk-tip">…</div>` to get a highlighted tip box.

## Not included

- Comments: they need moderation and spam protection.
- RSS and XML sitemap entries.
- Author pages and multiple store views (one blog for all stores).
- Search inside the blog.
- A home-page "latest posts" widget.
- Scheduled posts appear once the page cache is cleared. Cached `/blog` pages do not notice the publish date passing.
