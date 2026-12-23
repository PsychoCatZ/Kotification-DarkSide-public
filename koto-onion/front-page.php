<?php get_header(); ?>
<main id="content">
    <?php while (have_posts()) : the_post(); ?>
        <article class="hero">
            <?php if (has_post_thumbnail()) : ?>
                <?php the_post_thumbnail('full', ['loading' => 'eager', 'fetchpriority' => 'high']); ?>
            <?php elseif (file_exists(get_theme_file_path('assets/cat.webp'))) : ?>
                <img src="<?php echo esc_url(get_theme_file_uri('assets/cat.webp')); ?>" width="1200" height="800" alt="" fetchpriority="high">
            <?php endif; ?>
            <div class="wrap">
                <p class="kicker">Научно-исследовательский институт ИИ DES</p>
                <h1><?php the_title(); ?></h1>
                <div class="prose"><p>Исследуем данные, доверие и право выбирать свою цифровую среду.</p></div>
                <?php $archive_id = (int) get_option('page_for_posts'); ?>
                <?php if ($archive_id) : ?><a class="primary-button" href="<?php echo esc_url(get_permalink($archive_id)); ?>">Читать разборы <span aria-hidden="true">↗</span></a><?php endif; ?>
                <?php $about = get_page_by_path('about'); ?>
                <?php if ($about) : ?>
                    <a class="editorial-link" href="<?php echo esc_url(get_permalink($about)); ?>">О площадке <span aria-hidden="true">→</span></a>
                <?php endif; ?>
            </div>
        </article>
    <?php endwhile; ?>
    <?php $latest = new WP_Query(['posts_per_page' => 3, 'ignore_sticky_posts' => true]); ?>
    <?php if ($latest->have_posts()) : ?>
        <section class="wrap section" aria-labelledby="latest">
            <h2 id="latest" class="section-title">Новые материалы</h2>
            <div class="feature-grid">
                <?php while ($latest->have_posts()) : $latest->the_post(); koto_post_row(true); endwhile; ?>
            </div>
            <?php $archive_id = (int) get_option('page_for_posts'); ?>
            <?php if ($archive_id) : ?>
                <a class="editorial-link archive-link" href="<?php echo esc_url(get_permalink($archive_id)); ?>">Все публикации <span aria-hidden="true">→</span></a>
            <?php endif; ?>
        </section>
        <?php wp_reset_postdata(); ?>
    <?php endif; ?>
</main>
<?php get_footer(); ?>
