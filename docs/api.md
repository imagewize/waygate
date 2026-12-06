# Developer API

## Abilities (WordPress 7.0+)

| Ability | Runs | Permission | What it does |
|---|---|---|---|
| `waygate/list-patterns` | Server | `edit_posts` | Lists patterns; optional `category` filter, e.g. `hero` |
| `waygate/get-pattern` | Server | `edit_posts` | One pattern's markup plus the exact `texts`, `links` and numbered image slots that `create-page` can replace (`slug`) |
| `waygate/create-page` | Server | `publish_pages` | Creates a page from an ordered list of patterns (`title`, `patterns`, `status`); returns `warnings` |
| `waygate/update-page-section` | Server | `edit_pages` | Applies text, link and image replacements to an existing page (`page_id`, `texts`, `links`, `images`, `apply`, `allow_published`); dry run by default |
| `waygate/update-post-text` | Server | `edit_posts` | Replaces text and link targets in a post or page; dry run by default; a find that matches more than one text run is refused (`post_id`, `texts`, `links`, `apply`, `allow_published`) |
| `waygate/insert-pattern` | Block editor | — | Inserts a pattern (`slug`) at the cursor |

The server abilities are in the `waygate` category and exposed over REST at
`/wp-json/wp-abilities/v1/abilities/waygate/<name>/run`. Run them from PHP or WP-CLI with
`wp_get_ability( 'waygate/create-page' )->execute( $input )`.

### Replacing text, links and images

Each item in `patterns` is a slug, or a section with `texts` and `links`: lists of
`{find, replace}` pairs, and `images`: a list of `{n, id}` pairs. Take the find strings verbatim
from `waygate/get-pattern`; `n` is an image slot number from the same call, `id` a media-library
attachment.

```json
{
  "title": "Salon Rosa",
  "patterns": [
    {
      "pattern": "elayne/salon-hero",
      "texts": [{ "find": "Your beauty, our passion", "replace": "Colour and cuts in Utrecht" }],
      "links": [{ "find": "/contact", "replace": "/book" }],
      "images": [{ "n": 0, "id": 42 }]
    },
    "elayne/salon-services"
  ]
}
```

- A find matches a whole text run (the text between two tags) or a whole text attribute, never
  part of one, so the block still validates in the editor. A heading with inline emphasis has one
  text per run.
- Replacements are plain text or URLs. Text is escaped, URLs are sanitized; neither can add markup.
- Structural attributes (class names, layout, colours, IDs) are never replaced.
- A find that matches nothing is reported in `warnings` and the page is still created.
- An image pair swaps the slot's `src` (or the cover block's `url`) for the attachment's large
  size, and its alt text for the attachment's alt. Unknown slot numbers, missing attachments and
  slots left unfilled are reported in `warnings`; the page keeps the pattern's original image
  there. Aludra-composed pages drop image pairs with a warning.
- Once any section has pairs, every pattern on the page is inlined instead of stored as a
  `wp:pattern` reference. A page made only of Aludra patterns goes to `aludra/compose-page`
  with the pairs passed on.

### Editing an existing page

`waygate/update-page-section` applies the same replacements to a page that already exists:

```json
{
  "page_id": 42,
  "texts": [{ "find": "Colour and cuts in Utrecht", "replace": "Colour and cuts in Amsterdam" }],
  "links": [{ "find": "/book", "replace": "/contact" }],
  "images": [{ "n": 0, "id": 87 }]
}
```

- Finds come verbatim from the page's own content (or from `waygate/get-pattern` for its source
  pattern); image pairs address the page's image slots, numbered from 0 in document order.
- A page stored as `wp:pattern` references (create-page with plain slugs) is inlined first when
  replacements are given, so its texts, links and image slots can match; `apply` stores the page
  with the references expanded, and a warning says so.
- Dry run by default: with `apply` omitted or false nothing is written; the response reports
  `changed` and `warnings` for finds that matched nothing.
- Applying to anything but a draft, pending or auto-draft page (publish, private, future, …)
  needs `allow_published: true`. WordPress saves a revision on apply, so a bad edit rolls back
  in the editor.
- Image slots are deduplicated by URL: replacing one slot rewrites every occurrence of that URL
  (reported in `warnings`), and slots left unfilled keep the original image (also reported).

### Editing post text

`waygate/update-post-text` is the lighter sibling of `update-page-section`, for posts as well as
pages. It takes `texts` and `links` pairs only (no images, no pattern expansion):

```json
{
  "post_id": 42,
  "texts": [{ "find": "Our spring sale starts Monday.", "replace": "Our summer sale starts Friday." }]
}
```

- Same whole-text-run rule: a find matches a whole run of text or a whole text attribute, never
  part of one, and replacements are plain text, so markup cannot be injected.
- A find that matches **more than one** text run is an error (`waygate_post_ambiguous`), so a
  short find cannot rewrite text elsewhere in the post. A find that matches nothing is reported in
  `warnings`.
- Dry run by default; the response lists `changes` (`before`/`after`). Applying to anything but a
  draft or pending post needs `allow_published: true`. WordPress saves a revision on apply, and the
  pre-edit content is kept as one even on a post that has never been revised.
- Only `page` and `post` are editable. Add other types (a product's long description, say) with the
  `waygate_editable_post_types` filter. The caller needs `edit_post` for that post.

## REST endpoints

| Method | Endpoint | Permission | What it does |
|---|---|---|---|
| `GET` | `/wp-json/waygate/v1/patterns` | `edit_posts` | Lists patterns; optional `?category=hero` |
| `POST` | `/wp-json/waygate/v1/pages` | `publish_pages` | Creates a **draft** page from pattern slugs; 10 requests per minute per user |

```bash
curl -u "user:application password" -X POST https://example.com/wp-json/waygate/v1/pages \
  -H "Content-Type: application/json" \
  -d '{"title":"My Page","patterns":["elayne/hero","elayne/features","elayne/cta"]}'
```

```json
{ "page_id": 42, "edit_url": "https://example.com/wp-admin/post.php?post=42&action=edit", "view_url": "https://example.com/?page_id=42" }
```

## Filters

| Filter | Default | Use |
|---|---|---|
| `waygate_editable_post_types` | `['page', 'post']` | Post types `waygate/update-post-text` may edit |
| `waygate_pattern_prefixes` | `['elayne/']`, plus `aludra/` when Aludra patterns are on | Pattern slug prefixes Waygate offers; add your theme's |
| `waygate_verticals` | `food-beverage`, `legal`, `plumbing`, `salon`, `spa` | Vertical slugs for the Vertical select |
| `waygate_structural_categories` | header, footer and page categories | Categories never offered as page sections |
| `waygate_prompt_templates` | six templates | Quick templates on Tools → Waygate |
| `waygate_ai_request_timeout` | `120` | Seconds Waygate waits for each AI answer |
| `waygate_rate_limit` | `10` | Page creations per user per minute over REST |

Using Waygate with another theme:

```php
add_filter( 'waygate_pattern_prefixes', fn( $prefixes ) => array_merge( $prefixes, array( 'mytheme/' ) ) );
```

## Post meta on generated pages

| Key | Value |
|---|---|
| `_waygate_reasoning` | The AI's one-sentence reason |
| `_waygate_patterns` | JSON list of the chosen slugs |
| `_waygate_generated_at` | Generation time |
| `_waygate_personalized` | `1` when the text was rewritten |
