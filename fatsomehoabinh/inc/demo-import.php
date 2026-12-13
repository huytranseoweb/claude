<?php
/**
 * Nhập dữ liệu mẫu: Giao diện → Dữ liệu mẫu Hòa Bình.
 * Chạy theo từng bước để tránh quá thời gian xử lý của PHP.
 */
defined( 'ABSPATH' ) || exit;

const FHB_DEMO_STEPS = array(
	'settings' => 'Cài đặt chung, WooCommerce, đường dẫn',
	'media'    => 'Ảnh mẫu vào Thư viện',
	'terms'    => 'Danh mục & thương hiệu',
	'products' => 'Sản phẩm mẫu',
	'forms'    => 'Biểu mẫu Contact Form 7',
	'content'  => 'Trang & bài viết',
	'v2'       => 'Mega menu: thương hiệu, nhóm gạch, trang Thương hiệu/Lắp đặt, Cẩm nang',
	'attrs'    => 'Thuộc tính sản phẩm cho bộ lọc',
	'v3'       => 'Bổ sung v1.3: Showroom, Yêu thích, Giới thiệu, mua kèm, viên/thùng',
	'brand'    => 'Logo, favicon, địa chỉ & điện thoại',
	'menus'    => 'Menu',
	'home'     => 'Nội dung trang chủ (ACF)',
);

add_action( 'admin_menu', function () {
	add_theme_page( 'Dữ liệu mẫu Hòa Bình', 'Dữ liệu mẫu Hòa Bình', 'manage_options', 'fhb-demo', 'fhb_demo_page' );
} );

function fhb_demo_page() {
	$done = (array) get_option( 'fhb_demo_done', array() );
	echo '<div class="wrap"><h1>Dữ liệu mẫu – Fatsome Hòa Bình</h1>';
	echo '<p>Yêu cầu đã kích hoạt: WooCommerce, Contact Form 7, Advanced Custom Fields. Có thể chạy lại – dữ liệu trùng sẽ được bỏ qua.</p>';
	if ( isset( $_GET['fhb_msg'] ) ) { // phpcs:ignore
		echo '<div class="notice notice-success"><p>' . esc_html( wp_unslash( $_GET['fhb_msg'] ) ) . '</p></div>'; // phpcs:ignore
	}
	echo '<table class="widefat striped" style="max-width:720px"><tbody>';
	foreach ( FHB_DEMO_STEPS as $k => $label ) {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=fhb_demo&step=' . $k ), 'fhb_demo' );
		echo '<tr><td>' . esc_html( $label ) . '</td><td>' . ( isset( $done[ $k ] ) ? '✅ ' . esc_html( $done[ $k ] ) : '—' ) . '</td><td><a class="button" href="' . esc_url( $url ) . '">Chạy</a></td></tr>';
	}
	echo '</tbody></table></div>';
}

add_action( 'admin_post_fhb_demo', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Không có quyền.' );
	}
	check_admin_referer( 'fhb_demo' );
	$step = isset( $_GET['step'] ) ? sanitize_key( $_GET['step'] ) : ''; // phpcs:ignore
	if ( ! array_key_exists( $step, FHB_DEMO_STEPS ) ) {
		wp_die( 'Bước không hợp lệ.' );
	}
	@set_time_limit( 600 ); // phpcs:ignore
	wp_raise_memory_limit( 'admin' );
	$msg  = call_user_func( 'fhb_demo_' . $step );
	$done = (array) get_option( 'fhb_demo_done', array() );
	$done[ $step ] = current_time( 'mysql' ) . ' – ' . $msg;
	update_option( 'fhb_demo_done', $done, false );
	wp_safe_redirect( admin_url( 'themes.php?page=fhb-demo&fhb_msg=' . rawurlencode( FHB_DEMO_STEPS[ $step ] . ': ' . $msg ) ) );
	exit;
} );

/* ---------------------------------------------------------------- helpers */
function fhb_demo_img( $file ) {
	$map = (array) get_option( 'fhb_demo_media', array() );
	if ( ! empty( $map[ $file ] ) && get_post( $map[ $file ] ) ) {
		return (int) $map[ $file ];
	}
	$src = FHB_DIR . '/assets/demo/' . $file;
	if ( ! file_exists( $src ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = wp_tempnam( $file );
	copy( $src, $tmp );
	$id = media_handle_sideload( array( 'name' => 'hb-' . $file, 'tmp_name' => $tmp ), 0, ucfirst( str_replace( array( '-', '.jpg', '.png' ), array( ' ', '', '' ), $file ) ) );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore
		return 0;
	}
	$map[ $file ] = $id;
	update_option( 'fhb_demo_media', $map, false );
	return (int) $id;
}

function fhb_demo_term( $name, $tax, $parent = 0, $slug = '', $order = 0 ) {
	$slug = $slug ? $slug : sanitize_title( $name );
	$t    = get_term_by( 'slug', $slug, $tax );
	if ( $t ) {
		return (int) $t->term_id;
	}
	$r = wp_insert_term( $name, $tax, array( 'parent' => $parent, 'slug' => $slug ) );
	if ( is_wp_error( $r ) ) {
		return 0;
	}
	if ( $order ) {
		update_term_meta( $r['term_id'], 'order', $order );
	}
	return (int) $r['term_id'];
}

function fhb_demo_tid( $slug, $tax = 'product_cat' ) {
	$t = get_term_by( 'slug', $slug, $tax );
	return $t ? (int) $t->term_id : 0;
}

function fhb_demo_page_id( $slug ) {
	$p = get_page_by_path( $slug );
	return $p ? (int) $p->ID : 0;
}

/* ---------------------------------------------------------------- steps */
function fhb_demo_settings() {
	update_option( 'blogname', 'Hòa Bình Home' );
	update_option( 'blogdescription', 'Gạch ốp lát và thiết bị vệ sinh chính hãng, giá tốt' );
	update_option( 'timezone_string', 'Asia/Ho_Chi_Minh' );
	update_option( 'date_format', 'd/m/Y' );
	update_option( 'WPLANG', get_option( 'WPLANG' ) );
	update_option( 'woocommerce_currency', 'VND' );
	update_option( 'woocommerce_currency_pos', 'right' );
	update_option( 'woocommerce_price_thousand_sep', '.' );
	update_option( 'woocommerce_price_decimal_sep', ',' );
	update_option( 'woocommerce_price_num_decimals', 0 );
	update_option( 'woocommerce_default_country', 'VN' );
	update_option( 'woocommerce_coming_soon', 'no' );
	update_option( 'woocommerce_store_pages_only', 'no' );
	update_option( 'woocommerce_enable_ajax_add_to_cart', 'yes' );
	update_option( 'woocommerce_enable_reviews', 'no' );
	update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true, 'completed' => true ) );
	update_option( 'woocommerce_task_list_hidden', 'yes' );
	update_option( 'woocommerce_cod_settings', array( 'enabled' => 'yes', 'title' => 'Thanh toán khi nhận hàng (COD)', 'description' => 'Thanh toán bằng tiền mặt khi nhận hàng.', 'instructions' => '', 'enable_for_methods' => array(), 'enable_for_virtual' => 'yes' ) );
	update_option( 'woocommerce_bacs_settings', array( 'enabled' => 'yes', 'title' => 'Chuyển khoản ngân hàng', 'description' => 'Chuyển khoản vào tài khoản công ty, nội dung ghi mã đơn hàng.', 'instructions' => '', 'account_details' => '' ) );
	update_option( 'woocommerce_permalinks', array( 'product_base' => '/san-pham', 'category_base' => 'danh-muc', 'tag_base' => 'the-san-pham', 'attribute_base' => '', 'use_verbose_page_rules' => false ) );
	update_option( 'permalink_structure', '/%postname%/' );
	update_option( 'fhb_flush', 1 );
	return 'OK';
}
add_action( 'init', function () {
	if ( get_option( 'fhb_flush' ) ) {
		delete_option( 'fhb_flush' );
		flush_rewrite_rules( false );
	}
}, 99 );

function fhb_demo_media() {
	$n = 0;
	foreach ( glob( FHB_DIR . '/assets/demo/*.{jpg,png}', GLOB_BRACE ) as $f ) {
		if ( fhb_demo_img( basename( $f ) ) ) {
			$n++;
		}
	}
	return $n . ' ảnh';
}

function fhb_demo_terms() {
	// Thương hiệu.
	if ( taxonomy_exists( 'product_brand' ) ) {
		foreach ( array( 'INAX', 'TOTO', 'American Standard', 'Viglacera', 'Caesar', 'Grohe', 'Kim Phong', 'Prime' ) as $b ) {
			$id = fhb_demo_term( $b, 'product_brand' );
			$im = fhb_demo_img( 'brand-' . sanitize_title( $b ) . '.png' );
			if ( $id && $im ) {
				update_term_meta( $id, 'thumbnail_id', $im );
			}
		}
	}
	$tree = array(
		array( 'Gạch xả kho', 'gach-xa-kho', 0, 'tile-cement.jpg', array() ),
		array( 'Gạch, đá & sàn gỗ', 'gach', 0, 'tile-marble-white.jpg', array(
			array( 'Gạch lát nền', 'gach-lat-nen', 'tile-marble-grey.jpg', array(
				array( 'Gạch 60x60', 'gach-60x60' ), array( 'Gạch 80x80', 'gach-80x80' ), array( 'Gạch phòng khách', 'gach-phong-khach' ), array( 'Gạch nhà bếp', 'gach-nha-bep' ), array( 'Gạch nhà tắm', 'gach-nha-tam' ), array( 'Gạch phòng ngủ', 'gach-phong-ngu' ),
			) ),
			array( 'Gạch ốp tường', 'gach-op-tuong', 'tile-marble-cream.jpg', array() ),
			array( 'Gạch bông', 'gach-bong', 'tile-pattern.jpg', array() ),
			array( 'Gạch giả gỗ', 'gach-gia-go', 'tile-wood-oak.jpg', array() ),
			array( 'Gạch terrazzo', 'gach-terrazzo', 'tile-terrazzo.jpg', array() ),
		) ),
		array( 'Thiết bị vệ sinh', 'thiet-bi-ve-sinh', 0, 'toilet-1.jpg', array(
			array( 'Bồn cầu', 'bon-cau', 'toilet-1.jpg', array(
				array( 'Bồn cầu 1 khối', 'bon-cau-1-khoi', 'toilet-1.jpg' ), array( 'Bồn cầu 2 khối', 'bon-cau-2-khoi', 'toilet-2.jpg' ), array( 'Bồn cầu treo tường', 'bon-cau-treo-tuong', 'toilet-3.jpg' ), array( 'Bồn cầu trẻ em', 'bon-cau-tre-em', 'toilet-4.jpg' ),
			) ),
			array( 'Sen tắm', 'sen-tam', 'shower-1.jpg', array() ),
			array( 'Lavabo', 'lavabo', 'lavabo-1.jpg', array() ),
			array( 'Vòi lavabo', 'voi-lavabo', 'faucet-1.jpg', array() ),
			array( 'Bồn tắm', 'bon-tam', 'bathtub-1.jpg', array() ),
		) ),
		array( 'Phụ kiện vệ sinh', 'phu-kien-ve-sinh', 0, 'acc-valve.jpg', array(
			array( 'Nắp bồn cầu', 'nap-bon-cau', 'acc-seat.jpg', array() ),
			array( 'Vòi xịt', 'voi-xit', 'acc-spray.jpg', array() ),
			array( 'Bồn tiểu', 'bon-tieu', 'acc-urinal.jpg', array() ),
			array( 'Máy nước nóng', 'may-nuoc-nong', 'heater-1.jpg', array() ),
			array( 'Van & dây cấp', 'van-day-cap', 'acc-valve.jpg', array() ),
		) ),
		array( 'Bếp, gia dụng', 'bep-gia-dung', 0, 'cooktop-1.jpg', array(
			array( 'Chậu rửa chén', 'chau-rua-chen', 'sink-1.jpg', array() ),
			array( 'Máy hút mùi', 'may-hut-mui', 'hood-1.jpg', array() ),
			array( 'Bếp từ', 'bep-tu', 'cooktop-1.jpg', array() ),
		) ),
	);
	$n = 0;
	foreach ( $tree as $oi => $top ) {
		$tid = fhb_demo_term( $top[0], 'product_cat', 0, $top[1], $oi + 1 );
		update_term_meta( $tid, 'thumbnail_id', fhb_demo_img( $top[3] ) );
		$n++;
		foreach ( $top[4] as $ci => $c ) {
			$cid = fhb_demo_term( $c[0], 'product_cat', $tid, $c[1], $ci + 1 );
			update_term_meta( $cid, 'thumbnail_id', fhb_demo_img( $c[2] ) );
			$n++;
			foreach ( $c[3] as $gi => $g ) {
				$gid = fhb_demo_term( $g[0], 'product_cat', $cid, $g[1], $gi + 1 );
				if ( ! empty( $g[2] ) ) {
					update_term_meta( $gid, 'thumbnail_id', fhb_demo_img( $g[2] ) );
				}
				$n++;
			}
		}
	}
	return $n . ' danh mục';
}

function fhb_demo_product_list() {
	$tile_desc = "Thông số|Giá trị\nChất liệu|Porcelain\nBề mặt|Men mờ\nĐộ dày|9.5 mm\nXuất xứ|Việt Nam\nỨng dụng|Lát nền, ốp tường";
	$wc_specs  = "Kiểu dáng|Thân dài\nMàu sắc|Trắng\nLoại nắp|Nắp đóng êm\nKiểu xả|Xả nhấn\nHệ thống xả|Xả xoáy\nKiểu thoát|Thoát sàn\nBảo hành|Sứ 10 năm";
	// [tên, sku, danh mục slugs, thương hiệu, giá gốc, giá KM, ảnh, gallery, đơn vị, kích thước, nhãn, specs]
	return array(
		array( 'Bồn cầu 1 khối INAX AC-959VN nắp đóng êm', 'HB-BC01', array( 'bon-cau-1-khoi' ), 'INAX', 7910000, 5139000, 'toilet-1.jpg', array( 'toilet-4.jpg', 'toilet-2.jpg' ), 'bộ', '', 'soc', $wc_specs ),
		array( 'Bồn cầu 1 khối nắp êm Viglacera V823', 'HB-BC02', array( 'bon-cau-1-khoi' ), 'Viglacera', 0, 3900000, 'toilet-4.jpg', array(), 'bộ', '', 'hot', $wc_specs ),
		array( 'Bồn cầu 1 khối nắp điện tử INAX AC-919R', 'HB-BC03', array( 'bon-cau-1-khoi' ), 'INAX', 22000000, 14774000, 'toilet-1.jpg', array(), 'bộ', '', '', $wc_specs ),
		array( 'Bồn cầu 1 khối TOTO MS857DT8', 'HB-BC04', array( 'bon-cau-1-khoi' ), 'TOTO', 9789000, 8025000, 'toilet-4.jpg', array(), 'bộ', '', '', $wc_specs ),
		array( 'Bồn cầu TOTO MS885DE4 nắp rửa cơ', 'HB-BC05', array( 'bon-cau-1-khoi' ), 'TOTO', 17712000, 14170000, 'toilet-1.jpg', array(), 'bộ', '', '', $wc_specs ),
		array( 'Bồn cầu 2 khối INAX AC-832VN nắp đóng êm', 'HB-BC06', array( 'bon-cau-2-khoi' ), 'INAX', 8630000, 5925000, 'toilet-2.jpg', array(), 'bộ', '', '', $wc_specs ),
		array( 'Bồn cầu 2 khối Caesar CD1320 nắp đóng êm', 'HB-BC07', array( 'bon-cau-2-khoi' ), 'Caesar', 3521000, 3082000, 'toilet-2.jpg', array(), 'bộ', '', '', $wc_specs ),
		array( 'Bồn cầu treo tường American Standard VF-3119E', 'HB-BC08', array( 'bon-cau-treo-tuong' ), 'American Standard', 0, 10100000, 'toilet-3.jpg', array(), 'bộ', '', '', $wc_specs ),
		array( 'Bồn cầu 1 khối Grohe Bau Ceramic 39990000', 'HB-BC09', array( 'bon-cau-1-khoi' ), 'Grohe', 14800000, 11100000, 'toilet-4.jpg', array(), 'bộ', '', '', $wc_specs ),
		array( 'Bồn cầu trẻ em Caesar CT1025', 'HB-BC10', array( 'bon-cau-tre-em' ), 'Caesar', 2950000, 2490000, 'toilet-2.jpg', array(), 'bộ', '', '', $wc_specs ),

		array( 'Bộ sen cây nóng lạnh American Standard WF-1M72', 'HB-ST01', array( 'sen-tam' ), 'American Standard', 8700000, 7134000, 'shower-1.jpg', array(), 'bộ', '', 'hot', "Chất liệu|Đồng mạ Chrome\nBát sen|Tròn 250mm\nChế độ nước|3 chế độ\nBảo hành|5 năm" ),
		array( 'Sen cây tắm đứng INAX BFV-1405S', 'HB-ST02', array( 'sen-tam' ), 'INAX', 9800000, 7650000, 'shower-2.jpg', array(), 'bộ', '', '', "Chất liệu|Đồng\nMàu|Đen mờ\nBảo hành|5 năm" ),
		array( 'Sen tắm nóng lạnh TOTO TBS03302V', 'HB-ST03', array( 'sen-tam' ), 'TOTO', 6200000, 5270000, 'shower-1.jpg', array(), 'bộ', '', '', '' ),
		array( 'Lavabo đặt bàn INAX AL-445V', 'HB-LV01', array( 'lavabo' ), 'INAX', 3450000, 2690000, 'lavabo-1.jpg', array(), 'cái', '', '', "Kiểu|Đặt bàn\nKích thước|450 x 450 mm\nMàu|Trắng" ),
		array( 'Lavabo âm bàn TOTO LT765', 'HB-LV02', array( 'lavabo' ), 'TOTO', 2980000, 2530000, 'lavabo-2.jpg', array(), 'cái', '', '', '' ),
		array( 'Lavabo treo tường Viglacera CD21', 'HB-LV03', array( 'lavabo' ), 'Viglacera', 0, 890000, 'lavabo-2.jpg', array(), 'cái', '', '', '' ),
		array( 'Vòi lavabo nóng lạnh INAX LFV-1402S', 'HB-VL01', array( 'voi-lavabo' ), 'INAX', 2380000, 1790000, 'faucet-1.jpg', array(), 'cái', '', '', '' ),
		array( 'Vòi lavabo cổ cao Grohe Eurosmart', 'HB-VL02', array( 'voi-lavabo' ), 'Grohe', 4500000, 3600000, 'faucet-2.jpg', array(), 'cái', '', '', '' ),
		array( 'Vòi lavabo American Standard WF-0701', 'HB-VL03', array( 'voi-lavabo' ), 'American Standard', 0, 1560000, 'faucet-1.jpg', array(), 'cái', '', '', '' ),
		array( 'Bồn tắm nằm Caesar AT0650', 'HB-BT01', array( 'bon-tam' ), 'Caesar', 15500000, 12900000, 'bathtub-1.jpg', array(), 'cái', '', '', '' ),
		array( 'Bồn tắm độc lập TOTO PAY1750HPWE', 'HB-BT02', array( 'bon-tam' ), 'TOTO', 0, 32500000, 'bathtub-1.jpg', array(), 'cái', '', '', '' ),

		array( 'Nắp bồn cầu êm INAX CF-23H', 'HB-PK01', array( 'nap-bon-cau' ), 'INAX', 1250000, 980000, 'acc-seat.jpg', array(), 'cái', '', '', '' ),
		array( 'Vòi xịt vệ sinh INAX CFV-102A', 'HB-PK02', array( 'voi-xit' ), 'INAX', 460000, 328000, 'acc-spray.jpg', array(), 'bộ', '', 'soc', '' ),
		array( 'Bồn tiểu nam treo tường Viglacera T1', 'HB-PK03', array( 'bon-tieu' ), 'Viglacera', 0, 1450000, 'acc-urinal.jpg', array(), 'cái', '', '', '' ),
		array( 'Máy nước nóng trực tiếp Prime 4.5kW', 'HB-PK04', array( 'may-nuoc-nong' ), 'Prime', 3200000, 2590000, 'heater-1.jpg', array(), 'cái', '', '', '' ),
		array( 'Van khóa chữ T INAX A-703-7', 'HB-PK05', array( 'van-day-cap' ), 'INAX', 290000, 203000, 'acc-valve.jpg', array(), 'cái', '', '', '' ),

		array( 'Gạch lát nền vân đá Marble Ivory 6060', 'HB-G01', array( 'gach-lat-nen', 'gach-60x60', 'gach-phong-khach' ), 'Viglacera', 310000, 248000, 'room-marble-white.jpg', array( 'tile-marble-white.jpg' ), 'm²', '60 x 60 cm', 'hot', $tile_desc ),
		array( 'Gạch lát nền vân đá xám Grey Stone 8080', 'HB-G02', array( 'gach-lat-nen', 'gach-80x80', 'gach-phong-khach' ), 'Prime', 460000, 368000, 'room-marble-grey.jpg', array( 'tile-marble-grey.jpg' ), 'm²', '80 x 80 cm', '', $tile_desc ),
		array( 'Gạch lát nền Kim Phong vân đá kem 4474', 'HB-G03', array( 'gach-lat-nen', 'gach-60x60', 'gach-phong-ngu' ), 'Kim Phong', 0, 141000, 'room-marble-cream.jpg', array( 'tile-marble-cream.jpg' ), 'm²', '60 x 60 cm', '', $tile_desc ),
		array( 'Gạch terrazzo lát nền Terrazzo 5910', 'HB-G04', array( 'gach-lat-nen', 'gach-terrazzo', 'gach-60x60' ), 'Prime', 400000, 320000, 'room-terrazzo.jpg', array( 'tile-terrazzo.jpg' ), 'm²', '60 x 60 cm', '', $tile_desc ),
		array( 'Gạch lát nền vân xi măng Cement 4208', 'HB-G05', array( 'gach-lat-nen', 'gach-nha-bep', 'gach-xa-kho' ), 'Viglacera', 248000, 211000, 'room-cement.jpg', array( 'tile-cement.jpg' ), 'thùng', '40 x 40 cm', '', $tile_desc ),
		array( 'Gạch lát nền nhà tắm chống trơn 3030', 'HB-G06', array( 'gach-lat-nen', 'gach-nha-tam' ), 'Kim Phong', 184000, 147000, 'tile-marble-grey.jpg', array(), 'm²', '30 x 30 cm', '', $tile_desc ),
		array( 'Gạch lát nền bóng kiếng Super White 8080', 'HB-G07', array( 'gach-lat-nen', 'gach-80x80', 'gach-xa-kho' ), 'Viglacera', 520000, 260000, 'room-marble-white.jpg', array(), 'm²', '80 x 80 cm', 'soc', $tile_desc ),
		array( 'Gạch lát nền vân đá Calacatta 6060', 'HB-G08', array( 'gach-lat-nen', 'gach-60x60', 'gach-xa-kho' ), 'Prime', 262000, 131000, 'room-marble-cream.jpg', array(), 'thùng', '60 x 60 cm', '', $tile_desc ),
		array( 'Gạch ốp tường vân đá 3060 RA30607C', 'HB-G09', array( 'gach-op-tuong' ), 'Prime', 460000, 368000, 'tile-marble-cream.jpg', array(), 'm²', '30 x 60 cm', '', $tile_desc ),
		array( 'Gạch ốp tường nhà tắm vân xám 3060', 'HB-G10', array( 'gach-op-tuong', 'gach-nha-tam' ), 'Viglacera', 0, 215000, 'tile-marble-grey.jpg', array(), 'm²', '30 x 60 cm', '', $tile_desc ),
		array( 'Gạch bông trang trí Hoa Văn 2020', 'HB-G11', array( 'gach-bong' ), 'Kim Phong', 0, 395000, 'tile-pattern.jpg', array(), 'm²', '20 x 20 cm', 'new', $tile_desc ),
		array( 'Gạch bông Encaustic cổ điển 2020', 'HB-G12', array( 'gach-bong' ), 'Prime', 450000, 380000, 'tile-pattern.jpg', array(), 'm²', '20 x 20 cm', '', $tile_desc ),
		array( 'Gạch giả gỗ Perfetto 4218', 'HB-G13', array( 'gach-gia-go' ), 'Prime', 248000, 211000, 'room-wood-oak.jpg', array( 'tile-wood-oak.jpg' ), 'thùng', '15 x 80 cm', '', $tile_desc ),
		array( 'Gạch giả gỗ óc chó Walnut 2012', 'HB-G14', array( 'gach-gia-go', 'gach-xa-kho' ), 'Viglacera', 520000, 430000, 'room-wood-walnut.jpg', array( 'tile-wood-walnut.jpg' ), 'm²', '20 x 120 cm', 'hot', $tile_desc ),
		array( 'Gạch giả gỗ sồi trắng Oak 1590', 'HB-G15', array( 'gach-gia-go' ), 'Kim Phong', 0, 289000, 'room-wood-oak.jpg', array(), 'm²', '15 x 90 cm', '', $tile_desc ),

		array( 'Chậu rửa chén Inox 304 1 hộc LT5045', 'HB-B01', array( 'chau-rua-chen' ), 'Prime', 0, 2600000, 'sink-1.jpg', array(), 'cái', '', 'hot', '' ),
		array( 'Máy hút mùi âm tủ MH70BTC', 'HB-B02', array( 'may-hut-mui' ), 'Prime', 5400000, 3780000, 'hood-1.jpg', array(), 'cái', '', 'soc', '' ),
		array( 'Bếp từ domino 2 vùng nấu MDI301', 'HB-B03', array( 'bep-tu' ), 'Prime', 0, 3960000, 'cooktop-1.jpg', array(), 'cái', '', 'hot', '' ),
	);
}

function fhb_demo_products() {
	if ( ! class_exists( 'WC_Product_Simple' ) ) {
		return 'Chưa kích hoạt WooCommerce';
	}
	$n = 0;
	foreach ( fhb_demo_product_list() as $i => $p ) {
		list( $name, $sku, $cats, $brand, $reg, $sale, $img, $gal, $unit, $size, $badge, $specs ) = $p;
		$id = wc_get_product_id_by_sku( $sku );
		$product = $id ? wc_get_product( $id ) : new WC_Product_Simple();
		$product->set_name( $name );
		$product->set_sku( $sku );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'visible' );
		if ( $reg ) {
			$product->set_regular_price( $reg );
			$product->set_sale_price( $sale );
		} else {
			$product->set_regular_price( $sale );
			$product->set_sale_price( '' );
		}
		$product->set_stock_status( 'instock' );
		$product->set_menu_order( $i );
		$cat_ids = array_filter( array_map( 'fhb_demo_tid', $cats ) );
		$product->set_category_ids( $cat_ids );
		$product->set_image_id( fhb_demo_img( $img ) );
		$product->set_gallery_image_ids( array_filter( array_map( 'fhb_demo_img', $gal ) ) );
		$product->set_short_description( 'Sản phẩm chính hãng ' . $brand . ', bảo hành theo tiêu chuẩn nhà sản xuất. Giao hàng nhanh, hỗ trợ lắp đặt tận nơi.' );
		$product->set_description( "<h2>Đặc điểm nổi bật</h2>\n<p>{$name} là lựa chọn được nhiều gia đình tin dùng nhờ thiết kế hiện đại, chất lượng ổn định và giá thành hợp lý.</p>\n<ul><li>Hàng chính hãng, đầy đủ chứng từ CO/CQ.</li><li>Bảo hành chính hãng, đổi trả trong 7 ngày nếu lỗi nhà sản xuất.</li><li>Tư vấn phối cảnh, lắp đặt tận nơi.</li></ul>\n<p><em>Nội dung mẫu – vui lòng cập nhật mô tả thật của sản phẩm.</em></p>" );
		$pid = $product->save();
		if ( taxonomy_exists( 'product_brand' ) ) {
			wp_set_object_terms( $pid, array( fhb_demo_tid( sanitize_title( $brand ), 'product_brand' ) ), 'product_brand' );
		}
		update_post_meta( $pid, 'product_unit', $unit );
		update_post_meta( $pid, '_product_unit', 'field_fhb_product_unit' );
		update_post_meta( $pid, 'product_size', $size );
		update_post_meta( $pid, '_product_size', 'field_fhb_product_size' );
		update_post_meta( $pid, 'product_badge', $badge );
		update_post_meta( $pid, '_product_badge', 'field_fhb_product_badge' );
		update_post_meta( $pid, 'product_showroom', $i % 3 ? '1' : '0' );
		update_post_meta( $pid, '_product_showroom', 'field_fhb_product_showroom' );
		update_post_meta( $pid, 'product_specs', $specs );
		update_post_meta( $pid, '_product_specs', 'field_fhb_product_specs' );
		update_post_meta( $pid, 'total_sales', wp_rand( 3, 120 ) );
		$n++;
	}
	return $n . ' sản phẩm';
}

function fhb_demo_forms() {
	if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
		return 'Chưa kích hoạt Contact Form 7';
	}
	$admin = get_option( 'admin_email' );
	$forms = array(
		'form_contact'  => array( 'Liên hệ', '<div class="cf7-2col">[text* ho-ten placeholder "Họ và tên *"][tel* so-dien-thoai placeholder "Số điện thoại *"]</div>' . "\n" . '[email email placeholder "Email"]' . "\n" . '[textarea noi-dung placeholder "Nội dung cần tư vấn"]' . "\n" . '[submit "Gửi liên hệ"]',
			"Họ tên: [ho-ten]\nSĐT: [so-dien-thoai]\nEmail: [email]\nNội dung: [noi-dung]" ),
		'form_showroom' => array( 'Đăng ký ghé showroom', '<div class="cf7-2col">[text* ho-ten placeholder "Họ và tên *"][tel* so-dien-thoai placeholder "Số điện thoại *"]</div>' . "\n" . '<div class="cf7-2col">[date ngay-den placeholder "Ngày dự kiến ghé"][select khung-gio "Buổi sáng (8h-12h)" "Buổi chiều (13h-17h)" "Buổi tối (17h-21h)"]</div>' . "\n" . '[select nhu-cau "Quan tâm: Gạch ốp lát" "Quan tâm: Thiết bị vệ sinh" "Quan tâm: Bếp & gia dụng" "Quan tâm: Trọn gói nhà mới"]' . "\n" . '[textarea ghi-chu placeholder "Ghi chú (diện tích, phong cách mong muốn…)"]' . "\n" . '[submit "Đăng ký ghé showroom"]',
			"Họ tên: [ho-ten]\nSĐT: [so-dien-thoai]\nNgày đến: [ngay-den] – [khung-gio]\nNhu cầu: [nhu-cau]\nGhi chú: [ghi-chu]" ),
		'form_feedback' => array( 'Góp ý', '<div class="cf7-2col">[text ho-ten placeholder "Họ và tên"][tel so-dien-thoai placeholder "Số điện thoại"]</div>' . "\n" . '[select chu-de "Chất lượng sản phẩm" "Thái độ phục vụ" "Giao hàng – lắp đặt" "Website" "Khác"]' . "\n" . '[textarea* noi-dung placeholder "Ý kiến của bạn *"]' . "\n" . '[submit "Gửi góp ý"]',
			"Họ tên: [ho-ten]\nSĐT: [so-dien-thoai]\nChủ đề: [chu-de]\nNội dung: [noi-dung]" ),
		'form_quote'    => array( 'Nhận báo giá', '<div class="cf7-2col">[text* ho-ten placeholder "Họ và tên *"][tel* so-dien-thoai placeholder "Số điện thoại *"]</div>' . "\n" . '[text san-pham placeholder "Sản phẩm quan tâm"]' . "\n" . '<div class="cf7-2col">[text dien-tich placeholder "Diện tích / số lượng"][text khu-vuc placeholder "Tỉnh / thành phố"]</div>' . "\n" . '[textarea ghi-chu placeholder "Yêu cầu thêm"]' . "\n" . '[submit "Nhận báo giá"]',
			"Họ tên: [ho-ten]\nSĐT: [so-dien-thoai]\nSản phẩm: [san-pham]\nDiện tích/SL: [dien-tich]\nKhu vực: [khu-vuc]\nGhi chú: [ghi-chu]" ),
	);
	$n = 0;
	foreach ( $forms as $key => $f ) {
		$exist = get_posts( array( 'post_type' => 'wpcf7_contact_form', 'numberposts' => 1, 'meta_key' => '_fhb_key', 'meta_value' => $key ) );
		if ( $exist ) {
			continue;
		}
		$cf   = WPCF7_ContactForm::get_template( array( 'title' => $f[0] ) );
		$mail = $cf->prop( 'mail' );
		$mail['subject']   = '[Website] ' . $f[0] . ' – [ho-ten]';
		$mail['recipient'] = $admin;
		$mail['body']      = $f[2] . "\n\n--\nGửi từ website [_site_title] ([_site_url])";
		$mail['additional_headers'] = '';
		$cf->set_properties( array( 'form' => $f[1], 'mail' => $mail, 'mail_2' => array_merge( $cf->prop( 'mail_2' ), array( 'active' => false ) ) ) );
		$id = $cf->save();
		update_post_meta( $id, '_fhb_key', $key );
		$n++;
	}
	return $n . ' form mới';
}

function fhb_demo_content() {
	$cf = function ( $key ) {
		$f = get_posts( array( 'post_type' => 'wpcf7_contact_form', 'numberposts' => 1, 'meta_key' => '_fhb_key', 'meta_value' => $key ) );
		return $f ? '[contact-form-7 id="' . $f[0]->ID . '" title="' . esc_attr( $f[0]->post_title ) . '"]' : '';
	};
	$lorem = '<p>Nội dung mẫu. Vui lòng cập nhật nội dung chính thức của doanh nghiệp tại mục Trang trong trang quản trị.</p>';
	$pages = array(
		'trang-chu'               => array( 'Trang chủ', '' ),
		'cam-nang-nha-dep'        => array( 'Cẩm nang nhà đẹp', '' ),
		'gioi-thieu'              => array( 'Giới thiệu công ty', '<h2>Về Hòa Bình Home</h2><p>Hòa Bình Home chuyên phân phối gạch ốp lát, thiết bị vệ sinh và thiết bị bếp chính hãng từ các thương hiệu hàng đầu. Với showroom trưng bày hàng nghìn mẫu sản phẩm, chúng tôi giúp khách hàng dễ dàng lựa chọn giải pháp hoàn thiện ngôi nhà phù hợp ngân sách.</p><h2>Giá trị cốt lõi</h2><ul><li>100% sản phẩm chính hãng, đầy đủ chứng từ.</li><li>Giá cạnh tranh, minh bạch.</li><li>Tư vấn tận tâm, phối cảnh 3D miễn phí.</li><li>Giao hàng nhanh, lắp đặt chuyên nghiệp.</li></ul>' . $lorem ),
		'du-an-ho-so-nang-luc'    => array( 'Dự án, hồ sơ năng lực', '<p>Danh sách các dự án tiêu biểu Hòa Bình Home đã cung cấp vật liệu hoàn thiện.</p>' . $lorem ),
		'huong-dan-mua-hang'      => array( 'Hướng dẫn mua hàng', '<ol><li>Chọn sản phẩm và bấm <b>Thêm vào giỏ</b> hoặc <b>Mua ngay</b>.</li><li>Kiểm tra giỏ hàng, điền thông tin nhận hàng.</li><li>Chọn phương thức thanh toán và xác nhận đơn.</li><li>Nhân viên gọi xác nhận và giao hàng.</li></ol>' . $lorem ),
		'huong-dan-thanh-toan'    => array( 'Hướng dẫn thanh toán', '<p>Hỗ trợ thanh toán khi nhận hàng (COD) và chuyển khoản ngân hàng.</p>' . $lorem ),
		'chinh-sach-giao-hang'    => array( 'Giao, nhận hàng', '<p>Giao hàng nhanh nội thành trong ngày, toàn quốc 2–5 ngày làm việc.</p>' . $lorem ),
		'chinh-sach-bao-hanh'     => array( 'Bảo hành, đổi trả', '<p>Bảo hành chính hãng theo quy định từng thương hiệu; đổi trả trong 7 ngày nếu lỗi do nhà sản xuất.</p>' . $lorem ),
		'chinh-sach-bao-mat'      => array( 'Chính sách bảo mật', '<p>Thông tin khách hàng chỉ dùng cho mục đích xử lý đơn hàng và chăm sóc khách hàng.</p>' . $lorem ),
		'dich-vu-lap-dat'         => array( 'Dịch vụ lắp đặt', '<p>Đội ngũ kỹ thuật lắp đặt thiết bị vệ sinh, ốp lát gạch tận nơi, bảo hành thi công.</p>' . $lorem . $cf( 'form_quote' ) ),
		'lien-he'                 => array( 'Liên hệ', '<p>Vui lòng để lại thông tin, chúng tôi sẽ liên hệ lại trong thời gian sớm nhất.</p>' . $cf( 'form_contact' ) ),
	);
	$ids = array();
	foreach ( $pages as $slug => $p ) {
		$id = fhb_demo_page_id( $slug );
		if ( ! $id ) {
			$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $p[0], 'post_name' => $slug, 'post_content' => $p[1] ) );
		}
		$ids[ $slug ] = $id;
	}
	// Đổi slug & tiêu đề trang WooCommerce sang tiếng Việt.
	foreach ( array( 'shop' => array( 'Cửa hàng', 'cua-hang' ), 'cart' => array( 'Giỏ hàng', 'gio-hang' ), 'checkout' => array( 'Thanh toán', 'thanh-toan' ), 'myaccount' => array( 'Tài khoản', 'tai-khoan' ) ) as $k => $t ) {
		$wid = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( $k ) : 0;
		if ( $wid > 0 ) {
			wp_update_post( array( 'ID' => $wid, 'post_title' => $t[0], 'post_name' => $t[1] ) );
		}
	}
	update_option( 'fhb_flush', 1 );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $ids['trang-chu'] );
	update_option( 'page_for_posts', $ids['cam-nang-nha-dep'] );

	// Bài viết.
	$cat = fhb_demo_term( 'Lần đầu làm nhà', 'category', 0, 'lan-dau-lam-nha' );
	$posts = array(
		array( 'Mẫu gạch lát cầu thang đẹp cho nhà phố hiện đại', 'room-marble-grey.jpg', 1 ),
		array( 'Gạch terrazzo dày bao nhiêu? Cách chọn chuẩn theo kích thước', 'room-terrazzo.jpg', 1 ),
		array( 'Top mẫu gạch nhà tắm chống trơn an toàn cho gia đình', 'room-cement.jpg', 1 ),
		array( 'Bảng giá gạch 60x60 cập nhật mới nhất', 'room-marble-white.jpg', 0 ),
		array( 'Kinh nghiệm chọn bồn cầu 1 khối hay 2 khối', 'toilet-1.jpg', 1 ),
		array( 'Gạch giả gỗ có bền không? Ưu nhược điểm cần biết', 'room-wood-oak.jpg', 1 ),
		array( 'Phối màu gạch bông cho phòng bếp phong cách Đông Dương', 'tile-pattern.jpg', 0 ),
		array( 'Checklist vật liệu hoàn thiện khi xây nhà lần đầu', 'room-marble-cream.jpg', 0 ),
	);
	$n = 0;
	foreach ( $posts as $i => $p ) {
		$dup = get_posts( array( 'post_type' => 'post', 'title' => $p[0], 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
		if ( $dup ) {
			continue;
		}
		$pid = wp_insert_post( array(
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'post_title'    => $p[0],
			'post_excerpt'  => 'Tổng hợp kinh nghiệm thực tế giúp bạn lựa chọn vật liệu phù hợp, tiết kiệm chi phí và bền đẹp theo thời gian.',
			'post_content'  => '<p>Bài viết mẫu thuộc chuyên mục Cẩm nang nhà đẹp.</p><h2>1. Xác định nhu cầu</h2><p>Trước khi chọn vật liệu, cần xác định diện tích, công năng và phong cách thiết kế.</p><h2>2. Lựa chọn sản phẩm</h2><p>Ưu tiên sản phẩm chính hãng, có bảo hành rõ ràng.</p><h2>3. Thi công</h2><p>Lựa chọn đơn vị thi công uy tín để đảm bảo chất lượng.</p>',
			'post_category' => array( $cat ),
			'post_date'     => gmdate( 'Y-m-d H:i:s', time() - $i * DAY_IN_SECONDS * 3 ),
		) );
		set_post_thumbnail( $pid, fhb_demo_img( $p[1] ) );
		update_post_meta( $pid, 'post_trending', $p[2] ? '1' : '0' );
		update_post_meta( $pid, '_post_trending', 'field_fhb_post_trending' );
		$n++;
	}
	// Xoá bài/trang mặc định của WordPress.
	foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page' ) as $slug => $type ) {
		$d = get_page_by_path( $slug, OBJECT, $type );
		if ( $d ) {
			wp_trash_post( $d->ID );
		}
	}
	return count( $ids ) . ' trang, ' . $n . ' bài viết';
}

function fhb_demo_menus() {
	$make = function ( $name, $location ) {
		$m = wp_get_nav_menu_object( $name );
		if ( $m ) {
			foreach ( (array) wp_get_nav_menu_items( $m->term_id ) as $it ) {
				wp_delete_post( $it->ID, true );
			}
			$id = $m->term_id;
		} else {
			$id = wp_create_nav_menu( $name );
		}
		$locs              = get_theme_mod( 'nav_menu_locations', array() );
		$locs[ $location ] = $id;
		set_theme_mod( 'nav_menu_locations', $locs );
		return $id;
	};
	$cat = function ( $menu, $slug, $parent = 0, $classes = '', $tax = 'product_cat', $title = '' ) {
		$t = get_term_by( 'slug', $slug, $tax );
		if ( ! $t ) {
			return 0;
		}
		return wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object' => $tax, 'menu-item-object-id' => $t->term_id, 'menu-item-type' => 'taxonomy', 'menu-item-parent-id' => $parent, 'menu-item-status' => 'publish', 'menu-item-classes' => $classes, 'menu-item-title' => $title ) );
	};
	$page = function ( $menu, $slug, $parent = 0, $title = '', $classes = '' ) {
		$id = fhb_demo_page_id( $slug );
		if ( ! $id ) {
			return 0;
		}
		return wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object' => 'page', 'menu-item-object-id' => $id, 'menu-item-type' => 'post_type', 'menu-item-parent-id' => $parent, 'menu-item-status' => 'publish', 'menu-item-title' => $title, 'menu-item-classes' => $classes ) );
	};
	$head = function ( $menu, $title, $parent ) {
		return wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => $title, 'menu-item-url' => '#', 'menu-item-status' => 'publish', 'menu-item-type' => 'custom', 'menu-item-parent-id' => $parent ) );
	};
	$mega = function ( $menu, $parent, $struct ) use ( $cat, $head ) {
		foreach ( $struct as $title => $slugs ) {
			$h = $head( $menu, $title, $parent );
			foreach ( $slugs as $s => $label ) {
				$cat( $menu, is_int( $s ) ? $label : $s, $h, '', 'product_cat', is_int( $s ) ? '' : $label );
			}
		}
	};

	$m = $make( 'Menu chính', 'primary' );
	$cat( $m, 'gach-xa-kho', 0, 'is-hot' );
	$g = $cat( $m, 'gach', 0, '', 'product_cat', 'Gạch, đá & sàn gỗ' );
	$mega( $m, $g, array(
		'Loại gạch'  => array( 'gach-lat-nen', 'gach-op-tuong', 'gach-bong', 'gach-gia-go', 'gach-terrazzo', 'gach-xa-kho' ),
		'Kích thước' => array( 'gach-20x20' => '20 x 20 cm', 'gach-30x30' => '30 x 30 cm', 'gach-30x60' => '30 x 60 cm', 'gach-40x40' => '40 x 40 cm', 'gach-60x60' => '60 x 60 cm', 'gach-80x80' => '80 x 80 cm' ),
		'Bề mặt'     => array( 'be-mat-mo' => 'Mờ', 'be-mat-bong' => 'Bóng', 'be-mat-nham' => 'Nhám' ),
		'Vân gạch'   => array( 'van-da', 'van-go', 'van-xi-mang', 'gach-terrazzo' => 'Terrazzo', 'hoa-van' ),
		'Không gian' => array( 'gach-phong-khach', 'gach-nha-bep', 'gach-nha-tam', 'gach-phong-ngu' ),
	) );
	$t = $cat( $m, 'thiet-bi-ve-sinh', 0, 'mega-icon' );
	$mega( $m, $t, array(
		'Thiết bị toilet' => array( 'bon-cau', 'nap-bon-cau', 'bon-tieu', 'voi-xit', 'van-day-cap' => 'Phụ kiện bồn cầu' ),
		'Thiết bị lavabo' => array( 'lavabo', 'voi-lavabo' ),
		'Thiết bị tắm'    => array( 'sen-tam', 'bon-tam', 'may-nuoc-nong' ),
	) );
	$page( $m, 'thuong-hieu', $t, 'Thương hiệu', 'mega-brands brands-tbvs' );
	$b = $cat( $m, 'bep-gia-dung', 0, 'mega-icon' );
	$mega( $m, $b, array(
		'Thiết bị rửa chén' => array( 'chau-rua-chen' ),
		'Thiết bị bếp'      => array( 'may-hut-mui', 'bep-tu' ),
	) );
	$page( $m, 'thuong-hieu', $b, 'Thương hiệu', 'mega-brands brands-bep' );
	$page( $m, 'thuong-hieu', 0, 'Thương hiệu' );
	$page( $m, 'dich-vu-lap-dat', 0, 'Lắp đặt' );

	$s = $make( 'Menu phụ', 'secondary' );
	$page( $s, 'cam-nang-nha-dep' );

	$bl = $make( 'Menu Cẩm nang', 'blog' );
	$sp = $cat( $bl, 'san-pham-gach-tbvs', 0, '', 'category' );
	$cat( $bl, 'tu-van-chon-mua', $sp, '', 'category' );
	$cat( $bl, 'danh-gia-san-pham', $sp, '', 'category' );
	foreach ( array( 'lan-dau-lam-nha', 'phong-thuy', 'mau-nha-dep', 'video' ) as $c ) {
		$cat( $bl, $c, 0, '', 'category' );
	}

	$f1 = $make( 'Về Hòa Bình', 'footer_1' );
	$page( $f1, 'gioi-thieu' ); $page( $f1, 'du-an-ho-so-nang-luc' ); $page( $f1, 'lien-he' );
	$f2 = $make( 'Hướng dẫn', 'footer_2' );
	$page( $f2, 'huong-dan-mua-hang' ); $page( $f2, 'huong-dan-thanh-toan' );
	$f3 = $make( 'Chính sách', 'footer_3' );
	$page( $f3, 'chinh-sach-giao-hang' ); $page( $f3, 'chinh-sach-bao-hanh' ); $page( $f3, 'chinh-sach-bao-mat' );
	$f4 = $make( 'Dịch vụ', 'footer_4' );
	$page( $f4, 'dich-vu-lap-dat', 0, 'Dịch vụ lắp đặt' ); $page( $f4, 'cam-nang-nha-dep' ); $page( $f4, 'thuong-hieu', 0, 'Thương hiệu' );
	return '7 menu';
}

function fhb_demo_v2() {
	$log = array();
	// 1) Thêm thương hiệu, gán nhóm.
	$brands = array(
		'INAX' => array( 'tbvs,gach', 1 ), 'TOTO' => array( 'tbvs,bep', 1 ), 'American Standard' => array( 'tbvs,bep', 0 ), 'Caesar' => array( 'tbvs,bep', 0 ),
		'Grohe' => array( 'tbvs,bep', 0 ), 'Viglacera' => array( 'tbvs,gach', 0 ), 'Cotto' => array( 'tbvs', 0 ), 'Duravit' => array( 'tbvs,bep', 0 ),
		'Moen' => array( 'tbvs,bep', 0 ), 'Ariston' => array( 'tbvs,bep', 0 ), 'Taicera' => array( 'tbvs,gach', 0 ), 'Bosch' => array( 'bep', 0 ),
		'Teka' => array( 'bep', 0 ), 'Malloca' => array( 'bep', 0 ), 'Hafele' => array( 'bep', 0 ), 'Kim Phong' => array( 'gach', 0 ),
		'Prime' => array( 'gach', 0 ), 'Dong Tam' => array( 'gach', 0 ), 'Eurotile' => array( 'gach', 0 ), 'Vasta Stone' => array( 'gach', 0 ),
	);
	foreach ( $brands as $name => $cfg ) {
		$label = 'Dong Tam' === $name ? 'Đồng Tâm' : $name;
		$id    = fhb_demo_term( $label, 'product_brand', 0, sanitize_title( $name ) );
		$im    = fhb_demo_img( 'brand-' . sanitize_title( $name ) . '.png' );
		if ( $id && $im ) {
			update_term_meta( $id, 'thumbnail_id', $im );
		}
		update_term_meta( $id, 'brand_groups', explode( ',', $cfg[0] ) );
		update_term_meta( $id, '_brand_groups', 'field_fhb_brand_groups' );
		update_term_meta( $id, 'brand_featured', $cfg[1] );
		update_term_meta( $id, '_brand_featured', 'field_fhb_brand_featured' );
	}
	$log[] = count( $brands ) . ' thương hiệu';

	// 2) Nhóm danh mục gạch phục vụ mega menu.
	$groups = array(
		array( 'Kích thước gạch', 'kich-thuoc-gach', 'tile-marble-white.jpg', array( array( 'Gạch 20x20', 'gach-20x20' ), array( 'Gạch 30x30', 'gach-30x30' ), array( 'Gạch 30x60', 'gach-30x60' ), array( 'Gạch 40x40', 'gach-40x40' ), array( 'Gạch 15x80', 'gach-15x80' ) ) ),
		array( 'Vân gạch', 'van-gach', 'tile-marble-grey.jpg', array( array( 'Vân đá', 'van-da' ), array( 'Vân gỗ', 'van-go' ), array( 'Vân xi măng', 'van-xi-mang' ), array( 'Hoa văn', 'hoa-van' ) ) ),
		array( 'Bề mặt gạch', 'be-mat-gach', 'tile-cement.jpg', array( array( 'Bề mặt mờ', 'be-mat-mo' ), array( 'Bề mặt bóng', 'be-mat-bong' ), array( 'Bề mặt nhám', 'be-mat-nham' ) ) ),
	);
	foreach ( $groups as $gi => $g ) {
		$pid = fhb_demo_term( $g[0], 'product_cat', 0, $g[1], 20 + $gi );
		update_term_meta( $pid, 'thumbnail_id', fhb_demo_img( $g[2] ) );
		foreach ( $g[3] as $ci => $c ) {
			fhb_demo_term( $c[0], 'product_cat', $pid, $c[1], $ci + 1 );
		}
	}
	$size_map = array( '20 x 20 cm' => 'gach-20x20', '30 x 30 cm' => 'gach-30x30', '30 x 60 cm' => 'gach-30x60', '40 x 40 cm' => 'gach-40x40', '15 x 80 cm' => 'gach-15x80', '60 x 60 cm' => 'gach-60x60', '80 x 80 cm' => 'gach-80x80' );
	$van_map  = array( 'marble' => 'van-da', 'Marble' => 'van-da', 'vân đá' => 'van-da', 'Calacatta' => 'van-da', 'Stone' => 'van-da', 'gỗ' => 'van-go', 'xi măng' => 'van-xi-mang', 'Cement' => 'van-xi-mang', 'bông' => 'hoa-van', 'Hoa Văn' => 'hoa-van' );
	foreach ( fhb_demo_product_list() as $p ) {
		$id = wc_get_product_id_by_sku( $p[1] );
		if ( ! $id || 0 !== strpos( $p[1], 'HB-G' ) ) {
			continue;
		}
		$add = array();
		if ( isset( $size_map[ $p[9] ] ) ) {
			$add[] = $size_map[ $p[9] ];
		}
		foreach ( $van_map as $needle => $slug ) {
			if ( false !== mb_stripos( $p[0], $needle ) ) {
				$add[] = $slug;
				break;
			}
		}
		$add[] = ( false !== mb_stripos( $p[0], 'bóng' ) ) ? 'be-mat-bong' : ( ( false !== mb_stripos( $p[0], 'chống trơn' ) ) ? 'be-mat-nham' : 'be-mat-mo' );
		wp_set_object_terms( $id, array_filter( array_map( 'fhb_demo_tid', $add ) ), 'product_cat', true );
	}
	$log[] = 'nhóm danh mục gạch';

	// 3) Trang Thương hiệu.
	$bp = fhb_demo_page_id( 'thuong-hieu' );
	if ( ! $bp ) {
		$bp = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Các thương hiệu chính hãng tại Hòa Bình', 'post_name' => 'thuong-hieu' ) );
	}
	update_post_meta( $bp, '_wp_page_template', 'page-templates/thuong-hieu.php' );

	// 4) Trang Lắp đặt.
	$lp = fhb_demo_page_id( 'dich-vu-lap-dat' );
	if ( $lp ) {
		$gal = array();
		foreach ( array( 'room-marble-grey.jpg', 'room-wood-oak.jpg', 'room-terrazzo.jpg', 'room-cement.jpg', 'toilet-3.jpg', 'room-marble-cream.jpg', 'bathtub-1.jpg', 'room-wood-walnut.jpg' ) as $f ) {
			$gal[] = fhb_demo_img( $f );
		}
		$gal     = array_filter( $gal );
		$content = '<!-- wp:gallery {"linkTo":"none","columns":4} --><figure class="wp-block-gallery has-nested-images columns-4 is-cropped">';
		foreach ( $gal as $gid ) {
			$content .= '<!-- wp:image {"id":' . $gid . ',"sizeSlug":"medium_large"} --><figure class="wp-block-image size-medium_large"><img src="' . esc_url( wp_get_attachment_image_url( $gid, 'medium_large' ) ) . '" alt="" class="wp-image-' . $gid . '"/></figure><!-- /wp:image -->';
		}
		$content .= '</figure><!-- /wp:gallery -->';
		wp_update_post( array( 'ID' => $lp, 'post_title' => 'Lắp đặt', 'post_content' => $content ) );
		update_post_meta( $lp, '_wp_page_template', 'page-templates/lap-dat.php' );
		$vals = array(
			'install_hero_image' => fhb_demo_img( 'room-cement.jpg' ),
			'install_hero_title' => 'Dịch vụ lắp đặt thiết bị vệ sinh chuyên nghiệp',
			'install_hero_desc'  => "Tự tin phục vụ bằng sự tận tâm và chuyên nghiệp.\nĐội ngũ kỹ thuật tay nghề cao, giá cả minh bạch.",
			'install_hero_cards' => "award|Thợ giỏi|Có bằng cấp, qua kiểm tra tay nghề và đào tạo kỹ năng\nshield|Thẩm mỹ an toàn|Lắp đặt đúng chuẩn kỹ thuật, đảm bảo tính thẩm mỹ\ntag|Không phí ẩn|Công khai minh bạch mọi mức phí, không phát sinh\nclock|Nhanh, đúng hẹn|Triển khai đúng lịch cam kết với khách hàng",
			'install_price_note_short' => '(*) Giá chưa bao gồm vật tư phát sinh',
			'install_prices'     => "# Bồn cầu\nBồn cầu 2 khối + vòi xịt|Lắp đặt|500.000đ\nBồn cầu 2 khối|Tháo dỡ|200.000đ\nBồn cầu 1 khối + vòi xịt|Lắp đặt|600.000đ\nBồn cầu 1 khối|Tháo dỡ|200.000đ\nBộ xả bồn cầu|Lắp thay thế|400.000đ\nBồn cầu 1 khối nắp điện tử + vòi xịt|Lắp đặt|1.000.000đ\nBồn cầu treo tường (két âm + thân + nút nhấn)|Lắp đặt|2.000.000đ\nNắp rửa điện tử|Lắp đặt|350.000đ\nXịt vệ sinh|Lắp đặt|150.000đ\n# Lavabo\nLavabo đặt bàn + vòi|Lắp đặt|400.000đ\nLavabo âm bàn + vòi|Lắp đặt|500.000đ\nLavabo|Tháo dỡ|150.000đ\n# Sen tắm\nSen cây nóng lạnh|Lắp đặt|450.000đ\nSen tắm âm tường|Lắp đặt|900.000đ\nSen tắm|Lắp thay thế|300.000đ\n# Bồn tiểu\nBồn tiểu nam treo tường|Lắp đặt|500.000đ\n# Bồn tắm\nBồn tắm nằm xây|Lắp đặt|1.500.000đ\nBồn tắm độc lập|Lắp đặt|1.200.000đ\n# Thiết bị bếp\nChậu rửa chén + vòi|Lắp đặt|400.000đ\nMáy hút mùi|Lắp đặt|500.000đ\nBếp từ âm|Lắp đặt|350.000đ\n# Máy nước nóng\nMáy nước nóng trực tiếp|Lắp đặt|350.000đ\nMáy nước nóng gián tiếp|Lắp đặt|600.000đ",
			'install_price_note' => 'Biểu phí lắp đặt là tiền công lắp đặt và chưa bao gồm vật tư phát sinh. Dịch vụ áp dụng tại khu vực phục vụ của Hòa Bình Home. Sản phẩm áp dụng theo quy định bảo hành hiện hành của các hãng.',
			'install_steps'      => "🛒 Đặt hàng|Online, hotline hoặc trực tiếp tại cửa hàng\n📞 Xác nhận|Nhân viên gọi xác nhận đơn, đặt lịch giao & lắp đặt\n🚚 Giao và lắp đặt|Giao hàng & lắp đặt tận nơi theo lịch đã hẹn\n✅ Bàn giao|Vận hành thử, vệ sinh, bàn giao & thanh toán",
			'install_process'    => "# Lắp đặt mới\nKiểm tra vị trí cần lắp đặt với bản vẽ kỹ thuật sản phẩm\nLắp sản phẩm và phụ kiện đi kèm (nếu có)\nKiểm tra các vị trí đấu nối (nguồn điện, nước), vị trí lắp ráp và ngoại quan sản phẩm\nVận hành thử nghiệm, vệ sinh sạch sẽ khu vực làm việc và bàn giao khách hàng\n# Lắp đặt thay thế\nKhảo sát hiện trạng thiết bị cũ\nTháo dỡ thiết bị cũ, xử lý mặt bằng\nLắp đặt thiết bị mới và phụ kiện\nVận hành thử nghiệm và bàn giao\n# Bồn cầu treo tường\nKiểm tra tường, vị trí két âm theo bản vẽ\nLắp khung két âm, đấu nối cấp thoát nước\nHoàn thiện tường, lắp thân bồn cầu và nút nhấn\nVận hành thử nghiệm, vệ sinh và bàn giao",
			'install_gallery_title' => 'Các công trình thực tế do Hòa Bình lắp đặt',
			'install_gallery_desc'  => 'Hòa Bình phục vụ: nhà phố, chung cư, biệt thự, nhà hàng, khách sạn, tòa nhà văn phòng…',
			'install_policies'   => "tag|Chính sách giá cả|Công khai minh bạch, không phát sinh chi phí bất ngờ. Giải thích rõ ràng mọi chi phí trước khi thi công.\nshield|Chính sách bảo hành|Bảo hành theo đúng quy định hãng. Chịu trách nhiệm khi gặp lỗi kỹ thuật do quá trình lắp đặt.\nheadset|Hỗ trợ kỹ thuật|Hỗ trợ qua các kênh online. Tổng đài phản hồi và xử lý yêu cầu nhanh chóng.\nuser|Bảo mật thông tin|Cam kết bảo mật tuyệt đối thông tin cá nhân khách hàng, không chia sẻ cho bên thứ ba.",
			'install_faq'        => "Thi công có làm ảnh hưởng đến phần đã hoàn thiện trong nhà không?|Đội ngũ lắp đặt sẽ che chắn và không làm ảnh hưởng đến các hạng mục đã hoàn thiện. Với sản phẩm cần khoan tường, kỹ thuật viên sẽ xin phép trước khi tiến hành.\nCó thể linh hoạt thời gian lắp đặt cho người bận rộn không?|Chúng tôi có thể sắp xếp lịch hẹn ngoài giờ hành chính. Hãy liên hệ để được hỗ trợ tận nơi.\nVì sao nên chọn thợ kỹ thuật Hòa Bình?|Đội ngũ được đào tạo bài bản về lắp đặt thiết bị vệ sinh, thường xuyên cập nhật kiến thức và tác phong chuyên nghiệp.\nHòa Bình có chịu trách nhiệm sự cố sau lắp đặt không?|Với sản phẩm do Hòa Bình vận chuyển và lắp đặt, chúng tôi chịu trách nhiệm bồi hoàn nếu xảy ra sự cố do thi công.\nHàng hóa có chính hãng không?|Cam kết 100% sản phẩm chính hãng, đầy đủ giấy tờ chứng nhận từ nhà phân phối.\nLắp đặt vào thời điểm nào là tiện lợi nhất?|Nên lắp khi các hạng mục khác trong nhà đã hoàn thành để tránh va chạm, giúp thi công nhanh và bàn giao hoàn hảo.",
		);
		foreach ( $vals as $k => $v ) {
			update_field( 'field_fhb_' . $k, $v, $lp );
		}
	}

	// 5) Chuyên mục & bài viết cẩm nang.
	$sp   = fhb_demo_term( 'Sản phẩm', 'category', 0, 'san-pham-gach-tbvs' );
	$cats = array(
		'tu-van-chon-mua'   => fhb_demo_term( 'Tư vấn chọn mua', 'category', $sp, 'tu-van-chon-mua' ),
		'danh-gia-san-pham' => fhb_demo_term( 'Đánh giá sản phẩm', 'category', $sp, 'danh-gia-san-pham' ),
		'lan-dau-lam-nha'   => fhb_demo_term( 'Lần đầu làm nhà', 'category', 0, 'lan-dau-lam-nha' ),
		'phong-thuy'        => fhb_demo_term( 'Phong thủy', 'category', 0, 'phong-thuy' ),
		'mau-nha-dep'       => fhb_demo_term( 'Mẫu nhà đẹp', 'category', 0, 'mau-nha-dep' ),
		'video'             => fhb_demo_term( 'Video', 'category', 0, 'video' ),
	);
	$posts = array(
		array( 'Top 10 mẫu gạch giả đá hoa cương 60x60 đẹp, giá tốt', 'room-marble-grey.jpg', 'tu-van-chon-mua' ),
		array( 'Tổng hợp mẫu gạch giả đá hoa cương 50x50 đẹp', 'room-marble-cream.jpg', 'tu-van-chon-mua' ),
		array( 'Top mẫu gạch giả đá hoa cương 60x120 đẹp nhất', 'room-marble-white.jpg', 'tu-van-chon-mua' ),
		array( 'Cách chọn màu ngói theo tuổi gia chủ chuẩn phong thủy', 'room-wood-walnut.jpg', 'phong-thuy' ),
		array( 'Cách chọn gạch lát nền cho người mệnh Mộc thu hút tài lộc', 'room-wood-oak.jpg', 'phong-thuy' ),
		array( 'Cách chọn gạch lát nền người mệnh Hỏa thu hút tài lộc', 'tile-pattern.jpg', 'phong-thuy' ),
		array( 'Phong cách tối giản Minimalism là gì?', 'room-marble-white.jpg', 'mau-nha-dep' ),
		array( 'Phong cách Indochine là gì? Cách ứng dụng cho nhà phố', 'tile-pattern.jpg', 'mau-nha-dep' ),
		array( 'Mẫu tủ bếp ốp gạch đẹp, dễ vệ sinh', 'room-cement.jpg', 'mau-nha-dep' ),
		array( 'Top mẫu gạch lát nền phong cách Địa Trung Hải đẹp tinh tế', 'room-terrazzo.jpg', 'danh-gia-san-pham' ),
		array( 'Top 10 mẫu gạch lát nền nhập khẩu Italia đẳng cấp', 'room-marble-cream.jpg', 'danh-gia-san-pham' ),
		array( 'Cách ốp gạch phòng ngủ đẹp, chuẩn kỹ thuật, chống ẩm bền', 'room-wood-oak.jpg', 'danh-gia-san-pham' ),
		array( 'Video: Tham quan showroom gạch và thiết bị vệ sinh', 'showroom.jpg', 'video' ),
	);
	$body = '<p>Bài viết mẫu thuộc chuyên mục Cẩm nang nhà đẹp. Nội dung giúp bạn có thêm thông tin trước khi lựa chọn vật liệu cho ngôi nhà.</p><h2>Những điểm chính</h2><p>Tóm tắt nhanh các ý quan trọng của bài viết.</p><h2>1. Tổng quan và lý do được ưa chuộng</h2><p>Phân tích ưu điểm, xu hướng sử dụng hiện nay.</p><h3>1.1 Ưu điểm nổi bật</h3><p>Bền, đẹp, dễ vệ sinh và phù hợp nhiều không gian.</p><h3>1.2 Hạn chế cần lưu ý</h3><p>Cần thi công đúng kỹ thuật để đạt hiệu quả tốt nhất.</p><h2>2. Gợi ý chọn theo không gian</h2><p>Phòng khách, phòng ngủ, nhà tắm và nhà bếp có tiêu chí lựa chọn khác nhau.</p><h2>3. Bảng giá tham khảo</h2><p>Giá thay đổi theo thương hiệu, kích thước và bề mặt sản phẩm.</p><h2>4. Kinh nghiệm chọn nhanh</h2><p>Ưu tiên sản phẩm chính hãng, có bảo hành rõ ràng và đơn vị thi công uy tín.</p>';
	$n = 0;
	foreach ( $posts as $i => $p ) {
		if ( get_posts( array( 'post_type' => 'post', 'title' => $p[0], 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) ) ) {
			continue;
		}
		$pid = wp_insert_post( array(
			'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $p[0],
			'post_excerpt' => 'Tổng hợp kinh nghiệm thực tế giúp bạn lựa chọn đúng, tiết kiệm chi phí và bền đẹp theo thời gian.',
			'post_content' => $body, 'post_category' => array( $cats[ $p[2] ] ),
			'post_date' => gmdate( 'Y-m-d H:i:s', time() - ( 30 + $i ) * DAY_IN_SECONDS ),
		) );
		set_post_thumbnail( $pid, fhb_demo_img( $p[1] ) );
		$n++;
	}
	// Bài cũ: thêm mục lục.
	foreach ( get_posts( array( 'numberposts' => 50, 'category' => $cats['lan-dau-lam-nha'] ) ) as $old ) {
		if ( false === strpos( $old->post_content, 'Những điểm chính' ) ) {
			wp_update_post( array( 'ID' => $old->ID, 'post_content' => $body ) );
		}
	}
	$log[] = $n . ' bài viết mới';
	return implode( ', ', $log );
}


function fhb_demo_attr_tax( $slug, $label ) {
	$tax = wc_attribute_taxonomy_name( $slug );
	if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
		wc_create_attribute( array( 'name' => $label, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order', 'has_archives' => false ) );
	}
	if ( ! taxonomy_exists( $tax ) ) {
		register_taxonomy( $tax, array( 'product' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false ) );
	}
	return $tax;
}

function fhb_demo_attrs() {
	if ( ! function_exists( 'wc_create_attribute' ) ) {
		return 'Chưa kích hoạt WooCommerce';
	}
	$labels = array(
		'kieu-thoat'  => 'Kiểu thoát',
		'he-thong-xa' => 'Hệ thống xả',
		'kieu-xa'     => 'Kiểu xả',
		'loai-nap'    => 'Loại nắp',
		'kieu-dang'   => 'Kiểu dáng',
		'kieu-lap'    => 'Kiểu lắp đặt',
		'be-mat'      => 'Bề mặt',
		'chat-lieu'   => 'Chất liệu',
		'mau-sac'     => 'Màu sắc',
		'ung-dung'    => 'Ứng dụng',
	);
	$tax = array();
	foreach ( $labels as $slug => $label ) {
		$tax[ $slug ] = fhb_demo_attr_tax( $slug, $label );
	}
	delete_transient( 'wc_attribute_taxonomies' );

	$pick = function ( $arr, $i ) {
		return $arr[ $i % count( $arr ) ];
	};
	$n = 0;
	foreach ( fhb_demo_product_list() as $i => $p ) {
		$id = wc_get_product_id_by_sku( $p[1] );
		if ( ! $id ) {
			continue;
		}
		$name = $p[0];
		$sku  = $p[1];
		$a    = array();
		if ( 0 === strpos( $sku, 'HB-BC' ) ) {
			$a['kieu-thoat']  = array( $pick( array( 'Thoát sàn', 'Thoát sàn', 'Thoát ngang' ), $i ) );
			$a['he-thong-xa'] = array( $pick( array( 'Xả xoáy', 'Xả mưa/thẳng', 'Xả hút' ), $i ) );
			$a['kieu-xa']     = array( $pick( array( 'Xả nhấn', 'Xả gạt', 'Xả cảm biến' ), $i ) );
			$a['loai-nap']    = array( false !== mb_stripos( $name, 'điện tử' ) ? 'Nắp điện tử' : ( false !== mb_stripos( $name, 'rửa cơ' ) ? 'Nắp rửa cơ' : 'Nắp đóng êm' ) );
			$a['kieu-dang']   = array( $pick( array( 'Thân dài', 'Tròn / Trứng', 'Vuông', 'Chữ D' ), $i ) );
			$a['chat-lieu']   = array( 'Men sứ' );
			$a['mau-sac']     = array( 'Trắng' );
		} elseif ( 0 === strpos( $sku, 'HB-ST' ) || 0 === strpos( $sku, 'HB-VL' ) ) {
			$a['chat-lieu'] = array( $pick( array( 'Đồng mạ Chrome', 'Inox 304', 'Đồng thau' ), $i ) );
			$a['mau-sac']   = array( false !== mb_stripos( $name, '1405' ) ? 'Đen' : $pick( array( 'Chrome', 'Chrome', 'Vàng' ), $i ) );
			$a['kieu-lap']  = array( $pick( array( 'Gắn tường', 'Đặt bàn' ), $i ) );
		} elseif ( 0 === strpos( $sku, 'HB-LV' ) ) {
			$a['kieu-lap']  = array( false !== mb_stripos( $name, 'âm bàn' ) ? 'Âm bàn' : ( false !== mb_stripos( $name, 'treo' ) ? 'Treo tường' : 'Đặt bàn' ) );
			$a['kieu-dang'] = array( $pick( array( 'Tròn / Trứng', 'Vuông' ), $i ) );
			$a['chat-lieu'] = array( 'Men sứ' );
			$a['mau-sac']   = array( 'Trắng' );
		} elseif ( 0 === strpos( $sku, 'HB-BT' ) ) {
			$a['kieu-lap']  = array( false !== mb_stripos( $name, 'độc lập' ) ? 'Đặt sàn độc lập' : 'Xây âm' );
			$a['chat-lieu'] = array( 'Acrylic' );
			$a['mau-sac']   = array( 'Trắng' );
		} elseif ( 0 === strpos( $sku, 'HB-G' ) ) {
			$a['be-mat']    = array( false !== mb_stripos( $name, 'bóng' ) ? 'Bóng' : ( false !== mb_stripos( $name, 'chống trơn' ) ? 'Nhám' : 'Mờ' ) );
			$a['chat-lieu'] = array( $pick( array( 'Porcelain', 'Granite', 'Ceramic' ), $i ) );
			$color          = 'Kem';
			foreach ( array( 'Ivory' => 'Trắng', 'White' => 'Trắng', 'xám' => 'Xám', 'Grey' => 'Xám', 'Cement' => 'Xám', 'gỗ' => 'Nâu gỗ', 'bông' => 'Họa tiết', 'Terrazzo' => 'Trắng' ) as $k => $c ) {
				if ( false !== mb_stripos( $name, $k ) ) {
					$color = $c;
					break;
				}
			}
			$a['mau-sac']  = array( $color );
			$a['ung-dung'] = array_slice( array( 'Phòng khách', 'Phòng ngủ', 'Nhà tắm', 'Nhà bếp', 'Ngoài trời' ), $i % 3, 2 );
		} elseif ( 0 === strpos( $sku, 'HB-B' ) ) {
			$a['chat-lieu'] = array( false !== mb_stripos( $name, 'Inox' ) ? 'Inox 304' : 'Kính cường lực' );
			$a['mau-sac']   = array( false !== mb_stripos( $name, 'Inox' ) ? 'Bạc' : 'Đen' );
			$a['kieu-lap']  = array( $pick( array( 'Âm tủ', 'Âm bàn', 'Gắn tường' ), $i ) );
		} else {
			$a['chat-lieu'] = array( $pick( array( 'Nhựa', 'Đồng mạ Chrome', 'Men sứ' ), $i ) );
			$a['mau-sac']   = array( $pick( array( 'Trắng', 'Chrome' ), $i ) );
		}

		$product = wc_get_product( $id );
		$attrs   = array();
		$pos     = 0;
		foreach ( $a as $slug => $values ) {
			$ids = array();
			foreach ( $values as $v ) {
				$t = term_exists( $v, $tax[ $slug ] );
				if ( ! $t ) {
					$t = wp_insert_term( $v, $tax[ $slug ] );
				}
				if ( ! is_wp_error( $t ) ) {
					$ids[] = (int) ( is_array( $t ) ? $t['term_id'] : $t );
				}
			}
			$at = new WC_Product_Attribute();
			$at->set_id( wc_attribute_taxonomy_id_by_name( $slug ) );
			$at->set_name( $tax[ $slug ] );
			$at->set_options( $ids );
			$at->set_position( $pos++ );
			$at->set_visible( true );
			$at->set_variation( false );
			$attrs[] = $at;
		}
		$product->set_attributes( $attrs );
		$product->save();
		$n++;
	}
	return $n . ' sản phẩm đã gán thuộc tính';
}

function fhb_demo_v3() {
	$log = array();
	$sku = function ( $s ) {
		return (int) wc_get_product_id_by_sku( $s );
	};

	// 1) Trang Yêu thích, Showroom, Giới thiệu.
	$mk = function ( $slug, $title, $tpl, $content = '' ) {
		$id = fhb_demo_page_id( $slug );
		if ( ! $id ) {
			$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content ) );
		} elseif ( $content ) {
			wp_update_post( array( 'ID' => $id, 'post_content' => $content ) );
		}
		update_post_meta( $id, '_wp_page_template', $tpl );
		return $id;
	};
	$mk( 'yeu-thich', 'Sản phẩm yêu thích', 'page-templates/yeu-thich.php' );
	$sr = $mk( 'showroom', 'Showroom Hòa Bình', 'page-templates/showroom.php' );
	foreach ( array(
		'sr_hero_image'   => fhb_demo_img( 'showroom.jpg' ),
		'sr_hero_title'   => "2.000+ mẫu gạch nội địa & nhập khẩu\ncó sẵn tại showroom",
		'sr_block_cat'    => fhb_demo_tid( 'gach' ),
		'sr_map_embed'    => 'https://www.google.com/maps?q=H%C3%B2a+B%C3%ACnh&output=embed',
	) as $k => $v ) {
		update_field( 'field_fhb_' . $k, $v, $sr );
	}
	$awards = '<!-- wp:gallery {"linkTo":"none","columns":2} --><figure class="wp-block-gallery has-nested-images columns-2 is-cropped">';
	foreach ( array( 'room-marble-white.jpg', 'room-marble-cream.jpg' ) as $f ) {
		$gid     = fhb_demo_img( $f );
		$awards .= '<!-- wp:image {"id":' . $gid . ',"sizeSlug":"large"} --><figure class="wp-block-image size-large"><img src="' . esc_url( wp_get_attachment_image_url( $gid, 'large' ) ) . '" alt="" class="wp-image-' . $gid . '"/></figure><!-- /wp:image -->';
	}
	$awards .= '</figure><!-- /wp:gallery -->';
	$ab = $mk( 'gioi-thieu', 'Giới thiệu công ty', 'page-templates/gioi-thieu.php', $awards );
	foreach ( array(
		'about_hero_image'     => fhb_demo_img( 'showroom.jpg' ),
		'about_hero_title'     => 'Về chúng tôi',
		'about_intro'          => "Hòa Bình Home được thành lập với mong muốn mang đến cho khách hàng những sản phẩm gạch ốp lát và thiết bị vệ sinh chính hãng với giá tốt nhất. Trải qua nhiều năm hình thành và phát triển, chúng tôi không ngừng mở rộng quy mô, nâng cao chất lượng sản phẩm và dịch vụ.\n\nVới không gian trưng bày rộng rãi, chúng tôi cung cấp đa dạng sản phẩm vật liệu xây dựng và thiết bị nội thất từ trung cấp đến cao cấp, đáp ứng mọi nhu cầu về công năng và thẩm mỹ.\n\n(Nội dung mẫu – vui lòng cập nhật thông tin thật của doanh nghiệp.)",
		'about_timeline_image' => fhb_demo_img( 'room-cement.jpg' ),
		'about_timeline_title' => 'Giai đoạn hình thành',
		'about_timeline_desc'  => 'Từ một cửa hàng nhỏ, Hòa Bình Home đã trở thành địa chỉ tin cậy về vật liệu hoàn thiện nhà ở.',
		'about_timeline'       => "Năm 2005|Khởi đầu từ một cửa hàng nhỏ chuyên kinh doanh gạch men.\nNăm 2015|Mở rộng showroom, phân phối thiết bị vệ sinh và thiết bị bếp chính hãng.\nNăm 2025|Đổi mới mô hình, cung cấp giải pháp hoàn thiện trọn gói cho gia đình và công trình.",
		'about_vision_image'   => fhb_demo_img( 'room-marble-grey.jpg' ),
		'about_mission_image'  => fhb_demo_img( 'room-wood-walnut.jpg' ),
		'about_vision'         => 'Trở thành hệ thống cung cấp vật liệu hoàn thiện nhà ở uy tín hàng đầu khu vực, được khách hàng tin tưởng lựa chọn.',
		'about_mission'        => 'Mang đến sản phẩm chính hãng với mức giá cạnh tranh, tư vấn tận tâm và dịch vụ trọn gói giúp khách hàng hoàn thiện ngôi nhà mơ ước.',
		'about_philo_image'    => fhb_demo_img( 'room-terrazzo.jpg' ),
		'about_philo'          => 'Với phương châm "Đi cùng niềm vui đến mọi nhà", chúng tôi không chỉ mang đến sản phẩm tinh tế mà còn đồng hành kiến tạo những không gian sống đáng tự hào.',
		'about_values'         => "Tận tâm|Luôn đặt lợi ích khách hàng lên hàng đầu.\nChính trực|Minh bạch về giá, nguồn gốc sản phẩm.\nHiệu quả|Tối ưu quy trình, giao hàng nhanh chóng.\nĐồng hành|Hỗ trợ khách hàng trước, trong và sau khi mua.",
		'about_awards_desc'    => 'Những giải thưởng và chứng nhận là minh chứng cho nỗ lực không ngừng của đội ngũ Hòa Bình Home. (Ảnh mẫu – thay bằng ảnh giấy chứng nhận thật.)',
	) as $k => $v ) {
		update_field( 'field_fhb_' . $k, $v, $ab );
	}
	// Ảnh bìa khối 360°.
	update_field( 'field_fhb_tour_image', fhb_demo_img( 'showroom.jpg' ), fhb_home_id() );
	update_field( 'field_fhb_tour_title', 'Bắt đầu trải nghiệm không gian', fhb_home_id() );
	$log[] = 'trang Showroom, Yêu thích, Giới thiệu';

	// 2) Sản phẩm mua kèm.
	$acc = array_filter( array( $sku( 'HB-PK05' ), $sku( 'HB-PK02' ), $sku( 'HB-PK01' ) ) );
	foreach ( fhb_demo_product_list() as $p ) {
		$id = $sku( $p[1] );
		if ( ! $id ) {
			continue;
		}
		$prod = wc_get_product( $id );
		if ( 0 === strpos( $p[1], 'HB-BC' ) ) {
			$prod->set_cross_sell_ids( $acc );
		} elseif ( 0 === strpos( $p[1], 'HB-LV' ) ) {
			$prod->set_cross_sell_ids( array_filter( array( $sku( 'HB-VL01' ), $sku( 'HB-VL02' ) ) ) );
		} elseif ( 0 === strpos( $p[1], 'HB-B0' ) ) {
			$prod->set_cross_sell_ids( array_filter( array( $sku( 'HB-B01' ), $sku( 'HB-B02' ), $sku( 'HB-B03' ) ) ) );
			$prod->set_cross_sell_ids( array_values( array_diff( $prod->get_cross_sell_ids(), array( $id ) ) ) );
		}
		// 3) Gạch: số viên/thùng, xuất xứ, tồn kho hàng xả kho.
		if ( 0 === strpos( $p[1], 'HB-G' ) ) {
			$pcs = array( '40 x 40 cm' => 6, '60 x 60 cm' => 4, '15 x 80 cm' => 6, '80 x 80 cm' => 3, '30 x 60 cm' => 8, '30 x 30 cm' => 11, '20 x 20 cm' => 25, '20 x 120 cm' => 5, '15 x 90 cm' => 7 );
			if ( 'thùng' === $p[8] && isset( $pcs[ $p[9] ] ) ) {
				update_post_meta( $id, 'product_pcs', $pcs[ $p[9] ] );
				update_post_meta( $id, '_product_pcs', 'field_fhb_product_pcs' );
			}
			$origin = in_array( $p[3], array( 'Prime' ), true ) ? 'Tây Ban Nha' : ( 'Kim Phong' === $p[3] ? 'Trung Quốc' : 'Việt Nam' );
			$tax    = fhb_demo_attr_tax( 'xuat-xu', 'Xuất xứ' );
			$t      = term_exists( $origin, $tax );
			if ( ! $t ) {
				$t = wp_insert_term( $origin, $tax );
			}
			$attrs = $prod->get_attributes();
			$at    = new WC_Product_Attribute();
			$at->set_id( wc_attribute_taxonomy_id_by_name( 'xuat-xu' ) );
			$at->set_name( $tax );
			$at->set_options( array( (int) ( is_array( $t ) ? $t['term_id'] : $t ) ) );
			$at->set_position( 9 );
			$at->set_visible( true );
			$at->set_variation( false );
			$attrs[ $tax ] = $at;
			$prod->set_attributes( $attrs );
			if ( in_array( fhb_demo_tid( 'gach-xa-kho' ), $prod->get_category_ids(), true ) ) {
				$prod->set_manage_stock( true );
				$prod->set_stock_quantity( 120 + ( crc32( $p[1] ) % 900 ) );
			}
		}
		$prod->save();
	}
	delete_transient( 'wc_attribute_taxonomies' );
	$log[] = 'mua kèm, viên/thùng, xuất xứ, tồn kho';

	// 4) Thêm Showroom vào menu footer cột 1.
	$locs = get_theme_mod( 'nav_menu_locations', array() );
	if ( ! empty( $locs['footer_1'] ) ) {
		$has = false;
		foreach ( (array) wp_get_nav_menu_items( $locs['footer_1'] ) as $it ) {
			if ( (int) $it->object_id === (int) $sr ) {
				$has = true;
			}
		}
		if ( ! $has ) {
			wp_update_nav_menu_item( $locs['footer_1'], 0, array( 'menu-item-object' => 'page', 'menu-item-object-id' => $sr, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
		}
	}
	return implode( ', ', $log );
}

function fhb_brand_media( $file, $title ) {
	$map = (array) get_option( 'fhb_demo_media', array() );
	$key = 'brand:' . $file . ':' . md5_file( FHB_DIR . '/assets/img/' . $file );
	if ( ! empty( $map[ $key ] ) && get_post( $map[ $key ] ) ) {
		return (int) $map[ $key ];
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = wp_tempnam( $file );
	copy( FHB_DIR . '/assets/img/' . $file, $tmp );
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0, $title );
	if ( is_wp_error( $id ) ) {
		return 0;
	}
	$map[ $key ] = $id;
	update_option( 'fhb_demo_media', $map, false );
	return (int) $id;
}

function fhb_demo_brand() {
	$logo = fhb_brand_media( 'logo-ngang.png', 'Logo Hòa Bình' );
	$sq   = fhb_brand_media( 'logo-vuong.png', 'Logo Hòa Bình (vuông)' );
	$ico  = fhb_brand_media( 'favicon.png', 'Biểu tượng Hòa Bình' );
	if ( $logo ) {
		set_theme_mod( 'custom_logo', $logo );
	}
	if ( $ico ) {
		update_option( 'site_icon', $ico );
	}
	$addr = 'Tổ 23, Khu 5, Phường Thanh Miếu, Tỉnh Phú Thọ, Việt Nam';
	$q    = rawurlencode( 'Tổ 23 Khu 5 Phường Thanh Miếu Phú Thọ' );
	$home = fhb_home_id();
	foreach ( array(
		'hotline'      => '0210 2211 211',
		'address'      => $addr,
		'map_url'      => 'https://www.google.com/maps/search/?api=1&query=' . $q,
		'zalo'         => '',
		'company_info' => "© CÔNG TY HÒA BÌNH – QUALITY BUILDS TRUST\nĐịa chỉ: " . $addr . " · Điện thoại: 0210 2211 211",
	) as $k => $v ) {
		update_field( 'field_fhb_' . $k, $v, $home );
	}
	$sr = fhb_demo_page_id( 'showroom' );
	if ( $sr ) {
		update_field( 'field_fhb_sr_map_embed', 'https://www.google.com/maps?q=' . $q . '&output=embed', $sr );
	}
	if ( $sq ) {
		update_option( 'fhb_logo_square', $sq );
	}
	return 'logo #' . $logo . ', favicon #' . $ico . ', thông tin liên hệ';
}

function fhb_demo_home() {
	$home = fhb_home_id();
	if ( ! $home || ! function_exists( 'update_field' ) ) {
		return 'Thiếu trang chủ hoặc ACF';
	}
	$form = function ( $key ) {
		$f = get_posts( array( 'post_type' => 'wpcf7_contact_form', 'numberposts' => 1, 'meta_key' => '_fhb_key', 'meta_value' => $key, 'fields' => 'ids' ) );
		return $f ? (int) $f[0] : '';
	};
	$cat_link = function ( $slug ) {
		$t = get_term_by( 'slug', $slug, 'product_cat' );
		return $t ? get_term_link( $t ) : home_url( '/' );
	};
	$v = array(
		'hotline'        => '0900.000.000',
		'hotline_time'   => '(8:00 - 22:00)',
		'address'        => 'Số 1 Đường Mẫu, TP. Hòa Bình',
		'address_time'   => '(8:00 - 21:00)',
		'map_url'        => 'https://maps.google.com/?q=Hoa+Binh',
		'showroom_label' => 'Showroom Hòa Bình',
		'email'          => get_option( 'admin_email' ),
		'zalo'           => '0900000000',
		'facebook'       => 'https://facebook.com/',
		'youtube'        => 'https://youtube.com/',
		'tiktok'         => 'https://tiktok.com/',
		'instagram'      => 'https://instagram.com/',
		'topbar_show'    => 1,
		'topbar_text'    => 'GẠCH XẢ KHO – SALE SẬP SÀN ĐẾN 50%',
		'topbar_btn'     => 'Xem ngay',
		'topbar_link'    => $cat_link( 'gach-xa-kho' ),
		'hero_main'      => array( 'image' => fhb_demo_img( 'banner-hero.jpg' ), 'tag' => 'Xây nhà lần đầu?', 'title' => 'Sợ vượt ngân sách khi hoàn thiện?', 'desc' => 'Hòa Bình Home lên 2–3 phương án vừa túi tiền – bạn chỉ việc chọn', 'stats' => "100+|Thương hiệu\n2.000+|Mẫu gạch\n3.000+|Thiết bị vệ sinh", 'btn' => 'Nhận phương án theo ngân sách', 'link' => home_url( '/lien-he/' ) ),
		'hero_sub1'      => array( 'image' => fhb_demo_img( 'banner-sub1.jpg' ), 'title' => 'Xu hướng gạch 2026', 'btn' => 'Khám phá 2.000+ mẫu gạch', 'link' => $cat_link( 'gach' ) ),
		'hero_sub2'      => array( 'image' => fhb_demo_img( 'banner-sub2.jpg' ), 'title' => 'Thiết kế & lắp đặt trọn gói', 'btn' => 'Xem chi phí', 'link' => home_url( '/dich-vu-lap-dat/' ) ),
		'usp_title'      => 'Gạch và thiết bị vệ sinh chính hãng, giá tốt',
		'usp_items'      => "truck|Giao hàng nhanh toàn quốc\ntag|Báo giá cạnh tranh\nshield|Cam kết chính hãng 100%\nhandshake|20 năm kinh nghiệm",
		'features'       => "cube|Phối cảnh|3D miễn phí|" . home_url( '/lien-he/' ) . "\ntruck|Giao nhanh|nội thành|" . home_url( '/chinh-sach-giao-hang/' ) . "\nshield|Bảo hành|chính hãng|" . home_url( '/chinh-sach-bao-hanh/' ) . "\nheadset|Tư vấn|nhanh chóng|" . home_url( '/lien-he/' ) . "\nbuilding|Hỗ trợ|dự án lớn|" . home_url( '/du-an-ho-so-nang-luc/' ),
		'deal_show'      => 1,
		'deal_title'     => 'Deal hời hôm nay',
		'deal_products'  => array_values( array_filter( array_map( 'wc_get_product_id_by_sku', array( 'HB-B01', 'HB-G13', 'HB-BC01', 'HB-B03', 'HB-G03', 'HB-ST01', 'HB-B02', 'HB-G11', 'HB-PK02', 'HB-VL01' ) ) ) ),
		'block1_title'   => 'Thiết bị vệ sinh',
		'block1_cat'     => fhb_demo_tid( 'thiet-bi-ve-sinh' ),
		'block1_banner'  => fhb_demo_img( 'banner-promo.jpg' ),
		'block1_banner_link' => $cat_link( 'thiet-bi-ve-sinh' ),
		'block1_icons'   => array_values( array_filter( array_map( 'fhb_demo_tid', array( 'nap-bon-cau', 'voi-xit', 'bon-tieu', 'may-nuoc-nong', 'van-day-cap', 'sen-tam', 'voi-lavabo', 'lavabo', 'bon-tam', 'chau-rua-chen' ) ) ) ),
		'block2_title'   => 'Gạch, đá & sàn gỗ',
		'block2_cat'     => fhb_demo_tid( 'gach' ),
		'block2_banner_link' => $cat_link( 'gach-xa-kho' ),
		'showroom_image' => fhb_demo_img( 'showroom.jpg' ),
		'showroom_title' => "Xem tận mắt 5.000+\nmẫu gạch và TBVS\ntại showroom",
		'strip_text'     => 'Trải nghiệm KHÔNG GIAN GẠCH trước khi đến',
		'strip_link'     => $cat_link( 'gach' ),
		'blog_title'     => 'Lần đầu làm nhà',
		'blog_cat'       => fhb_demo_tid( 'lan-dau-lam-nha', 'category' ),
		'feedback_title' => 'Hòa Bình Home luôn lắng nghe bạn!',
		'feedback_desc'  => 'Chúng tôi trân trọng mọi ý kiến đóng góp từ Quý khách để luôn hoàn thiện không gian sống và nâng tầm trải nghiệm dịch vụ.',
		'company_info'   => "© CÔNG TY TNHH HÒA BÌNH HOME\nMã số doanh nghiệp: 0000000000 do Sở Tài chính cấp. (Thông tin mẫu – vui lòng cập nhật)",
		'form_showroom'  => $form( 'form_showroom' ),
		'form_feedback'  => $form( 'form_feedback' ),
		'form_quote'     => $form( 'form_quote' ),
	);
	foreach ( $v as $k => $val ) {
		update_field( 'field_fhb_' . $k, $val, $home );
	}
	return count( $v ) . ' trường';
}
