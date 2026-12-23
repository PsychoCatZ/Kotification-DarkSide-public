<?php
function koto_setup() {
    add_theme_support('title-tag');
    add_theme_support('custom-logo');
    add_theme_support('post-thumbnails');
    add_theme_support('responsive-embeds');
    register_nav_menu('primary', 'Основное меню');
}
add_action('after_setup_theme', 'koto_setup');

add_action('wp_enqueue_scripts', static function () {
    wp_enqueue_style('koto-fonts', get_theme_file_uri('assets/fonts.css'), [], wp_get_theme()->get('Version'));
    wp_enqueue_style('koto-onion', get_stylesheet_uri(), ['koto-fonts'], wp_get_theme()->get('Version'));
});

remove_action('wp_head', 'wp_site_icon', 99);
add_action('wp_head', static function () {
    echo '<link rel="icon" type="image/png" sizes="64x64" href="' . esc_url(get_theme_file_uri('assets/favicon.png')) . '">
';
});
remove_action('wp_head', 'wp_resource_hints', 2);
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wp_oembed_add_discovery_links');
remove_action('wp_head', 'wp_oembed_add_host_js');
remove_filter('the_content', [$GLOBALS['wp_embed'], 'autoembed'], 8);
add_filter('emoji_svg_url', '__return_false');
add_filter('xmlrpc_enabled', '__return_false');
add_filter('pings_open', '__return_false');
add_filter('comments_open', '__return_false');

add_action('template_redirect', static function () {
    if (is_feed()) {
        return;
    }
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; script-src 'none'; connect-src 'none'; frame-src 'none'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
});

function koto_post_row($with_image = false) {
    ?>
    <article class="post-row">
        <?php if ($with_image && has_post_thumbnail()) : ?>
            <a class="feature-image" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail('large', ['alt' => '']); ?></a>
        <?php endif; ?>
        <?php koto_post_categories(); ?>
        <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
        <p class="post-summary"><?php echo esc_html(wp_strip_all_tags(get_the_excerpt())); ?></p>
        <?php koto_post_byline(); ?>
    </article>
    <?php
}

function koto_post_categories() {
    $categories = array_filter(get_the_category(), static function ($category) {
        return (int) $category->term_id !== (int) get_option('default_category');
    });
    if ($categories) {
        echo '<ul class="post-categories">';
        foreach ($categories as $category) {
            printf('<li><a href="%s">%s</a></li>', esc_url(get_category_link($category)), esc_html($category->name));
        }
        echo '</ul>';
    }
}

function koto_post_byline() {
    $byline = get_post_meta(get_the_ID(), 'koto_byline', true);
    ?>
    <p class="post-byline">
        <span><?php echo esc_html($byline ?: get_the_author()); ?></span>
        <time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date()); ?></time>
    </p>
    <?php
}
