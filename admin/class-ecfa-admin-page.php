<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class ECFA_Admin_Page {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'register_menu' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
    }

    /**
     * Register Admin Menu
     */
    public function register_menu() {
        add_menu_page(
            'AdSense Eligibility',
            'AdSense Eligibility',
            'manage_options',
            'ecfa-dashboard',
            [ $this, 'render_dashboard' ],
            'dashicons-yes-alt',
            56
        );
    }

    /**
     * Load CSS + JS
     */
    public function enqueue_assets( $hook ) {
        if ( $hook !== 'toplevel_page_ecfa-dashboard' ) return;

        wp_enqueue_style(
            'ecfa-admin',
            plugin_dir_url( __FILE__ ) . '../assets/css/admin.css',
            [],
            time()
        );

        wp_enqueue_script(
            'ecfa-admin',
            plugin_dir_url( __FILE__ ) . '../assets/js/admin.js',
            ['jquery'],
            time(),
            true
        );
    }

    /**
     * Render Dashboard Page
     */
    public function render_dashboard() {

        // Get audit results
        $audit_results = get_transient( 'ecfa_adsense_audit_results_v8' );
        $audit_time    = get_transient( 'ecfa_adsense_audit_timestamp' );

        echo '<div class="ecfa-wrapper">';
        echo '<h1>AdSense Eligibility Checker</h1>';
        echo '<p class="subtitle">Audit your site and fix issues to get Google AdSense approval.</p>';

        // ---------- AUDIT BUTTON ----------
        echo '<button id="ecfa-run-audit" class="ecfa-btn-primary">Run Full Site Audit</button>';

        // Show timestamp if exists
        if ( $audit_time ) {
            echo '<p class="audit-time">Last audit: <strong>' . esc_html( $audit_time ) . '</strong></p>';
        }

        echo '<div id="ecfa-audit-results">';
        if ( $audit_results ) {
            $this->render_audit_results( $audit_results );
        }
        echo '</div>';

        // ---------- MONETIZATION / SELL SERVICES BLOCK ----------
        echo '<hr><h2>Need Human Help to Get Approved?</h2>';
        echo '<div class="ecfa-services">';

        // Service 1
        echo '<div class="ecfa-service-box">
                <h3>✔ 30 Human Written Articles – $20</h3>
                <p>High-quality, unique & AdSense-safe content written by real humans. Delivered fast.</p>
                <a href="https://wa.me/260977215406?text=I%20want%2030%20articles" target="_blank" class="ecfa-service-btn">Order Now</a>
              </div>';

        // Service 2
        echo '<div class="ecfa-service-box">
                <h3>✔ Full Website Fix – $30</h3>
                <p>We fully optimize your site for AdSense approval: content, policy pages, SEO, errors, and design cleanup.</p>
                <a href="https://wa.me/260977215406?text=I%20want%20full%20website%20fix" target="_blank" class="ecfa-service-btn">Fix My Site</a>
              </div>';

        echo '</div>';

        echo '</div>'; // wrapper
    }


    /**
     * Display Audit Results UI
     */
    private function render_audit_results( $results ) {

        echo '<h2>Audit Results</h2>';

        echo '<div class="ecfa-checklist">';

        foreach ( $results as $section => $data ) {

            echo '<div class="ecfa-checklist-section">';
            echo '<h3>' . esc_html( $data['title'] ) . '</h3>';
            echo '<ul>';

            foreach ( $data['checks'] as $check ) {

                $status_class = $check['status'] === 'pass' ? 'ecfa-pass' : 'ecfa-fail';

                echo '<li class="' . esc_attr( $status_class ) . '">';
                echo '<strong>' . esc_html( $check['label'] ) . '</strong><br>';
                echo '<span class="ecfa-msg">' . esc_html( $check['message'] ) . '</span>';
                echo '</li>';
            }

            echo '</ul>';
            echo '</div>';
        }

        echo '</div>';
    }

}