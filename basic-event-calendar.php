<?php
/**
 * Plugin Name: Basic Event Calendar
 * Description: Show upcoming events or a monthly calendar with registration links.
 * Version: 1.0.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Carlos Martínez Romero
 * Author URI: https://carlosmr.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: basic-event-calendar
 * Domain Path: /languages
 */

namespace CarlosMR\cmr_event;

defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
    // WordPress 6.8+ discovers Domain Path. Older standalone ZIPs need an es_ES fallback.
    if ( version_compare( get_bloginfo( 'version' ), '6.8', '>=' ) || 'es_ES' !== determine_locale() ) return;
    if ( is_textdomain_loaded( 'basic-event-calendar' ) || is_readable( WP_LANG_DIR . '/plugins/basic-event-calendar-es_ES.mo' ) ) return;
    load_textdomain( 'basic-event-calendar', __DIR__ . '/languages/basic-event-calendar-es_ES.mo' );
}, 0 );

const TYPE = 'cmr_event';
const TOPIC = 'cmr_event_topic';

function schema() {
    return array(
        'start' => array( __('Start · site time', 'basic-event-calendar'), 'datetime-local' ),
        'venue' => array( __('Venue', 'basic-event-calendar'), 'text' ),
        'book' => array( __('Register', 'basic-event-calendar'), 'url' ),
    );
}

function register_content() {
    register_post_type( TYPE, array(
        'labels' => array( 'name' => __('Events', 'basic-event-calendar'), 'singular_name' => __('Event', 'basic-event-calendar'), 'add_new_item' => __('Event', 'basic-event-calendar') ),
        'public' => true, 'show_ui' => true, 'show_in_rest' => true,
        'has_archive' => false, 'rewrite' => false,
        'menu_icon' => 'dashicons-calendar-alt',
        'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
    ) );
    register_taxonomy( TOPIC, TYPE, array(
        'label' => __('Event types', 'basic-event-calendar'), 'hierarchical' => true, 'show_admin_column' => true,
        'public' => false, 'show_ui' => true, 'show_in_rest' => true, 'rewrite' => false,
    ) );
}
add_action( 'init', __NAMESPACE__ . '\\register_content' );

add_action( 'add_meta_boxes_cmr_event', static function () {
    add_meta_box( 'cmr-event', __('Details', 'basic-event-calendar'), static function ( $post ) {
        wp_nonce_field( 'cmr_event', 'cmr_event_nonce' );
        foreach ( schema() as $key => list( $label, $kind ) ) {
            $value = get_post_meta( $post->ID, '_cmr_event_' . $key, true );
            echo '<p><label>' . esc_html( $label ) . '<input class="widefat" type="' . esc_attr( $kind ) . '" name="cmr_event[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '"></label></p>';
        }
    }, TYPE );
} );

function clean( $value, $kind ) {
    if ( ! is_string( $value ) ) return '';
    if ( 'datetime-local' === $kind ) {
        $date = \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $value, wp_timezone() );
        return $date && $date->format( 'Y-m-d\TH:i' ) === $value ? $value : '';
    }
    return sanitize_text_field( $value );
}

add_action( 'save_post_cmr_event', static function ( $id ) {
    if ( wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) ) return;
    if ( empty( $_POST['cmr_event_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cmr_event_nonce'] ) ), 'cmr_event' ) ) return;
    foreach ( schema() as $key => list( $label, $kind ) ) {
        if ( ! isset( $_POST['cmr_event'][$key] ) ) continue;
        if ( ! is_string( $_POST['cmr_event'][$key] ) ) continue;
        $value = 'url' === $kind
            ? esc_url_raw( wp_unslash( $_POST['cmr_event'][$key] ), array( 'https', 'http' ) )
            : clean( sanitize_text_field( wp_unslash( $_POST['cmr_event'][$key] ) ), $kind );
        update_post_meta( $id, '_cmr_event_' . $key, wp_slash( $value ) );
    }
} );

function values( $id ) {
    $data = array();
    foreach ( schema() as $key => $field ) $data[$key] = get_post_meta( $id, '_cmr_event_' . $key, true );
    return $data;
}

function details( $id ) {
    $m = values( $id );
    $html = '';

    if ( ! empty( $m['start'] ) && clean( $m['start'], 'datetime-local' ) ) {
        $date = new \DateTimeImmutable( $m['start'], wp_timezone() );
        $m['start'] = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $date->getTimestamp() ) . ' · ' . wp_timezone_string();
    }
    foreach ( schema() as $key => list( $label, $kind ) ) {
        if ( '' === $m[$key] ) continue;
        if ( 'url' === $kind ) {
            $html .= '<p><a class="wp-element-button" href="' . esc_url( $m[$key] ) . '">' . esc_html( $label ) . '</a></p>';
        } else {
            $html .= '<p><strong>' . esc_html( $label ) . '</strong> ' . esc_html( $m[$key] ) . '</p>';
        }
    }
    return $html;
}

add_filter( 'the_content', static function ( $content ) {
    if ( ! is_singular( TYPE ) || ! in_the_loop() || ! is_main_query() || post_password_required() ) return $content;
    return $content . '<div class="cmr-event">' . details( get_the_ID() ) . '</div>';
} );

// Public, read-only filters must also work in bookmarks and cached pages.
add_filter( 'query_vars', static function ( $vars ) {
    $vars[] = 'cmr_event_page';
    $vars[] = 'cmr_month';
    return $vars;
} );

function param( $key ) {
    $value = get_query_var( $key, '' );
    return is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
}

add_shortcode( 'cmr_events', static function ( $atts ) {
    static $busy = false;
    if ( $busy ) return '';
    $busy = true;
    $limit = min( 50, max( 1, absint( $atts['limit'] ?? 12 ) ) );
    $page = max( 1, absint( param( 'cmr_event_page' ) ) );
    $topic = sanitize_title( $atts['topic'] ?? '' );
    $args = array(
        'post_type' => TYPE, 'post_status' => 'publish', 'has_password' => false,
        'no_found_rows' => true,
    );
    $html = '<section class="cmr-event">';

    if ( $topic ) $args['tax_query'] = array( array( 'taxonomy' => TOPIC, 'field' => 'slug', 'terms' => $topic ) );

    $start = array( 'key' => '_cmr_event_start', 'compare' => '>=', 'value' => current_datetime()->format( 'Y-m-d\TH:i' ) );
    $args['orderby'] = array( 'event_start' => 'ASC', 'ID' => 'ASC' );
    if ( 'month' === ( $atts['view'] ?? '' ) ) {
        $raw = param( 'cmr_month' );
        $month = preg_match( '/^[1-9]\d{3}-(0[1-9]|1[0-2])$/D', $raw ) ? new \DateTimeImmutable( $raw . '-01', wp_timezone() ) : current_datetime()->modify( 'first day of this month' );
        $start['compare'] = 'BETWEEN';
        $start['value'] = array( $month->format( 'Y-m-01' ), $month->format( 'Y-m-t' ) . 'T23:59' );
    }
    $args['meta_query'] = array( 'event_start' => $start );
    if ( isset( $month ) ) {
        $args['posts_per_page'] = -1;
        $args['update_post_term_cache'] = false;
        $busy = false;
        return $html . calendar( $month, get_posts( $args ) ) . '</section>';
    }
    // One extra result tells us whether to offer Next without counting every match.
    $args['posts_per_page'] = $limit + 1;
    $args['offset'] = ( $page - 1 ) * $limit;
    $list = new \WP_Query( $args );
    $has_more = count( $list->posts ) > $limit;
    $items = array_slice( $list->posts, 0, $limit );

    if ( ! $items ) $html .= '<p>' . esc_html( __('No results.', 'basic-event-calendar') ) . '</p>';
    foreach ( $items as $item ) {
        $id = $item->ID;
        $title = esc_html( get_the_title( $id ) );
        $html .= '<article style="margin-block:1.5em;padding-block:1em;border-bottom:1px solid currentColor">' . get_the_post_thumbnail( $id, 'medium' )
            . '<h3><a href="' . esc_url( get_permalink( $id ) ) . '">' . $title . '</a></h3>'
            . wpautop( esc_html( get_the_excerpt( $item ) ) ) . details( $id ) . '</article>';
    }
    if ( $page > 1 ) $html .= '<a href="' . esc_url( add_query_arg( 'cmr_event_page', $page - 1 ) ) . '">' . esc_html( __('Previous', 'basic-event-calendar') ) . '</a> ';
    if ( $has_more ) $html .= '<a href="' . esc_url( add_query_arg( 'cmr_event_page', $page + 1 ) ) . '">' . esc_html( __('Next', 'basic-event-calendar') ) . '</a>';
    $busy = false;
    return $html . '</section>';
} );


function calendar( $month, $events ) {
    global $wp_locale;
    $days = array();
    foreach ( $events as $event ) {
        $start = get_post_meta( $event->ID, '_cmr_event_start', true );
        $days[(int) substr( $start, 8, 2 )][] = '<a href="' . esc_url( get_permalink( $event ) ) . '">' . esc_html( substr( $start, 11 ) . ' ' . get_the_title( $event ) ) . '</a>';
    }
    $html = '<nav>';
    foreach ( array( '-1 month' => __('Previous', 'basic-event-calendar'), '+1 month' => __('Next', 'basic-event-calendar') ) as $delta => $label ) {
        $html .= '<a href="' . esc_url( add_query_arg( 'cmr_month', $month->modify( $delta )->format( 'Y-m' ) ) ) . '">' . esc_html( $label ) . '</a> ';
    }
    $html .= '</nav><div style="overflow:auto"><table style="width:100%;min-width:36em;table-layout:fixed"><caption>' . esc_html( wp_date( 'F Y', $month->getTimestamp() ) . ' · ' . wp_timezone_string() ) . '</caption><thead><tr>';
    for ( $i = 1; $i <= 7; $i++ ) $html .= '<th scope="col">' . esc_html( $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( $i % 7 ) ) ) . '</th>';
    $html .= '</tr></thead><tbody>';
    $offset = (int) $month->format( 'N' ) - 1;
    $length = (int) $month->format( 't' );
    $cells = ceil( ( $offset + $length ) / 7 ) * 7;
    for ( $i = 0; $i < $cells; $i++ ) {
        $day = $i - $offset + 1;
        if ( 0 === $i % 7 ) $html .= '<tr>';
        $html .= '<td style="vertical-align:top;overflow-wrap:anywhere">' . ( $day > 0 && $day <= $length ? $day . '<br>' . implode( '<br>', $days[$day] ?? array() ) : '' ) . '</td>';
        if ( 6 === $i % 7 ) $html .= '</tr>';
    }
    return $html . '</tbody></table></div>';
}

add_filter( 'post_row_actions', static function ( $actions, $post ) {
    if ( TYPE === $post->post_type && current_user_can( 'edit_post', $post->ID ) && current_user_can( 'edit_posts' ) ) {
        $url = admin_url( 'admin-post.php?action=cmr_repeat&id=' . $post->ID );
        $actions['cmr_repeat'] = '<a href="' . esc_url( wp_nonce_url( $url, 'repeat_' . $post->ID ) ) . '">' . esc_html( __('Duplicate as draft', 'basic-event-calendar') ) . '</a>';
    }
    return $actions;
}, 10, 2 );

add_action( 'admin_post_cmr_repeat', static function () {
    $id = absint( $_GET['id'] ?? 0 );
    check_admin_referer( 'repeat_' . $id );
    $old = get_post( $id );
    if ( ! $old || TYPE !== $old->post_type || ! current_user_can( 'edit_post', $id ) || ! current_user_can( 'edit_posts' ) ) wp_die( 403 );
    $new = wp_insert_post( wp_slash( array( 'post_type' => TYPE, 'post_title' => $old->post_title, 'post_excerpt' => $old->post_excerpt, 'post_content' => $old->post_content, 'post_status' => 'draft' ) ) );
    if ( ! $new ) wp_die( 500 );
    foreach ( values( $id ) as $key => $value ) update_post_meta( $new, '_cmr_event_' . $key, wp_slash( $value ) );
    wp_set_object_terms( $new, wp_get_object_terms( $id, TOPIC, array( 'fields' => 'ids' ) ), TOPIC );
    if ( has_post_thumbnail( $id ) ) set_post_thumbnail( $new, get_post_thumbnail_id( $id ) );
    wp_safe_redirect( get_edit_post_link( $new, 'raw' ) );
    exit;
} );
