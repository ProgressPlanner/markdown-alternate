<?php
/**
 * .md URL resolution when the home URL has a path.
 *
 * @package MarkdownAlternate
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals

foreach (
	array(
		'front page, no home path'             => array( '', '/index.md', 5 ),
		'front page, subdirectory'             => array( '/blog', '/blog/index.md', 5 ),
		'front page, language folder'          => array( '/en', '/en/index.md', 5 ),
		'front page, root URL on folder sites' => array( '/en', '/index.md', 5 ),
		'post, subdirectory'                   => array( '/blog', '/blog/hello-news.md', 7 ),
	) as $md_alt_case => list( $md_alt_home_path, $md_alt_uri, $md_alt_id )
) {
	$md_alt_tests[ 'Markdown URL resolves: ' . $md_alt_case ] = static function () use ( $md_alt_home_path, $md_alt_uri, $md_alt_id ) {
		$command = escapeshellarg( PHP_BINARY ) . ' -d display_errors=stderr ' . escapeshellarg( __DIR__ . '/home-path-request.php' ) . ' ' . escapeshellarg( $md_alt_home_path ) . ' ' . escapeshellarg( $md_alt_uri );
		$output  = (string) shell_exec( $command ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_shell_exec -- Each case needs its own home_url() double.
		$vars    = json_decode( $output, true );
		md_alt_assert_same( $md_alt_id, $vars['p'] ?? null, $md_alt_uri . ' ' . $output );
	};
}
