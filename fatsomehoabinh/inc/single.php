<?php
/**
 * Trang chi tiết sản phẩm: gallery lưới, combo mua kèm, quy đổi thùng/viên, sản phẩm tương tự & đã xem, yêu thích.
 */
defined( 'ABSPATH' ) || exit;

/** Gallery lưới 2 cột như mẫu (bấm vào ảnh để phóng to). */
function fhb_gallery_grid( $product ) {
	$ids = array_values( array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) );
	if ( ! $ids ) {
		echo '<div class="sp-gallery"><a class="sp-gallery__item"><img src="' . esc_url( wc_placeholder_img_src( 'woocommerce_single' ) ) . '" alt=""></a></div>';
		return;
	}
	$show = 8;
	echo '<div class="sp-gallery' . ( 1 === count( $ids ) ? ' sp-gallery--one' : '' ) . '" data-lightbox-group>';
	foreach ( $ids as $i => $id ) {
		$full = wp_get_attachment_image_url( $id, 'full' );
		echo '<a class="sp-gallery__item' . ( $i >= $show ? ' is-more' : '' ) . '" href="' . esc_url( $full ) . '" data-lightbox>' . wp_get_attachment_image( $id, 'woocommerce_single', false, array( 'loading' => $i < 2 ? 'eager' : 'lazy' ) ) . '</a>';
	}
	echo '</div>';
	if ( count( $ids ) > $show ) {
		echo '<button type="button" class="btn btn-outline btn-sm sp-gallery__more" data-gallery-more>Xem thêm ' . ( count( $ids ) - $show ) . ' ảnh</button>';
	}
}

/** Sản phẩm tương tự: lưới 4 cột ở cột trái. */
function fhb_related_box( $product ) {
	$ids = wc_get_related_products( $product->get_id(), 8 );
	if ( ! $ids ) {
		return;
	}
	$terms = wc_get_product_terms( $product->get_id(), 'product_cat', array( 'orderby' => 'parent', 'order' => 'DESC' ) );
	$main  = $terms ? apply_filters( 'woocommerce_breadcrumb_main_term', $terms[0], $terms ) : null;
	$tile  = $main && fhb_is_tile_cat( $main );
	echo '<section class="side-box"><h2 class="side-box__title">' . ( $tile ? 'Các mẫu gạch tương tự' : 'Sản phẩm tương tự' ) . '</h2><div class="grid grid--4 mini-grid">';
	foreach ( $ids as $id ) {
		fhb_product_card( $id, array( 'class' => 'p-card--mini', 'no_brand' => 1, 'no_flag' => 1 ) );
	}
	echo '</div>';
	if ( $main ) {
		echo '<div class="center"><a class="btn btn-outline btn-sm" href="' . esc_url( get_term_link( $main ) ) . '">Xem thêm ' . ( $tile ? 'mẫu gạch' : 'mẫu sản phẩm' ) . ' tương tự ' . fhb_icon( 'chev-r', 14 ) . '</a></div>';
	}
	echo '</section>';
}

/** Khung "Sản phẩm đã xem" – nội dung do JS điền từ localStorage. */
function fhb_seen_box( $exclude = 0 ) {
	echo '<section class="side-box seen-box" data-seen-box data-exclude="' . (int) $exclude . '" hidden><div class="side-box__head"><h2 class="side-box__title">Sản phẩm đã xem</h2><button type="button" class="link-btn" data-seen-clear>Xóa lịch sử</button></div><div class="slider" data-slider><div class="slider__track" data-seen-list></div></div></section>';
}

/** Combo "Mua thêm để sử dụng đầy đủ" (dùng Sản phẩm bán chéo – Cross-sells). */
add_action( 'woocommerce_single_product_summary', 'fhb_combo_box', 32 );
function fhb_combo_box() {
	global $product;
	$ids = array_filter( array_map( 'wc_get_product', $product->get_cross_sell_ids() ) );
	$ids = array_filter( $ids, function ( $p ) {
		return $p && $p->is_purchasable() && $p->is_in_stock() && $p->is_type( 'simple' );
	} );
	if ( ! $ids || ! $product->is_type( 'simple' ) ) {
		return;
	}
	$total = (float) wc_get_price_to_display( $product );
	echo '<div class="combo" data-combo data-main="' . (int) $product->get_id() . '"><div class="combo__head">Mua thêm để sử dụng đầy đủ</div><div class="combo__list">';
	echo '<div class="combo__item is-main"><span class="combo__img">' . $product->get_image( 'thumbnail' ) . '</span><div class="combo__info"><span class="combo__name"><em>Đang chọn</em> ' . esc_html( $product->get_name() ) . '</span>' . fhb_price_block( $product, false ) . '</div></div>';
	foreach ( $ids as $p ) {
		$price  = (float) wc_get_price_to_display( $p );
		$total += $price;
		echo '<label class="combo__item"><input type="checkbox" checked data-combo-id="' . (int) $p->get_id() . '" data-price="' . esc_attr( $price ) . '"><span class="combo__img">' . $p->get_image( 'thumbnail' ) . '</span><div class="combo__info"><span class="combo__name">' . esc_html( $p->get_name() ) . '</span>' . fhb_price_block( $p, false ) . '<a class="combo__link" href="' . esc_url( $p->get_permalink() ) . '" target="_blank" rel="noopener">Xem chi tiết →</a></div></label>';
	}
	echo '</div><div class="combo__foot"><span>Tổng: <b data-combo-total data-main-price="' . esc_attr( wc_get_price_to_display( $product ) ) . '">' . wc_price( $total ) . '</b></span><button type="button" class="btn btn-light btn-sm" data-combo-buy>' . fhb_icon( 'cart-add', 16 ) . ' Mua <span data-combo-count>' . ( count( $ids ) + 1 ) . '</span> sản phẩm</button></div></div>';
}

/** Gạch: quy đổi thùng ⇄ viên và tổng tiền (trường ACF "Số viên/thùng"). */
function fhb_pcs_per_box( $pid ) {
	return (int) ( function_exists( 'get_field' ) ? get_field( 'product_pcs', $pid ) : get_post_meta( $pid, 'product_pcs', true ) );
}
add_action( 'woocommerce_after_add_to_cart_quantity', function () {
	global $product;
	$pcs  = fhb_pcs_per_box( $product->get_id() );
	$unit = fhb_unit( $product->get_id() );
	if ( $pcs > 1 ) {
		echo '<span class="qty-unit">' . esc_html( $unit ? $unit : 'thùng' ) . '</span><span class="qty-swap">⇄</span><span class="qty-pcs"><input type="number" min="1" step="1" value="' . (int) $pcs . '" data-pcs-input aria-label="Số viên"> viên</span>';
	}
} );
add_action( 'woocommerce_before_add_to_cart_button', function () {
	global $product;
	$pcs = fhb_pcs_per_box( $product->get_id() );
	if ( $pcs > 1 ) {
		echo '<p class="qty-note" data-pcs-note>Thực nhận là <b data-pcs-boxes>1</b> ' . esc_html( fhb_unit( $product->get_id() ) ? fhb_unit( $product->get_id() ) : 'thùng' ) . ' (do gạch không bán lẻ, mong quý khách thông cảm)</p>';
	}
	if ( $pcs > 1 && $product->is_type( 'simple' ) && $product->get_price() !== '' ) {
		echo '<div class="sp-total" data-unit-price="' . esc_attr( wc_get_price_to_display( $product ) ) . '" data-pcs="' . (int) $pcs . '"><strong>Tổng tiền</strong><b data-sp-total>' . wc_price( wc_get_price_to_display( $product ) ) . '</b></div>';
	}
}, 5 );
// Giá mỗi viên dưới khối giá.
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	$pcs = fhb_pcs_per_box( $product->get_id() );
	if ( $pcs > 1 && $product->get_price() ) {
		echo '<p class="sp-perpcs">' . wc_price( wc_get_price_to_display( $product ) / $pcs ) . '/viên · ' . (int) $pcs . ' viên/' . esc_html( fhb_unit( $product->get_id() ) ? fhb_unit( $product->get_id() ) : 'thùng' ) . '</p>';
	}
}, 7 );

/** Thẻ sản phẩm cho Yêu thích / Đã xem (AJAX). */
add_action( 'wp_ajax_fhb_cards', 'fhb_ajax_cards' );
add_action( 'wp_ajax_nopriv_fhb_cards', 'fhb_ajax_cards' );
function fhb_ajax_cards() {
	$ids = array_slice( array_filter( array_map( 'absint', explode( ',', isset( $_GET['ids'] ) ? sanitize_text_field( wp_unslash( $_GET['ids'] ) ) : '' ) ) ), 0, 40 ); // phpcs:ignore
	$mode = isset( $_GET['mode'] ) ? sanitize_key( $_GET['mode'] ) : ''; // phpcs:ignore
	ob_start();
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( $p && 'publish' === $p->get_status() ) {
			fhb_product_card( $p, 'mini' === $mode ? array( 'class' => 'p-card--mini', 'no_brand' => 1, 'no_flag' => 1 ) : array() );
		}
	}
	wp_send_json_success( ob_get_clean() );
}
