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
		echo '<span>SKU: <b>' . esc_html( $product->get_sku() ) . '</b> <button type="button" class="copy-btn" data-copy="' . esc_attr( $product->get_sku() ) . '" aria-label="Sao chép mã">' . fhb_icon( 'copy', 13 ) . '</button></span>';
	}
	echo $product->is_in_stock() ? '<span class="stock-in"><i></i>Còn hàng</span>' : '<span class="stock-out"><i></i>Hết hàng</span>';
	if ( $showroom ) {
		echo '<a class="sp-meta__showroom" href="#" data-modal="modal-showroom">Có tại showroom</a>';
	}
	echo '<button type="button" class="sp-wish" data-wish="' . (int) $product->get_id() . '" aria-label="Yêu thích">' . fhb_icon( 'heart', 16 ) . ' <span>Yêu thích</span></button>';
	$brand = fhb_brand_name( $product->get_id() );
	if ( $brand ) {
		echo '<span>Thương hiệu: <b>' . esc_html( $brand ) . '</b></span>';
	}
	echo '</div>';
	echo '<div class="sp-pricebox"><div><strong>' . ( function_exists( 'fhb_pcs_per_box' ) && fhb_pcs_per_box( $product->get_id() ) > 1 ? 'Đơn giá' : 'Tổng tiền' ) . '</strong><small>(đã bao gồm VAT)</small></div>' . fhb_price_block( $product ) . '</div>';
	if ( $product->get_short_description() ) {
		echo '<div class="sp-excerpt">' . wp_kses_post( wpautop( $product->get_short_description() ) ) . '</div>';
	}
}

// Thêm nút "Mua ngay" cạnh nút thêm vào giỏ.
add_action( 'woocommerce_after_add_to_cart_button', function () {
	global $product;
	if ( $product && $product->is_type( 'variable' ) ) {
		echo '<button type="submit" formaction="' . esc_url( add_query_arg( 'fhb_buy_now', 1, get_permalink( $product->get_id() ) ) ) . '" class="btn btn-primary btn-buy">Mua ngay</button>';
	} elseif ( $product && $product->is_type( 'simple' ) ) {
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
	if ( function_exists( 'fhb_spec_rows' ) ) {
		foreach ( fhb_spec_rows( $product->get_id() ) as $sr ) {
			if ( 'url' === $sr[2] ) {
				$sr[1] = '<a href="' . esc_url( $sr[1] ) . '" target="_blank" rel="noopener nofollow">Xem tài liệu ↗</a>';
			} elseif ( 'list' === $sr[2] ) {
				$sr[1] = implode( '; ', array_map( 'trim', preg_split( '/\s*;\s*/u', $sr[1] ) ) );
			}
			$rows[] = array( $sr[0], $sr[1], 'url' === $sr[2] );
		}
	}
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
		if ( strpos( $line, '|' ) !== false && 0 !== stripos( trim( $line ), 'Thông số|' ) ) {
			$rows[] = array_map( 'trim', explode( '|', $line, 2 ) );
		}
	}
	$seen = array();
	$rows = array_values( array_filter( $rows, function ( $r ) use ( &$seen ) {
		$k = function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( $r[0] ) ) : strtolower( trim( $r[0] ) );
		if ( '' === $k || isset( $seen[ $k ] ) || ! isset( $r[1] ) || '' === trim( $r[1] ) ) {
			return false;
		}
		$seen[ $k ] = 1;
		return true;
	} ) );
	if ( ! $rows ) {
		return;
	}
	$many = count( $rows ) > 10;
	echo '<div class="sp-specs' . ( $many ? ' is-collapsed' : '' ) . '" data-specs><h3>Thông số ' . esc_html( $product->get_name() ) . '</h3><dl>';
	foreach ( $rows as $r ) {
		echo '<div><dt>' . esc_html( $r[0] ) . ':</dt><dd>' . ( ! empty( $r[2] ) ? wp_kses_post( $r[1] ) : esc_html( $r[1] ) ) . '</dd></div>';
	}
	echo '</dl>';
	if ( $many ) {
		echo '<button type="button" class="sp-specs__more" data-specs-toggle>Xem tất cả ' . fhb_icon( 'chev-d', 14 ) . '</button>';
	}
	echo '</div>';
}

// Tab sản phẩm: đổi tên.
add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
	if ( isset( $tabs['description'] ) ) {
		$tabs['description']['title'] = 'Mô tả sản phẩm';
	}
	unset( $tabs['additional_information'] );
	return $tabs;
} );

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

// Breadcrumb/permalink sản phẩm: ưu tiên danh mục "thật" sâu nhất, bỏ các nhóm phụ.
function fhb_is_aux_cat( $term_id ) {
	$aux = array( 'kich-thuoc-gach', 'van-gach', 'be-mat-gach', 'gach-xa-kho' );
	foreach ( array_merge( array( $term_id ), get_ancestors( $term_id, 'product_cat' ) ) as $id ) {
		$t = get_term( $id, 'product_cat' );
		if ( $t && ! is_wp_error( $t ) && in_array( $t->slug, $aux, true ) ) {
			return true;
		}
	}
	return false;
}
add_filter( 'woocommerce_breadcrumb_main_term', function ( $main, $terms ) {
	$best = null;
	$bestd = -1;
	foreach ( (array) $terms as $t ) {
		if ( fhb_is_aux_cat( $t->term_id ) ) {
			continue;
		}
		$d = count( get_ancestors( $t->term_id, 'product_cat' ) );
		if ( $d > $bestd ) {
			$best  = $t;
			$bestd = $d;
		}
	}
	return $best ? $best : $main;
}, 10, 2 );

// Sắp xếp kiểu mẫu: Bán chạy | % giảm giá | Giá.
add_filter( 'woocommerce_get_catalog_ordering_args', function ( $args, $orderby ) {
	if ( 'discount' === $orderby ) {
		$args['orderby']  = 'meta_value_num';
		$args['order']    = 'DESC';
		$args['meta_key'] = '_fhb_discount';
	}
	return $args;
}, 10, 2 );
add_filter( 'woocommerce_catalog_orderby', function ( $o ) {
	return array(
		'popularity' => 'Bán chạy',
		'discount'   => '% giảm giá',
		'price'      => 'Giá tăng dần',
		'price-desc' => 'Giá giảm dần',
		'date'       => 'Mới nhất',
	);
} );
add_filter( 'woocommerce_default_catalog_orderby', function () { return 'popularity'; } );
// Lưu % giảm giá để sắp xếp.
add_action( 'woocommerce_after_product_object_save', function ( $p ) {
	if ( is_a( $p, 'WC_Product' ) ) {
		update_post_meta( $p->get_id(), '_fhb_discount', fhb_discount( $p ) );
	}
} );

/** Thanh "Xếp theo" dạng chữ như mẫu. */
function fhb_sort_bar() {
	$cur  = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'popularity'; // phpcs:ignore
	$link = function ( $o ) {
		return esc_url( add_query_arg( 'orderby', $o, remove_query_arg( array( 'paged', 'product-page' ) ) ) );
	};
	$price_next = 'price' === $cur ? 'price-desc' : 'price';
	echo '<div class="sortbar"><span class="sortbar__label">Xếp theo:</span>';
	echo '<a rel="nofollow" class="' . ( 'popularity' === $cur ? 'is-active' : '' ) . '" href="' . $link( 'popularity' ) . '">Bán chạy</a><i></i>';
	echo '<a rel="nofollow" class="' . ( 'discount' === $cur ? 'is-active' : '' ) . '" href="' . $link( 'discount' ) . '">% giảm giá</a><i></i>';
	echo '<a rel="nofollow" class="sortbar__price ' . ( in_array( $cur, array( 'price', 'price-desc' ), true ) ? 'is-active' : '' ) . '" href="' . $link( $price_next ) . '">Giá <span class="' . ( 'price-desc' === $cur ? 'desc' : ( 'price' === $cur ? 'asc' : '' ) ) . '">↓↑</span></a>';
	echo '</div>';
}

/** Danh mục thuộc nhánh Gạch → dùng bố cục lưới ảnh lớn 3 cột. */
function fhb_is_tile_cat( $term = null ) {
	$term = $term ? $term : ( is_product_taxonomy() ? get_queried_object() : null );
	if ( ! $term || 'product_cat' !== $term->taxonomy ) {
		return false;
	}
	foreach ( array_merge( array( $term->term_id ), get_ancestors( $term->term_id, 'product_cat' ) ) as $id ) {
		$t = get_term( $id, 'product_cat' );
		if ( $t && in_array( $t->slug, array( 'gach', 'gach-xa-kho', 'kich-thuoc-gach', 'van-gach', 'be-mat-gach' ), true ) ) {
			return true;
		}
	}
	return false;
}
