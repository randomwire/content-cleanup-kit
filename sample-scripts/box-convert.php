<?php
/**
 * Removes junk <span style="box-sizing: border-box; margin: 0px; padding: 0px;"> tags
 *
 * Usage:
 *   Dry run (no changes):  wp eval-file remove-boxsizing-spans.php
 *   Live run (saves):      wp eval-file remove-boxsizing-spans.php live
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

$pattern = '/<span style="box-sizing: border-box; margin: 0px; padding: 0px;">([\s\S]*?)<\/span>/i';

$total_posts_changed = 0;
$total_replacements  = 0;

foreach ( $post_ids as $id ) {
    $post    = get_post( $id );
    $content = $post->post_content;

    if ( ! preg_match( $pattern, $content ) ) {
        continue;
    }

    $count       = preg_match_all( $pattern, $content, $all_matches, PREG_SET_ORDER );
    $new_content = preg_replace( $pattern, '$1', $content );

    WP_CLI::line( sprintf( 'Post ID %-8d | %d replacement(s) | %s', $id, $count, get_the_title( $id ) ) );

    foreach ( $all_matches as $match ) {
        WP_CLI::line( '  FROM: ' . $match[0] );
        WP_CLI::line( '  TO:   ' . $match[1] );
        WP_CLI::line( '' );
    }

    $total_posts_changed++;
    $total_replacements += $count;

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
