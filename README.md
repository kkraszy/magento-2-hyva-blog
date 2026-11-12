# Kkkonrad_Blog

A blog for the Hyvä storefront: posts, categories, tags, SEO URLs. It looks
right in every Kkkonrad theme because it takes colours and fonts from the
theme tokens (`--color-fg`, `--color-line`, `--font-heading`, …).

## Storefront

| URL | Page |
|---|---|
| `/blog` | Featured newest post + 3×3 grid, category pills, pager (`?p=2`) |
| `/blog/<url-key>` | Post: header, featured image, article, tags, share, "Read next" |
| `/blog/category/<url-key>` | Category list |
| `/blog/tag/<tag>` | Tag list |

- **Post page:** reading time, author byline, reading-progress bar (CSS
  scroll-driven, no JS), drop cap, and styles for `.kk-tip` boxes in the content.
- **SEO:** title / meta description, canonical, Open Graph + Twitter card,
  `BlogPosting` JSON-LD, breadcrumbs.
- **Content:** goes through the CMS filter, so `{{media url=…}}` and widgets work.

## Admin

Content → Blog → Posts / Categories. A post has:

- title, published flag and publish date (a future date hides the post until then);
- category, author, comma-separated tags;
- featured image, uploaded to `pub/media/kk_blog`;
- excerpt and WYSIWYG content;
- URL key and meta fields.

An empty URL key is generated from the title. Saving a post or category clears the full page cache.

## Not included

- Comments: they need moderation and spam protection.
- RSS and XML sitemap entries.
- Author pages and multiple store views (one blog for all stores).
- Search inside the blog.
- A home-page "latest posts" widget.
- A link in the header menu: each theme builds its own menu.
- Scheduled posts appear once the page cache is cleared. Cached `/blog` pages do not notice the publish date passing.
