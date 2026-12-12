<?php defined('ABSPATH') || exit; get_header(); ?>
<div class="abhsp-d-page">
<?php while(have_posts()): the_post(); $p=get_post(); if(post_password_required($p)): ?>
<div class="abhsp-shell"><?php echo get_the_password_form($p); ?></div>
<?php else: echo abhsp_detail_vehicle($p); endif; endwhile; ?>
</div>
<?php get_footer();
