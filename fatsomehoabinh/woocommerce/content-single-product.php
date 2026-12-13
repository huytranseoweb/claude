<?php
/**
 * Bố cục chi tiết sản phẩm giống mẫu: trái = ảnh lưới + sản phẩm tương tự + đã xem; phải = thông tin mua hàng.
 */
defined( 'ABSPATH' ) || exit;
global $product;
do_action( 'woocommerce_before_single_product' );
if ( post_password_required() ) {
	echo get_the_password_form(); // phpcs:ignore
	return;
}
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'sp-layout', $product ); ?> data-product-id="<?php echo (int) $product->get_id(); ?>">
	<div class="sp-left">
		<?php fhb_gallery_grid( $product ); ?>
		<div class="sp-left__extra">
			<?php fhb_related_box( $product ); ?>
			<?php fhb_seen_box( $product->get_id() ); ?>
		</div>
	</div>
	<div class="summary entry-summary sp-right">
		<?php do_action( 'woocommerce_single_product_summary' ); ?>
	</div>
	<div class="sp-bottom">
		<?php do_action( 'woocommerce_after_single_product_summary' ); ?>
	</div>
</div>
<?php do_action( 'woocommerce_after_single_product' ); ?>
