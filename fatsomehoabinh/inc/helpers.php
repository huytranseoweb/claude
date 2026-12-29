<?php
/**
 * Hàm tiện ích dùng chung.
 */
defined( 'ABSPATH' ) || exit;

/** ID trang chủ – nơi lưu các trường ACF cài đặt chung. */
function fhb_home_id() {
	return (int) get_option( 'page_on_front' );
}

/**
 * Lấy giá trị cài đặt (ACF trên trang chủ), có giá trị mặc định.
 */
function fhb_opt( $key, $default = '' ) {
	static $cache = array();
	if ( array_key_exists( $key, $cache ) ) {
		return $cache[ $key ];
	}
	$val = null;
	$id  = fhb_home_id();
	if ( $id ) {
		$val = function_exists( 'get_field' ) ? get_field( $key, $id ) : get_post_meta( $id, $key, true );
	}
	if ( $val === null || $val === '' || $val === false || $val === array() ) {
		$val = $default;
	}
	$cache[ $key ] = $val;
	return $val;
}

/** Cờ bật/tắt (true_false) – mặc định khi chưa lưu. */
function fhb_flag( $key, $default = true ) {
	$id = fhb_home_id();
	if ( ! $id || ! metadata_exists( 'post', $id, $key ) ) {
		return $default;
	}
	return (bool) get_post_meta( $id, $key, true );
}

/** URL ảnh từ giá trị ACF (array / id / url). */
function fhb_img_url( $img, $size = 'full' ) {
	if ( empty( $img ) ) {
		return '';
	}
	if ( is_array( $img ) ) {
		if ( ! empty( $img['ID'] ) ) {
			$src = wp_get_attachment_image_url( $img['ID'], $size );
			return $src ? $src : ( isset( $img['url'] ) ? $img['url'] : '' );
		}
		return isset( $img['url'] ) ? $img['url'] : '';
	}
	if ( is_numeric( $img ) ) {
		return (string) wp_get_attachment_image_url( (int) $img, $size );
	}
	return (string) $img;
}

/** Thẻ <img> từ giá trị ACF. */
function fhb_img( $img, $size = 'full', $alt = '', $class = '' ) {
	$url = fhb_img_url( $img, $size );
	if ( ! $url ) {
		return '';
	}
	if ( ! $alt && is_array( $img ) && ! empty( $img['alt'] ) ) {
		$alt = $img['alt'];
	}
	return sprintf( '<img src="%s" alt="%s" class="%s" loading="lazy" decoding="async">', esc_url( $url ), esc_attr( $alt ), esc_attr( $class ) );
}

/** Link ACF (array url/title/target) -> url. */
function fhb_link_url( $link, $default = '#' ) {
	if ( is_array( $link ) && ! empty( $link['url'] ) ) {
		return $link['url'];
	}
	if ( is_string( $link ) && $link ) {
		return $link;
	}
	return $default;
}

/** Số điện thoại dạng tel: */
function fhb_tel( $phone ) {
	return 'tel:' . preg_replace( '/[^0-9+]/', '', (string) $phone );
}

/** Bộ icon SVG inline. */
function fhb_icon( $name, $size = 20 ) {
	$i = array(
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'phone'    => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
		'cart'     => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a2 2 0 0 0 2 1.6h8.6a2 2 0 0 0 2-1.5L22 7H6"/>',
		'cart-add' => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M5 3l2.7 12.4a2 2 0 0 0 2 1.6h8.6a2 2 0 0 0 2-1.5L22 7H8"/><path d="M14 9v4M12 11h4"/>',
		'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'heart'    => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
		'chev-d'   => '<path d="m6 9 6 6 6-6"/>',
		'chev-r'   => '<path d="m9 6 6 6-6 6"/>',
		'chev-l'   => '<path d="m15 6-6 6 6 6"/>',
		'pin'      => '<path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
		'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'menu'     => '<path d="M3 6h18M3 12h18M3 18h18"/>',
		'close'    => '<path d="M6 6l12 12M18 6 6 18"/>',
		'fire'     => '<path d="M12 22c4.4 0 7-2.9 7-6.8 0-3.6-2.3-6-4.3-8.2-.3 2-1.2 3.3-2.4 3.8.4-3.3-1-6.6-4-8.8.2 3.5-1.8 5.6-3.3 7.6A9 9 0 0 0 5 15.2C5 19.1 7.6 22 12 22z" fill="currentColor" stroke="none"/>',
		'truck'    => '<path d="M1 4h14v12H1zM15 8h4l3 4v4h-7"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
		'shield'   => '<path d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5z"/><path d="m9 12 2 2 4-4"/>',
		'cube'     => '<path d="M12 2 3 7v10l9 5 9-5V7z"/><path d="M3 7l9 5 9-5M12 12v10"/>',
		'headset'  => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="2" y="14" width="5" height="7" rx="2"/><rect x="17" y="14" width="5" height="7" rx="2"/>',
		'building' => '<path d="M3 21h18M5 21V5l7-3v19M12 9h7v12M8 8h1M8 12h1M8 16h1M15 13h1M15 17h1"/>',
		'tag'      => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.5"/>',
		'award'    => '<circle cx="12" cy="9" r="6"/><path d="m8.5 14-1.5 8 5-3 5 3-1.5-8"/>',
		'handshake'=> '<path d="m11 17 2 2a1.4 1.4 0 0 0 2-2"/><path d="m14 14 2.5 2.5a1.4 1.4 0 0 0 2-2l-3.9-3.9a3 3 0 0 0-4.2 0l-.9.9a1.4 1.4 0 0 1-2-2l2.8-2.8a5.8 5.8 0 0 1 7.1-.9l.5.3a4 4 0 0 0 3 .6L22 6.5M2 6.5l1.1.3a4 4 0 0 0 3-.5l.4-.3"/><path d="m2 13 6.5 6.5a1.4 1.4 0 0 0 2-2"/>',
		'trend'    => '<path d="m3 17 6-6 4 4 8-8M15 7h6v6"/>',
		'toilet'   => '<path d="M7 3h10v7H7zM5 10h14a7 7 0 0 1-7 7 7 7 0 0 1-7-7zM9 17l-1 4h8l-1-4"/>',
		'tiles'    => '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
		'nav'      => '<path d="m3 11 19-9-9 19-2-8z"/>',
		'zalo'     => '<path d="M4 5h16v11H9l-5 4z"/>',
		'facebook' => '<path d="M15 3h-2.5A3.5 3.5 0 0 0 9 6.5V9H7v3h2v9h3v-9h2.5l.5-3h-3V7a1 1 0 0 1 1-1h2z"/>',
		'youtube'  => '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 5 3-5 3z"/>',
		'tiktok'   => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5M14 3c.4 2.6 2.2 4.4 5 4.6"/>',
		'instagram'=> '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor"/>',
		'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'copy'     => '<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>',
	);
	$p = isset( $i[ $name ] ) ? $i[ $name ] : '';
	return '<svg class="ico ico-' . esc_attr( $name ) . '" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Render Contact Form 7 theo ID lưu trong ACF (post object / id). */
function fhb_cf7( $key ) {
	$form = fhb_opt( $key );
	if ( is_object( $form ) ) {
		$form = $form->ID;
	}
	if ( ! $form ) {
		$forms = get_posts( array( 'post_type' => 'wpcf7_contact_form', 'numberposts' => 1, 'meta_key' => '_fhb_key', 'meta_value' => $key ) );
		$form  = $forms ? $forms[0]->ID : 0;
	}
	if ( ! $form || ! shortcode_exists( 'contact-form-7' ) ) {
		return '<p class="muted">Chưa cấu hình biểu mẫu.</p>';
	}
	return do_shortcode( '[contact-form-7 id="' . (int) $form . '"]' );
}

/** Hộp thoại (modal) chứa form. */
function fhb_modal( $id, $title, $content, $desc = '' ) {
	?>
	<div class="fhb-modal" id="<?php echo esc_attr( $id ); ?>" aria-hidden="true">
		<div class="fhb-modal__bg" data-close></div>
		<div class="fhb-modal__box" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( $title ); ?>">
			<button class="fhb-modal__x" data-close aria-label="Đóng"><?php echo fhb_icon( 'close' ); ?></button>
			<h3 class="fhb-modal__title"><?php echo esc_html( $title ); ?></h3>
			<?php if ( $desc ) : ?><p class="fhb-modal__desc"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
			<?php echo $content; // phpcs:ignore ?>
		</div>
	</div>
	<?php
}

/** Phần trăm giảm giá của sản phẩm. */
function fhb_discount( $product ) {
	if ( ! $product || ! $product->is_on_sale() ) {
		return 0;
	}
	if ( $product->is_type( 'variable' ) ) {
		$max = 0;
		foreach ( $product->get_children() as $cid ) {
			$c = wc_get_product( $cid );
			if ( $c && $c->get_regular_price() && $c->get_sale_price() ) {
				$max = max( $max, round( 100 - ( $c->get_sale_price() / $c->get_regular_price() * 100 ) ) );
			}
		}
		return (int) $max;
	}
	$r = (float) $product->get_regular_price();
	$s = (float) $product->get_sale_price();
	return ( $r > 0 && $s > 0 ) ? (int) round( 100 - $s / $r * 100 ) : 0;
}

/** Đơn vị tính (m², thùng…) */
function fhb_unit( $product_id ) {
	$u = function_exists( 'get_field' ) ? get_field( 'product_unit', $product_id ) : get_post_meta( $product_id, 'product_unit', true );
	return $u ? $u : '';
}

/** Giá dạng thẻ (đỏ + gạch giá cũ + %). */
function fhb_price_block( $product, $show_unit = true ) {
	if ( ! $product ) {
		return '';
	}
	$unit  = $show_unit ? fhb_unit( $product->get_id() ) : '';
	$price = $product->get_price();
	ob_start();
	echo '<div class="p-price">';
	if ( '' === $price || null === $price ) {
		echo '<span class="p-price__now">Liên hệ</span>';
	} else {
		$from = $product->is_type( 'variable' ) && (float) $product->get_variation_price( 'min', true ) !== (float) $product->get_variation_price( 'max', true );
		echo '<span class="p-price__now">' . ( $from ? '<small class="p-price__from">Từ </small>' : '' ) . wc_price( $product->is_type( 'variable' ) ? $product->get_variation_price( 'min', true ) : wc_get_price_to_display( $product ) ) . ( $unit ? '<small>/' . esc_html( $unit ) . '</small>' : '' ) . '</span>';
		$d = fhb_discount( $product );
		if ( $d > 0 && ! $product->is_type( 'variable' ) ) {
			echo '<span class="p-price__old"><del>' . wc_price( wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) ) . '</del> <b>-' . (int) $d . '%</b></span>';
		}
	}
	echo '</div>';
	return ob_get_clean();
}

/** Thương hiệu (taxonomy product_brand của WooCommerce). */
function fhb_brand_name( $product_id ) {
	if ( ! taxonomy_exists( 'product_brand' ) ) {
		return '';
	}
	$t = get_the_terms( $product_id, 'product_brand' );
	return ( $t && ! is_wp_error( $t ) ) ? $t[0]->name : '';
}

/** Ảnh đại diện term (thumbnail_id hoặc ACF). */
function fhb_term_image( $term, $size = 'thumbnail' ) {
	$id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( ! $id && function_exists( 'get_field' ) ) {
		$f  = get_field( 'term_icon', $term );
		$id = is_array( $f ) ? (int) $f['ID'] : (int) $f;
	}
	return $id ? wp_get_attachment_image_url( $id, $size ) : '';
}

/** Breadcrumb đơn giản. */
function fhb_breadcrumb() {
	if ( is_front_page() ) {
		return;
	}
	if ( function_exists( 'woocommerce_breadcrumb' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) ) {
		woocommerce_breadcrumb( array(
			'wrap_before' => '<nav class="breadcrumb container" aria-label="breadcrumb">',
			'wrap_after'  => '</nav>',
			'delimiter'   => '<span class="sep">/</span>',
			'home'        => 'Trang chủ',
		) );
		return;
	}
	echo '<nav class="breadcrumb container" aria-label="breadcrumb"><a href="' . esc_url( home_url( '/' ) ) . '">Trang chủ</a><span class="sep">/</span>';
	if ( is_singular( 'post' ) ) {
		$blog = get_option( 'page_for_posts' );
		if ( $blog ) {
			echo '<a href="' . esc_url( get_permalink( $blog ) ) . '">' . esc_html( get_the_title( $blog ) ) . '</a><span class="sep">/</span>';
		}
		$c = get_the_category();
		if ( $c ) {
			echo '<a href="' . esc_url( get_category_link( $c[0] ) ) . '">' . esc_html( $c[0]->name ) . '</a>';
		}
	} elseif ( is_category() || is_tag() ) {
		$blog = get_option( 'page_for_posts' );
		if ( $blog ) {
			echo '<a href="' . esc_url( get_permalink( $blog ) ) . '">' . esc_html( get_the_title( $blog ) ) . '</a><span class="sep">/</span>';
		}
		echo '<span>' . esc_html( single_term_title( '', false ) ) . '</span>';
	} elseif ( is_page() || is_singular() ) {
		echo '<span>' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_home() ) {
		echo '<span>' . esc_html( get_the_title( get_option( 'page_for_posts' ) ) ) . '</span>';
	} elseif ( is_archive() ) {
		echo '<span>' . wp_kses_post( get_the_archive_title() ) . '</span>';
	} elseif ( is_search() ) {
		echo '<span>Tìm kiếm: ' . esc_html( get_search_query() ) . '</span>';
	}
	echo '</nav>';
}
