<?php
/**
 * Yoast SEO llms.txt integration.
 *
 * Rewrites URLs in Yoast's llms.txt to point to .md versions
 * for post types supported by Markdown Alternate.
 *
 * @package MarkdownAlternate
 */

namespace MarkdownAlternate\Integration;

use MarkdownAlternate\PostTypeSupport;
use MarkdownAlternate\Router\UrlConverter;

/**
 * Filters post URLs to .md during Yoast SEO's llms.txt generation.
 *
 * Wraps Yoast's generation triggers with permalink filters so URLs
 * are rewritten inline — no file post-processing needed.
 */
class YoastLlmsTxt {

    /**
     * Whether we're currently inside llms.txt generation.
     *
     * @var bool
     */
    private bool $generating = false;

	/**
	 * Whether a noindex lookup is resolving Yoast metadata and permalinks.
	 *
	 * @var bool
	 */
	private bool $checking_noindex = false;

    /**
     * Register hooks to wrap Yoast's llms.txt generation.
     *
     * @return void
     */
    public function register(): void {
        // Wrap each trigger that causes Yoast to (re)generate the llms.txt file.
        // Priority 9 = before Yoast's priority 10, priority 11 = after.
        foreach ( [ 'update_option_wpseo', 'update_option_wpseo_llmstxt', 'wpseo_llms_txt_population' ] as $action ) {
            add_action( $action, [ $this, 'start' ], 9, 0 );
            add_action( $action, [ $this, 'stop' ], 11, 0 );
        }
    }

    /**
     * Enable URL rewriting before Yoast generates the file.
     *
     * @return void
     */
    public function start(): void {
        if ( $this->generating ) {
            return;
        }
        $this->generating = true;

        // from_meta() path: $meta->canonical goes through this filter.
        add_filter( 'wpseo_canonical', [ $this, 'rewrite_canonical' ], 10, 2 );

        // from_post() fallback path: uses get_permalink() directly.
        add_filter( 'post_link', [ $this, 'rewrite_post_link' ], 10, 2 );
        add_filter( 'page_link', [ $this, 'rewrite_post_link' ], 10, 2 );
        add_filter( 'post_type_link', [ $this, 'rewrite_post_link' ], 10, 2 );
    }

    /**
     * Disable URL rewriting after Yoast finishes generating.
     *
     * @return void
     */
    public function stop(): void {
        if ( ! $this->generating ) {
            return;
        }
        $this->generating = false;

        remove_filter( 'wpseo_canonical', [ $this, 'rewrite_canonical' ], 10 );
        remove_filter( 'post_link', [ $this, 'rewrite_post_link' ], 10 );
        remove_filter( 'page_link', [ $this, 'rewrite_post_link' ], 10 );
        remove_filter( 'post_type_link', [ $this, 'rewrite_post_link' ], 10 );
    }

    /**
     * Rewrite Yoast canonical URL to .md for supported post types.
     *
     * @param string                                              $canonical    The canonical URL.
     * @param \Yoast\WP\SEO\Presentations\Indexable_Presentation $presentation The Yoast indexable presentation.
     * @return string
     */
    public function rewrite_canonical( $canonical, $presentation ) {
        if ( empty( $canonical ) || ! is_object( $presentation ) || ! isset( $presentation->model ) ) {
            return $canonical;
        }

        if ( $presentation->model->object_type !== 'post' ) {
            return $canonical;
        }

        if ( ! PostTypeSupport::is_supported( $presentation->model->object_sub_type ) ) {
            return $canonical;
        }

		if ( $this->should_keep_html_url( $presentation->model->object_id ) ) {
			return $canonical;
		}

		return UrlConverter::convert_to_markdown_url( $canonical );
    }

    /**
     * Rewrite post/page/CPT permalink to .md.
     *
     * Handles post_link, page_link, and post_type_link filters.
     * get_post_type() accepts both a WP_Post object and an integer post ID.
     *
     * @param string          $url       The permalink.
     * @param \WP_Post|int    $post      The post object or post ID.
     * @return string
     */
    public function rewrite_post_link( $url, $post ): string {
        $post_type = get_post_type( $post );
        if ( ! $post_type || ! PostTypeSupport::is_supported( $post_type ) ) {
            return $url;
        }

		if ( $this->should_keep_html_url( $post ) ) {
			return $url;
		}

		return UrlConverter::convert_to_markdown_url( $url );
    }

	/**
	 * Keep HTML links for skipped posts, including during nested Yoast lookups.
	 *
	 * Building Yoast metadata can itself request a permalink or canonical URL.
	 * Leave those nested URLs untouched so the lookup cannot recurse or cache
	 * a Markdown URL inside the presentation used to decide eligibility.
	 *
	 * @param \WP_Post|int $post Post object or ID.
	 * @return bool Whether to retain the original HTML URL.
	 */
	private function should_keep_html_url( $post ): bool {
		if ( $this->checking_noindex ) {
			return true;
		}
		$post = get_post( $post );
		if ( ! $post instanceof \WP_Post ) {
			return true;
		}
		$this->checking_noindex = true;
		try {
			return PostTypeSupport::should_skip_noindexed( $post );
		} finally {
			$this->checking_noindex = false;
		}
	}
}
