<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#content">Перейти к содержанию</a>
<header class="site-header">
    <div class="wrap bar">
        <?php if (has_custom_logo()) : ?>
            <?php the_custom_logo(); ?>
        <?php else : ?>
            <a class="newbrand" href="<?php echo esc_url(home_url('/')); ?>">
                <span class="eclipse" aria-hidden="true"></span><span>Тёмная сторона<small>Котификация · НИИ ИИ DES</small></span>
            </a>
        <?php endif; ?>
        <nav aria-label="Основное меню">
            <?php wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'depth' => 1, 'fallback_cb' => false]); ?>
        </nav>
    </div>
</header>
