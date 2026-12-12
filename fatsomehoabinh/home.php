<?php
/**
 * Trang Cẩm nang nhà đẹp (trang bài viết).
 */
defined( 'ABSPATH' ) || exit;
get_header();
$top = get_posts( array( 'numberposts' => 5 ) );
$cats = fhb_blog_sections();
?>
<div class="blog-home-page">
	<div class="container blog-layout">
		<div class="blog-layout__main">
			<?php if ( $top ) : $f = array_shift( $top ); ?>
				<div class="blog-top">
					<article class="blog-top__main">
						<a class="blog-top__img" href="<?php echo esc_url( get_permalink( $f ) ); ?>"><?php echo get_the_post_thumbnail( $f, 'large' ); ?></a>
						<h2><a href="<?php echo esc_url( get_permalink( $f ) ); ?>"><?php echo esc_html( get_the_title( $f ) ); ?></a></h2>
					</article>
					<div class="blog-top__list">
						<?php foreach ( $top as $p ) : ?>
							<article><a class="blog-top__thumb" href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo get_the_post_thumbnail( $p, 'thumbnail' ); ?></a><h3><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a></h3></article>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php foreach ( $cats as $c ) :
				$ids = get_posts( array( 'numberposts' => 9, 'cat' => $c->term_id, 'fields' => 'ids' ) );
				if ( ! $ids ) { continue; }
				?>
				<section class="blog-sec">
					<h2 class="blog-sec__title"><a href="<?php echo esc_url( get_category_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?> <span>→</span></a></h2>
					<div class="slider blog-slider" data-slider>
						<div class="slider__track"><?php foreach ( $ids as $id ) { fhb_post_tile( $id ); } ?></div>
						<button class="slider__btn prev" aria-label="Trước"><?php echo fhb_icon( 'chev-l' ); ?></button>
						<button class="slider__btn next" aria-label="Sau"><?php echo fhb_icon( 'chev-r' ); ?></button>
					</div>
				</section>
			<?php endforeach; ?>
		</div>
		<div class="blog-layout__side"><?php fhb_trending_box(); ?></div>
	</div>
</div>
<?php
get_footer();
