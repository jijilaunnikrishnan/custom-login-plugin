<?php
/*
Plugin Name: Custom Login URL 
Description: Changes the default wp-login.php URL to a custom one for better security.
Version: 1.0
Author: Outline
Author URI: https://www.outline.de/
*/
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 🔑 Custom login slug
define( 'CUSTOM_LOGIN_SLUG', 'ol_backend' );

/**
 * ✅ Tell WordPress the REAL login URL
 * (THIS FIXES THE LOGIN LOOP)
 */
add_filter( 'site_url', function ( $url, $path, $scheme ) {

    if ( $path === 'wp-login.php' ) {
        return home_url( '/' . CUSTOM_LOGIN_SLUG );
    }

    return $url;
}, 10, 3 );

/**
 * ✅ HARD BLOCK direct wp-login.php access
 */
add_action( 'login_init', function () {
    $action = isset($_GET['action']) ? $_GET['action'] : '';

    // Allow logout action to work
    if ( $action === 'logout' ) {
        return; // let WP handle logout normally
    }

    // Block other direct access to wp-login.php
    if ( strpos( $_SERVER['REQUEST_URI'], 'wp-login.php' ) !== false ) {
        // Reload current page or redirect
        wp_safe_redirect( home_url() ); // safer than reload to avoid loops
        exit;
    }
});
/**
 * ✅ Serve login page ONLY on custom slug
 */
add_action( 'template_redirect', function () {

    if ( is_user_logged_in() ) {
        return;
    }

    $path = trim( parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ), '/' );

    if ( $path === CUSTOM_LOGIN_SLUG ) {

        // Allow wp-login.php internally
        define( 'LOGIN_FROM_CUSTOM_SLUG', true );

        status_header(200);
        nocache_headers();
        require ABSPATH . 'wp-login.php';
        exit;
    }
});

/**
 * ✅ Force redirect to dashboard after login
 */
add_filter( 'login_redirect', function ( $redirect_to, $requested_redirect_to, $user ) {

    if ( $user instanceof WP_User ) {
        return admin_url();
    }

    return $redirect_to;
}, 10, 3 );

/**
 * ✅ Block wp-admin for guests
 */
add_action('init', function() {
    if (!is_user_logged_in()) {
        $current_path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

        // Check if trying to access wp-admin
        if (strpos($current_path, 'wp-admin') === 0) {
            // Reload current page
            wp_safe_redirect(home_url());
            exit;
        }
    }
});