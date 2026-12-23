<?php get_header(); ?>
<main id="content" class="wrap section">
    <?php while (have_posts()) : the_post(); ?>
        <article class="editorial-article">
            <header class="article-header">
                <?php $archive_id = (int) get_option('page_for_posts'); ?>
                <?php if ($archive_id) : ?>
                    <a class="editorial-link article-back" href="<?php echo esc_url(get_permalink($archive_id)); ?>">← Публикации</a>
                <?php endif; ?>
                <?php koto_post_categories(); ?>
                <h1><?php the_title(); ?></h1>
                <?php $subtitle = get_post_meta(get_the_ID(), 'koto_subtitle', true); ?>
                <?php if ($subtitle) : ?>
                    <p class="article-subtitle"><?php echo esc_html($subtitle); ?></p>
                <?php endif; ?>
                <?php koto_post_byline(); ?>
                <?php $credit = get_post_meta(get_the_ID(), 'koto_text_credit', true); ?>
                <?php if ($credit) : ?>
                    <p class="article-credit"><?php echo esc_html($credit); ?></p>
                <?php endif; ?>
            </header>
            <?php if (has_post_thumbnail()) : ?>
                <figure class="article-cover">
                    <?php the_post_thumbnail('full', ['loading' => 'eager']); ?>
                    <?php $caption = get_the_post_thumbnail_caption(); ?>
                    <?php if ($caption) : ?><figcaption><?php echo esc_html($caption); ?></figcaption><?php endif; ?>
                </figure>
            <?php endif; ?>
            <div class="article-body"><?php the_content(); ?></div>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
