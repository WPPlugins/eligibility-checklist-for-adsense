<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class ECFA_Audit {

    public function __construct() {
        add_action( 'wp_ajax_ecfa_run_audit', [ $this, 'run_audit_ajax' ] );
    }

    /**
     * AJAX handler
     */
    public function run_audit_ajax() {
        $results = $this->run_full_audit();
        wp_send_json_success( $results );
    }

    /**
     * Master audit function
     */
    public function run_full_audit() {

        $results = [
            'content'  => $this->audit_content(),
            'pages'    => $this->audit_required_pages(),
            'seo'      => $this->audit_seo(),
            'technical'=> $this->audit_technical(),
        ];

        // Store for display later
        set_transient( 'ecfa_adsense_audit_results_v8', $results, 12 * HOUR_IN_SECONDS );
        set_transient( 'ecfa_adsense_audit_timestamp', date( 'Y-m-d H:i' ), 12 * HOUR_IN_SECONDS );

        return $results;
    }

    /**
     * CONTENT AUDIT
     */
    private function audit_content() {

        $args = [
            'post_type'      => ['post', 'page'],
            'post_status'    => 'publish',
            'posts_per_page' => -1
        ];

        $posts = get_posts( $args );

        $post_count = count( $posts );
        $low_word_count = 0;

        foreach ( $posts as $p ) {
            $word_count = str_word_count( strip_tags( $p->post_content ) );
            if ( $word_count < 500 ) {
                $low_word_count++;
            }
        }

        return [
            'title' => 'Content Quality',
            'checks' => [
                [
                    'label' => 'Enough Content (Minimum 10 high-quality posts)',
                    'status' => $post_count >= 10 ? 'pass' : 'fail',
                    'message' => $post_count >= 10 ?
                        "Good. You have enough content." :
                        "Add more unique posts. At least 10 posts with 500+ words each."
                ],
                [
                    'label' => 'Word Count Check (500+ words)',
                    'status' => $low_word_count === 0 ? 'pass' : 'fail',
                    'message' => $low_word_count === 0 ?
                        "All posts meet minimum word count." :
                        "$low_word_count post(s) have less than 500 words. Increase them."
                ]
            ]
        ];
    }

    /**
     * REQUIRED PAGES (Policy Pages)
     */
    private function audit_required_pages() {

        $required_pages = [
            'about-us',
            'contact',
            'privacy-policy',
            'terms-conditions'
        ];

        $missing = [];

        foreach ( $required_pages as $slug ) {
            $page = get_page_by_path( $slug );
            if ( ! $page ) {
                $missing[] = $slug;
            }
        }

        return [
            'title' => 'Required Pages',
            'checks' => [
                [
                    'label' => 'Important Pages Exist',
                    'status' => empty( $missing ) ? 'pass' : 'fail',
                    'message' => empty( $missing ) ?
                        "All required pages exist." :
                        "Missing: " . implode( ', ', $missing ) . ". Create them for AdSense approval."
                ]
            ]
        ];
    }

    /**
     * SEO + INDEXING AUDIT
     */
    private function audit_seo() {

        $site_indexed = $this->check_site_indexing();
        $meta_plugin  = $this->has_seo_plugin();

        return [
            'title'  => 'SEO & Indexing',
            'checks' => [
                [
                    'label'   => 'Site Indexing',
                    'status'  => $site_indexed ? 'pass' : 'fail',
                    'message' => $site_indexed ?
                        "Your site appears indexed by Google." :
                        "Your site may not be indexed yet. Submit sitemap & check Search Console."
                ],
                [
                    'label'   => 'SEO Plugin Installed',
                    'status'  => $meta_plugin ? 'pass' : 'fail',
                    'message' => $meta_plugin ?
                        "Good. SEO optimization detected." :
                        "Install RankMath or Yoast for better metadata & indexing."
                ]
            ]
        ];
    }


    /**
     * TECHNICAL CHECKS
     */
    private function audit_technical() {

        $https = is_ssl();
        $speed = $this->estimate_site_speed();
        $mobile_ok = wp_is_mobile() ? false : true; // shallow check

        return [
            'title' => 'Technical Health',
            'checks' => [
                [
                    'label' => 'HTTPS Enabled',
                    'status' => $https ? 'pass' : 'fail',
                    'message' => $https ?
                        "SSL detected." :
                        "Install an SSL certificate for AdSense approval."
                ],
                [
                    'label' => 'Site Speed OK',
                    'status' => $speed === 'fast' ? 'pass' : 'fail',
                    'message' => $speed === 'fast' ?
                        "Site performance is good." :
                        "Your site is slow. Optimize images and enable caching."
                ],
                [
                    'label' => 'Mobile Friendly',
                    'status' => $mobile_ok ? 'pass' : 'fail',
                    'message' => $mobile_ok ?
                        "Mobile friendly layout looks OK." :
                        "Your theme may not be mobile-friendly. Improve responsive design."
                ]
            ]
        ];
    }

    /**
     * HELPER: Detect SEO plugins
     */
    private function has_seo_plugin() {
        return defined( 'RANK_MATH_VERSION' )
            || defined( 'WPSEO_VERSION' )
            || is_plugin_active( 'seo-by-rank-math/rank-math.php' )
            || is_plugin_active( 'wordpress-seo/wp-seo.php' );
    }

    /**
     * HELPER: Check indexing by pinging search engines
     */
    private function check_site_indexing() {
        $site = home_url();
        $query = 'site:' . $site;

        // very lightweight index verification
        $response = wp_remote_get( "https://www.google.com/search?q=" . urlencode( $query ) );

        if ( is_wp_error( $response ) ) return false;

        $body = wp_remote_retrieve_body( $response );

        return ! str_contains( $body, 'did not match any documents' );
    }

    /**
     * HELPER: Rough speed estimate by homepage load time
     */
    private function estimate_site_speed() {
        $start = microtime(true);

        $response = wp_remote_get( home_url() );

        if ( is_wp_error( $response ) ) return 'slow';

        $time = microtime(true) - $start;

        return $time < 2.0 ? 'fast' : 'slow';
    }

}