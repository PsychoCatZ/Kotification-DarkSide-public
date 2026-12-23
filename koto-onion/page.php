<?php get_header(); ?>
<main id="content" class="wrap section<?php echo is_page('resources') ? ' resources' : ''; ?>">
    <?php while (have_posts()) : the_post(); ?>
        <article>
            <h1><?php the_title(); ?></h1>
            <div class="prose"><?php the_content(); ?></div>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
