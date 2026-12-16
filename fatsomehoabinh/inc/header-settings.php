<?php
/**
 * Trang quản trị "Header": chỉnh thanh khuyến mãi, ô tìm kiếm, hotline, các nút, nút Showroom, màu và ghim header.
 * Dữ liệu lưu trong option `fhb_header`. Chưa lưu lần nào thì lấy từ cài đặt cũ (ACF trang chủ).
 * Logo vẫn ở Giao diện → Tùy biến → Nhận dạng site; menu ở Giao diện → Menu.
 */
defined( 'ABSPATH' ) || exit;

function fhb_header_defaults() {
	$img = fhb_opt( 'topbar_image' );
	return array(
		'tb_show'      => fhb_flag( 'topbar_show' ) ? 1 : 0,
		'tb_img'       => is_array( $img ) ? (int) $img['ID'] : (int) $img,
		'tb_img_m'     => 0,
		'tb_text'      => fhb_opt( 'topbar_text', 'GẠCH XẢ KHO – SALE ĐẾN 50%' ),
		'tb_btn'       => fhb_opt( 'topbar_btn', 'Xem ngay' ),
		'tb_link'      => fhb_opt( 'topbar_link', '' ),
		'tb_pill_l'    => 'Gạch mới giá kho',
		'tb_pill_r'    => 'Sẵn hàng giao ngay',
		'tb_bg1'       => '#d8161d',
		'tb_bg2'       => '#f0412f',
		'tb_color'     => '#ffffff',
		'search_ph'    => 'Tìm gạch, thiết bị vệ sinh chính hãng…',
		'search_btn'   => 'Tìm kiếm',
		'search_scope' => 'product',
		'hl_show'      => 1,
		'hl_number'    => fhb_opt( 'hotline', '' ),
		'hl_sub'       => fhb_opt( 'hotline_time', '' ),
		'wish_show'    => 1,
		'wish_label'   => 'Yêu thích',
		'cart_label'   => 'Giỏ hàng',
		'acc_show'     => 0,
		'acc_label'    => 'Tài khoản',
		'sr_show'      => 1,
		'sr_title'     => fhb_opt( 'showroom_label', 'Showroom Hòa Bình' ),
		'sr_sub'       => trim( fhb_opt( 'address_time', '8:00 - 21:00' ), '()' ),
		'sr_link'      => '',
		'hd_bg'        => '#ffffff',
		'sticky'       => 0,
	);
}

function fhb_header() {
	static $h = null;
	if ( null === $h ) {
		$saved = get_option( 'fhb_header' );
		$h     = is_array( $saved ) ? array_merge( fhb_header_defaults(), $saved ) : fhb_header_defaults();
	}
	return $h;
}

/** CSS biến màu + ghim header. */
add_action( 'wp_head', function () {
	$h = fhb_header();
	printf(
		'<style id="fhb-header-vars">.topbar{background:linear-gradient(90deg,%1$s,%2$s 50%%,%1$s);color:%3$s}.topbar:hover{color:%3$s}.site-header{background:%4$s}%5$s</style>',
		esc_html( $h['tb_bg1'] ),
		esc_html( $h['tb_bg2'] ),
		esc_html( $h['tb_color'] ),
		esc_html( $h['hd_bg'] ),
		$h['sticky'] ? '@media (min-width:901px){.site-header{position:sticky;top:0;box-shadow:0 2px 12px rgba(16,42,80,.08)}body.admin-bar .site-header{top:32px}}@media (max-width:900px){.site-header{position:sticky;top:0;box-shadow:0 2px 12px rgba(16,42,80,.08)}}' : ''
	);
}, 30 );

/* ------------------------------------------------------------------ Quản trị */
add_action( 'admin_menu', function () {
	add_menu_page( 'Cài đặt Header', 'Header', 'edit_theme_options', 'fhb-header', 'fhb_header_page', 'dashicons-table-row-before', 60 );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_fhb-header' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'wp-color-picker' );
} );

add_action( 'admin_post_fhb_header_save', function () {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( 'Không có quyền.' );
	}
	check_admin_referer( 'fhb_header' );
	if ( ! empty( $_POST['reset'] ) ) { // phpcs:ignore
		delete_option( 'fhb_header' );
		wp_safe_redirect( admin_url( 'admin.php?page=fhb-header&reset=1' ) );
		exit;
	}
	$in  = isset( $_POST['h'] ) ? wp_unslash( $_POST['h'] ) : array(); // phpcs:ignore
	$d   = fhb_header_defaults();
	$out = array();
	foreach ( $d as $k => $def ) {
		$v = isset( $in[ $k ] ) ? $in[ $k ] : '';
		if ( in_array( $k, array( 'tb_show', 'hl_show', 'wish_show', 'acc_show', 'sr_show', 'sticky' ), true ) ) {
			$out[ $k ] = empty( $v ) ? 0 : 1;
		} elseif ( in_array( $k, array( 'tb_img', 'tb_img_m' ), true ) ) {
			$out[ $k ] = absint( $v );
		} elseif ( in_array( $k, array( 'tb_bg1', 'tb_bg2', 'tb_color', 'hd_bg' ), true ) ) {
			$c         = sanitize_hex_color( $v );
			$out[ $k ] = $c ? $c : $def;
		} elseif ( in_array( $k, array( 'tb_link', 'sr_link' ), true ) ) {
			$out[ $k ] = esc_url_raw( $v );
		} elseif ( 'search_scope' === $k ) {
			$out[ $k ] = 'all' === $v ? 'all' : 'product';
		} else {
			$out[ $k ] = sanitize_text_field( $v );
		}
	}
	update_option( 'fhb_header', $out, true );
	wp_safe_redirect( admin_url( 'admin.php?page=fhb-header&saved=1' ) );
	exit;
} );

function fhb_header_page() {
	$h   = fhb_header();
	$txt = function ( $k, $label, $ph = '', $cls = '' ) use ( $h ) {
		return '<label class="' . esc_attr( $cls ) . '">' . esc_html( $label ) . '<input type="text" name="h[' . $k . ']" value="' . esc_attr( $h[ $k ] ) . '" placeholder="' . esc_attr( $ph ) . '"></label>';
	};
	$chk = function ( $k, $label ) use ( $h ) {
		return '<label class="fr-check"><input type="checkbox" name="h[' . $k . ']" value="1"' . checked( $h[ $k ], 1, false ) . '> ' . esc_html( $label ) . '</label>';
	};
	$color = function ( $k, $label ) use ( $h ) {
		return '<div class="fr-field"><span>' . esc_html( $label ) . '</span><input type="text" class="fr-color" name="h[' . $k . ']" value="' . esc_attr( $h[ $k ] ) . '"></div>';
	};
	$media = function ( $k, $label, $hint ) use ( $h ) {
		$u = $h[ $k ] ? wp_get_attachment_image_url( $h[ $k ], 'medium_large' ) : '';
		return '<div class="fr-media w2"><span>' . esc_html( $label ) . ' <em>' . esc_html( $hint ) . '</em></span><img src="' . esc_url( $u ) . '" alt="" data-media-preview' . ( $u ? '' : ' hidden' ) . '><input type="hidden" name="h[' . $k . ']" value="' . (int) $h[ $k ] . '" data-media-id><div><button type="button" class="button" data-media-pick>Chọn ảnh</button> <button type="button" class="button-link" data-media-clear>Xoá ảnh</button></div></div>';
	};
	?>
	<div class="wrap fhb-ft">
		<h1>Cài đặt Header</h1>
		<p class="description">
			Chỉnh phần đầu trang. <b>Logo</b>: <a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=title_tagline' ) ); ?>">Giao diện → Tùy biến → Nhận dạng site</a> ·
			<b>Menu</b>: <a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>">Giao diện → Menu</a> (Menu chính, Menu phụ).
		</p>
		<?php if ( isset( $_GET['saved'] ) ) : ?><div class="notice notice-success is-dismissible"><p>Đã lưu header. <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank">Xem ngoài website ↗</a></p></div><?php endif; // phpcs:ignore ?>
		<?php if ( isset( $_GET['reset'] ) ) : ?><div class="notice notice-info is-dismissible"><p>Đã khôi phục header về mặc định.</p></div><?php endif; // phpcs:ignore ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fhb_header_save">
			<?php wp_nonce_field( 'fhb_header' ); ?>

			<div class="fr-card"><h2>1. Thanh khuyến mãi (trên cùng)</h2>
				<?php echo $chk( 'tb_show', 'Hiển thị thanh khuyến mãi' ); // phpcs:ignore ?>
				<div class="fr-grid">
					<?php
					echo $txt( 'tb_pill_l', 'Nhãn bên trái', 'Gạch mới giá kho' ); // phpcs:ignore
					echo $txt( 'tb_text', 'Nội dung chính', 'GẠCH XẢ KHO – SALE ĐẾN 50%', 'w2' ); // phpcs:ignore
					echo $txt( 'tb_pill_r', 'Nhãn bên phải', 'Sẵn hàng giao ngay' ); // phpcs:ignore
					echo $txt( 'tb_btn', 'Chữ trên nút (trống = ẩn nút)', 'Xem ngay' ); // phpcs:ignore
					echo $txt( 'tb_link', 'Link khi bấm', 'https://...', 'w3' ); // phpcs:ignore
					echo $media( 'tb_img', 'Hoặc dùng ảnh banner (máy tính)', '– có ảnh thì thay cho chữ, nên 1920x60' ); // phpcs:ignore
					echo $media( 'tb_img_m', 'Ảnh banner riêng cho điện thoại', '– tuỳ chọn, nên 750x90' ); // phpcs:ignore
					echo $color( 'tb_bg1', 'Màu nền 1' ); // phpcs:ignore
					echo $color( 'tb_bg2', 'Màu nền 2 (ở giữa)' ); // phpcs:ignore
					echo $color( 'tb_color', 'Màu chữ' ); // phpcs:ignore
					?>
				</div>
			</div>

			<div class="fr-card"><h2>2. Ô tìm kiếm</h2>
				<div class="fr-grid">
					<?php
					echo $txt( 'search_ph', 'Chữ gợi ý trong ô', 'Tìm gạch, thiết bị vệ sinh…', 'w2' ); // phpcs:ignore
					echo $txt( 'search_btn', 'Chữ trên nút', 'Tìm kiếm' ); // phpcs:ignore
					?>
					<label>Tìm trong
						<select name="h[search_scope]">
							<option value="product" <?php selected( $h['search_scope'], 'product' ); ?>>Chỉ sản phẩm</option>
							<option value="all" <?php selected( $h['search_scope'], 'all' ); ?>>Cả sản phẩm và bài viết</option>
						</select>
					</label>
				</div>
			</div>

			<div class="fr-card"><h2>3. Hotline</h2>
				<?php echo $chk( 'hl_show', 'Hiển thị hotline trên header' ); // phpcs:ignore ?>
				<div class="fr-grid">
					<?php
					echo $txt( 'hl_number', 'Số điện thoại', '0210 2211 211' ); // phpcs:ignore
					echo $txt( 'hl_sub', 'Dòng phụ', '(8:00 - 22:00)' ); // phpcs:ignore
					?>
				</div>
				<p class="description">Số này cũng hiện ở nút gọi trong menu điện thoại.</p>
			</div>

			<div class="fr-card"><h2>4. Các nút bên phải</h2>
				<div class="fr-grid">
					<div><?php echo $chk( 'wish_show', 'Hiện nút Yêu thích' ) . $txt( 'wish_label', 'Chữ nút Yêu thích', 'Yêu thích' ); // phpcs:ignore ?></div>
					<div><?php echo $chk( 'acc_show', 'Hiện nút Tài khoản' ) . $txt( 'acc_label', 'Chữ nút Tài khoản', 'Tài khoản' ); // phpcs:ignore ?></div>
					<div><p class="fr-note">Nút Giỏ hàng luôn hiện.</p><?php echo $txt( 'cart_label', 'Chữ nút Giỏ hàng', 'Giỏ hàng' ); // phpcs:ignore ?></div>
				</div>
			</div>

			<div class="fr-card"><h2>5. Nút Showroom (cuối hàng menu)</h2>
				<?php echo $chk( 'sr_show', 'Hiển thị nút Showroom' ); // phpcs:ignore ?>
				<div class="fr-grid">
					<?php
					echo $txt( 'sr_title', 'Dòng trên', 'Showroom Hòa Bình' ); // phpcs:ignore
					echo $txt( 'sr_sub', 'Dòng dưới', '8:00 - 21:00' ); // phpcs:ignore
					echo $txt( 'sr_link', 'Link (trống = trang Showroom)', 'https://...', 'w2' ); // phpcs:ignore
					?>
				</div>
			</div>

			<div class="fr-card"><h2>6. Kiểu header</h2>
				<?php echo $chk( 'sticky', 'Ghim header ở đầu màn hình khi cuộn trang' ); // phpcs:ignore ?>
				<div class="fr-grid"><?php echo $color( 'hd_bg', 'Màu nền header' ); // phpcs:ignore ?></div>
			</div>

			<p class="fr-actions">
				<?php submit_button( 'Lưu header', 'primary large', 'submit', false ); ?>
				<button type="submit" name="reset" value="1" class="button button-link-delete" onclick="return confirm('Khôi phục header về mặc định?');">Khôi phục mặc định</button>
			</p>
		</form>
	</div>
	<style>
		.fhb-ft .fr-card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:6px 20px 18px;margin:16px 0;max-width:1200px}
		.fhb-ft h2{font-size:16px;margin:14px 0 12px}
		.fhb-ft label{display:block;font-weight:500;font-size:13px}
		.fhb-ft label>input[type=text],.fhb-ft label>select{display:block;margin-top:4px;width:100%;max-width:none}
		.fhb-ft .fr-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
		.fhb-ft .fr-grid>div>label+label{margin-top:8px}
		.fhb-ft .w2{grid-column:span 2}.fhb-ft .w3{grid-column:span 3}
		.fhb-ft .fr-check{margin-bottom:10px}
		.fhb-ft .fr-field>span,.fhb-ft .fr-media>span{display:block;font-weight:500;font-size:13px;margin-bottom:4px}
		.fhb-ft .fr-media em{font-weight:400;color:#777}
		.fhb-ft .fr-media img{max-height:60px;max-width:100%;display:block;border:1px solid #ddd;padding:3px;background:#fff;margin-bottom:6px}
		.fhb-ft .fr-note{margin:0 0 10px;color:#666;font-size:13px}
		.fhb-ft .fr-actions{display:flex;gap:16px;align-items:center}
		@media (max-width:1100px){.fhb-ft .fr-grid{grid-template-columns:1fr}.fhb-ft .w2,.fhb-ft .w3{grid-column:auto}}
	</style>
	<script>
	jQuery(function ($) {
		$('.fr-color').wpColorPicker();
		$('[data-media-pick]').on('click', function () {
			var box = $(this).closest('.fr-media');
			var frame = wp.media({ title: 'Chọn ảnh', multiple: false, library: { type: 'image' } });
			frame.on('select', function () {
				var a = frame.state().get('selection').first().toJSON();
				box.find('[data-media-id]').val(a.id);
				box.find('[data-media-preview]').attr('src', (a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url)).prop('hidden', false);
			});
			frame.open();
		});
		$('[data-media-clear]').on('click', function () { var b = $(this).closest('.fr-media'); b.find('[data-media-id]').val(''); b.find('[data-media-preview]').prop('hidden', true); });
	});
	</script>
	<?php
}
