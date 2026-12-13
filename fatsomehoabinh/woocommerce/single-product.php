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
			<div class="sticky-buy__prod"><?php echo $product->get_image( 'thumbnail' ); // phpcs:ignore ?><b class="sticky-buy__name"><?php echo esc_html( $product->get_name() ); ?></b><?php echo fhb_price_block( $product ); // phpcs:ignore ?></div>
			<div class="sticky-buy__acts">
				<a class="sticky-buy__ico sticky-buy__call" href="<?php echo esc_attr( fhb_tel( fhb_opt( 'hotline', '' ) ) ); ?>" aria-label="Gọi"><?php echo fhb_icon( 'phone', 18 ); ?></a>
				<?php if ( fhb_opt( 'zalo' ) ) : ?><a class="sticky-buy__ico sticky-buy__zalo" target="_blank" rel="noopener" href="<?php echo esc_url( preg_match( '/^https?:/', fhb_opt( 'zalo' ) ) ? fhb_opt( 'zalo' ) : 'https://zalo.me/' . preg_replace( '/\D/', '', fhb_opt( 'zalo' ) ) ); ?>" aria-label="Zalo">Zalo</a><?php endif; ?>
				<a href="#" class="btn btn-outline-red sticky-buy__show" data-modal="modal-showroom">Ghé showroom</a>
				<button type="button" class="btn btn-primary sticky-buy__buy" data-proxy-click=".btn-buy">Mua ngay</button>
				<button type="button" class="btn btn-light sticky-buy__add" data-proxy-click=".single_add_to_cart_button"><?php echo fhb_icon( 'cart-add', 16 ); ?> Thêm vào giỏ</button>
				<button type="button" class="btn btn-primary sticky-buy__choose" data-scroll-cart>Chọn mua</button>
			</div>
			<p class="sticky-buy__note">Giá tốt hơn nếu bạn đang xây nhà hoặc mua nhiều <a href="#" data-modal="modal-quote">Nhận báo giá riêng</a></p>
		</div>
	</div>
<?php endif; ?>
<?php
get_footer( 'shop' );
