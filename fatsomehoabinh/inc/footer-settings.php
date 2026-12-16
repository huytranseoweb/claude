<?php
/**
 * Trang quản trị "Footer": chỉnh toàn bộ chân trang ở một chỗ.
 * Dữ liệu lưu trong option `fhb_footer`. Chưa lưu lần nào thì lấy từ cài đặt cũ (ACF trang chủ + menu footer).
 */
defined( 'ABSPATH' ) || exit;

const FHB_FOOTER_ICONS = array(
	'phone'    => 'Điện thoại',
	'pin'      => 'Địa chỉ',
	'mail'     => 'Email',
	'clock'    => 'Giờ mở cửa',
	'building' => 'Showroom / Công ty',
	'headset'  => 'Hỗ trợ',
	'nav'      => 'Chỉ đường',
);
const FHB_FOOTER_SOCIALS = array(
	'facebook'  => 'Facebook',
	'zalo'      => 'Zalo',
	'youtube'   => 'Youtube',
	'tiktok'    => 'TikTok',
	'instagram' => 'Instagram',
	'mail'      => 'Email',
	'phone'     => 'Điện thoại',
);

/** Giá trị mặc định lấy từ cài đặt hiện có. */
function fhb_footer_defaults() {
	$cols = array();
	$locs = get_nav_menu_locations();
	for ( $i = 1; $i <= 4; $i++ ) {
		if ( ! empty( $locs[ 'footer_' . $i ] ) ) {
			$m      = wp_get_nav_menu_object( $locs[ 'footer_' . $i ] );
			$cols[] = array( 'title' => 4 === $i ? '' : ( $m ? $m->name : '' ), 'style' => 4 === $i ? 'heads' : 'list', 'menu' => (int) $locs[ 'footer_' . $i ], 'links' => '' );
		}
	}
	$socials = array();
	foreach ( array( 'zalo', 'facebook', 'youtube', 'tiktok', 'instagram' ) as $k ) {
		if ( fhb_opt( $k ) ) {
			$socials[] = array( 'type' => $k, 'url' => fhb_opt( $k ) );
		}
	}
	$cert = fhb_opt( 'cert_image' );
	return array(
		'fb_show'    => 1,
		'fb_title'   => fhb_opt( 'feedback_title', get_bloginfo( 'name' ) . ' luôn lắng nghe bạn!' ),
		'fb_desc'    => fhb_opt( 'feedback_desc', 'Chúng tôi trân trọng mọi ý kiến đóng góp từ Quý khách.' ),
		'fb_btn'     => 'Đóng góp ý kiến',
		'fb_link'    => '',
		'contacts'   => array(
			array( 'icon' => 'phone', 'label' => 'Số điện thoại', 'value' => fhb_opt( 'hotline', '' ), 'note' => fhb_opt( 'hotline_time', '' ), 'link' => '' ),
			array( 'icon' => 'pin', 'label' => 'Địa chỉ', 'value' => fhb_opt( 'address', '' ), 'note' => fhb_opt( 'address_time', '' ), 'link' => fhb_opt( 'map_url', '' ) ),
		),
		'socials'    => $socials,
		'cols'       => $cols,
		'copy'       => fhb_opt( 'company_info', '© ' . gmdate( 'Y' ) . ' ' . get_bloginfo( 'name' ) ),
		'cert_img'   => is_array( $cert ) ? (int) $cert['ID'] : (int) $cert,
		'cert_label' => 'Chứng nhận',
		'cert_link'  => fhb_opt( 'cert_link', '' ),
		'top_bg'     => '#163a55',
		'top_text'   => '#ffffff',
		'bot_bg'     => '#ffffff',
		'bot_text'   => '#3d4657',
	);
}

function fhb_footer() {
	static $f = null;
	if ( null === $f ) {
		$saved = get_option( 'fhb_footer' );
		$f     = is_array( $saved ) ? array_merge( fhb_footer_defaults(), $saved ) : fhb_footer_defaults();
	}
	return $f;
}

/* ------------------------------------------------------------------ Hiển thị */
function fhb_footer_link( $type, $val ) {
	$val = trim( (string) $val );
	if ( '' === $val ) {
		return '';
	}
	if ( 'phone' === $type && ! preg_match( '#^(https?:|tel:)#', $val ) ) {
		return fhb_tel( $val );
	}
	if ( 'mail' === $type && false === strpos( $val, ':' ) ) {
		return 'mailto:' . $val;
	}
	if ( 'zalo' === $type && ! preg_match( '/^https?:/', $val ) ) {
		return 'https://zalo.me/' . preg_replace( '/\D/', '', $val );
	}
	return $val;
}

function fhb_render_footer() {
	$f     = fhb_footer();
	$style = sprintf( '--ft-bg:%s;--ft-text:%s;--fb-bg:%s;--fb-text:%s', $f['top_bg'], $f['top_text'], $f['bot_bg'], $f['bot_text'] );
	$has_top = $f['fb_show'] || $f['contacts'] || $f['socials'];
	?>
	<footer class="site-footer" id="colophon" style="<?php echo esc_attr( $style ); ?>">
		<?php if ( $has_top ) : ?>
		<div class="footer-top">
			<div class="container footer-top__grid<?php echo $f['fb_show'] ? '' : ' no-fb'; ?>">
				<?php if ( $f['fb_show'] ) : ?>
					<div class="footer-feedback">
						<?php if ( $f['fb_title'] ) : ?><h3><?php echo esc_html( $f['fb_title'] ); ?></h3><?php endif; ?>
						<?php if ( $f['fb_desc'] ) : ?><p><?php echo nl2br( esc_html( $f['fb_desc'] ) ); ?></p><?php endif; ?>
						<?php if ( $f['fb_btn'] ) : ?>
							<a href="<?php echo esc_url( $f['fb_link'] ? $f['fb_link'] : '#' ); ?>" class="btn btn-white"<?php echo $f['fb_link'] ? '' : ' data-modal="modal-feedback"'; ?>><?php echo esc_html( $f['fb_btn'] ); ?> <?php echo fhb_icon( 'chev-r', 16 ); ?></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<?php if ( $f['contacts'] ) : ?>
					<div class="footer-contact">
						<?php foreach ( $f['contacts'] as $c ) :
							$url = $c['link'] ? $c['link'] : ( in_array( $c['icon'], array( 'phone', 'mail' ), true ) ? fhb_footer_link( $c['icon'], $c['value'] ) : '' );
							?>
							<div class="fc-item"><?php echo fhb_icon( $c['icon'], 30 ); ?><div>
								<?php if ( $c['label'] ) : ?><small><?php echo esc_html( $c['label'] ); ?></small><?php endif; ?>
								<?php if ( $url ) : ?><a href="<?php echo esc_url( $url ); ?>"<?php echo preg_match( '/^https?:/', $url ) ? ' target="_blank" rel="noopener"' : ''; ?>><b><?php echo esc_html( $c['value'] ); ?></b></a><?php else : ?><b><?php echo esc_html( $c['value'] ); ?></b><?php endif; ?>
								<?php if ( $c['note'] ) : ?><span><?php echo esc_html( $c['note'] ); ?></span><?php endif; ?>
							</div></div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<?php if ( $f['socials'] ) : ?>
					<div class="footer-social">
						<?php foreach ( $f['socials'] as $s ) :
							$u = fhb_footer_link( $s['type'], $s['url'] );
							if ( ! $u ) { continue; } ?>
							<a href="<?php echo esc_url( $u ); ?>"<?php echo preg_match( '/^https?:/', $u ) ? ' target="_blank" rel="noopener"' : ''; ?> aria-label="<?php echo esc_attr( array_key_exists( $s['type'], FHB_FOOTER_SOCIALS ) ? FHB_FOOTER_SOCIALS[ $s['type'] ] : $s['type'] ); ?>"><?php echo 'zalo' === $s['type'] ? '<span class="zalo-txt">Zalo</span>' : fhb_icon( $s['type'], 24 ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php endif; ?>

		<?php if ( $f['cols'] ) : ?>
		<div class="footer-mid">
			<div class="container footer-menus" style="--cols:<?php echo (int) count( $f['cols'] ); ?>">
				<?php foreach ( $f['cols'] as $col ) : ?>
					<div class="footer-col">
						<?php if ( $col['title'] ) : ?><h4><?php echo esc_html( $col['title'] ); ?></h4><?php endif; ?>
						<ul class="footer-menu<?php echo 'heads' === $col['style'] ? ' footer-menu--heads' : ''; ?>">
							<?php
							if ( $col['menu'] ) {
								foreach ( (array) wp_get_nav_menu_items( (int) $col['menu'] ) as $it ) {
									if ( ! $it->menu_item_parent ) {
										echo '<li><a href="' . esc_url( $it->url ) . '"' . ( $it->target ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $it->title ) . '</a></li>';
									}
								}
							}
							foreach ( preg_split( '/\r\n|\r|\n/', (string) $col['links'] ) as $line ) {
								if ( '' === trim( $line ) ) {
									continue;
								}
								$p = array_map( 'trim', explode( '|', $line, 2 ) );
								echo '<li>' . ( isset( $p[1] ) && '' !== $p[1] ? '<a href="' . esc_url( $p[1] ) . '">' . esc_html( $p[0] ) . '</a>' : '<span>' . esc_html( $p[0] ) . '</span>' ) . '</li>';
							}
							?>
						</ul>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>

		<?php if ( $f['copy'] || $f['cert_img'] ) : ?>
		<div class="footer-bot">
			<div class="container footer-bottom">
				<div class="footer-copy"><?php echo wp_kses_post( nl2br( $f['copy'] ) ); ?></div>
				<?php if ( $f['cert_img'] ) : ?>
					<div class="footer-cert">
						<?php if ( $f['cert_label'] ) : ?><small><?php echo esc_html( $f['cert_label'] ); ?></small><?php endif; ?>
						<?php $img = wp_get_attachment_image( (int) $f['cert_img'], 'medium', false, array( 'alt' => $f['cert_label'] ) ); ?>
						<?php echo $f['cert_link'] ? '<a href="' . esc_url( $f['cert_link'] ) . '" target="_blank" rel="noopener">' . $img . '</a>' : $img; // phpcs:ignore ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php endif; ?>
	</footer>
	<?php
}

/* ------------------------------------------------------------------ Quản trị */
add_action( 'admin_menu', function () {
	add_menu_page( 'Cài đặt Footer', 'Footer', 'edit_theme_options', 'fhb-footer', 'fhb_footer_page', 'dashicons-align-full-width', 61 );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_fhb-footer' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'wp-color-picker' );
	wp_enqueue_script( 'jquery-ui-sortable' );
} );

add_action( 'admin_post_fhb_footer_save', function () {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( 'Không có quyền.' );
	}
	check_admin_referer( 'fhb_footer' );
	$in = isset( $_POST['f'] ) ? wp_unslash( $_POST['f'] ) : array(); // phpcs:ignore
	if ( ! empty( $_POST['reset'] ) ) { // phpcs:ignore
		delete_option( 'fhb_footer' );
		wp_safe_redirect( admin_url( 'admin.php?page=fhb-footer&reset=1' ) );
		exit;
	}
	$t   = function ( $k ) use ( $in ) {
		return isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : '';
	};
	$col = function ( $k, $d ) use ( $in ) {
		$c = isset( $in[ $k ] ) ? sanitize_hex_color( $in[ $k ] ) : '';
		return $c ? $c : $d;
	};
	$rows = function ( $k ) use ( $in ) {
		return isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? array_values( $in[ $k ] ) : array();
	};
	$out = array(
		'fb_show'    => empty( $in['fb_show'] ) ? 0 : 1,
		'fb_title'   => $t( 'fb_title' ),
		'fb_desc'    => isset( $in['fb_desc'] ) ? sanitize_textarea_field( $in['fb_desc'] ) : '',
		'fb_btn'     => $t( 'fb_btn' ),
		'fb_link'    => esc_url_raw( isset( $in['fb_link'] ) ? $in['fb_link'] : '' ),
		'contacts'   => array(),
		'socials'    => array(),
		'cols'       => array(),
		'copy'       => isset( $in['copy'] ) ? wp_kses_post( $in['copy'] ) : '',
		'cert_img'   => absint( isset( $in['cert_img'] ) ? $in['cert_img'] : 0 ),
		'cert_label' => $t( 'cert_label' ),
		'cert_link'  => esc_url_raw( isset( $in['cert_link'] ) ? $in['cert_link'] : '' ),
		'top_bg'     => $col( 'top_bg', '#163a55' ),
		'top_text'   => $col( 'top_text', '#ffffff' ),
		'bot_bg'     => $col( 'bot_bg', '#ffffff' ),
		'bot_text'   => $col( 'bot_text', '#3d4657' ),
	);
	foreach ( $rows( 'contacts' ) as $r ) {
		if ( '' === trim( (string) ( $r['value'] ?? '' ) ) ) {
			continue;
		}
		$out['contacts'][] = array(
			'icon'  => array_key_exists( $r['icon'] ?? '', FHB_FOOTER_ICONS ) ? $r['icon'] : 'phone',
			'label' => sanitize_text_field( $r['label'] ?? '' ),
			'value' => sanitize_text_field( $r['value'] ),
			'note'  => sanitize_text_field( $r['note'] ?? '' ),
			'link'  => esc_url_raw( $r['link'] ?? '' ),
		);
	}
	foreach ( $rows( 'socials' ) as $r ) {
		if ( '' === trim( (string) ( $r['url'] ?? '' ) ) ) {
			continue;
		}
		$out['socials'][] = array(
			'type' => array_key_exists( $r['type'] ?? '', FHB_FOOTER_SOCIALS ) ? $r['type'] : 'facebook',
			'url'  => sanitize_text_field( $r['url'] ),
		);
	}
	foreach ( $rows( 'cols' ) as $r ) {
		$c = array(
			'title' => sanitize_text_field( $r['title'] ?? '' ),
			'style' => ( $r['style'] ?? '' ) === 'heads' ? 'heads' : 'list',
			'menu'  => absint( $r['menu'] ?? 0 ),
			'links' => sanitize_textarea_field( $r['links'] ?? '' ),
		);
		if ( $c['title'] || $c['menu'] || $c['links'] ) {
			$out['cols'][] = $c;
		}
	}
	update_option( 'fhb_footer', $out, true );
	wp_safe_redirect( admin_url( 'admin.php?page=fhb-footer&saved=1' ) );
	exit;
} );

function fhb_footer_page() {
	$f     = fhb_footer();
	$menus = wp_get_nav_menus();
	$sel   = function ( $name, $opts, $cur ) {
		$h = '<select name="' . esc_attr( $name ) . '">';
		foreach ( $opts as $k => $l ) {
			$h .= '<option value="' . esc_attr( $k ) . '"' . selected( (string) $cur, (string) $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		return $h . '</select>';
	};
	$menu_opts = array( 0 => '— Không dùng menu —' );
	foreach ( $menus as $m ) {
		$menu_opts[ $m->term_id ] = $m->name;
	}
	$contact_row = function ( $i, $c ) use ( $sel ) {
		$n = 'f[contacts][' . $i . ']';
		return '<div class="fr-row"><span class="fr-drag dashicons dashicons-move" title="Kéo để đổi thứ tự"></span>'
			. '<label>Biểu tượng' . $sel( $n . '[icon]', FHB_FOOTER_ICONS, $c['icon'] ) . '</label>'
			. '<label>Nhãn<input type="text" name="' . $n . '[label]" value="' . esc_attr( $c['label'] ) . '" placeholder="Số điện thoại"></label>'
			. '<label class="w2">Nội dung chính<input type="text" name="' . $n . '[value]" value="' . esc_attr( $c['value'] ) . '" placeholder="0210 2211 211"></label>'
			. '<label>Dòng phụ<input type="text" name="' . $n . '[note]" value="' . esc_attr( $c['note'] ) . '" placeholder="(8:00 - 22:00)"></label>'
			. '<label>Link khi bấm (tuỳ chọn)<input type="text" name="' . $n . '[link]" value="' . esc_attr( $c['link'] ) . '" placeholder="Tự tạo cho điện thoại/email"></label>'
			. '<button type="button" class="button-link fr-del" title="Xoá dòng">✕</button></div>';
	};
	$social_row = function ( $i, $s ) use ( $sel ) {
		$n = 'f[socials][' . $i . ']';
		return '<div class="fr-row"><span class="fr-drag dashicons dashicons-move"></span>'
			. '<label>Mạng xã hội' . $sel( $n . '[type]', FHB_FOOTER_SOCIALS, $s['type'] ) . '</label>'
			. '<label class="w3">Link / số điện thoại / email<input type="text" name="' . $n . '[url]" value="' . esc_attr( $s['url'] ) . '" placeholder="https://facebook.com/..."></label>'
			. '<button type="button" class="button-link fr-del">✕</button></div>';
	};
	$col_row = function ( $i, $c ) use ( $sel, $menu_opts ) {
		$n = 'f[cols][' . $i . ']';
		return '<div class="fr-row fr-col"><span class="fr-drag dashicons dashicons-move"></span>'
			. '<label>Tiêu đề cột<input type="text" name="' . $n . '[title]" value="' . esc_attr( $c['title'] ) . '" placeholder="Để trống nếu không cần"></label>'
			. '<label>Kiểu hiển thị' . $sel( $n . '[style]', array( 'list' => 'Danh sách link thường', 'heads' => 'Link chữ đậm (như tiêu đề)' ), $c['style'] ) . '</label>'
			. '<label>Lấy link từ menu' . $sel( $n . '[menu]', $menu_opts, $c['menu'] ) . '</label>'
			. '<label class="w3">Hoặc / thêm link riêng – mỗi dòng: <code>Tên|Đường dẫn</code><textarea name="' . $n . '[links]" rows="3" placeholder="Tuyển dụng|/tuyen-dung/">' . esc_textarea( $c['links'] ) . '</textarea></label>'
			. '<button type="button" class="button-link fr-del">✕</button></div>';
	};
	$cert_url = $f['cert_img'] ? wp_get_attachment_image_url( $f['cert_img'], 'medium' ) : '';
	?>
	<div class="wrap fhb-ft">
		<h1>Cài đặt Footer</h1>
		<p class="description">Chỉnh toàn bộ phần chân trang. Kéo biểu tượng <span class="dashicons dashicons-move"></span> để đổi thứ tự, bấm ✕ để xoá. Để trống mục nào thì mục đó tự ẩn.</p>
		<?php if ( isset( $_GET['saved'] ) ) : ?><div class="notice notice-success is-dismissible"><p>Đã lưu footer. <a href="<?php echo esc_url( home_url( '/' ) ); ?>#colophon" target="_blank">Xem ngoài website ↗</a></p></div><?php endif; // phpcs:ignore ?>
		<?php if ( isset( $_GET['reset'] ) ) : ?><div class="notice notice-info is-dismissible"><p>Đã khôi phục footer về mặc định.</p></div><?php endif; // phpcs:ignore ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fhb_footer_save">
			<?php wp_nonce_field( 'fhb_footer' ); ?>

			<div class="fr-card"><h2>1. Khối góp ý (bên trái dải màu)</h2>
				<label class="fr-check"><input type="checkbox" name="f[fb_show]" value="1" <?php checked( $f['fb_show'] ); ?>> Hiển thị khối này</label>
				<div class="fr-grid">
					<label class="w2">Tiêu đề<input type="text" name="f[fb_title]" value="<?php echo esc_attr( $f['fb_title'] ); ?>"></label>
					<label class="w2">Mô tả<textarea name="f[fb_desc]" rows="2"><?php echo esc_textarea( $f['fb_desc'] ); ?></textarea></label>
					<label>Chữ trên nút (để trống = ẩn nút)<input type="text" name="f[fb_btn]" value="<?php echo esc_attr( $f['fb_btn'] ); ?>"></label>
					<label class="w2">Link nút (để trống = mở form góp ý)<input type="text" name="f[fb_link]" value="<?php echo esc_attr( $f['fb_link'] ); ?>" placeholder="https://..."></label>
				</div>
			</div>

			<div class="fr-card"><h2>2. Thông tin liên hệ (giữa dải màu)</h2>
				<div class="fr-rows" data-rows="contacts"><?php foreach ( $f['contacts'] as $i => $c ) { echo $contact_row( $i, $c ); } // phpcs:ignore ?></div>
				<button type="button" class="button" data-add="contacts">+ Thêm dòng liên hệ</button>
				<script type="text/html" id="tpl-contacts"><?php echo $contact_row( '__i__', array( 'icon' => 'phone', 'label' => '', 'value' => '', 'note' => '', 'link' => '' ) ); // phpcs:ignore ?></script>
			</div>

			<div class="fr-card"><h2>3. Mạng xã hội (bên phải dải màu)</h2>
				<div class="fr-rows" data-rows="socials"><?php foreach ( $f['socials'] as $i => $s ) { echo $social_row( $i, $s ); } // phpcs:ignore ?></div>
				<button type="button" class="button" data-add="socials">+ Thêm mạng xã hội</button>
				<script type="text/html" id="tpl-socials"><?php echo $social_row( '__i__', array( 'type' => 'facebook', 'url' => '' ) ); // phpcs:ignore ?></script>
			</div>

			<div class="fr-card"><h2>4. Các cột link</h2>
				<p class="description">Thêm bao nhiêu cột cũng được, footer tự chia đều. Mỗi cột lấy link từ một menu (sửa ở <a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>">Giao diện → Menu</a>) và/hoặc gõ link trực tiếp.</p>
				<div class="fr-rows" data-rows="cols"><?php foreach ( $f['cols'] as $i => $c ) { echo $col_row( $i, $c ); } // phpcs:ignore ?></div>
				<button type="button" class="button" data-add="cols">+ Thêm cột</button>
				<script type="text/html" id="tpl-cols"><?php echo $col_row( '__i__', array( 'title' => '', 'style' => 'list', 'menu' => 0, 'links' => '' ) ); // phpcs:ignore ?></script>
			</div>

			<div class="fr-card"><h2>5. Dòng cuối trang</h2>
				<div class="fr-grid">
					<label class="w3">Bản quyền / thông tin công ty (xuống dòng được, cho phép <code>&lt;b&gt;</code>, <code>&lt;a&gt;</code>)<textarea name="f[copy]" rows="3"><?php echo esc_textarea( $f['copy'] ); ?></textarea></label>
					<div class="fr-media">
						<span>Ảnh chứng nhận (Bộ Công Thương…)</span>
						<img src="<?php echo esc_url( $cert_url ); ?>" alt="" data-media-preview <?php echo $cert_url ? '' : 'hidden'; ?>>
						<input type="hidden" name="f[cert_img]" value="<?php echo (int) $f['cert_img']; ?>" data-media-id>
						<button type="button" class="button" data-media-pick>Chọn ảnh</button> <button type="button" class="button-link" data-media-clear>Xoá ảnh</button>
					</div>
					<label>Chữ trên ảnh<input type="text" name="f[cert_label]" value="<?php echo esc_attr( $f['cert_label'] ); ?>"></label>
					<label class="w2">Link khi bấm ảnh<input type="text" name="f[cert_link]" value="<?php echo esc_attr( $f['cert_link'] ); ?>" placeholder="http://online.gov.vn/..."></label>
				</div>
			</div>

			<div class="fr-card"><h2>6. Màu sắc</h2>
				<div class="fr-grid">
					<div class="fr-field"><span>Nền dải trên</span><input type="text" class="fr-color" name="f[top_bg]" value="<?php echo esc_attr( $f['top_bg'] ); ?>"></div>
					<div class="fr-field"><span>Chữ dải trên</span><input type="text" class="fr-color" name="f[top_text]" value="<?php echo esc_attr( $f['top_text'] ); ?>"></div>
					<div class="fr-field"><span>Nền phần dưới</span><input type="text" class="fr-color" name="f[bot_bg]" value="<?php echo esc_attr( $f['bot_bg'] ); ?>"></div>
					<div class="fr-field"><span>Chữ phần dưới</span><input type="text" class="fr-color" name="f[bot_text]" value="<?php echo esc_attr( $f['bot_text'] ); ?>"></div>
				</div>
			</div>

			<p class="fr-actions">
				<?php submit_button( 'Lưu footer', 'primary large', 'submit', false ); ?>
				<button type="submit" name="reset" value="1" class="button button-link-delete" onclick="return confirm('Khôi phục footer về mặc định? Các chỉnh sửa trong trang này sẽ mất.');">Khôi phục mặc định</button>
			</p>
		</form>
	</div>
	<style>
		.fhb-ft .fr-card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:6px 20px 18px;margin:16px 0;max-width:1200px}
		.fhb-ft h2{font-size:16px;margin:14px 0 12px}
		.fhb-ft label{display:block;font-weight:500;font-size:13px}.fhb-ft label>input[type=text],.fhb-ft label>select,.fhb-ft label>textarea{display:block;margin-top:4px}.fhb-ft label>.wp-picker-container{display:block;margin-top:4px}.fhb-ft code{font-size:12px}.fhb-ft .fr-field>span{display:block;font-weight:500;font-size:13px;margin-bottom:4px}
		.fhb-ft input[type=text],.fhb-ft textarea,.fhb-ft select{width:100%;max-width:none}
		.fhb-ft .fr-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
		.fhb-ft .w2{grid-column:span 2}.fhb-ft .w3{grid-column:span 3}
		.fhb-ft .fr-check{margin-bottom:12px}
		.fhb-ft .fr-rows{display:grid;gap:10px;margin-bottom:12px}
		.fhb-ft .fr-row{display:grid;grid-template-columns:24px 150px 1fr 1.4fr 1fr 1.2fr 24px;gap:10px;align-items:end;background:#f6f7f7;border:1px solid #e2e4e7;border-radius:6px;padding:10px}
		.fhb-ft [data-rows=socials] .fr-row{grid-template-columns:24px 180px 1fr 24px}
		.fhb-ft .fr-col{grid-template-columns:24px 1fr 1fr 1fr 1.6fr 24px}
		.fhb-ft .fr-row .w2,.fhb-ft .fr-row .w3{grid-column:auto}
		.fhb-ft .fr-drag{cursor:move;color:#888;align-self:center}
		.fhb-ft .fr-del{color:#b32d2e;font-size:16px;align-self:center;text-decoration:none}
		.fhb-ft .fr-media{display:flex;flex-direction:column;gap:6px;font-weight:500;font-size:13px}
		.fhb-ft .fr-media img{max-height:60px;width:auto;align-self:flex-start;border:1px solid #ddd;padding:3px;background:#fff}
		.fhb-ft .fr-actions{display:flex;gap:16px;align-items:center}
		.fhb-ft .ui-sortable-placeholder{visibility:visible!important;background:#e7f1fa;border:1px dashed #72aee6}
		@media (max-width:1100px){.fhb-ft .fr-row,.fhb-ft .fr-col,.fhb-ft [data-rows=socials] .fr-row,.fhb-ft .fr-grid{grid-template-columns:1fr}.fhb-ft .w2,.fhb-ft .w3{grid-column:auto}}
	</style>
	<script>
	jQuery(function ($) {
		$('.fr-color').wpColorPicker();
		$('[data-rows]').sortable({ handle: '.fr-drag', items: '> .fr-row' });
		$('[data-add]').on('click', function () {
			var k = $(this).data('add'), html = $('#tpl-' + k).html().replace(/__i__/g, 'n' + Date.now());
			$('[data-rows=' + k + ']').append(html);
		});
		$(document).on('click', '.fr-del', function () { $(this).closest('.fr-row').remove(); });
		var frame;
		$('[data-media-pick]').on('click', function () {
			var box = $(this).closest('.fr-media');
			frame = wp.media({ title: 'Chọn ảnh chứng nhận', multiple: false, library: { type: 'image' } });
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
