<?php defined('ABSPATH') || exit; get_header(); ?>
<div class="abhsp-d-page"><div class="abhsp-shell abhsp-d-shell">
<?php while(have_posts()): the_post(); if(post_password_required()): echo get_the_password_form(); else: if(abhsp_detail_is_maker_route()): echo abhsp_detail_maker(get_post(abhsp_detail_maker_id()),get_permalink()); else: echo do_shortcode('[abh_aufbauhersteller mode="full"]'); endif; endif; endwhile; ?>
</div></div>
<?php get_footer();
