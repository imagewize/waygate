<?php
/**
 * Registers WordPress Abilities API entries for Waygate actions.
 *
 * @package Imagewize\Waygate
 */

namespace Imagewize\Waygate;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the waygate/list-patterns, waygate/get-pattern, waygate/create-page,
 * waygate/update-page-section and waygate/update-post-text abilities.
 *
 * Until 1.1.0 these were named elayne/* and assigned to a "content" category that
 * nothing registers, so WordPress rejected both with a _doing_it_wrong notice and
 * they never existed. Renaming them breaks no client for that reason.
 */
class Abilities_API {

	/**
	 * Hooks into the Abilities API init action.
	 */
	public static function init(): void {
		add_action( 'wp_abilities_api_categories_init', array( self::class, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( self::class, 'register_abilities' ) );
	}

	/**
	 * Registers the ability category. An ability whose category is not registered is
	 * refused by the registry, so this must run on the categories hook, which fires first.
	 */
	public static function register_category(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		wp_register_ability_category(
			'waygate',
			array(
				'label'       => __( 'Waygate', 'waygate' ),
				'description' => __( 'Build pages from registered block patterns.', 'waygate' ),
			)
		);
	}

	/**
	 * JSON schema for a list of {find, replace} pairs.
	 *
	 * @return array
	 */
	private static function pair_list_schema(): array {
		return array(
			'type'  => 'array',
			'items' => array(
				'type'                 => 'object',
				'properties'           => array(
					'find'    => array( 'type' => 'string' ),
					'replace' => array( 'type' => 'string' ),
				),
				'required'             => array( 'find', 'replace' ),
				'additionalProperties' => false,
			),
		);
	}

	/**
	 * Registers the abilities with the WordPress Abilities API.
	 */
	public static function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		wp_register_ability(
			'waygate/list-patterns',
			array(
				'label'               => __( 'List Patterns', 'waygate' ),
				'description'         => __( 'Returns the block patterns Waygate can build pages from, with slug, title, categories and keywords.', 'waygate' ),
				'category'            => 'waygate',
				'input_schema'        => array(
					'type'       => 'object',
					'default'    => array(),
					'properties' => array(
						'category' => array(
							'type'        => 'string',
							'description' => 'Optional category filter, e.g. "hero", "features", "cta".',
						),
					),
				),
				'output_schema'       => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'slug'       => array( 'type' => 'string' ),
							'title'      => array( 'type' => 'string' ),
							'categories' => array(
								'type'  => 'array',
								'items' => array( 'type' => 'string' ),
							),
							'keywords'   => array(
								'type'  => 'array',
								'items' => array( 'type' => 'string' ),
							),
						),
					),
				),
				'execute_callback'    => function ( array $params = array() ): array {
					$patterns = Pattern_Lab::get_patterns();

					if ( ! empty( $params['category'] ) ) {
						$cat      = 'elayne/' . sanitize_key( $params['category'] );
						$patterns = array_values(
							array_filter( $patterns, fn( $p ) => in_array( $cat, $p['categories'], true ) )
						);
					}

					return $patterns;
				},
				'permission_callback' => fn() => current_user_can( 'edit_posts' ),
				'meta'                => array(
					'public'       => true,
					'show_in_rest' => true,
					'annotations'  => array( 'readonly' => true ),
				),
			)
		);

		wp_register_ability(
			'waygate/get-pattern',
			array(
				'label'               => __( 'Get Pattern', 'waygate' ),
				'description'         => __( 'Returns one pattern: its block markup, the exact text strings waygate/create-page can replace ("texts"), its link targets ("links") and its numbered image slots ("images"). Use these strings verbatim as "find" values, and image slot numbers as "n" values in "images" pairs. Each text is one whole text run; a heading with inline emphasis has one text per run.', 'waygate' ),
				'category'            => 'waygate',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'slug' => array(
							'type'        => 'string',
							'description' => 'Pattern slug from waygate/list-patterns.',
						),
					),
					'required'             => array( 'slug' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'slug'        => array( 'type' => 'string' ),
						'title'       => array( 'type' => 'string' ),
						'description' => array( 'type' => 'string' ),
						'categories'  => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
						'keywords'    => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
						'content'     => array( 'type' => 'string' ),
						'texts'       => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
						'links'       => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
						'images'      => array(
							'type'  => 'array',
							'items' => array(
								'type'       => 'object',
								'properties' => array(
									'url' => array( 'type' => 'string' ),
									'alt' => array( 'type' => 'string' ),
								),
							),
						),
					),
				),
				'execute_callback'    => function ( array $params ) {
					$pattern = Pattern_Lab::get_pattern( (string) $params['slug'] );

					return $pattern ?? new \WP_Error( 'unknown_pattern', 'Unknown pattern. Call waygate/list-patterns for valid slugs.' );
				},
				'permission_callback' => fn() => current_user_can( 'edit_posts' ),
				'meta'                => array(
					'public'       => true,
					'show_in_rest' => true,
					'annotations'  => array(
						'readonly'   => true,
						'idempotent' => true,
					),
				),
			)
		);

		wp_register_ability(
			'waygate/create-page',
			array(
				'label'               => __( 'Create Page from Patterns', 'waygate' ),
				'description'         => __( 'Creates a new WordPress page assembled from an ordered list of block patterns. Each item is a pattern slug, or an object with "pattern" plus "texts" and "links": lists of {find, replace} pairs whose find strings come verbatim from waygate/get-pattern, and "images": a list of {n, id} pairs filling the numbered image slots with media-library attachments. Replacements are plain text or URLs, never HTML. Returns warnings for find strings that matched nothing.', 'waygate' ),
				'category'            => 'waygate',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'title'    => array(
							'type'        => 'string',
							'description' => 'Page title.',
						),
						'patterns' => array(
							'type'        => 'array',
							'items'       => array(
								'anyOf' => array(
									array( 'type' => 'string' ),
									array(
										'type'       => 'object',
										'properties' => array(
											'pattern' => array( 'type' => 'string' ),
											'texts'   => self::pair_list_schema(),
											'links'   => self::pair_list_schema(),
											'images'  => array(
												'type'  => 'array',
												'items' => array(
													'type' => 'object',
													'properties' => array(
														'n'  => array( 'type' => 'integer' ),
														'id' => array( 'type' => 'integer' ),
													),
													'required' => array( 'n', 'id' ),
													'additionalProperties' => false,
												),
											),
										),
										'required'   => array( 'pattern' ),
										'additionalProperties' => false,
									),
								),
							),
							'description' => 'Ordered list of pattern slugs or {pattern, texts, links} sections.',
						),
						'status'   => array(
							'type'    => 'string',
							'enum'    => array( 'draft', 'publish' ),
							'default' => 'draft',
						),
					),
					'required'   => array( 'title', 'patterns' ),
				),
				'execute_callback'    => function ( array $params ): array {
					$warnings = array();
					$result   = Pattern_Lab::create_page(
						$params['title'],
						$params['patterns'],
						$params['status'] ?? 'draft',
						$warnings
					);

					if ( is_wp_error( $result ) ) {
						return array(
							'success' => false,
							'error'   => $result->get_error_message(),
						);
					}

					return array(
						'success'  => true,
						'page_id'  => $result,
						'edit_url' => get_edit_post_link( $result, 'raw' ),
						'view_url' => get_permalink( $result ),
						'warnings' => $warnings,
					);
				},
				'permission_callback' => fn() => current_user_can( 'publish_pages' ),
				'meta'                => array(
					'public'       => true,
					'show_in_rest' => true,
					'annotations'  => array( 'idempotent' => true ),
				),
			)
		);

		wp_register_ability(
			'waygate/update-page-section',
			array(
				'label'               => __( 'Update Page Section', 'waygate' ),
				'description'         => __( 'Applies text, link and image replacements to an existing page built from patterns. Find strings come verbatim from the page content (or from waygate/get-pattern for its source pattern) and match whole text runs, never parts of one. Stored wp:pattern references are inlined first so they can be edited. Dry run by default; applying to anything but a draft or pending page needs allow_published. Returns warnings for finds that matched nothing.', 'waygate' ),
				'category'            => 'waygate',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'page_id'         => array(
							'type'        => 'integer',
							'description' => 'ID of the page to edit.',
						),
						'texts'           => self::pair_list_schema(),
						'links'           => self::pair_list_schema(),
						'images'          => array(
							'type'  => 'array',
							'items' => array(
								'type'                 => 'object',
								'properties'           => array(
									'n'  => array( 'type' => 'integer' ),
									'id' => array( 'type' => 'integer' ),
								),
								'required'             => array( 'n', 'id' ),
								'additionalProperties' => false,
							),
						),
						'apply'           => array(
							'type'    => 'boolean',
							'default' => false,
						),
						'allow_published' => array(
							'type'    => 'boolean',
							'default' => false,
						),
					),
					'required'   => array( 'page_id' ),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'success'  => array( 'type' => 'boolean' ),
						'applied'  => array( 'type' => 'boolean' ),
						'page_id'  => array( 'type' => 'integer' ),
						'status'   => array( 'type' => 'string' ),
						'changed'  => array( 'type' => 'boolean' ),
						'warnings' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
					),
				),
				'execute_callback'    => function ( array $params ): array {
					$result = self::update_page_section( $params );

					if ( is_wp_error( $result ) ) {
						return array(
							'success' => false,
							'error'   => $result->get_error_message(),
						);
					}

					return $result;
				},
				'permission_callback' => fn() => current_user_can( 'edit_pages' ),
				'meta'                => array(
					'public'       => true,
					'show_in_rest' => true,
					'annotations'  => array( 'idempotent' => true ),
				),
			)
		);

		wp_register_ability(
			'waygate/update-post-text',
			array(
				'label'               => __( 'Update Post Text', 'waygate' ),
				'description'         => __( 'Replaces visible text and link targets in a post or page without touching block markup. Find strings come verbatim from the content and match whole text runs; a find that matches more than one run is refused. Dry run by default; applying to anything but a draft or pending post needs allow_published. Returns the changes and warnings for finds that matched nothing.', 'waygate' ),
				'category'            => 'waygate',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'         => array(
							'type'        => 'integer',
							'description' => 'ID of the post to edit.',
						),
						'texts'           => self::pair_list_schema(),
						'links'           => self::pair_list_schema(),
						'apply'           => array(
							'type'    => 'boolean',
							'default' => false,
						),
						'allow_published' => array(
							'type'    => 'boolean',
							'default' => false,
						),
					),
					'required'   => array( 'post_id' ),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'success'  => array( 'type' => 'boolean' ),
						'applied'  => array( 'type' => 'boolean' ),
						'post_id'  => array( 'type' => 'integer' ),
						'status'   => array( 'type' => 'string' ),
						'changed'  => array( 'type' => 'boolean' ),
						'changes'  => array(
							'type'  => 'array',
							'items' => array(
								'type'       => 'object',
								'properties' => array(
									'before' => array( 'type' => 'string' ),
									'after'  => array( 'type' => 'string' ),
								),
							),
						),
						'warnings' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
					),
				),
				'execute_callback'    => function ( array $params ): array {
					$result = self::update_post_text( $params );

					if ( is_wp_error( $result ) ) {
						return array(
							'success' => false,
							'error'   => $result->get_error_message(),
						);
					}

					return $result;
				},
				'permission_callback' => fn() => current_user_can( 'edit_posts' ),
				'meta'                => array(
					'public'       => true,
					'show_in_rest' => true,
					'annotations'  => array(
						'idempotent'   => true,
						'instructions' => 'Dry run first (apply false), review the changes, then call again with apply true.',
					),
				),
			)
		);
	}

	/**
	 * Post types the text-edit abilities may touch. Products, templates and other types are
	 * out unless a site adds them with the waygate_editable_post_types filter.
	 *
	 * @return string[]
	 */
	public static function editable_post_types(): array {
		$types = apply_filters( 'waygate_editable_post_types', array( 'page', 'post' ) );

		return array_values( array_filter( is_array( $types ) ? $types : array(), 'is_string' ) );
	}

	/**
	 * Load a post for editing: right type, editable by the caller, and not live unless allowed.
	 *
	 * Error codes are waygate_{$noun}_not_found, _forbidden and _protected, so the page ability
	 * keeps the codes it has always returned.
	 *
	 * @param array    $params Ability input (post id under $id_key, apply, allow_published).
	 * @param string   $id_key Input key holding the post ID.
	 * @param string[] $types  Allowed post types.
	 * @param string   $noun   Lowercase noun for messages and error codes, e.g. "page".
	 * @return \WP_Post|\WP_Error
	 */
	private static function load_editable_post( array $params, string $id_key, array $types, string $noun ) {
		$post = get_post( (int) ( $params[ $id_key ] ?? 0 ) );

		if ( ! $post || ! in_array( $post->post_type, $types, true ) ) {
			return new \WP_Error( "waygate_{$noun}_not_found", ucfirst( $noun ) . ' not found.' );
		}

		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return new \WP_Error( "waygate_{$noun}_forbidden", "You are not allowed to edit this {$noun}." );
		}

		if ( ! empty( $params['apply'] ) && ! in_array( $post->post_status, array( 'draft', 'pending', 'auto-draft' ), true ) && empty( $params['allow_published'] ) ) {
			return new \WP_Error(
				"waygate_{$noun}_protected",
				sprintf( ucfirst( $noun ) . ' status is "%s"; pass allow_published to apply changes.', $post->post_status )
			);
		}

		return $post;
	}

	/**
	 * Store edited content, keeping what the post held before as a revision.
	 *
	 * WordPress saves a revision of the new content on update, so a post that has never
	 * been revised would otherwise have no copy of its previous content.
	 *
	 * @param \WP_Post $post    Post being edited.
	 * @param string   $stored  Content before the edit.
	 * @param string   $content Content after the edit.
	 * @return true|\WP_Error
	 */
	private static function save_content( $post, string $stored, string $content ) {
		if ( $content !== $stored && ! wp_get_post_revisions( $post->ID ) ) {
			wp_save_post_revision( $post->ID );
		}

		$result = wp_update_post(
			array(
				'ID'           => $post->ID,
				'post_content' => wp_slash( $content ),
			),
			true
		);

		return is_wp_error( $result ) ? $result : true;
	}

	/**
	 * Replace text and link targets in a post's content, leaving block markup alone.
	 *
	 * Same whole-text-run rules as update-page-section, for posts as well as pages, minus
	 * images and pattern expansion. Unlike the page ability, a find that matches more than
	 * one text run is an error, so a short find cannot rewrite text elsewhere in the post.
	 * Dry run by default; WordPress keeps a revision on apply.
	 *
	 * @param array $params Ability input.
	 * @return array|\WP_Error Result array, or an error.
	 */
	public static function update_post_text( array $params ) {
		$post = self::load_editable_post( $params, 'post_id', self::editable_post_types(), 'post' );

		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$texts = Text_Replace::pairs_to_map( $params['texts'] ?? array(), 'sanitize_text_field' );
		$links = Text_Replace::pairs_to_map( $params['links'] ?? array(), 'esc_url_raw' );

		if ( empty( $texts ) && empty( $links ) ) {
			return new \WP_Error( 'waygate_post_no_replacements', 'Give at least one text or link pair.' );
		}

		$stored = $post->post_content;

		foreach ( array_keys( $texts ) as $find ) {
			$count = Text_Replace::count_text( $stored, (string) $find );

			if ( $count > 1 ) {
				return new \WP_Error(
					'waygate_post_ambiguous',
					sprintf( 'Find "%1$s" matched %2$d text runs; exactly one match is required.', $find, $count )
				);
			}
		}

		$new_content = Text_Replace::apply( $stored, $texts, $links );
		$unmatched   = Text_Replace::unmatched( $stored, $texts, $links );
		$changes     = array();

		foreach ( $texts as $find => $replace ) {
			if ( ! in_array( (string) $find, $unmatched, true ) ) {
				$changes[] = array(
					'before' => (string) $find,
					'after'  => $replace,
				);
			}
		}

		$apply = ! empty( $params['apply'] );

		if ( $apply ) {
			$saved = self::save_content( $post, $stored, $new_content );

			if ( is_wp_error( $saved ) ) {
				return $saved;
			}
		}

		return array(
			'success'  => true,
			'applied'  => $apply,
			'post_id'  => $post->ID,
			'status'   => $post->post_status,
			'changed'  => $new_content !== $stored,
			'changes'  => $changes,
			'warnings' => $unmatched,
		);
	}

	/**
	 * Apply text, link and image replacements to an existing page's content.
	 *
	 * The same whole-text-run rules as create-page, against the page's stored markup:
	 * finds come verbatim from the page (or its source pattern), image pairs address
	 * the page's image slots, numbered from 0 in document order. When replacements are
	 * requested, stored wp:pattern references are inlined first (as create-page does
	 * once any section carries pairs), so reference-built pages are editable too.
	 * Dry run by default; applying to anything but a draft, pending or auto-draft page
	 * needs allow_published, and WordPress saves a revision on apply so a bad edit
	 * rolls back in the editor.
	 *
	 * @param array $params Ability input.
	 * @return array|\WP_Error Result array, or an error.
	 */
	public static function update_page_section( array $params ) {
		$page = self::load_editable_post( $params, 'page_id', array( 'page' ), 'page' );

		if ( is_wp_error( $page ) ) {
			return $page;
		}

		$apply = ! empty( $params['apply'] );

		// get_post() already returns unslashed content, so backslashes in block JSON are
		// intact here; wp_slash() on the write below restores the slashed form
		// wp_update_post() expects, keeping the round trip lossless.
		$stored = $page->post_content;

		$has_pairs = ! empty( $params['texts'] ) || ! empty( $params['links'] ) || ! empty( $params['images'] );
		$content   = $has_pairs ? Pattern_Lab::expand_pattern_references( $stored ) : $stored;

		$slots    = Text_Replace::images( $content );
		$images   = array();
		$warnings = array();

		if ( $content !== $stored ) {
			$warnings[] = 'wp:pattern references in the page were expanded so replacements can match; apply stores them inline.';
		}

		$image_pairs = is_array( $params['images'] ?? null ) ? $params['images'] : array();

		foreach ( $image_pairs as $pair ) {
			if ( ! is_array( $pair ) ) {
				$warnings[] = 'An image pair must be an object with "n" and "id"; got ' . gettype( $pair ) . '.';
				continue;
			}

			if ( ! isset( $pair['n'], $pair['id'] ) || ! is_numeric( $pair['n'] ) || ! is_numeric( $pair['id'] ) ) {
				$warnings[] = 'An image pair is missing a numeric "n" or "id".';
				continue;
			}

			$n = (int) $pair['n'];

			if ( ! isset( $slots[ $n ] ) ) {
				$warnings[] = sprintf( 'Image slot %d does not exist on this page; see its image slots in document order.', $n );
				continue;
			}

			$slot = $slots[ $n ];
			$url  = Pattern_Lab::attachment_image_url( (int) $pair['id'] );

			if ( '' === $url ) {
				$warnings[] = sprintf( 'Image slot %d: attachment %d was not found; keeping the original image.', $n, (int) $pair['id'] );
				continue;
			}

			$images[ $slot['url'] ] = array(
				'url' => $url,
				'alt' => Pattern_Lab::attachment_alt( (int) $pair['id'] ),
				'id'  => (int) $pair['id'],
			);
		}

		if ( ! empty( $images ) && count( $images ) < count( $slots ) ) {
			$warnings[] = sprintf( 'Kept the original image for %d of %d image slots.', count( $slots ) - count( $images ), count( $slots ) );
		}

		// Slots are deduplicated by URL, so one replacement rewrites every occurrence of it.
		foreach ( array_keys( $images ) as $old_url ) {
			$encoded     = htmlspecialchars( $old_url, ENT_QUOTES, 'UTF-8' );
			$occurrences = substr_count( $content, $old_url );

			if ( $encoded !== $old_url ) {
				$occurrences += substr_count( $content, $encoded );
			}

			if ( $occurrences > 1 ) {
				$warnings[] = sprintf( 'Image %s appears %d times on this page; replacing its slot replaces every occurrence.', $old_url, $occurrences );
			}
		}

		$texts = Text_Replace::pairs_to_map( $params['texts'] ?? array(), 'sanitize_text_field' );
		$links = Text_Replace::pairs_to_map( $params['links'] ?? array(), 'esc_url_raw' );

		$warnings = array_merge(
			$warnings,
			Text_Replace::unmatched( $content, $texts, $links ),
			Text_Replace::unmatched_images( $content, $images )
		);

		$new_content = Text_Replace::apply( $content, $texts, $links, $images );

		if ( $apply ) {
			$saved = self::save_content( $page, $stored, $new_content );

			if ( is_wp_error( $saved ) ) {
				return $saved;
			}
		}

		return array(
			'success'  => true,
			'applied'  => $apply,
			'page_id'  => $page->ID,
			'status'   => $page->post_status,
			'changed'  => $new_content !== $stored,
			'warnings' => $warnings,
		);
	}
}
