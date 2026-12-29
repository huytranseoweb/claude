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
$pid     = $product->get_id();
$link    = $product->get_permalink();
$brand   = fhb_brand_name( $pid );
$size    = function_exists( 'get_field' ) ? get_field( 'product_size', $pid ) : '';
$badge   = function_exists( 'get_field' ) ? get_field( 'product_badge', $pid ) : '';
$disc    = fhb_discount( $product );
$is_tile = ! empty( $args['class'] ) && false !== strpos( $args['class'], 'p-card--tile' );
if ( ! $badge && ! empty( $args['auto_badge'] ) ) {
	$badge = $disc >= 25 ? 'soc' : 'hot';
}
if ( function_exists( 'fhb_product_group' ) && 'son' === fhb_product_group( $pid ) ) {
	$args['class'] = trim( ( isset( $args['class'] ) ? $args['class'] : '' ) . ' p-card--contain' );
}
$is_contain = ! empty( $args['class'] ) && false !== strpos( $args['class'], 'p-card--contain' );
$labels  = array( 'hot' => array( 'Sản phẩm', 'HOT' ), 'soc' => array( 'Giảm', 'SỐC' ), 'new' => array( 'Hàng', 'MỚI' ) );
$can_buy = empty( $args['no_cart'] ) && $product->is_purchasable() && $product->is_in_stock() && $product->is_type( 'simple' );
$stock   = ( $is_tile && $product->managing_stock() && $product->get_stock_quantity() > 0 ) ? $product->get_stock_quantity() : 0;
$origin  = $is_tile ? $product->get_attribute( 'pa_xuat-xu' ) : '';
$cart_a  = $can_buy ? '<a href="' . esc_url( $product->add_to_cart_url() ) . '" data-quantity="1" data-product_id="' . (int) $pid . '" data-product_sku="' . esc_attr( $product->get_sku() ) . '" class="p-card__cart add_to_cart_button ajax_add_to_cart" aria-label="Thêm ' . esc_attr( $product->get_name() ) . ' vào giỏ" rel="nofollow">' . fhb_icon( 'cart-add', 17 ) . '</a>' : '';
$wish_b  = '<button type="button" class="p-card__wish" data-wish="' . (int) $pid . '" aria-label="Yêu thích">' . fhb_icon( 'heart', 16 ) . '</button>';
?>
<div class="p-card<?php echo ! empty( $args['class'] ) ? ' ' . esc_attr( $args['class'] ) : ''; ?>">
	<a class="p-card__img" href="<?php echo esc_url( $link ); ?>">
		<?php echo $product->get_image( ( $is_tile || $is_contain ) ? 'woocommerce_single' : 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); // phpcs:ignore ?>
		<?php if ( $disc > 0 && empty( $args['no_flag'] ) ) : ?><span class="p-card__flag">-<?php echo (int) $disc; ?>%</span><?php endif; ?>
	</a>
	<?php if ( $stock || $origin ) : ?>
		<div class="p-card__meta">
			<?php if ( $stock ) : ?><span class="p-card__stock"><?php echo fhb_icon( 'cube', 12 ); ?> <?php echo esc_html( number_format( $stock, 0, ',', '.' ) ); ?> <?php echo esc_html( fhb_unit( $pid ) ? fhb_unit( $pid ) : 'sp' ); ?></span><?php endif; ?>
			<?php if ( $size ) : ?><span class="p-card__size"><?php echo esc_html( $size ); ?></span><?php endif; ?>
			<?php if ( $origin ) : ?><span class="p-card__origin"><?php echo esc_html( $origin ); ?></span><?php endif; ?>
		</div>
	<?php endif; ?>
	<div class="p-card__body">
		<?php if ( $brand && empty( $args['no_brand'] ) && ! $is_tile ) : ?><div class="p-card__brand"><?php echo esc_html( $brand ); ?></div><?php endif; ?>
		<?php if ( $is_tile ) : ?>
			<div class="p-card__line"><h3 class="p-card__title"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3><?php if ( $size && ! $stock && ! $origin ) : ?><span class="p-card__size"><?php echo esc_html( str_replace( array( ' cm', ' x ' ), array( '', 'x' ), $size ) ); ?></span><?php endif; ?></div>
		<?php else : ?>
			<h3 class="p-card__title"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
			<?php if ( $size ) : ?><span class="p-card__size"><?php echo esc_html( $size ); ?></span><?php endif; ?>
		<?php endif; ?>
		<div class="p-card__foot">
			<?php echo fhb_price_block( $product ); // phpcs:ignore ?>
			<?php if ( $badge && isset( $labels[ $badge ] ) && ! $is_tile ) : ?>
				<span class="badge badge--<?php echo esc_attr( $badge ); ?>"><small><?php echo esc_html( $labels[ $badge ][0] ); ?></small><?php echo esc_html( $labels[ $badge ][1] ); ?></span>
			<?php else : ?>
				<span class="p-card__acts"><?php echo $wish_b . $cart_a; // phpcs:ignore ?></span>
			<?php endif; ?>
		</div>
	</div>
</div>
