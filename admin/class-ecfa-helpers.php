<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class ECFA_Helpers {

    /**
     * Clean text: remove tags, scripts, shortcodes
     */
    public static function clean_text( $text ) {
        $text = wp_strip_all_tags( $text );
        $text = strip_shortcodes( $text );
        $text = trim( preg_replace( '/\s+/', ' ', $text ) );
        return $text;
    }

    /**
     * Count words safely
     */
    public static function get_word_count( $text ) {
        $text = self::clean_text( $text );
        return str_word_count( $text );
    }

    /**
     * Estimate reading time (minutes)
     */
    public static function reading_time( $text ) {
        $words = self::get_word_count( $text );
        return max( 1, floor( $words / 200 ) );
    }

    /**
     * Detect duplicate content by checking similar titles or content
     */
    public static function detect_duplicates( $posts ) {

        $duplicates = 0;

        foreach ( $posts as $p1 ) {
            foreach ( $posts as $p2 ) {
                if ( $p1->ID === $p2->ID ) continue;

                similar_text(
                    strtolower( self::clean_text( $p1->post_title ) ),
                    strtolower( self::clean_text( $p2->post_title ) ),
                    $percent
                );

                if ( $percent > 85 ) {
                    $duplicates++;
                    break;
                }
            }
        }

        return $duplicates;
    }

    /**
     * Check if URL is valid and online
     */
    public static function url_exists( $url ) {
        $response = wp_remote_head( $url );

        if ( is_wp_error( $response ) ) return false;

        $status = wp_remote_retrieve_response_code( $response );
        return $status >= 200 && $status < 400;
    }

    /**
     * Get post with lowest word count
     */
    public static function get_lowest_wordcount_post( $posts ) {

        $lowest = null;
        $min_wc = PHP_INT_MAX;

        foreach ( $posts as $p ) {
            $wc = self::get_word_count( $p->post_content );
            if ( $wc < $min_wc ) {
                $min_wc = $wc;
                $lowest = [
                    'title' => $p->post_title,
                    'wc'    => $wc,
                    'id'    => $p->ID
                ];
            }
        }

        return $lowest;
    }

    /**
     * Check if the site has a proper favicon
     */
    public static function has_favicon() {
        $favicon = get_site_icon_url();
        return ! empty( $favicon );
    }

    /**
     * Check if site has a logo
     */
    public static function has_logo() {
        $custom_logo_id = get_theme_mod( 'custom_logo' );
        return ! empty( $custom_logo_id );
    }

    /**
     * Check theme quality
     */
    public static function is_theme_okay() {
        $theme = wp_get_theme();

        // Reject suspicious nulled themes
        if ( str_contains( strtolower( $theme->get('Name') ), 'nulled' ) ) return false;

        return true;
    }

}