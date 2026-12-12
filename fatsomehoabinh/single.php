<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	list( $content, $toc ) = fhb_toc( apply_filters( 'the_content', get_the_content() ) );
	$cats    = wp_get_post_categories( get_the_ID() );
	$related = get_posts( array( 'numberposts' => 3, 'category__in' => $cats, 'post__not_in' => array( get_the_ID() ) ) );
	?>
	<div class="container blog-layout blog-layout--single">
		<article <?php post_class( 'entry blog-single' ); ?>>
			<h1 class="entry-title"><?php the_title(); ?></h1>
			<div class="entry-meta">Cập nhật: <?php echo esc_html( get_the_modified_date( 'd/m/Y' ) ); ?></div>
			<?php if ( $related ) : ?>
				<div class="quick-read"><b>Xem nhanh</b><ul><?php foreach ( $related as $r ) : ?><li><a href="<?php echo esc_url( get_permalink( $r ) ); ?>"><?php echo esc_html( get_the_title( $r ) ); ?></a></li><?php endforeach; ?></ul></div>
			<?php endif; ?>
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="entry-thumb"><?php the_post_thumbnail( 'large' ); ?><a href="#" class="entry-thumb__btn" data-modal="modal-quote">Nhận báo giá ›</a></div>
			<?php endif; ?>
			<?php if ( has_excerpt() ) : ?><p class="entry-lead"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
			<?php echo $toc; // phpcs:ignore ?>
			<div class="entry-content"><?php echo $content; // phpcs:ignore ?></div>
			<?php
			$rp = function_exists( 'get_field' ) ? get_field( 'post_related_products' ) : array();
			if ( $rp && function_exists( 'fhb_product_card' ) ) :
				?>
				<section class="box"><div class="box__head"><h2>Sản phẩm trong bài</h2></div><div class="grid grid--4"><?php foreach ( $rp as $pid ) { fhb_product_card( $pid ); } ?></div></section>
			<?php endif; ?>
			<?php
			$more = get_posts( array( 'numberposts' => 8, 'category__in' => $cats, 'post__not_in' => array( get_the_ID() ), 'fields' => 'ids' ) );
			if ( $more ) :
				?>
				<section class="blog-sec">
					<h2 class="blog-sec__title">Bài viết liên quan</h2>
					<div class="slider blog-slider" data-slider><div class="slider__track"><?php foreach ( $more as $id ) { fhb_post_tile( $id ); } ?></div>
						<button class="slider__btn prev" aria-label="Trước"><?php echo fhb_icon( 'chev-l' ); ?></button><button class="slider__btn next" aria-label="Sau"><?php echo fhb_icon( 'chev-r' ); ?></button></div>
				</section>
			<?php endif; ?>
		</article>
		<aside class="blog-layout__side blog-layout__side--sticky"><?php fhb_showroom_side(); ?></aside>
	</div>
	<?php
endwhile;
get_footer();
