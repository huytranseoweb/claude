<?php
/**
 * Tuỳ biến WooCommerce.
 */
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

// Bỏ CSS mặc định nặng của WooCommerce, giữ phần layout/smallscreen tối thiểu do theme tự viết.
add_filter( 'woocommerce_enqueue_styles', function ( $styles ) {
	unset( $styles['woocommerce-layout'], $styles['woocommerce-smallscreen'] );
	return $styles;
} );

// Bỏ wrapper & sidebar mặc định.
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

// Số sản phẩm / trang, số cột.
add_filter( 'loop_shop_per_page', function () { return 20; } );
add_filter( 'loop_shop_columns', function () { return 5; } );

// Ký hiệu tiền tệ "đ".
add_filter( 'woocommerce_currency_symbol', function ( $s, $c ) {
	return 'VND' === $c ? 'đ' : $s;
}, 10, 2 );

// Số lượng giỏ hàng cập nhật bằng AJAX.
add_filter( 'woocommerce_add_to_cart_fragments', function ( $frags ) {
	$frags['span.cart-count'] = '<span class="cart-count">' . (int) WC()->cart->get_cart_contents_count() . '</span>';
	return $frags;
} );

// Nút "Mua ngay" -> chuyển thẳng tới thanh toán.
add_filter( 'woocommerce_add_to_cart_redirect', function ( $url ) {
	if ( ! empty( $_REQUEST['fhb_buy_now'] ) ) { // phpcs:ignore
		return wc_get_checkout_url();
	}
	return $url;
} );

// Lọc theo thương hiệu trong trang danh mục: ?thuong-hieu=slug
add_action( 'woocommerce_product_query', function ( $q ) {
	if ( ! empty( $_GET['thuong-hieu'] ) && taxonomy_exists( 'product_brand' ) ) { // phpcs:ignore
		$tax   = (array) $q->get( 'tax_query' );
		$tax[] = array(
			'taxonomy' => 'product_brand',
			'field'    => 'slug',
			'terms'    => array_map( 'sanitize_title', explode( ',', wp_unslash( $_GET['thuong-hieu'] ) ) ), // phpcs:ignore
		);
		$q->set( 'tax_query', $tax );
	}
	if ( ! empty( $_GET['showroom'] ) ) { // phpcs:ignore
		$meta   = (array) $q->get( 'meta_query' );
		$meta[] = array( 'key' => 'product_showroom', 'value' => '1' );
		$q->set( 'meta_query', $meta );
	}
} );

// Trang sản phẩm: sắp xếp lại các khối.
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );

add_action( 'woocommerce_single_product_summary', 'fhb_single_meta', 6 );
function fhb_single_meta() {
	global $product;
	$showroom = function_exists( 'get_field' ) ? get_field( 'product_showroom', $product->get_id() ) : false;
	echo '<div class="sp-meta">';
	if ( $product->get_sku() ) {
		echo '<span>SKU: <b>' . esc_html( $product->get_sku() ) . '</b></span>';
	}
	echo $product->is_in_stock() ? '<span class="stock-in"><i></i>Còn hàng</span>' : '<span class="stock-out"><i></i>Hết hàng</span>';
	if ( $showroom ) {
		echo '<a class="sp-meta__showroom" href="#" data-modal="modal-showroom">Có tại showroom</a>';
	}
	$brand = fhb_brand_name( $product->get_id() );
	if ( $brand ) {
		echo '<span>Thương hiệu: <b>' . esc_html( $brand ) . '</b></span>';
	}
	echo '</div>';
	echo '<div class="sp-pricebox"><div><strong>Tổng tiền</strong><small>(đã bao gồm VAT)</small></div>' . fhb_price_block( $product ) . '</div>';
	if ( $product->get_short_description() ) {
		echo '<div class="sp-excerpt">' . wp_kses_post( wpautop( $product->get_short_description() ) ) . '</div>';
	}
}

// Thêm nút "Mua ngay" cạnh nút thêm vào giỏ.
add_action( 'woocommerce_after_add_to_cart_button', function () {
	global $product;
	if ( $product && $product->is_type( 'simple' ) ) {
		echo '<button type="submit" name="add-to-cart" value="' . (int) $product->get_id() . '" formaction="' . esc_url( add_query_arg( 'fhb_buy_now', 1, get_permalink( $product->get_id() ) ) ) . '" class="btn btn-primary btn-buy">Mua ngay</button>';
	}
} );
add_filter( 'woocommerce_product_single_add_to_cart_text', function () { return 'Thêm vào giỏ'; } );
add_filter( 'woocommerce_product_add_to_cart_text', function ( $t, $p ) {
	return $p->is_type( 'simple' ) && $p->is_purchasable() ? 'Thêm vào giỏ' : 'Xem chi tiết';
}, 10, 2 );

add_action( 'woocommerce_single_product_summary', 'fhb_single_after_cart', 35 );
function fhb_single_after_cart() {
	?>
	<p class="sp-quote">Giá tốt hơn nếu bạn đang xây nhà hoặc mua số lượng lớn <a href="#" data-modal="modal-quote">Nhận báo giá riêng</a></p>
	<div class="sp-contact">
		<a class="sp-contact__item" href="<?php echo esc_attr( fhb_tel( fhb_opt( 'hotline', '0900000000' ) ) ); ?>">
			<span class="sp-contact__ico"><?php echo fhb_icon( 'phone' ); ?></span>
			<span><b>Hotline đặt hàng</b><em><?php echo esc_html( fhb_opt( 'hotline', '0900.000.000' ) ); ?></em><small><?php echo esc_html( fhb_opt( 'hotline_time', '(8:00 - 22:00)' ) ); ?></small></span>
		</a>
		<a class="sp-contact__item" href="<?php echo esc_url( fhb_opt( 'map_url', '#' ) ); ?>" target="_blank" rel="noopener">
			<span class="sp-contact__ico"><?php echo fhb_icon( 'pin' ); ?></span>
			<span><b>Showroom: <?php echo esc_html( fhb_opt( 'address', '' ) ); ?></b><small><?php echo esc_html( fhb_opt( 'address_time', '' ) ); ?> · Xem bản đồ ›</small></span>
		</a>
	</div>
	<ul class="sp-usp">
		<li><?php echo fhb_icon( 'cube', 30 ); ?><span>Phối cảnh 3D miễn phí</span></li>
		<li><?php echo fhb_icon( 'truck', 30 ); ?><span>Giao nhanh toàn quốc</span></li>
		<li><?php echo fhb_icon( 'tag', 30 ); ?><span>Báo giá cạnh tranh</span></li>
		<li><?php echo fhb_icon( 'shield', 30 ); ?><span>Cam kết chính hãng</span></li>
	</ul>
	<?php
	fhb_single_specs();
}

function fhb_single_specs() {
	global $product;
	$raw = function_exists( 'get_field' ) ? get_field( 'product_specs', $product->get_id() ) : '';
	$size = function_exists( 'get_field' ) ? get_field( 'product_size', $product->get_id() ) : '';
	$rows = array();
	if ( $brand = fhb_brand_name( $product->get_id() ) ) {
		$rows[] = array( 'Thương hiệu', $brand );
	}
	if ( $size ) {
		$rows[] = array( 'Kích thước', $size );
	}
	foreach ( $product->get_attributes() as $attr ) {
		if ( $attr->get_visible() ) {
			$vals = $attr->is_taxonomy() ? wc_get_product_terms( $product->get_id(), $attr->get_name(), array( 'fields' => 'names' ) ) : $attr->get_options();
			if ( $vals ) {
				$rows[] = array( wc_attribute_label( $attr->get_name() ), implode( ', ', $vals ) );
			}
		}
	}
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
		if ( strpos( $line, '|' ) !== false ) {
			$rows[] = array_map( 'trim', explode( '|', $line, 2 ) );
		}
	}
	if ( ! $rows ) {
		return;
	}
	echo '<div class="sp-specs"><h3>Thông số ' . esc_html( $product->get_name() ) . '</h3><dl>';
	foreach ( $rows as $r ) {
		echo '<div><dt>' . esc_html( $r[0] ) . ':</dt><dd>' . esc_html( $r[1] ) . '</dd></div>';
	}
	echo '</dl></div>';
}

// Tab sản phẩm: đổi tên.
add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
	if ( isset( $tabs['description'] ) ) {
		$tabs['description']['title'] = 'Mô tả sản phẩm';
	}
	unset( $tabs['additional_information'] );
	return $tabs;
} );

// Sản phẩm tương tự (cùng danh mục).
add_action( 'woocommerce_after_single_product_summary', function () {
	global $product;
	$ids = wc_get_related_products( $product->get_id(), 10 );
	if ( ! $ids ) {
		return;
	}
	echo '<section class="box related-box"><div class="box__head"><h2>Sản phẩm tương tự</h2></div><div class="slider" data-slider><div class="slider__track">';
	foreach ( $ids as $id ) {
		fhb_product_card( $id );
	}
	echo '</div><button class="slider__btn prev" aria-label="Trước">' . fhb_icon( 'chev-l' ) . '</button><button class="slider__btn next" aria-label="Sau">' . fhb_icon( 'chev-r' ) . '</button></div></section>';
}, 25 );

/**
 * Thẻ sản phẩm dùng chung.
 */
function fhb_product_card( $product = null, $args = array() ) {
	if ( is_numeric( $product ) ) {
		$product = wc_get_product( $product );
	}
	if ( ! $product ) {
		global $product;
	}
	if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
		return;
	}
	set_query_var( 'fhb_card_product', $product );
	set_query_var( 'fhb_card_args', $args );
	get_template_part( 'template-parts/product-card' );
}

// Ảnh placeholder đẹp hơn.
add_filter( 'woocommerce_placeholder_img_src', function ( $src ) {
	return FHB_URI . '/assets/img/placeholder.svg';
} );
