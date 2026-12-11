<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<div class="container page-wrap">
		<div class="layout-sidebar">
			<article <?php post_class( 'entry' ); ?>>
				<h1 class="entry-title"><?php the_title(); ?></h1>
				<div class="entry-meta"><?php echo esc_html( get_the_date() ); ?> · <?php the_category( ', ' ); ?></div>
				<?php if ( has_post_thumbnail() ) : ?><div class="entry-thumb"><?php the_post_thumbnail( 'large' ); ?></div><?php endif; ?>
				<div class="entry-content"><?php the_content(); ?></div>
				<?php
				$rp = function_exists( 'get_field' ) ? get_field( 'post_related_products' ) : array();
				if ( $rp && function_exists( 'fhb_product_card' ) ) :
					?>
					<section class="box"><div class="box__head"><h2>Sản phẩm trong bài</h2></div><div class="grid grid--4">
						<?php foreach ( $rp as $pid ) { fhb_product_card( $pid ); } ?>
					</div></section>
				<?php endif; ?>
			</article>
			<?php get_sidebar(); ?>
		</div>
	</div>
	<?php
endwhile;
get_footer();
