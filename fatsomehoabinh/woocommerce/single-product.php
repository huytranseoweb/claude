<?php
/**
 * Trang chi tiết sản phẩm.
 */
defined( 'ABSPATH' ) || exit;
get_header( 'shop' );
?>
<div class="container page-wrap">
	<?php
	do_action( 'woocommerce_before_main_content' );
	while ( have_posts() ) :
		the_post();
		wc_get_template_part( 'content', 'single-product' );
	endwhile;
	do_action( 'woocommerce_after_main_content' );
	?>
</div>
<?php
global $product;
if ( $product ) :
	?>
	<div class="sticky-buy" data-sticky-buy>
		<div class="container sticky-buy__in">
			<?php echo $product->get_image( 'thumbnail' ); // phpcs:ignore ?>
			<b class="sticky-buy__name"><?php echo esc_html( $product->get_name() ); ?></b>
			<?php echo fhb_price_block( $product ); // phpcs:ignore ?>
			<a href="#product-<?php echo (int) $product->get_id(); ?>" class="btn btn-primary" data-scroll-cart>Mua ngay</a>
			<a href="#" class="btn btn-light" data-modal="modal-quote">Nhận báo giá</a>
		</div>
	</div>
<?php endif; ?>
<?php
get_footer( 'shop' );
