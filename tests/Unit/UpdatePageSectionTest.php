<?php

namespace Imagewize\Waygate\Tests\Unit;

use Imagewize\Waygate\Abilities_API;
use PHPUnit\Framework\TestCase;
use WP_Block_Patterns_Registry;
use WP_Error;

class UpdatePageSectionTest extends TestCase {

	private const MARKUP = <<<'HTML'
<!-- wp:group {"className":"is-style-hero"} -->
<div class="wp-block-group is-style-hero"><!-- wp:heading -->
<h1>Fresh cuts, fair prices</h1>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Walk-ins welcome</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
HTML;

	// Stored block markup carries single backslashes in its JSON; get_post() returns it unslashed.
	private const JSON_MARKUP = <<<'HTML'
<!-- wp:quote {"citation":"Say \"hi\""} -->
<blockquote class="wp-block-quote"><p>Book today</p></blockquote>
<!-- /wp:quote -->
HTML;

	private const IMAGE_MARKUP = <<<'HTML'
<!-- wp:image {"sizeSlug":"full"} -->
<figure class="wp-block-image size-full"><img src="https://example.test/patterns/hero.webp" alt="Hero"/></figure>
<!-- /wp:image -->

<!-- wp:image {"sizeSlug":"full"} -->
<figure class="wp-block-image size-full"><img src="https://example.test/patterns/team.webp" alt="Team"/></figure>
<!-- /wp:image -->
HTML;

	private const SHARED_IMAGE_MARKUP = <<<'HTML'
<!-- wp:image -->
<figure class="wp-block-image"><img src="https://example.test/patterns/shared.webp" alt="One"/></figure>
<!-- /wp:image -->
<!-- wp:image -->
<figure class="wp-block-image"><img src="https://example.test/patterns/shared.webp" alt="Two"/></figure>
<!-- /wp:image -->
HTML;

	protected function setUp(): void {
		parent::setUp();
		WP_Block_Patterns_Registry::get_instance()->reset();
		$GLOBALS['wp_filters']      = [];
		$GLOBALS['wp_options']      = [];
		$GLOBALS['wp_abilities']    = [];
		$GLOBALS['wp_attachments']  = [];
		$GLOBALS['wp_postmeta']     = [];
		$GLOBALS['wp_posts']        = [];
		$GLOBALS['wp_user_caps']    = [];
		$GLOBALS['wp_revisions']    = [];
		$GLOBALS['wp_last_inserted_post'] = null;
	}

	private function add_page( int $id, string $content, string $status = 'draft', string $type = 'page' ): void {
		$GLOBALS['wp_posts'][ $id ] = [
			'ID'           => $id,
			'post_type'    => $type,
			'post_status'  => $status,
			'post_content' => $content,
		];
	}

	private function register_pattern( string $slug, string $content ): void {
		WP_Block_Patterns_Registry::get_instance()->register(
			[
				'slug'        => $slug,
				'title'       => $slug,
				'description' => '',
				'categories'  => [],
				'keywords'    => [],
				'content'     => $content,
			]
		);
	}

	// --- dry run vs apply ---

	public function test_dry_run_reports_change_without_writing(): void {
		$this->add_page( 42, self::MARKUP );

		$result = Abilities_API::update_page_section(
			[ 'page_id' => 42, 'texts' => [ [ 'find' => 'Walk-ins welcome', 'replace' => 'Book online' ] ] ]
		);

		$this->assertIsArray( $result );
		$this->assertTrue( $result['success'] );
		$this->assertFalse( $result['applied'] );
		$this->assertTrue( $result['changed'] );
		$this->assertSame( 42, $result['page_id'] );
		$this->assertSame( 'draft', $result['status'] );
		$this->assertSame( self::MARKUP, $GLOBALS['wp_posts'][42]['post_content'] );
	}

	public function test_apply_writes_the_replaced_content(): void {
		$this->add_page( 42, self::MARKUP );

		$result = Abilities_API::update_page_section(
			[ 'page_id' => 42, 'apply' => true, 'texts' => [ [ 'find' => 'Walk-ins welcome', 'replace' => 'Book online' ] ] ]
		);

		$this->assertTrue( $result['applied'] );
		$this->assertStringContainsString( '<p>Book online</p>', $GLOBALS['wp_posts'][42]['post_content'] );
	}

	public function test_apply_preserves_backslashes_in_block_json(): void {
		$this->add_page( 42, self::JSON_MARKUP );

		$result = Abilities_API::update_page_section(
			[ 'page_id' => 42, 'apply' => true, 'texts' => [ [ 'find' => 'Book today', 'replace' => 'Book now' ] ] ]
		);

		$this->assertIsArray( $result );
		$this->assertTrue( $result['changed'] );

		$stored = $GLOBALS['wp_posts'][42]['post_content'];
		$this->assertStringContainsString( '<!-- wp:quote {"citation":"Say \"hi\""} -->', $stored );
		$this->assertStringContainsString( '<p>Book now</p>', $stored );
	}

	public function test_unmatched_finds_are_warned_and_change_nothing(): void {
		$this->add_page( 42, self::MARKUP );

		$result = Abilities_API::update_page_section(
			[ 'page_id' => 42, 'apply' => true, 'texts' => [ [ 'find' => 'Not on this page', 'replace' => 'x' ] ] ]
		);

		$this->assertFalse( $result['changed'] );
		$this->assertContains( 'Not on this page', $result['warnings'] );
		$this->assertSame( self::MARKUP, $GLOBALS['wp_posts'][42]['post_content'] );
	}

	// --- wp:pattern references (pages built by create-page with plain slugs) ---

	public function test_pattern_references_are_inlined_when_pairs_are_given(): void {
		$this->register_pattern( 'elayne/hero', '<!-- wp:heading --><h1>Pattern headline</h1><!-- /wp:heading -->' );
		$this->add_page( 42, '<!-- wp:pattern {"slug":"elayne/hero"} /-->' );

		$result = Abilities_API::update_page_section(
			[
				'page_id' => 42,
				'apply'   => true,
				'texts'   => [ [ 'find' => 'Pattern headline', 'replace' => 'Real headline' ] ],
			]
		);

		$this->assertIsArray( $result );
		$this->assertTrue( $result['changed'] );
		$this->assertContains(
			'wp:pattern references in the page were expanded so replacements can match; apply stores them inline.',
			$result['warnings']
		);

		$stored = $GLOBALS['wp_posts'][42]['post_content'];
		$this->assertStringContainsString( '<h1>Real headline</h1>', $stored );
		$this->assertStringNotContainsString( 'wp:pattern', $stored );
	}

	public function test_no_pairs_leaves_references_untouched(): void {
		$this->register_pattern( 'elayne/hero', '<!-- wp:heading --><h1>Pattern headline</h1><!-- /wp:heading -->' );
		$this->add_page( 42, '<!-- wp:pattern {"slug":"elayne/hero"} /-->' );

		$result = Abilities_API::update_page_section( [ 'page_id' => 42, 'apply' => true ] );

		$this->assertIsArray( $result );
		$this->assertFalse( $result['changed'] );
		$this->assertSame( [], $result['warnings'] );
		$this->assertSame( '<!-- wp:pattern {"slug":"elayne/hero"} /-->', $GLOBALS['wp_posts'][42]['post_content'] );
	}

	// --- status guard ---

	public function test_apply_refuses_published_page_without_allow_published(): void {
		$this->add_page( 42, self::MARKUP, 'publish' );

		$result = Abilities_API::update_page_section(
			[ 'page_id' => 42, 'apply' => true, 'texts' => [ [ 'find' => 'Walk-ins welcome', 'replace' => 'Book online' ] ] ]
		);

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'waygate_page_protected', $result->get_error_code() );
		$this->assertStringContainsString( 'publish', $result->get_error_message() );
		$this->assertSame( self::MARKUP, $GLOBALS['wp_posts'][42]['post_content'] );
	}

	public function test_apply_refuses_private_and_future_pages_too(): void {
		foreach ( [ 'private', 'future' ] as $status ) {
			$this->add_page( 42, self::MARKUP, $status );

			$result = Abilities_API::update_page_section( [ 'page_id' => 42, 'apply' => true ] );

			$this->assertInstanceOf( WP_Error::class, $result, $status );
			$this->assertSame( 'waygate_page_protected', $result->get_error_code() );
		}
	}

	public function test_draft_pending_and_auto_draft_apply_without_allow_published(): void {
		foreach ( [ 'draft', 'pending', 'auto-draft' ] as $status ) {
			$this->add_page( 42, self::MARKUP, $status );

			$result = Abilities_API::update_page_section(
				[ 'page_id' => 42, 'apply' => true, 'texts' => [ [ 'find' => 'Walk-ins welcome', 'replace' => 'Book online' ] ] ]
			);

			$this->assertIsArray( $result, $status );
			$this->assertTrue( $result['applied'] );
		}
	}

	public function test_published_page_applies_with_allow_published(): void {
		$this->add_page( 42, self::MARKUP, 'publish' );

		$result = Abilities_API::update_page_section(
			[
				'page_id'         => 42,
				'apply'           => true,
				'allow_published' => true,
				'texts'           => [ [ 'find' => 'Walk-ins welcome', 'replace' => 'Book online' ] ],
			]
		);

		$this->assertIsArray( $result );
		$this->assertTrue( $result['applied'] );
		$this->assertStringContainsString( '<p>Book online</p>', $GLOBALS['wp_posts'][42]['post_content'] );
	}

	public function test_dry_run_on_published_page_is_allowed(): void {
		$this->add_page( 42, self::MARKUP, 'publish' );

		$result = Abilities_API::update_page_section(
			[ 'page_id' => 42, 'texts' => [ [ 'find' => 'Walk-ins welcome', 'replace' => 'Book online' ] ] ]
		);

		$this->assertIsArray( $result );
		$this->assertFalse( $result['applied'] );
		$this->assertTrue( $result['changed'] );
	}

	// --- image pairs ---

	public function test_image_pair_shape_warnings_are_specific(): void {
		$this->add_page( 42, self::IMAGE_MARKUP );

		$result = Abilities_API::update_page_section(
			[
				'page_id' => 42,
				'images'  => [
					7,
					[ 'n' => 0 ],
					[ 'id' => 5 ],
					[ 'n' => 9, 'id' => 5 ],
				],
			]
		);

		$this->assertIsArray( $result );
		$this->assertContains( 'An image pair must be an object with "n" and "id"; got integer.', $result['warnings'] );
		$this->assertContains( 'An image pair is missing a numeric "n" or "id".', $result['warnings'] );
		$this->assertContains( 'Image slot 9 does not exist on this page; see its image slots in document order.', $result['warnings'] );
		$this->assertFalse( $result['changed'] );
	}

	public function test_missing_attachment_keeps_the_original_image(): void {
		$this->add_page( 42, self::IMAGE_MARKUP );

		$result = Abilities_API::update_page_section(
			[ 'page_id' => 42, 'images' => [ [ 'n' => 0, 'id' => 999 ] ] ]
		);

		$this->assertContains( 'Image slot 0: attachment 999 was not found; keeping the original image.', $result['warnings'] );
		$this->assertFalse( $result['changed'] );
	}

	public function test_replacing_one_of_two_slots_warns_about_the_kept_one(): void {
		$this->add_page( 42, self::IMAGE_MARKUP );
		$GLOBALS['wp_attachments'][7]                  = 'https://example.test/uploads/new-hero.webp';
		$GLOBALS['wp_postmeta'][7]['_wp_attachment_image_alt'] = 'New hero';

		$result = Abilities_API::update_page_section(
			[ 'page_id' => 42, 'apply' => true, 'images' => [ [ 'n' => 0, 'id' => 7 ] ] ]
		);

		$this->assertIsArray( $result );
		$this->assertTrue( $result['changed'] );
		$this->assertContains( 'Kept the original image for 1 of 2 image slots.', $result['warnings'] );
		$this->assertStringContainsString( 'https://example.test/uploads/new-hero.webp', $GLOBALS['wp_posts'][42]['post_content'] );
		$this->assertStringContainsString( 'https://example.test/patterns/team.webp', $GLOBALS['wp_posts'][42]['post_content'] );
	}

	public function test_shared_image_url_warns_that_every_occurrence_is_replaced(): void {
		$this->add_page( 42, self::SHARED_IMAGE_MARKUP );
		$GLOBALS['wp_attachments'][7] = 'https://example.test/uploads/new.webp';

		$result = Abilities_API::update_page_section(
			[ 'page_id' => 42, 'apply' => true, 'images' => [ [ 'n' => 0, 'id' => 7 ] ] ]
		);

		$this->assertContains(
			'Image https://example.test/patterns/shared.webp appears 2 times on this page; replacing its slot replaces every occurrence.',
			$result['warnings']
		);

		$stored = $GLOBALS['wp_posts'][42]['post_content'];
		$this->assertSame( 2, substr_count( $stored, 'https://example.test/uploads/new.webp' ) );
		$this->assertStringNotContainsString( 'patterns/shared.webp', $stored );
	}

	// --- revisions ---

	public function test_apply_saves_the_pre_edit_content_when_page_has_no_revision(): void {
		$this->add_page( 42, self::MARKUP );

		Abilities_API::update_page_section(
			[ 'page_id' => 42, 'apply' => true, 'texts' => [ [ 'find' => 'Walk-ins welcome', 'replace' => 'Book online' ] ] ]
		);

		$this->assertSame( [ self::MARKUP ], $GLOBALS['wp_revisions'][42] );
	}

	public function test_apply_does_not_add_a_revision_when_one_exists(): void {
		$this->add_page( 42, self::MARKUP );
		$GLOBALS['wp_revisions'][42] = [ 'earlier' ];

		Abilities_API::update_page_section(
			[ 'page_id' => 42, 'apply' => true, 'texts' => [ [ 'find' => 'Walk-ins welcome', 'replace' => 'Book online' ] ] ]
		);

		$this->assertSame( [ 'earlier' ], $GLOBALS['wp_revisions'][42] );
	}

	public function test_dry_run_saves_no_revision(): void {
		$this->add_page( 42, self::MARKUP );

		Abilities_API::update_page_section(
			[ 'page_id' => 42, 'texts' => [ [ 'find' => 'Walk-ins welcome', 'replace' => 'Book online' ] ] ]
		);

		$this->assertArrayNotHasKey( 42, $GLOBALS['wp_revisions'] );
	}

	// --- access control ---

	public function test_unknown_page_returns_not_found(): void {
		$result = Abilities_API::update_page_section( [ 'page_id' => 123 ] );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'waygate_page_not_found', $result->get_error_code() );
	}

	public function test_non_page_post_returns_not_found(): void {
		$this->add_page( 42, '<p>Hello</p>', 'draft', 'post' );

		$result = Abilities_API::update_page_section( [ 'page_id' => 42 ] );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'waygate_page_not_found', $result->get_error_code() );
	}

	public function test_edit_post_capability_is_required(): void {
		$this->add_page( 42, self::MARKUP );
		$GLOBALS['wp_user_caps']['edit_post'] = false;

		$result = Abilities_API::update_page_section( [ 'page_id' => 42 ] );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'waygate_page_forbidden', $result->get_error_code() );
	}
}
