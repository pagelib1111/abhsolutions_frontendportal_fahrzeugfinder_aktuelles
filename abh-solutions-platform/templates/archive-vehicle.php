<?php defined('ABSPATH') || exit; get_header(); ?>
<main class="abhsp-archive-page" id="abhsp-vehicle-archive">
<?php echo do_shortcode('[abh_fahrzeugfinder mode="full" limit="12"]'); ?>
</main>
<?php get_footer();
