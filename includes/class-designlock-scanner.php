<?php
/**
 * DesignLock Scanner
 * Reads CSS custom properties, theme.json tokens, and page builder values.
 * Compares against saved baselines to detect design drift.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class DesignLock_Scanner {

    // CSS properties we track for design consistency
    const TRACKED_PROPERTIES = [
        // Typography
        '--wp--preset--font-size--small',
        '--wp--preset--font-size--medium',
        '--wp--preset--font-size--large',
        '--wp--preset--font-size--x-large',
        '--wp--preset--font-size--xx-large',
        // Colors
        '--wp--preset--color--primary',
        '--wp--preset--color--secondary',
        '--wp--preset--color--accent',
        '--wp--preset--color--background',
        '--wp--preset--color--foreground',
        // Spacing
        '--wp--preset--spacing--20',
        '--wp--preset--spacing--30',
        '--wp--preset--spacing--40',
        '--wp--preset--spacing--50',
        '--wp--preset--spacing--60',
        // Custom (will be discovered dynamically)
    ];

    /**
     * Run a full scan on a given page URL.
     * Returns array of token => value pairs.
     */
    public static function scan_page( string $page_url ): array {
        $page_url = DesignLock_Security::sanitize_url( $page_url );
        if ( empty( $page_url ) ) {
            return [ 'error' => 'Invalid URL' ];
        }

        $tokens = [];

        // Source 1: theme.json global styles
        $theme_tokens = self::get_theme_json_tokens();
        foreach ( $theme_tokens as $key => $val ) {
            $tokens[ 'theme_json:' . $key ] = $val;
        }

        // Source 2: Active theme stylesheet info
        $theme_tokens2 = self::get_active_theme_info();
        foreach ( $theme_tokens2 as $key => $val ) {
            $tokens[ 'theme:' . $key ] = $val;
        }

        // Source 3: WordPress global styles (block editor)
        $global_styles = self::get_wp_global_styles();
        foreach ( $global_styles as $key => $val ) {
            $tokens[ 'global_styles:' . $key ] = $val;
        }

        // Source 4: Plugin versions (detects what changed)
        $plugin_tokens = self::get_active_plugin_versions();
        foreach ( $plugin_tokens as $key => $val ) {
            $tokens[ 'plugin:' . $key ] = $val;
        }

        return $tokens;
    }

    /**
     * Get design tokens from theme.json
     */
    public static function get_theme_json_tokens(): array {
        $tokens = [];

        // WordPress 5.9+ provides WP_Theme_JSON_Resolver
        if ( ! class_exists( 'WP_Theme_JSON_Resolver' ) ) {
            return $tokens;
        }

        // Memory guard: ensure at least 32MB free before reading theme.json
        $memory_limit = wp_convert_hr_to_bytes( ini_get('memory_limit') );
        $memory_used  = memory_get_usage( true );
        if ( ( $memory_limit - $memory_used ) < 32 * MB_IN_BYTES ) {
            if ( defined('WP_DEBUG_LOG') && WP_DEBUG_LOG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('[DesignLock] Skipping theme.json scan — insufficient memory.');
            }
            return $tokens;
        }

        try {
            $theme_json = WP_Theme_JSON_Resolver::get_merged_data();
            $settings   = $theme_json->get_settings();

            // Size guard: bail if settings object is abnormally large (> 500KB serialized)
            $settings_size = strlen( serialize( $settings ) );
            if ( $settings_size > 512000 ) {
                if ( defined('WP_DEBUG_LOG') && WP_DEBUG_LOG ) {
                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                    error_log('[DesignLock] theme.json settings too large (' . $settings_size . ' bytes) — skipping deep scan.');
                }
                // Still capture a hash so we detect if it changes
                $tokens['settings_hash'] = hash( 'sha256', serialize( $settings ) );
                return $tokens;
            }

            // Colors
            if ( isset( $settings['color']['palette'] ) ) {
                foreach ( $settings['color']['palette'] as $source => $palette ) {
                    if ( is_array( $palette ) ) {
                        foreach ( $palette as $color ) {
                            if ( isset( $color['slug'], $color['color'] ) ) {
                                $key = 'color/' . sanitize_key( $color['slug'] );
                                $tokens[ $key ] = DesignLock_Security::sanitize_css_value( $color['color'] );
                            }
                        }
                    } elseif ( is_string( $source ) ) {
                        // Flat palette
                        if ( isset( $palette['slug'], $palette['color'] ) ) {
                            $key = 'color/' . sanitize_key( $palette['slug'] );
                            $tokens[ $key ] = DesignLock_Security::sanitize_css_value( $palette['color'] );
                        }
                    }
                }
            }

            // Font sizes
            if ( isset( $settings['typography']['fontSizes'] ) ) {
                foreach ( $settings['typography']['fontSizes'] as $size ) {
                    if ( isset( $size['slug'], $size['size'] ) ) {
                        $key = 'fontSize/' . sanitize_key( $size['slug'] );
                        $tokens[ $key ] = DesignLock_Security::sanitize_css_value( (string) $size['size'] );
                    }
                }
            }

            // Font families
            if ( isset( $settings['typography']['fontFamilies'] ) ) {
                foreach ( $settings['typography']['fontFamilies'] as $family ) {
                    if ( isset( $family['slug'], $family['fontFamily'] ) ) {
                        $key = 'fontFamily/' . sanitize_key( $family['slug'] );
                        $tokens[ $key ] = DesignLock_Security::sanitize_css_value( $family['fontFamily'] );
                    }
                }
            }

            // Spacing
            if ( isset( $settings['spacing']['spacingSizes'] ) ) {
                foreach ( $settings['spacing']['spacingSizes'] as $space ) {
                    if ( isset( $space['slug'], $space['size'] ) ) {
                        $key = 'spacing/' . sanitize_key( $space['slug'] );
                        $tokens[ $key ] = DesignLock_Security::sanitize_css_value( (string) $space['size'] );
                    }
                }
            }

        } catch ( Exception $e ) {
            // Silently fail — never crash the site
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( '[DesignLock Scanner] theme.json error: ' . $e->getMessage() );
            }
        }

        return $tokens;
    }

    /**
     * Get active theme information.
     */
    public static function get_active_theme_info(): array {
        $theme  = wp_get_theme();
        $tokens = [];

        if ( ! $theme->exists() ) {
            return $tokens;
        }

        $tokens['name']         = sanitize_text_field( $theme->get('Name') );
        $tokens['version']      = sanitize_text_field( $theme->get('Version') );
        $tokens['text_domain']  = sanitize_key( $theme->get('TextDomain') );
        $tokens['template']     = sanitize_key( $theme->get_template() );
        $tokens['stylesheet']   = sanitize_key( $theme->get_stylesheet() );

        // Parent theme
        if ( $theme->parent() ) {
            $tokens['parent_name']    = sanitize_text_field( $theme->parent()->get('Name') );
            $tokens['parent_version'] = sanitize_text_field( $theme->parent()->get('Version') );
        }

        return $tokens;
    }

    /**
     * Get WordPress global styles for block editor.
     */
    public static function get_wp_global_styles(): array {
        $tokens = [];

        $global_styles = get_posts( [
            'post_type'              => 'wp_global_styles',
            'post_status'            => 'publish',
            'numberposts'            => 1,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ] );

        if ( ! empty( $global_styles ) ) {
            $post_content = $global_styles[0]->post_content;

            // Size guard: skip deep parse if content is abnormally large (> 200KB)
            if ( strlen( $post_content ) > 204800 ) {
                $tokens['content_hash'] = hash( 'sha256', $post_content );
                return $tokens;
            }

            $data = json_decode( $post_content, true );

            if ( json_last_error() === JSON_ERROR_NONE && is_array( $data ) ) {
                $flat = self::flatten_array( $data );

                // Cap at 500 tokens max to prevent memory bloat
                $flat = array_slice( $flat, 0, 500 );

                foreach ( $flat as $key => $value ) {
                    if ( is_string( $value ) || is_numeric( $value ) ) {
                        // Sanitize both key and value before storing
                        $clean_key   = DesignLock_Security::sanitize_token_key( (string) $key );
                        $clean_value = DesignLock_Security::sanitize_css_value( (string) $value );

                        // Enforce max length on individual values (prevents huge base64 or blobs)
                        if ( $clean_key && $clean_value && strlen( $clean_value ) <= 500 ) {
                            $tokens[ $clean_key ] = $clean_value;
                        }
                    }
                }
            }

            // Always store a hash — detects any change even if we skip deep parse
            $tokens['content_hash'] = hash( 'sha256', $post_content );
        }

        return $tokens;
    }

    /**
     * Get versions of all active plugins — version changes often cause drift.
     */
    public static function get_active_plugin_versions(): array {
        $tokens  = [];
        $plugins = get_option( 'active_plugins', [] );

        foreach ( $plugins as $plugin_file ) {
            $plugin_data = get_file_data(
                WP_PLUGIN_DIR . '/' . $plugin_file,
                [ 'Version' => 'Version', 'Name' => 'Plugin Name' ]
            );
            if ( ! empty( $plugin_data['Name'] ) && ! empty( $plugin_data['Version'] ) ) {
                $key           = sanitize_key( $plugin_data['Name'] );
                $tokens[ $key ] = sanitize_text_field( $plugin_data['Version'] );
            }
        }

        return $tokens;
    }

    /**
     * Compare current scan against saved baseline.
     * Returns array of drifted tokens.
     */
    public static function compare_to_baseline( array $current_tokens, array $baselines ): array {
        $drifts = [];

        // Index baselines by token_key
        $baseline_map = [];
        foreach ( $baselines as $b ) {
            $baseline_map[ $b['token_key'] ] = $b['token_value'];
        }

        foreach ( $baseline_map as $key => $baseline_val ) {
            if ( ! isset( $current_tokens[ $key ] ) ) {
                // Token disappeared
                $drifts[] = [
                    'token_key'    => $key,
                    'baseline_val' => $baseline_val,
                    'current_val'  => null,
                    'type'         => 'missing',
                    'severity'     => self::calculate_severity( $key, $baseline_val, null ),
                ];
            } elseif ( $current_tokens[ $key ] !== $baseline_val ) {
                // Token changed
                $drifts[] = [
                    'token_key'    => $key,
                    'baseline_val' => $baseline_val,
                    'current_val'  => $current_tokens[ $key ],
                    'type'         => 'changed',
                    'severity'     => self::calculate_severity( $key, $baseline_val, $current_tokens[ $key ] ),
                ];
            }
        }

        return $drifts;
    }

    /**
     * Calculate severity of a drift.
     * Colors and fonts = high. Spacing = medium. Version bumps = low.
     */
    public static function calculate_severity( string $key, ?string $before, ?string $after ): string {
        if ( null === $after ) {
            return 'high'; // Something disappeared — always high
        }

        // Color changes are critical (brand breaking)
        if ( strpos( $key, 'color/' ) === 0 || strpos( $key, 'color' ) !== false ) {
            return 'critical';
        }

        // Font family changes are high
        if ( strpos( $key, 'fontFamily' ) !== false || strpos( $key, 'font_family' ) !== false ) {
            return 'high';
        }

        // Theme version changes are high
        if ( strpos( $key, 'theme:version' ) !== false || strpos( $key, 'theme:parent_version' ) !== false ) {
            return 'high';
        }

        // Font size changes are medium
        if ( strpos( $key, 'fontSize' ) !== false ) {
            return 'medium';
        }

        // Spacing changes are medium
        if ( strpos( $key, 'spacing' ) !== false ) {
            return 'medium';
        }

        // Plugin version changes are low (informational)
        if ( strpos( $key, 'plugin:' ) === 0 ) {
            return 'low';
        }

        return 'medium';
    }

    /**
     * Determine what likely caused a drift (attribution).
     */
    public static function guess_cause( string $token_key ): string {
        if ( strpos( $token_key, 'plugin:' ) === 0 ) {
            return __( 'Plugin update detected', 'designlock' );
        }
        if ( strpos( $token_key, 'theme:version' ) !== false ) {
            return __( 'Theme updated', 'designlock' );
        }
        if ( strpos( $token_key, 'global_styles:' ) === 0 ) {
            return __( 'WordPress editor style change', 'designlock' );
        }
        if ( strpos( $token_key, 'theme_json:color' ) !== false ) {
            return __( 'Color palette modified in theme.json', 'designlock' );
        }
        if ( strpos( $token_key, 'theme_json:fontFamily' ) !== false ) {
            return __( 'Font family changed in theme settings', 'designlock' );
        }
        return __( 'Unknown cause — manual review recommended', 'designlock' );
    }

    /**
     * Get list of pages to monitor (from sitemap or settings).
     */
    public static function get_monitored_pages(): array {
        $settings = get_option( 'designlock_settings', [] );
        $pages    = [];

        // Always include the homepage
        $pages[] = trailingslashit( get_site_url() );

        // Include pages set in settings
        if ( ! empty( $settings['monitored_pages'] ) && is_array( $settings['monitored_pages'] ) ) {
            foreach ( $settings['monitored_pages'] as $page_url ) {
                $clean = DesignLock_Security::sanitize_url( $page_url );
                if ( $clean ) {
                    $pages[] = $clean;
                }
            }
        }

        // Auto-discover top-level WordPress pages
        $wp_pages = get_pages( [
            'number'      => 10,
            'post_status' => 'publish',
        ] );
        foreach ( $wp_pages as $page ) {
            $pages[] = get_permalink( $page->ID );
        }

        return array_unique( array_filter( $pages ) );
    }

    /**
     * Flatten nested array with dot notation keys.
     */
    private static function flatten_array( array $array, string $prefix = '' ): array {
        $result = [];
        foreach ( $array as $key => $value ) {
            $new_key = $prefix ? $prefix . '.' . $key : $key;
            if ( is_array( $value ) ) {
                $result = array_merge( $result, self::flatten_array( $value, $new_key ) );
            } else {
                $result[ $new_key ] = $value;
            }
        }
        return $result;
    }
}
