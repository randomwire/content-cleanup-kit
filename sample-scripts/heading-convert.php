<?php
/**
 * Removes <strong> tags from inside heading tags (h1-h6)
 *
 * Usage:
 *   Dry run (no changes):  wp eval-file clean-heading-strong.php
 *   Live run (saves):      wp eval-file clean-heading-strong.php live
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

// Match any h1-h6 tag containing a <strong>
$pattern = '/(<h[1-6][^>]*>)([\s\S]*?)<\/h([1-6])>/i';

$total_posts_changed = 0;
$total_replacements  = 0;

foreach ( $post_ids as $id ) {
    $post    = get_post( $id );
    $content = $post->post_content;

    // Skip posts with no headings containing <strong>
    if ( ! preg_match( '/<h[1-6][^>]*>[\s\S]*?<strong>/i', $content ) ) {
        continue;
    }

    $new_content = preg_replace_callback( $pattern, function( $matches ) use ( &$total_replacements ) {
        $open_tag  = $matches[1];
        $inner     = $matches[2];
        $level     = $matches[3];

        // Strip <strong> and </strong> from inside the heading
        $clean_inner = preg_replace( '/<\/?strong>/i', '', $inner );

        if ( $clean_inner === $inner ) {
            return $matches[0]; // No change
        }

        $total_replacements++;
        return $open_tag . $clean_inner . '</h' . $level . '>';
    }, $content );

    if ( $new_content === $content ) {
        continue;
    }

    $count = preg_match_all( '/<h[1-6][^>]*>[\s\S]*?<strong>/i', $content );

    WP_CLI::line( sprintf( 'Post ID %-8d | %d replacement(s) | %s', $id, $count, get_the_title( $id ) ) );

    preg_match_all( $pattern, $content, $all_matches, PREG_SET_ORDER );
    foreach ( $all_matches as $match ) {
        if ( strpos( $match[0], '<strong>' ) !== false ) {
            $clean = preg_replace( '/<\/?strong>/i', '', $match[0] );
            WP_CLI::line( '  FROM: ' . $match[0] );
            WP_CLI::line( '  TO:   ' . $clean );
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
