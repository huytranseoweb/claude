<?php
/**
 * Thẻ sản phẩm.
 */
defined( 'ABSPATH' ) || exit;
$product = get_query_var( 'fhb_card_product' );
$args    = (array) get_query_var( 'fhb_card_args' );
if ( ! $product ) {
	return;
}
$pid   = $product->get_id();
$link  = $product->get_permalink();
$brand = fhb_brand_name( $pid );
$size  = function_exists( 'get_field' ) ? get_field( 'product_size', $pid ) : '';
$badge = function_exists( 'get_field' ) ? get_field( 'product_badge', $pid ) : '';
$disc  = fhb_discount( $product );
if ( ! $badge && ! empty( $args['auto_badge'] ) ) {
	$badge = $disc >= 25 ? 'soc' : 'hot';
}
$labels = array( 'hot' => array( 'Sản phẩm', 'HOT' ), 'soc' => array( 'Giảm', 'SỐC' ), 'new' => array( 'Hàng', 'MỚI' ) );
?>
<div class="p-card<?php echo ! empty( $args['class'] ) ? ' ' . esc_attr( $args['class'] ) : ''; ?>">
	<a class="p-card__img" href="<?php echo esc_url( $link ); ?>">
		<?php echo $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); // phpcs:ignore ?>
		<?php if ( $disc > 0 && empty( $args['no_flag'] ) ) : ?><span class="p-card__flag">-<?php echo (int) $disc; ?>%</span><?php endif; ?>
	</a>
	<div class="p-card__body">
		<?php if ( $brand && empty( $args['no_brand'] ) ) : ?><div class="p-card__brand"><?php echo esc_html( $brand ); ?></div><?php endif; ?>
		<h3 class="p-card__title"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
		<?php if ( $size ) : ?><span class="p-card__size"><?php echo esc_html( $size ); ?></span><?php endif; ?>
		<div class="p-card__foot">
			<?php echo fhb_price_block( $product ); // phpcs:ignore ?>
			<?php if ( $badge && isset( $labels[ $badge ] ) ) : ?>
				<span class="badge badge--<?php echo esc_attr( $badge ); ?>"><small><?php echo esc_html( $labels[ $badge ][0] ); ?></small><?php echo esc_html( $labels[ $badge ][1] ); ?></span>
			<?php elseif ( empty( $args['no_cart'] ) && $product->is_purchasable() && $product->is_in_stock() && $product->is_type( 'simple' ) ) : ?>
				<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" data-quantity="1" data-product_id="<?php echo (int) $pid; ?>" data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>" class="p-card__cart add_to_cart_button ajax_add_to_cart" aria-label="Thêm <?php echo esc_attr( $product->get_name() ); ?> vào giỏ" rel="nofollow"><?php echo fhb_icon( 'cart-add', 18 ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</div>
