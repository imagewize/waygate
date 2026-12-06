<?php

define( 'ABSPATH', __DIR__ . '/../' );

// --- Minimal WordPress function stubs ---

$GLOBALS['wp_filters'] = [];

function add_filter( string $tag, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	$GLOBALS['wp_filters'][ $tag ][] = $callback;
	return true;
}

function add_action( string $tag, callable|array $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	return true;
}

function apply_filters( string $tag, mixed $value, mixed ...$args ): mixed {
	foreach ( $GLOBALS['wp_filters'][ $tag ] ?? [] as $callback ) {
		$value = $callback( $value, ...$args );
	}
	return $value;
}

function remove_all_filters( string $tag ): void {
	unset( $GLOBALS['wp_filters'][ $tag ] );
}

function sanitize_text_field( string $str ): string {
	return trim( strip_tags( $str ) );
}

function wp_kses_post( string $data ): string {
	return preg_replace( '#<script\b[^>]*>[\s\S]*?</script>#i', '', $data );
}

$GLOBALS['wp_theme'] = [ 'stylesheet' => 'elayne', 'template' => 'elayne' ];

function get_stylesheet(): string {
	return $GLOBALS['wp_theme']['stylesheet'];
}

function get_template(): string {
	return $GLOBALS['wp_theme']['template'];
}

function sanitize_title( string $title ): string {
	return strtolower( trim( preg_replace( '/[^A-Za-z0-9-]+/', '-', $title ), '-' ) );
}

function wp_slash( mixed $value ): mixed {
	return is_array( $value ) ? array_map( 'wp_slash', $value ) : ( is_string( $value ) ? addslashes( $value ) : $value );
}

function esc_attr( string $str ): string {
	return htmlspecialchars( $str, ENT_QUOTES );
}

function esc_url_raw( string $url ): string {
	$url = trim( $url );
	return preg_match( '#^(https?://|/|\#|mailto:|tel:)#i', $url ) ? $url : '';
}

function is_wp_error( mixed $thing ): bool {
	return $thing instanceof WP_Error;
}

function wp_insert_post( array $args, bool $wp_error = false ): int|WP_Error {
	// Like core, unslash the input, so tests see what would reach the database.
	$GLOBALS['wp_last_inserted_post'] = array_map( fn( $v ) => is_string( $v ) ? stripslashes( $v ) : $v, $args );
	return 1;
}

function wp_update_post( array $args, bool $wp_error = false ): int|WP_Error {
	$id = (int) ( $args['ID'] ?? 0 );

	if ( ! isset( $GLOBALS['wp_posts'][ $id ] ) ) {
		return $wp_error ? new WP_Error( 'invalid_post', 'Invalid post ID.' ) : 0;
	}

	// Like core, unslash the input, so tests see what would reach the database.
	foreach ( $args as $key => $value ) {
		$GLOBALS['wp_posts'][ $id ][ $key ] = is_string( $value ) ? stripslashes( $value ) : $value;
	}

	return $id;
}

$GLOBALS['wp_revisions'] = [];

function wp_get_post_revisions( int $post_id ): array {
	return $GLOBALS['wp_revisions'][ $post_id ] ?? [];
}

function wp_save_post_revision( int $post_id ): int {
	$GLOBALS['wp_revisions'][ $post_id ][] = $GLOBALS['wp_posts'][ $post_id ]['post_content'] ?? '';
	return count( $GLOBALS['wp_revisions'][ $post_id ] );
}

$GLOBALS['wp_options']   = [];
$GLOBALS['wp_abilities'] = [];

function get_option( string $name, mixed $default = false ): mixed {
	return $GLOBALS['wp_options'][ $name ] ?? $default;
}

function wp_has_ability( string $name ): bool {
	return isset( $GLOBALS['wp_abilities'][ $name ] );
}

function wp_get_ability( string $name ): ?object {
	return $GLOBALS['wp_abilities'][ $name ] ?? null;
}

$GLOBALS['wp_user_caps'] = [];

function current_user_can( string $capability ): bool {
	if ( array_key_exists( $capability, $GLOBALS['wp_user_caps'] ) ) {
		return (bool) $GLOBALS['wp_user_caps'][ $capability ];
	}
	return true;
}

function get_current_user_id(): int {
	return 1;
}

$GLOBALS['wp_transients'] = [];

function get_transient( string $key ): mixed {
	return $GLOBALS['wp_transients'][ $key ] ?? false;
}

function set_transient( string $key, mixed $value, int $expiration = 0 ): bool {
	$GLOBALS['wp_transients'][ $key ] = $value;
	return true;
}

function sanitize_key( string $key ): string {
	return strtolower( preg_replace( '/[^a-z0-9_-]/', '', $key ) );
}

function sanitize_file_name( string $filename ): string {
	return preg_replace( '/[^a-zA-Z0-9._-]/', '', $filename );
}

$GLOBALS['wp_postmeta'] = [];

function update_post_meta( int $post_id, string $meta_key, mixed $meta_value ): bool {
	$GLOBALS['wp_postmeta'][ $post_id ][ $meta_key ] = $meta_value;
	return true;
}

function get_post_meta( int $post_id, string $key = '', bool $single = false ): mixed {
	return $GLOBALS['wp_postmeta'][ $post_id ][ $key ] ?? '';
}

function absint( mixed $number ): int {
	return abs( (int) $number );
}

function wp_parse_url( mixed $url, int $component = -1 ): mixed {
	return parse_url( $url, $component );
}

$GLOBALS['wp_attachments'] = [];

function wp_get_attachment_url( int $id ): string|false {
	return $GLOBALS['wp_attachments'][ $id ] ?? false;
}

function wp_get_attachment_image_url( int $id, mixed $size = 'thumbnail' ): string|false {
	return $GLOBALS['wp_attachments'][ $id ] ?? false;
}

class WP_Post {
	public function __construct( private array $data ) {}

	public function __get( string $name ): mixed {
		return $this->data[ $name ] ?? null;
	}
}

$GLOBALS['wp_posts'] = [];

function get_post( ?int $id ): ?WP_Post {
	return isset( $GLOBALS['wp_posts'][ $id ] ) ? new WP_Post( $GLOBALS['wp_posts'][ $id ] ) : null;
}

function wp_json_encode( mixed $value, int $options = 0 ): string|false {
	return json_encode( $value, $options );
}

function current_time( string $type ): string {
	return '2026-11-18 00:00:00';
}

function get_edit_post_link( int $id, string $context = 'display' ): string {
	return "https://example.com/wp-admin/post.php?post={$id}&action=edit";
}

function get_permalink( int $id ): string {
	return "https://example.com/?page_id={$id}";
}

function rest_ensure_response( mixed $data ): WP_REST_Response {
	if ( $data instanceof WP_REST_Response ) {
		return $data;
	}
	return new WP_REST_Response( $data );
}

$GLOBALS['wp_rest_routes'] = [];

function register_rest_route( string $namespace, string $route, array $args ): bool {
	$GLOBALS['wp_rest_routes'][ $namespace . $route ] = $args;
	return true;
}

// --- WordPress class stubs ---

class WP_Error {
	public function __construct(
		private string $code = '',
		private string $message = '',
		private mixed $data = null
	) {}

	public function get_error_code(): string { return $this->code; }
	public function get_error_message(): string { return $this->message; }
	public function get_error_data(): mixed { return $this->data; }
}

class WP_REST_Server {
	const READABLE  = 'GET';
	const CREATABLE = 'POST';
}

class WP_REST_Request {
	private array $params;

	public function __construct( array $params = [] ) {
		$this->params = $params;
	}

	public function get_param( string $key ): mixed {
		return $this->params[ $key ] ?? null;
	}
}

class WP_REST_Response {
	public function __construct(
		private mixed $data = null,
		private int $status = 200
	) {}

	public function get_data(): mixed { return $this->data; }
	public function get_status(): int { return $this->status; }
}

class WP_Block_Patterns_Registry {
	private static ?self $instance = null;
	private array $patterns        = [];

	private function __construct() {}

	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function register( array $pattern ): void {
		$this->patterns[] = $pattern;
	}

	public function get_all_registered(): array {
		return $this->patterns;
	}

	public function get_registered( string $slug ): ?array {
		foreach ( $this->patterns as $pattern ) {
			if ( ( $pattern['name'] ?? $pattern['slug'] ?? '' ) === $slug ) {
				return $pattern;
			}
		}
		return null;
	}

	public function reset(): void {
		$this->patterns = [];
	}
}

require_once __DIR__ . '/../vendor/autoload.php';
