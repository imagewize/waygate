<?php

namespace Imagewize\Waygate\Tests\Unit;

use Imagewize\Waygate\Abilities_API;
use PHPUnit\Framework\TestCase;
use WP_Error;

class UpdatePostTextTest extends TestCase {

	private const POST = <<<'HTML'
<!-- wp:paragraph -->
<p>Our spring sale starts Monday.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Questions? <a href="/contact">Get in touch</a></p>
<!-- /wp:paragraph -->
<!-- wp:quote {"citation":"Say \"hi\""} -->
<blockquote class="wp-block-quote"><p>Book today</p></blockquote>
<!-- /wp:quote -->
HTML;

	private const DUPLICATE = <<<'HTML'
<!-- wp:paragraph -->
<p>Read more</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Read more</p>
<!-- /wp:paragraph -->
HTML;

	protected function setUp(): void {
		parent::setUp();
		$GLOBALS['wp_filters']   = [];
		$GLOBALS['wp_posts']     = [];
		$GLOBALS['wp_user_caps'] = [];
		$GLOBALS['wp_revisions'] = [];
		$GLOBALS['wp_last_inserted_post'] = null;
	}

	private function add_post( int $id, string $content, string $status = 'draft', string $type = 'post' ): void {
		$GLOBALS['wp_posts'][ $id ] = [
			'ID'           => $id,
			'post_type'    => $type,
			'post_status'  => $status,
			'post_content' => $content,
		];
	}

	private function text( string $find, string $replace ): array {
		return [ 'find' => $find, 'replace' => $replace ];
	}

	public function test_dry_run_reports_changes_without_writing(): void {
		$this->add_post( 7, self::POST );

		$result = Abilities_API::update_post_text(
			[ 'post_id' => 7, 'texts' => [ $this->text( 'Our spring sale starts Monday.', 'Our summer sale starts Friday.' ) ] ]
		);

		$this->assertIsArray( $result );
		$this->assertTrue( $result['success'] );
		$this->assertFalse( $result['applied'] );
		$this->assertTrue( $result['changed'] );
		$this->assertSame( [ [ 'before' => 'Our spring sale starts Monday.', 'after' => 'Our summer sale starts Friday.' ] ], $result['changes'] );
		$this->assertSame( self::POST, $GLOBALS['wp_posts'][7]['post_content'] );
	}

	public function test_apply_writes_text_and_keeps_block_markup_and_json(): void {
		$this->add_post( 7, self::POST );

		$result = Abilities_API::update_post_text(
			[ 'post_id' => 7, 'apply' => true, 'texts' => [ $this->text( 'Book today', 'Book now' ) ] ]
		);

		$this->assertTrue( $result['applied'] );

		$stored = $GLOBALS['wp_posts'][7]['post_content'];
		$this->assertStringContainsString( '<p>Book now</p>', $stored );
		$this->assertStringContainsString( '<!-- wp:quote {"citation":"Say \"hi\""} -->', $stored );
	}

	public function test_links_are_replaced(): void {
		$this->add_post( 7, self::POST );

		$result = Abilities_API::update_post_text(
			[ 'post_id' => 7, 'apply' => true, 'links' => [ $this->text( '/contact', '/book' ) ] ]
		);

		$this->assertTrue( $result['changed'] );
		$this->assertStringContainsString( 'href="/book"', $GLOBALS['wp_posts'][7]['post_content'] );
	}

	public function test_replacement_cannot_inject_markup(): void {
		$this->add_post( 7, self::POST );

		Abilities_API::update_post_text(
			[ 'post_id' => 7, 'apply' => true, 'texts' => [ $this->text( 'Book today', '<script>alert(1)</script>Book now' ) ] ]
		);

		$this->assertStringNotContainsString( '<script>', $GLOBALS['wp_posts'][7]['post_content'] );
	}

	public function test_part_of_a_text_run_does_not_match(): void {
		$this->add_post( 7, self::POST );

		$result = Abilities_API::update_post_text(
			[ 'post_id' => 7, 'apply' => true, 'texts' => [ $this->text( 'spring sale', 'summer sale' ) ] ]
		);

		$this->assertFalse( $result['changed'] );
		$this->assertContains( 'spring sale', $result['warnings'] );
		$this->assertSame( self::POST, $GLOBALS['wp_posts'][7]['post_content'] );
	}

	public function test_find_matching_two_text_runs_is_an_error(): void {
		$this->add_post( 7, self::DUPLICATE );

		$result = Abilities_API::update_post_text(
			[ 'post_id' => 7, 'apply' => true, 'texts' => [ $this->text( 'Read more', 'Learn more' ) ] ]
		);

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'waygate_post_ambiguous', $result->get_error_code() );
		$this->assertSame( self::DUPLICATE, $GLOBALS['wp_posts'][7]['post_content'] );
	}

	public function test_no_pairs_is_an_error(): void {
		$this->add_post( 7, self::POST );

		$result = Abilities_API::update_post_text( [ 'post_id' => 7 ] );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'waygate_post_no_replacements', $result->get_error_code() );
	}

	public function test_published_post_needs_allow_published_to_apply(): void {
		$this->add_post( 7, self::POST, 'publish' );
		$pairs = [ $this->text( 'Book today', 'Book now' ) ];

		$dry = Abilities_API::update_post_text( [ 'post_id' => 7, 'texts' => $pairs ] );
		$this->assertIsArray( $dry );

		$refused = Abilities_API::update_post_text( [ 'post_id' => 7, 'apply' => true, 'texts' => $pairs ] );
		$this->assertInstanceOf( WP_Error::class, $refused );
		$this->assertSame( 'waygate_post_protected', $refused->get_error_code() );
		$this->assertSame( self::POST, $GLOBALS['wp_posts'][7]['post_content'] );

		$allowed = Abilities_API::update_post_text( [ 'post_id' => 7, 'apply' => true, 'allow_published' => true, 'texts' => $pairs ] );
		$this->assertTrue( $allowed['applied'] );
	}

	public function test_other_post_types_are_refused_until_a_filter_allows_them(): void {
		$this->add_post( 7, self::POST, 'draft', 'product' );
		$pairs = [ $this->text( 'Book today', 'Book now' ) ];

		$result = Abilities_API::update_post_text( [ 'post_id' => 7, 'apply' => true, 'texts' => $pairs ] );
		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'waygate_post_not_found', $result->get_error_code() );

		add_filter( 'waygate_editable_post_types', fn( $types ) => array_merge( $types, [ 'product' ] ) );

		$result = Abilities_API::update_post_text( [ 'post_id' => 7, 'apply' => true, 'texts' => $pairs ] );
		$this->assertIsArray( $result );
		$this->assertTrue( $result['applied'] );
	}

	public function test_pages_are_editable_too(): void {
		$this->add_post( 7, self::POST, 'draft', 'page' );

		$result = Abilities_API::update_post_text(
			[ 'post_id' => 7, 'apply' => true, 'texts' => [ $this->text( 'Book today', 'Book now' ) ] ]
		);

		$this->assertIsArray( $result );
		$this->assertTrue( $result['applied'] );
	}

	public function test_missing_post_and_missing_capability(): void {
		$missing = Abilities_API::update_post_text( [ 'post_id' => 99 ] );
		$this->assertInstanceOf( WP_Error::class, $missing );
		$this->assertSame( 'waygate_post_not_found', $missing->get_error_code() );

		$this->add_post( 7, self::POST );
		$GLOBALS['wp_user_caps']['edit_post'] = false;

		$forbidden = Abilities_API::update_post_text( [ 'post_id' => 7, 'texts' => [ $this->text( 'Book today', 'x' ) ] ] );
		$this->assertInstanceOf( WP_Error::class, $forbidden );
		$this->assertSame( 'waygate_post_forbidden', $forbidden->get_error_code() );
	}

	public function test_apply_saves_the_pre_edit_content_when_post_has_no_revision(): void {
		$this->add_post( 7, self::POST );

		Abilities_API::update_post_text(
			[ 'post_id' => 7, 'apply' => true, 'texts' => [ $this->text( 'Book today', 'Book now' ) ] ]
		);

		$this->assertSame( [ self::POST ], $GLOBALS['wp_revisions'][7] );
	}

	public function test_count_text_counts_whole_runs_and_text_attributes(): void {
		$this->assertSame( 2, \Imagewize\Waygate\Text_Replace::count_text( self::DUPLICATE, 'Read more' ) );
		$this->assertSame( 1, \Imagewize\Waygate\Text_Replace::count_text( self::POST, 'Book today' ) );
		$this->assertSame( 1, \Imagewize\Waygate\Text_Replace::count_text( self::POST, 'Say "hi"' ) );
		$this->assertSame( 0, \Imagewize\Waygate\Text_Replace::count_text( self::POST, 'spring sale' ) );
	}
}
