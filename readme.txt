=== Waygate ===
Contributors: imagewize
Tags: patterns, page-builder, ai, block-theme, gutenberg
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.6.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI-powered pattern page builder for block themes. Describe a page in plain language; Waygate assembles it from registered block patterns.

== Description ==

Waygate lets you assemble WordPress pages from block patterns — manually or via a natural-language AI prompt powered by the WordPress AI Client (WordPress 7.0+). It works with any block theme; Elayne (https://github.com/imagewize/elayne) is the primary supported theme.

= What you get =

* **Pattern catalog** — Browse registered block patterns with slug, title, and categories; filter by category
* **AI page generation** — Describe the page you want; the AI picks patterns and creates a draft
* **Themed text personalization** — A second AI call rewrites all headings, paragraphs, and button labels inside the selected patterns to match your topic; uncheck the option for a faster single-call result with original placeholder text
* **AI reasoning** — The AI's one-sentence explanation of its pattern choices is shown after generation and persisted as post meta on the created page
* **Developer debug info** — When `WP_ENV=development`, the page editor sidebar and the generation notice also show the ordered pattern slugs and generation timestamp
* **Prompt templates** — Six built-in page templates (Homepage, About, Services, Contact, Landing Page, Portfolio) pre-fill the AI prompt; extend via the `waygate_prompt_templates` filter
* **Feature detection** — AI form is hidden automatically when no provider supports text generation
* **Abilities API** — Exposes `waygate/list-patterns` and `waygate/create-page` server abilities plus a `waygate/insert-pattern` client-side ability for the block editor (WordPress 7.0+)
* **REST API** — `GET /wp-json/waygate/v1/patterns` and `POST /wp-json/waygate/v1/pages` for headless and external tool integration
* **Multi-provider** — Works with Mistral, Claude, OpenAI, or Gemini via the WordPress AI Client
* **Vertical scoping** — Limit the AI to one vertical's patterns (e.g. legal); defaults to the active child theme's vertical
* **WP-CLI** — `wp waygate build <map.json>` builds pages from a pattern map without AI; `wp waygate list` lists patterns
* **Any block theme** — Default prefix is `elayne/`; extend via the `waygate_pattern_prefixes` filter

= Requirements =

* WordPress 7.0 or higher
* PHP 8.3 or higher
* A block theme (Elayne recommended)
* WordPress AI Client, configured with a provider, for AI generation features

= AI Providers =

AI page generation requires a running provider configured through WordPress 7.0's built-in Connectors system (or an environment variable on Bedrock-style hosting): Mistral, Claude (Anthropic), OpenAI, or Gemini. See the plugin's README on GitHub for full setup instructions.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/waygate` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to Tools → Waygate to browse the pattern catalog and, once an AI provider is configured, generate pages from a description.

== Frequently Asked Questions ==

= Does this plugin work with any theme? =

Yes, in the sense that it works with any block theme that registers its own block patterns. Waygate discovers patterns registered under a configurable prefix (`elayne/` by default, filterable via `waygate_pattern_prefixes`) and assembles pages from them. Elayne is the primary supported theme and ships the pattern library Waygate is designed around.

= Can I use Aludra patterns too? =

Yes. With the Aludra block library active, turn on **Use Aludra patterns** under Tools → Waygate. Aludra's section patterns are then offered alongside the theme's, and a page built only from Aludra patterns is assembled by Aludra's `aludra/compose-page` ability so it stays valid in the block editor.

= Do I need an AI provider to use this plugin? =

No. The pattern catalog and manual page assembly work without one. AI-driven generation from a natural-language description requires a configured WordPress AI Client provider (Mistral, Claude, OpenAI, or Gemini).

= What happens if no AI provider supports text generation? =

The AI generation form is hidden automatically and the admin screen falls back to the pattern catalog.

= Can I use this outside the WordPress admin? =

Yes. Waygate exposes REST endpoints (`GET /wp-json/waygate/v1/patterns`, `POST /wp-json/waygate/v1/pages`) and WordPress Abilities (`waygate/list-patterns`, `waygate/create-page`) for headless and external tool integration.

== Screenshots ==

1. Tools → Waygate admin screen with the pattern catalog and AI generation form

== Changelog ==

= 1.6.0 =
* Added: `waygate/update-post-text` ability — replace text and link targets in a post or page without touching block markup; dry run by default, a find matching more than one text run is refused, `allow_published` guard for live posts
* Added: `waygate_editable_post_types` filter (default `page`, `post`)
* Changed: `update-page-section` and `update-post-text` share their guard and save steps; page error codes are unchanged
* Removed: empty `aygate.php`

= 1.5.0 =
* Added: `waygate/update-page-section` ability — edit an existing pattern-built page from agents or REST with text, link and image-slot replacements; dry run by default, `allow_published` guard for non-draft pages, stored `wp:pattern` references inlined so pages created from plain slugs are editable

= 1.4.0 =
* Added: AI image selection from the Media Library; `waygate/get-pattern` lists a pattern's image slots and `waygate/create-page` accepts `images` pairs
* Added: Page template select in the AI form
* Changed: AI generation runs as a series of short REST requests with per-step progress and a Retry button, so server timeouts no longer cut it off
* Added: `waygate_ai_step_timeout` filter (default 45 seconds)
* Changed: Tested up to WordPress 7.2

= 1.3.0 =
* Changed: AI text personalization uses find/replace pairs instead of rewriting block markup, so personalized pages keep the patterns' markup and stay valid in the editor. It writes in the request's language, leaves statistics, names, phone numbers and emails alone, and reports texts it could not place on Tools → Waygate
* Added: Text and link pairs on `waygate/create-page` and in `wp waygate build` maps; `waygate/get-pattern` ability and `wp waygate get <slug>` command listing a pattern's replaceable texts and links
* Added: `waygate_ai_request_timeout` filter (default 120 seconds)
* Removed: `AI_Integration::rewrite_pattern_texts()`; use `personalize_sections()`

= 1.2.0 =
* Added: "Use Aludra patterns" setting on Tools → Waygate. With the Aludra plugin active, its section patterns are offered too, and a page built only from Aludra patterns is assembled by `aludra/compose-page` so it stays valid in the editor
* Fixed: the server abilities never registered (unregistered ability category); they are now `waygate/list-patterns` and `waygate/create-page`
* Fixed: patterns registered by plugins were never listed

= 1.1.0 =
* Added: `wp waygate build <map.json>` builds pages from a JSON map of pattern slugs without AI, with `--dry-run` and `--references`; `wp waygate list` lists patterns by vertical or page sections
* Added: Vertical select in the AI form, defaulting to the active child theme's vertical; `waygate_verticals` and `waygate_structural_categories` filters
* Changed: The AI is only offered page sections (no headers, footers, templates or full-page patterns), sees pattern descriptions and keywords, and cannot place a slug it was not offered
* Fixed: Backslashes in block markup were stripped from created pages; content is now slashed before `wp_insert_post()`

= 1.0.0 =
* Changed: First stable release; no longer marked Beta
* Added: WordPress.org `readme.txt`, WPCS check, Plugin Check, and release-zip CI workflows

= 0.9.0 =
* Added: Themed text personalization — a second AI call rewrites all visible text (headings, paragraphs, button labels) in each selected pattern to match the prompt's topic, with a checkbox to opt out for faster, original-placeholder generation
* Added: `_waygate_personalized` post meta and a result notice showing whether text was personalized
* Security: AI-rewritten block content is passed through `wp_kses_post()` before insertion

= 0.8.0 =
* Added: Client-side ability `waygate/insert-pattern`, registered via `@wordpress/abilities`, inserts a pattern block at the current cursor position in the block editor

= 0.7.0 =
* Added: REST API endpoints under `waygate/v1` — `GET /patterns` and `POST /pages` (drafts only) — with per-user rate limiting

= 0.6.0 =
* Added: Six built-in prompt templates with a Quick Template dropdown in the admin form
* Changed: Plugin classes renamed to WordPress underscore convention; all files pass WPCS

= 0.5.0 =
* Added: AI reasoning and selected pattern slugs persisted as post meta; "Waygate" meta box in the page editor sidebar

Older entries are trimmed to keep this section within the 5000-character
limit WordPress.org enforces. The complete history is in CHANGELOG.md:
https://github.com/imagewize/waygate/blob/main/CHANGELOG.md

== Upgrade Notice ==

= 1.6.0 =
Adds the `waygate/update-post-text` ability for editing post text, replacing the separate Agent Post Text plugin. No breaking changes.

= 1.5.0 =
Adds the `waygate/update-page-section` ability for editing existing pattern-built pages. No breaking changes.

= 1.4.0 =
Adds AI image selection from the Media Library, a page template picker and timeout-proof stepwise AI generation. Tested with WordPress 7.2.

= 1.3.0 =
AI personalization now replaces texts through find/replace pairs and keeps pages valid in the editor. Removes AI_Integration::rewrite_pattern_texts().

= 1.2.0 =
Fixes the abilities, now named waygate/list-patterns and waygate/create-page, lists plugin-registered patterns, and adds optional Aludra pattern support.

= 1.1.0 =
Adds WP-CLI build and list commands and vertical scoping for AI pages, and fixes stripped backslashes in created pages. No breaking changes.

= 1.0.0 =
First stable release. No breaking changes.

= 0.9.0 =
Adds optional AI text personalization for generated pages. No breaking changes.
