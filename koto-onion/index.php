<?php get_header(); ?>
<main id="content" class="wrap section publication-archive">
    <h1><?php echo esc_html(is_category() ? single_cat_title('', false) : 'Публикации'); ?></h1>
    <?php if (is_home() || is_category()) : ?>
        <p class="archive-intro">Опыты, объяснения и авторские тексты о данных, согласии и доверии к цифровым сервисам.</p>
        <?php $categories = get_categories(['hide_empty' => true, 'exclude' => [(int) get_option('default_category')]]); ?>
        <?php if ($categories) : ?>
            <nav class="archive-categories" aria-label="Рубрики публикаций">
                <ul>
                    <li><a href="<?php echo esc_url(get_permalink((int) get_option('page_for_posts'))); ?>"<?php if (is_home()) echo ' aria-current="page"'; ?>>Все публикации</a></li>
                    <?php foreach ($categories as $category) : ?>
                        <li><a href="<?php echo esc_url(get_category_link($category)); ?>"<?php if (is_category($category->term_id)) echo ' aria-current="page"'; ?>><?php echo esc_html($category->name); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
    <?php if (have_posts()) : ?>
        <?php while (have_posts()) : the_post(); koto_post_row(); endwhile; ?>
        <?php the_posts_pagination(['prev_text' => '← Назад', 'next_text' => 'Далее →', 'screen_reader_text' => 'Страницы публикаций']); ?>
    <?php else : ?>
        <p>Публикаций пока нет.</p>
    <?php endif; ?>
</main>
<?php get_footer(); ?>
