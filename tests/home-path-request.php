<?php
/**
 * Disposable request process for .md URL resolution when the home URL has a path.
 *
 * @package MarkdownAlternate
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals, Squiz.Commenting, WordPress.WP.AlternativeFunctions.json_encode_json_encode, WordPress.Security.EscapeOutput.OutputNotEscaped
// Request doubles declare a class and global WordPress functions in one CLI fixture.
// phpcs:disable WordPress.Files.FileName, Universal.Files.SeparateFunctionsFromOO, Generic.CodeAnalysis.UnusedFunctionParameter.Found

require __DIR__ . '/bootstrap.php';
require dirname( __DIR__ ) . '/vendor/autoload.php';

// WordPress provides these compatibility functions on PHP 7.4 too.
if ( ! function_exists( 'str_starts_with' ) ) {
	function str_starts_with( $haystack, $needle ) {
		return 0 === strncmp( $haystack, $needle, strlen( $needle ) );
	}
}

class WP {
	public $query_vars = array();
}
function home_url( $path = '' ) {
	return 'https://example.com' . $GLOBALS['argv'][1] . $path;
}
function url_to_postid( $url ) {
	return home_url( '/hello-news' ) === $url ? 7 : 0;
}
function get_option( $name ) {
	return 'page_on_front' === $name ? 5 : false;
}
function get_post_status( $post ) {
	return 'publish';
}
function wp_unslash( $value ) {
	return $value;
}
function esc_url_raw( $value ) {
	return $value;
}

$md_alt_posts = array();
foreach ( array( 5, 7 ) as $md_alt_id ) {
	$md_alt_posts[ $md_alt_id ]              = md_alt_test_fixture( 'ordinary' );
	$md_alt_posts[ $md_alt_id ]->ID          = $md_alt_id;
	$md_alt_posts[ $md_alt_id ]->post_status = 'publish';
}
$GLOBALS['md_alt_test_state']['posts'] = $md_alt_posts;

$_SERVER['REQUEST_URI'] = $argv[2];
$md_alt_wp              = new WP();
( new \MarkdownAlternate\Router\RewriteHandler() )->parse_markdown_url( $md_alt_wp );
echo json_encode( $md_alt_wp->query_vars );
