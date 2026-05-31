<?php
// find-broken-internal-links.php
// Usage: wp eval-file find-broken-internal-links.php --allow-root

$posts = get_posts([
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'fields'         => 'ids',
]);

$site_url = rtrim(get_bloginfo('url'), '/');
$broken = [];

function slug_exists($slug) {
    $slug = trim($slug, '/');
    if (empty($slug)) return true;

    // Check posts and pages
    if (get_page_by_path($slug, OBJECT, ['post', 'page'])) return true;

    // Handle nested slugs — take the last segment for term checks
    $parts = explode('/', $slug);
    $last  = end($parts);

    // Check categories
    if (get_term_by('slug', $last, 'category')) return true;

    // Check tags
    if (get_term_by('slug', $last, 'post_tag')) return true;

    // Check any other public custom taxonomies
    $taxonomies = get_taxonomies(['public' => true, '_builtin' => false]);
    foreach ($taxonomies as $taxonomy) {
        if (get_term_by('slug', $last, $taxonomy)) return true;
    }

    return false;
}

foreach ($posts as $post_id) {
    $content = get_post_field('post_content', $post_id);

    preg_match_all('/href=["\'](?:' . preg_quote($site_url, '/') . ')?(\/[^"\'#?]*)/i', $content, $matches);

    if (empty($matches[1])) continue;

    foreach ($matches[1] as $path) {
        $path = trim($path, '/');
        if (empty($path)) continue;

        if (!slug_exists($path)) {
            $broken[$post_id][] = $path;
        }
    }
}

if (empty($broken)) {
    echo "No broken internal links found.\n";
    exit;
}

echo str_pad('Post ID', 10) . str_pad('Post Title', 50) . "Broken Path\n";
echo str_repeat('-', 90) . "\n";

foreach ($broken as $post_id => $paths) {
    $title = get_the_title($post_id);
    foreach (array_unique($paths) as $path) {
        echo str_pad($post_id, 10) . str_pad($title, 50) . '/' . $path . "\n";
    }
}

echo "\n" . count($broken) . " post(s) with broken internal links.\n";
