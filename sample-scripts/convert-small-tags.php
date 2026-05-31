<?php
/**
 * Converts <p><small>...</small></p> to <p class="has-small-font-size">...</p>
 *
 * Usage:
 *   Dry run (no changes):  wp eval-file convert-small-tags.php
 *   Live run (saves):      wp eval-file convert-small-tags.php --live
 */

$dry_run = ! in_array( 'live', $args, true );

if ( $dry_run ) {
    WP_CLI::line( '--- DRY RUN --- No changes will be saved. Pass --live to commit.' );
    WP_CLI::line( '' );
}

$post_ids = get_posts( [
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'fields'         => 'ids',
] );

// Matches <p> with optional existing attributes, optional whitespace,
// then <small>...</small> where the content may contain HTML, then </p>
// Capture groups: 1 = any existing p attrs, 2 = inner content of <small>
$pattern = '/<p([^>]*)>[[:space:]]*<small>([\s\S]*?)<\/small>[[:space:]]*<\/p>/i';

$total_posts_changed = 0;
$total_replacements  = 0;

foreach ( $post_ids as $id ) {
    $post    = get_post( $id );
    $content = $post->post_content;

    if ( ! preg_match( $pattern, $content ) ) {
        continue;
    }

    $new_content = preg_replace_callback( $pattern, function( $matches ) {
        $existing_attrs = trim( $matches[1] );
        $inner          = $matches[2];

        // Merge with any existing class attribute, or add a new one
        if ( preg_match( '/class=["\']([^"\']*)["\']/', $existing_attrs, $class_match ) ) {
            $existing_class = $class_match[1];
            $new_class      = trim( $existing_class . ' has-small-font-size' );
            $new_attrs      = preg_replace( '/class=["\'][^"\']*["\']/', 'class="' . $new_class . '"', $existing_attrs );
        } else {
            $new_attrs = trim( 'class="has-small-font-size" ' . $existing_attrs );
        }

        return '<p ' . trim( $new_attrs ) . '>' . $inner . '</p>';
    }, $content );

    // Count how many replacements were made in this post
    $count = preg_match_all( $pattern, $content );

    WP_CLI::line( sprintf( 'Post ID %-8d | %d replacement(s) | %s', $id, $count, get_the_title( $id ) ) );

    // Show a diff-style preview of each change
    preg_match_all( $pattern, $content, $all_matches, PREG_SET_ORDER );
    foreach ( $all_matches as $match ) {
        $replacement = preg_replace_callback( $pattern, function( $m ) use ( $match ) {
            if ( $m[0] !== $match[0] ) return $m[0];
            $existing_attrs = trim( $m[1] );
            $inner          = $m[2];
            if ( preg_match( '/class=["\']([^"\']*)["\']/', $existing_attrs, $class_match ) ) {
                $new_class = trim( $class_match[1] . ' has-small-font-size' );
                $new_attrs = preg_replace( '/class=["\'][^"\']*["\']/', 'class="' . $new_class . '"', $existing_attrs );
            } else {
                $new_attrs = trim( 'class="has-small-font-size" ' . $existing_attrs );
            }
            return '<p ' . trim( $new_attrs ) . '>' . $inner . '</p>';
        }, $match[0] );

        WP_CLI::line( '  FROM: ' . $match[0] );
        WP_CLI::line( '  TO:   ' . $replacement );
        WP_CLI::line( '' );
    }

    $total_replacements  += $count;
    $total_posts_changed += 1;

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
