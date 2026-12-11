<?php
defined( 'ABSPATH' ) || exit;
get_header();
$is_wc = function_exists( 'is_woocommerce' ) && ( is_cart() || is_checkout() || is_account_page() );
while ( have_posts() ) :
	the_post();
	?>
	<div class="container page-wrap<?php echo $is_wc ? ' page-wc' : ''; ?>">
		<article <?php post_class( 'entry entry--page' ); ?>>
			<h1 class="entry-title"><?php the_title(); ?></h1>
			<div class="entry-content"><?php the_content(); ?></div>
		</article>
	</div>
	<?php
endwhile;
get_footer();
