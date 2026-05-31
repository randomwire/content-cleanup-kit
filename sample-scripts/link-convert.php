<?php
/**
 * Ensures all target="_blank" links have rel="noreferrer noopener"
 *
 * Usage:
 *   Dry run (no changes):  wp eval-file fix-blank-links.php
 *   Live run (saves):      wp eval-file fix-blank-links.php live
 */

$dry_run = ! in_array( 'live', $args, true );

if ( $dry_run ) {
    WP_CLI::line( '--- DRY RUN --- No changes will be saved. Pass live to commit.' );
    WP_CLI::line( '' );
}

$post_ids = get_posts( [
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'fields'         => 'ids',
] );

$pattern = '/<a\s([^>]*target=["\']_blank["\'][^>]*)>/i';

$total_posts_changed = 0;
$total_replacements  = 0;

foreach ( $post_ids as $id ) {
    $post    = get_post( $id );
    $content = $post->post_content;

    if ( ! preg_match( $pattern, $content ) ) {
        continue;
    }

    $new_content = preg_replace_callback( $pattern, function( $matches ) use ( &$total_replacements ) {
        $attrs = $matches[1];

        $has_noopener  = strpos( $attrs, 'noopener' ) !== false;
        $has_noreferrer = strpos( $attrs, 'noreferrer' ) !== false;

        // Already complete, skip
        if ( $has_noopener && $has_noreferrer ) {
            return $matches[0];
        }

        if ( preg_match( '/rel=["\']([^"\']*)["\']/', $attrs, $rel_match ) ) {
            // rel attribute exists, add missing values
            $rel_values = trim( $rel_match[1] );
            if ( ! $has_noopener )   $rel_values .= ' noopener';
            if ( ! $has_noreferrer ) $rel_values .= ' noreferrer';
            $attrs = preg_replace( '/rel=["\'][^"\']*["\']/', 'rel="' . trim( $rel_values ) . '"', $attrs );
        } else {
            // No rel attribute, add one
            $attrs .= ' rel="noreferrer noopener"';
        }

        $total_replacements++;
        return '<a ' . $attrs . '>';
    }, $content );

    if ( $new_content === $content ) {
        continue;
    }

    $count = preg_match_all( $pattern, $content, $all_matches, PREG_SET_ORDER );

    WP_CLI::line( sprintf( 'Post ID %-8d | %d link(s) | %s', $id, $count, get_the_title( $id ) ) );

    foreach ( $all_matches as $match ) {
        $has_noopener   = strpos( $match[1], 'noopener' ) !== false;
        $has_noreferrer = strpos( $match[1], 'noreferrer' ) !== false;
        if ( ! $has_noopener || ! $has_noreferrer ) {
            $fixed = preg_replace_callback( $pattern, function( $m ) use ( $match ) {
                if ( $m[0] !== $match[0] ) return $m[0];
                $attrs = $m[1];
                if ( preg_match( '/rel=["\']([^"\']*)["\']/', $attrs, $rel_match ) ) {
                    $rel_values = trim( $rel_match[1] );
                    if ( strpos( $attrs, 'noopener' ) === false )   $rel_values .= ' noopener';
                    if ( strpos( $attrs, 'noreferrer' ) === false ) $rel_values .= ' noreferrer';
                    $attrs = preg_replace( '/rel=["\'][^"\']*["\']/', 'rel="' . trim( $rel_values ) . '"', $attrs );
                } else {
                    $attrs .= ' rel="noreferrer noopener"';
                }
                return '<a ' . $attrs . '>';
            }, $match[0] );
            WP_CLI::line( '  FROM: ' . $match[0] );
            WP_CLI::line( '  TO:   ' . $fixed );
            WP_CLI::line( '' );
        }
    }

    $total_posts_changed++;

    if ( ! $dry_run ) {
        wp_update_post( [
            'ID'           => $id,
            'post_content' => $new_content,
        ] );
    }
}

WP_CLI::line( str_repeat( '-', 60 ) );
WP_CLI::line( sprintf(
    '%s | %d post(s) | %d replacement(s) total',
    $dry_run ? 'DRY RUN complete' : 'Done',
    $total_posts_changed,
    $total_replacements
) );
