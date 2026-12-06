# Changelog

All notable changes to Waygate will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.6.0] - 2026-12-06

### Added
- **`waygate/update-post-text` ability.** Replaces text and link targets in a post or page with the same whole-text-run rules as `update-page-section`, minus images. A find that matches more than one text run is refused (`waygate_post_ambiguous`). Dry run by default, `allow_published` for live posts, the pre-edit content is kept as a revision. Only `page` and `post` are editable; the new `waygate_editable_post_types` filter adds more. Replaces the separate Agent Post Text plugin (`agent/update-post-text`), whose ability matched parts of a text run, did not sanitize replacements and accepted any post type.

### Changed
- `update-page-section` and `update-post-text` share one load-and-guard step and one save step. Error codes and messages for pages are unchanged.

### Removed
- Empty tracked file `aygate.php` (a typo copy of `waygate.php`).

## [1.5.0] - 2026-12-06

### Added
- **`waygate/update-page-section` ability.** Edits an existing page built from patterns: applies the same whole-text-run text, link and image-slot replacements as `waygate/create-page`, but against the page's stored markup. Stored `wp:pattern` references are inlined first, so pages created from plain slugs are editable too. Dry run by default (`apply: false`), refuses anything but draft/pending/auto-draft pages without `allow_published: true`, saves the pre-edit content as a revision when the page has none so the first edit can be rolled back, and reports `warnings` for finds that matched nothing. Closes the "edit a pattern on a page" gap for agents.

## [1.4.0] - 2026-11-26

### Changed
- Tested up to WordPress 7.2 (7.2-RC3, PHP 8.5): abilities, REST routes, `wp waygate` build and Plugin Check pass. No code changes were needed for 7.2

### Added
- **AI image selection from the Media Library** (#21). An **Images** row on the AI form (Tools → Waygate)
  opens the WordPress media frame — pick existing pictures or upload new ones — and the AI places them
  in the generated page's image slots: one `waygate/v1/generate/images` request per section, like the
  text rewrite step. Slots left unfilled keep the pattern's original image; the build reports a warning
  when they do. `waygate/get-pattern` now lists a pattern's numbered image slots, and
  `waygate/create-page` sections accept `images: [{n, id}]` pairs (slot number → attachment ID), so
  agents and `wp waygate` maps can swap images too. Pattern icons and SVG decorations are never
  replaced. Aludra-composed pages skip image pairs with a warning until `aludra/compose-page` supports them
- **Page template** select in the AI form (Tools → Waygate) — created pages get the chosen template (`_wp_page_template`), for example a no-title template for a full-width homepage. Defaults to the theme's normal template; works for Aludra-built pages too
- **Stepwise AI generation in the admin form.** Generation runs as a series of short REST requests
  (`waygate/v1/generate/select`, `/generate/pairs`, `/generate/build`): one AI call picks the
  patterns, one request per section rewrites that section's texts, one request creates the draft.
  No single request runs long enough to hit a web server's upstream read timeout (nginx's default
  `fastcgi_read_timeout` is 60 seconds), which used to cut the old single-request generation
  mid-stream: a blank page, `net::ERR_INCOMPLETE_CHUNKED_ENCODING` in the browser, and no draft.
  The form shows real per-step progress ("Rewriting section 3 of 6…") and a **Retry this step**
  button that resumes where the flow stopped. Requires `publish_pages`; `generate/build` shares
  the page-creation rate limit with `waygate/v1/pages`
- `waygate_ai_step_timeout` filter (default 45 seconds, capped by `waygate_ai_request_timeout`)
  for the per-section rewrite requests
- `AI_Integration::select_patterns()`, `record_page_meta()` and `step_timeout()`; `ask()` and
  `personalize_sections()` take an optional timeout

### Changed
- The admin form's text-rewriting step now retries per section instead of one batched AI call for
  the whole page; sections with nothing to rewrite are kept as is. Without JavaScript the form
  falls back to the previous single-request flow (`generate_page()`), unchanged for `wp waygate`
  and smoke scripts
- `AI_Integration::generate_page()` builds on `select_patterns()`; behavior unchanged
- `docs/generating-pages.md` documents the stepped flow, the request timeouts and a
  troubleshooting section for timeout-cut requests (symptoms, log locations, nginx fix)

## [1.3.0] - 2026-11-14

### Added
- `waygate_ai_request_timeout` filter (default 120 seconds). Waygate's AI calls no longer use core's 30-second default, which a page rewrite exceeded
- `tests/smoke/ai-generate.php`: generates a page with the site's AI provider and prints the result (`wp eval-file`)
- `wp waygate get <slug>` WP-CLI command — a pattern's replaceable texts and links; `--stub` prints a build-map section ready to edit, `--format=json` the pattern data
- `AI_Integration::rewritable_texts()`, `pairs_prompt()`, `sections_from_response()` and `personalize_sections()`; `generate_page()` returns `warnings`
- `waygate/get-pattern` ability — one pattern's markup plus the exact `texts` and `links` that can be replaced, for any theme's patterns
- Text and link pairs on `waygate/create-page`: each pattern can be a `{pattern, texts, links}` section, where `texts` and `links` are lists of `{find, replace}` pairs. A find matches a whole text run or text attribute, so the block stays valid in the editor; replacements are escaped plain text or sanitized URLs. Finds that match nothing come back as `warnings`. Pages made only of Aludra patterns pass the pairs on to `aludra/compose-page`
- The same sections in `wp waygate build` maps, with a warning per unmatched find
- Layout attributes are never listed or replaced as text: colours, widths, alignment, units, positions, ratios, style and class names, icon and service names, and CSS lengths or hex values. Stat values such as `-71%` stay replaceable
- `Text_Replace` class (ported from Aludra, compatible with its find strings), `Pattern_Lab::get_pattern()`, `normalize_section()` and `compose()`

### Changed
- **AI text personalization uses find/replace pairs.** The AI gets each pattern's texts as numbered lines and answers with new text per line, instead of rewriting block markup. Waygate maps the numbers back to exact find strings and builds the page with `create_page()`, so a personalized page keeps the patterns' markup and stays valid in the editor. Texts without letters (statistics) and people's names and initials are not offered, and a new text that changes a phone number or email address is rejected, so placeholders stay placeholders. The selection call reports the request's language and the rewrite is told to write in it. The rewrite prefers fast models (`mistral-small-latest` first), since `mistral-large-latest` needs about a minute per section. If the text can't be rewritten, the page keeps the patterns' text and the notice on Tools → Waygate says why (`text_error`). All-Aludra pages are now personalized too, through `aludra/compose-page`. Unmatched finds are shown on Tools → Waygate
- `Pattern_Lab::create_page()` and `build_content()` accept sections as well as slugs; `create_page()` and `create_page_with_aludra()` take an optional `$warnings` out-parameter. Once any section has pairs, `create_page()` inlines every pattern instead of storing `wp:pattern` references

### Removed
- `AI_Integration::rewrite_pattern_texts()`, which asked the AI to return rewritten block markup. Use `personalize_sections()`

## [1.2.0] - 2026-11-14

### Added
- **Use Aludra patterns** setting on Tools → Waygate (`waygate_use_aludra`), shown when the Aludra plugin's `aludra/compose-page` ability is registered. Offers Aludra's section and carousel patterns alongside the theme's, and builds a page made only of Aludra patterns through `aludra/compose-page`, so its markup is inlined and stays valid in the editor. AI text personalization is skipped for such pages; mixed pages keep `wp:pattern` references
- `Pattern_Lab::use_aludra()`, `default_prefixes()`, `aludra_sections()` and `create_page_with_aludra()`

### Changed
- Abilities renamed `elayne/list-patterns` → `waygate/list-patterns` and `elayne/create-page` → `waygate/create-page`, and marked `public`. The old names never registered, so no client depended on them

### Fixed
- The server abilities never registered: they used a `content` ability category that nothing registers, so WordPress refused them with a `_doing_it_wrong` notice. Waygate now registers its own `waygate` category, and `list-patterns` runs without input
- Patterns registered by a plugin with `register_block_pattern()` were never listed: Waygate read the `slug` key, which only theme file patterns carry. It now reads the registry's `name`

## [1.1.0] - 2026-10-26

### Added
- `wp waygate build <map.json>` WP-CLI command — builds pages from a JSON map of pattern slugs without AI. Pages are matched by `id` or `slug` (a slug with no page creates a draft); content is inlined as a fresh block-editor insert would store it, with nested `wp:pattern` references expanded. Supports `--dry-run` and `--references` (store `wp:pattern` blocks instead of inlining), plus optional per-page `title`, `template` and `status`
- `wp waygate list` WP-CLI command — lists registered patterns, with `--vertical=<slug>`, `--sections` and `--format` (table, json, csv, ids)
- **Vertical** select in the AI form (Tools → Waygate) — limits the AI to one vertical's patterns (e.g. legal), so a law-firm page doesn't get a spa hero. Defaults to the active child theme's vertical (`elayne-legal` → `legal`); falls back to all patterns when the vertical has fewer than three page sections
- `Pattern_Lab::get_patterns()` accepts `sections_only` and `vertical` arguments; new `is_page_section()`, `get_verticals()`, `get_default_vertical()`, `expand_pattern_references()` and `build_content()`
- `AI_Integration::generate_page()` takes an optional third `$vertical` argument; new `get_candidate_patterns()` and `describe_patterns()`
- Filters: `waygate_verticals` (vertical slugs, default `food-beverage`, `legal`, `plumbing`, `salon`, `spa`) and `waygate_structural_categories` (categories excluded from page sections)

### Changed
- AI page generation only offers page sections: patterns hidden from the inserter, template and template-part patterns, and header, footer and full-page categories are no longer sent to the AI
- The AI prompt now includes each pattern's description and keywords, not only slug, title and categories
- Slugs the AI returns that were not in the offered list are dropped before the page is created

### Fixed
- Pages created by Waygate lost every backslash in block markup (e.g. `\u002d` escapes and `\"` in block comment JSON), because `wp_insert_post()` unslashes its input. Content is now passed through `wp_slash()` in `create_page()` and `create_page_from_content()`

## [1.0.0] - 2026-08-23

### Added
- `readme.txt` (WordPress.org format) alongside `README.md`
- `wpcs.yml` CI workflow — runs WordPress Coding Standards checks on every pull request
- `plugin-check.yml` CI workflow — runs the WordPress Plugin Check action against the `plugin_repo` category
- `create-release.yml` CI workflow — builds a distribution zip and attaches it to GitHub Releases
- `.distignore` — controls which files are excluded from the release zip

### Changed
- `ci.yml` now uses `actions/checkout@v7` (previously `v4`)
- No longer marked Beta; considered stable for production use

## [0.9.0] - 2026-05-25

### Added
- Themed text personalization: after the AI selects patterns, a second AI call rewrites all visible text content (headings, paragraphs, button labels) in each pattern's block markup to match the topic stated in the user's prompt; block comment markup, HTML tags, attributes, and CSS classes are preserved
- `AI_Integration::rewrite_pattern_texts( $slugs, $theme )` — sends all selected patterns' raw block content in one batched AI call and returns a `slug → rewritten_content` map; falls back gracefully (returns empty array) on any AI or parse failure
- `Pattern_Lab::get_pattern_content( $slug )` — fetches the raw block markup of a registered pattern from `WP_Block_Patterns_Registry`
- `Pattern_Lab::create_page_from_content( $title, $block_contents, $status )` — creates a page from pre-rendered block strings instead of `wp:pattern` references; used when text personalization is active
- `AI_Integration::generate_page()` now accepts a `bool $personalize_text = true` parameter; when `false`, the original single-call `wp:pattern` flow is used (faster, original placeholder text)
- **Text personalization** checkbox in the admin form (checked by default); description reads "uncheck for faster generation with original placeholder text" so the speed trade-off is clear
- `_waygate_personalized` post meta (`1`/`0`) stored on every generated page
- Result notice now shows "Personalized to your topic" or "Original pattern placeholders" alongside title and pattern count
- PHPUnit unit tests for `rewrite_pattern_texts()`, `get_pattern_content()`, and `create_page_from_content()` (18 new tests); `get_registered()` and `wp_kses_post()` stubs added to the test bootstrap

### Security
- AI-rewritten block content is now passed through `wp_kses_post()` in `create_page_from_content()` before insertion, stripping disallowed HTML (e.g. `<script>` tags) from AI responses

## [0.8.0] - 2026-05-25

### Added
- Client-side ability `waygate/insert-pattern` registered via `@wordpress/abilities`: inserts a `core/pattern` block at the current cursor position in the block editor, accepting a `slug` parameter
- Ability category `waygate-editor` groups all Waygate block editor abilities
- `Admin::enqueue_editor_abilities()` enqueues `@wordpress/core-abilities` (auto-loads server abilities into the editor store) and the `waygate-editor-abilities` ES module on `enqueue_block_editor_assets`; gracefully skips when `wp_enqueue_script_module()` is unavailable

## [0.7.0] - 2026-05-25

### Added
- REST API endpoints under `waygate/v1`: `GET /patterns` (requires `edit_posts`) lists all registered patterns with optional `?category=` filter; `POST /pages` (requires `publish_pages`) creates a draft page from an ordered pattern slug list and returns `page_id`, `edit_url`, and `view_url`
- Per-user rate limiting on `POST /wp-json/waygate/v1/pages`: maximum 10 requests per 60-second window per user; returns `429` when exceeded; limit is filterable via `waygate_rate_limit`
- `POST /pages` always creates pages as `draft`; the `status` parameter has been removed to prevent accidental publishing via the API
- Failed page creation via the REST API returns a `422` status code with the underlying error message
- PHPUnit tests for both REST endpoints and the rate limiter (19 new tests, 91 total assertions)
- REST bootstrap stubs (`WP_REST_Request`, `WP_REST_Response`, `WP_REST_Server`, `rest_ensure_response`, `register_rest_route`, transient helpers) added to the unit test bootstrap

## [0.6.2] - 2026-05-24

### Documentation
- Rewrote AI provider configuration section in `README.md`: all providers (Mistral, Claude, OpenAI, Gemini) support both an environment variable and the WordPress admin UI (Settings → Connectors); env var takes priority over the database-stored key

## [0.6.1] - 2026-05-24

### Documentation
- Expanded AI provider configuration section in `README.md` to cover both Bedrock WP plugin path (`wp-plugin/ai-provider-for-mistral`, `wp-plugin/ai-provider-for-anthropic`) and standalone Composer library path for Mistral
- Added Claude (Anthropic) as an explicitly documented provider with `ANTHROPIC_API_KEY` in `.env`
- Clarified that Bedrock exposes `.env` variables automatically and that the WP plugin variants self-register with the WP AI Client

## [0.6.0] - 2026-05-24

### Added
- Six built-in prompt templates (Homepage, About, Services, Contact, Landing Page, Portfolio) in `AI_Integration::get_prompt_templates()`; filterable via the `waygate_prompt_templates` hook so third-party themes/plugins can add or remove templates
- **Quick Template** dropdown in the admin AI generation form — selecting a template pre-fills the description textarea; a confirmation dialog fires when the textarea already has content
- `[placeholder]` substitution note added to the description field hint
- PHPUnit tests for `get_prompt_templates()` and the `waygate_prompt_templates` filter
- `phpcs.xml` PHP CodeSniffer configuration committed so `vendor/bin/phpcs` works without arguments

### Changed
- Renamed plugin classes to WordPress underscore convention: `Pattern_Lab`, `Abilities_API`, `AI_Integration` (previously `PatternLab`, `AbilitiesApi`, `AiIntegration`) to comply with WordPress coding standards and allow WordPress.org submission
- Removed `WordPress.Files.FileName.InvalidClassFileName` PHPCS exclusion from `phpcs.xml` — the renamed classes now pass the sniff cleanly
- All PHP files now pass WPCS coding standards (resolved via `phpcs.xml` ruleset)

## [0.5.0] - 2026-05-24

### Added
- AI reasoning and selected pattern slugs are now persisted as post meta (`_waygate_reasoning`, `_waygate_patterns`, `_waygate_generated_at`) on every Waygate-generated page
- "Waygate" meta box on the page editor sidebar — always shows the AI reasoning sentence; shows generation timestamp and ordered pattern slug list when `WP_ENV=development`
- Success notice in Tools → Waygate now shows the ordered pattern slugs when `WP_ENV=development`

### Documentation
- `README.md` updated with AI reasoning and developer debug info features; version badge bumped to 0.5.0

## [0.4.0] - 2026-05-24

### Added
- Feature detection: `AiIntegration::is_text_generation_supported()` hides the AI generation form and updates the status badge when no configured provider supports text generation
- Ability annotations: `readonly` on `elayne/list-patterns` and `idempotent` on `elayne/create-page` for clearer REST API semantics
- Generic pattern prefix support via `waygate_pattern_prefixes` filter — plugin now works with any block theme, not just Elayne
- Category filter dropdown in the admin pattern catalog, with server-side filtering and a clear link
- PHPUnit 11 test infrastructure (`phpunit.xml`, `tests/bootstrap.php`) with 10 unit tests covering `PatternLab` prefix filtering and `AiIntegration` feature detection
- PHPUnit test step added to CI workflow

### Changed
- Minimum PHP requirement raised to **8.3+** (aligns with WordPress recommended version)
- Minimum WordPress requirement raised to **7.0+** (required for AI Client and Abilities API)
- Admin pattern catalog heading updated to show filtered count vs. total
- Category display in pattern table strips namespace prefix generically (works with any theme namespace)
- Error message for missing valid patterns is no longer Elayne-specific
- `composer.lock` now tracked for reproducible installs; platform pinned to PHP 8.3

## [0.3.2] - 2026-05-24

### Added
- `docs/ROADMAP.md` with phased improvement plan covering WP 7.0 AI Client and Abilities API features

### Changed
- Exclude `docs/`, `tests/`, `.github/`, and non-README markdown from Composer archive so they are not shipped to end users via Packagist

## [0.3.1] - 2026-05-22

### Fixed
- Prefix `WP_Block_Patterns_Registry` with a global namespace backslash (`\`) so PHP resolves it to the WordPress global class instead of `Imagewize\Waygate\WP_Block_Patterns_Registry`, which caused a fatal error when loading the Tools → Waygate admin page

## [0.3.0] - 2026-05-22

### Fixed
- Switch Composer autoloading from `psr-4` to `classmap` to resolve class-skipping warnings caused by WordPress-style `class-hyphenated-name.php` filenames not complying with PSR-4 filename requirements

### Added
- `CLAUDE.md` with project guidance for Claude Code

## [0.2.0] - 2026-05-22

### Added
- Standalone plugin structure (extracted from Elayne demo MU plugin)
- `PatternLab` class for pattern listing and page creation
- `AiIntegration` class for Mistral provider registration and AI page generation
- `AbilitiesApi` class for WordPress 7.0 Abilities API registration
- `Admin` class for WP admin interface (Tools → Waygate)
- `composer.json` for Packagist distribution
- GitHub Actions CI workflow

### Changed
- Namespace moved from global functions to `Imagewize\Waygate`
- Admin page slug changed from `elayne-ai-test` to `waygate`
- Nonce action renamed from `elayne_ai_generate` to `waygate_generate`

## [0.1.0] - 2026-05-01

### Added
- Initial version as MU plugin inside Elayne demo site
- Pattern listing via `elayne_ai_get_patterns()`
- Page creation via `elayne_ai_create_page()`
- AI page generation using WP AI Client (WordPress 7.0+)
- Mistral provider registration
- Abilities API integration (`elayne/list-patterns`, `elayne/create-page`)
- Admin interface for pattern discovery and AI generation
