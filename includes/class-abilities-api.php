<?php
/**
 * Registers WordPress Abilities API entries for Waygate actions.
 *
 * @package Imagewize\Waygate
 */

namespace Imagewize\Waygate;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the waygate/list-patterns, waygate/get-pattern, waygate/create-page and
 * waygate/update-page-section abilities.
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
		$page = get_post( (int) ( $params['page_id'] ?? 0 ) );

		if ( ! $page || 'page' !== $page->post_type ) {
			return new \WP_Error( 'waygate_page_not_found', 'Page not found.' );
		}

		if ( ! current_user_can( 'edit_post', $page->ID ) ) {
			return new \WP_Error( 'waygate_page_forbidden', 'You are not allowed to edit this page.' );
		}

		$apply = ! empty( $params['apply'] );

		if ( $apply && ! in_array( $page->post_status, array( 'draft', 'pending', 'auto-draft' ), true ) && empty( $params['allow_published'] ) ) {
			return new \WP_Error(
				'waygate_page_protected',
				sprintf( 'Page status is "%s"; pass allow_published to apply changes.', $page->post_status )
			);
		}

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
			// WordPress saves a revision of the new content on update, so a page that has
			// never been revised would have no copy of what it held before this edit.
			if ( $new_content !== $stored && ! wp_get_post_revisions( $page->ID ) ) {
				wp_save_post_revision( $page->ID );
			}

			$result = wp_update_post(
				array(
					'ID'           => $page->ID,
					'post_content' => wp_slash( $new_content ),
				),
				true
			);

			if ( is_wp_error( $result ) ) {
				return $result;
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
