<?php
/**
 * Logic WordPress: lưu trữ, form tạo QR, lịch sử, trang quản trị.
 *
 * @package HW_QR_Code
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HWQR_Plugin {

	const UPLOAD_SUBDIR = 'hw-qr';

	/** @var string[] Lỗi của lần submit hiện tại. */
	private static $errors = array();

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_cpt' ) );
		add_action( 'init', array( __CLASS__, 'handle_actions' ), 20 );
		add_shortcode( 'hw_qr_generator', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'filter_post_data' ), 10, 2 );
		add_action( 'save_post_' . HWQR_CPT, array( __CLASS__, 'save_meta' ), 10, 2 );
		add_action( 'before_delete_post', array( __CLASS__, 'delete_files' ) );
		add_filter( 'manage_' . HWQR_CPT . '_posts_columns', array( __CLASS__, 'admin_columns' ) );
		add_action( 'manage_' . HWQR_CPT . '_posts_custom_column', array( __CLASS__, 'admin_column_content' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
	}

	public static function activate() {
		self::register_cpt();
		self::ensure_dir( self::base_dir() );
	}

	/* =====================================================================
	 * Cấu hình
	 * ===================================================================== */

	/** Quyền tối thiểu để dùng trang tạo QR. Mặc định: mọi tài khoản đã đăng nhập. */
	public static function capability() {
		return apply_filters( 'hwqr_capability', 'read' );
	}

	/** Quyền xem/xoá QR của người khác. */
	public static function manager_capability() {
		return apply_filters( 'hwqr_manager_capability', 'edit_others_posts' );
	}

	public static function types() {
		return array(
			'text'  => 'Link / Văn bản',
			'vcard' => 'Danh thiếp (vCard)',
			'phone' => 'Gọi điện',
			'sms'   => 'SMS',
			'email' => 'Email',
			'zalo'  => 'Zalo',
		);
	}

	private static function defaults() {
		return apply_filters(
			'hwqr_defaults',
			array(
				'type' => 'text',
				'px'   => 1000,
				'mm'   => 50,
				'fg'   => '#000000',
				'bg'   => '#ffffff',
				'ecl'  => 'M',
			)
		);
	}

	/* =====================================================================
	 * Lưu trữ
	 * ===================================================================== */

	public static function register_cpt() {
		register_post_type(
			HWQR_CPT,
			array(
				'labels'              => array(
					'name'               => 'Mã QR',
					'singular_name'      => 'Mã QR',
					'menu_name'          => 'Mã QR',
					'all_items'          => 'Tất cả mã QR',
					'edit_item'          => 'Thông tin mã QR',
					'search_items'       => 'Tìm mã QR',
					'not_found'          => 'Chưa có mã QR nào.',
					'not_found_in_trash' => 'Thùng rác trống.',
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'menu_icon'           => 'dashicons-screenoptions',
				'menu_position'       => 26,
				'supports'            => array( 'title', 'author' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			)
		);
	}

	private static function base_dir() {
		$up = wp_upload_dir( null, false );
		return trailingslashit( $up['basedir'] ) . self::UPLOAD_SUBDIR;
	}

	private static function base_url() {
		$up = wp_upload_dir( null, false );
		return trailingslashit( $up['baseurl'] ) . self::UPLOAD_SUBDIR;
	}

	private static function ensure_dir( $dir ) {
		if ( ! wp_mkdir_p( $dir ) ) {
			return false;
		}
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		return true;
	}

	public static function file_url( $post_id, $kind ) {
		$rel = get_post_meta( $post_id, '_hwqr_' . $kind, true );
		return $rel ? self::base_url() . '/' . $rel : '';
	}

	public static function delete_files( $post_id ) {
		if ( HWQR_CPT !== get_post_type( $post_id ) ) {
			return;
		}
		foreach ( array( 'png', 'pdf' ) as $kind ) {
			$rel = get_post_meta( $post_id, '_hwqr_' . $kind, true );
			if ( $rel && false === strpos( $rel, '..' ) ) {
				$path = self::base_dir() . '/' . $rel;
				if ( is_file( $path ) ) {
					wp_delete_file( $path );
				}
			}
		}
	}

	/* =====================================================================
	 * Xử lý form
	 * ===================================================================== */

	public static function handle_actions() {
		if ( ! is_user_logged_in() ) {
			return;
		}

		// Xoá.
		if ( isset( $_GET['hwqr_delete'], $_GET['_wpnonce'] ) ) {
			$id = absint( $_GET['hwqr_delete'] );
			if ( wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'hwqr_delete_' . $id ) && self::user_can_manage( $id ) ) {
				wp_delete_post( $id, true );
			}
			wp_safe_redirect( remove_query_arg( array( 'hwqr_delete', '_wpnonce', 'hwqr_id' ) ) );
			exit;
		}

		// Tạo mới.
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['hwqr_create_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( $_POST['hwqr_create_nonce'] ), 'hwqr_create' ) || ! current_user_can( self::capability() ) ) {
			self::$errors[] = 'Phiên làm việc hết hạn hoặc bạn không có quyền. Vui lòng tải lại trang.';
			return;
		}

		$in     = isset( $_POST['hwqr'] ) && is_array( $_POST['hwqr'] ) ? wp_unslash( $_POST['hwqr'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$result = self::create_from_input( $in );

		if ( is_wp_error( $result ) ) {
			self::$errors = $result->get_error_messages();
			return;
		}

		// Form gửi về chính trang đang xem → quay lại đúng URL đó (PRG).
		$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$back = $host ? set_url_scheme( 'http://' . $host . $uri ) : home_url( '/' );
		$back = remove_query_arg( array( 'hwqr_id', 'hwqr_delete', '_wpnonce' ), $back );
		wp_safe_redirect( add_query_arg( 'hwqr_id', $result, $back ) . '#hwqr-result' );
		exit;
	}

	/**
	 * Kiểm tra dữ liệu, sinh PNG + PDF, lưu bản ghi.
	 *
	 * @param array $in Dữ liệu form (đã unslash).
	 * @return int|WP_Error ID bản ghi.
	 */
	public static function create_from_input( array $in ) {
		$d    = self::defaults();
		$type = isset( $in['type'], self::types()[ $in['type'] ] ) ? $in['type'] : 'text';

		$payload = self::build_payload( $type, $in );
		if ( is_wp_error( $payload ) ) {
			return $payload;
		}
		list( $content, $summary ) = $payload;

		$customer = sanitize_text_field( $in['customer'] ?? '' );
		$note     = sanitize_textarea_field( $in['note'] ?? '' );
		$px       = min( 4000, max( 200, absint( $in['px'] ?? $d['px'] ) ) );
		$mm       = min( 500, max( 10, (float) str_replace( ',', '.', $in['mm'] ?? $d['mm'] ) ) );
		$fg       = sanitize_hex_color( $in['fg'] ?? '' );
		$bg       = sanitize_hex_color( $in['bg'] ?? '' );
		$fg       = $fg ? strtolower( $fg ) : $d['fg'];
		$bg       = $bg ? strtolower( $bg ) : $d['bg'];
		$ecl      = in_array( $in['ecl'] ?? '', array( 'L', 'M', 'Q', 'H' ), true ) ? $in['ecl'] : $d['ecl'];

		$l_fg = HWQR_Renderer::luminance( $fg );
		$l_bg = HWQR_Renderer::luminance( $bg );
		if ( $l_fg >= $l_bg || ( $l_bg + 0.05 ) / ( $l_fg + 0.05 ) < 3 ) {
			return new WP_Error( 'contrast', 'Màu mã phải đậm hơn rõ rệt so với màu nền, nếu không nhiều điện thoại sẽ không quét được.' );
		}

		try {
			$qr = HWQR_Encoder::encode( $content, $ecl );
		} catch ( InvalidArgumentException $e ) {
			return new WP_Error( 'too_long', $e->getMessage() );
		}

		$title = $customer ? $customer . ' – ' . $summary : $summary;
		$id    = wp_insert_post(
			array(
				'post_type'    => HWQR_CPT,
				'post_status'  => 'publish',
				'post_title'   => wp_html_excerpt( $title, 120, '…' ),
				'post_content' => self::search_blob( $customer, $note, $content ),
				'post_author'  => get_current_user_id(),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}

		$sub = gmdate( 'Y/m' );
		$dir = self::base_dir() . '/' . $sub;
		if ( ! self::ensure_dir( self::base_dir() ) || ! self::ensure_dir( $dir ) ) {
			wp_delete_post( $id, true );
			return new WP_Error( 'dir', 'Không tạo được thư mục lưu file trên host (kiểm tra quyền ghi wp-content/uploads).' );
		}

		$slug = sanitize_title( remove_accents( $customer ? $customer : $type ) );
		$slug = $slug ? substr( $slug, 0, 40 ) : 'qr';
		$name = 'qr-' . $slug . '-' . $id . '-' . strtolower( wp_generate_password( 8, false, false ) );

		$png = HWQR_Renderer::png( $qr, $px, $fg, $bg );
		$pdf = HWQR_Renderer::pdf( $qr, $mm, $fg, $bg, $title );
		// phpcs:disable WordPress.WP.AlternativeFunctions
		$ok = file_put_contents( "$dir/$name.png", $png ) && file_put_contents( "$dir/$name.pdf", $pdf );
		// phpcs:enable
		if ( ! $ok ) {
			wp_delete_post( $id, true );
			return new WP_Error( 'write', 'Không ghi được file PNG/PDF lên host.' );
		}

		update_post_meta( $id, '_hwqr_type', $type );
		update_post_meta( $id, '_hwqr_payload', wp_slash( $content ) );
		update_post_meta( $id, '_hwqr_summary', wp_slash( $summary ) );
		update_post_meta( $id, '_hwqr_customer', wp_slash( $customer ) );
		update_post_meta( $id, '_hwqr_note', wp_slash( $note ) );
		update_post_meta( $id, '_hwqr_png', "$sub/$name.png" );
		update_post_meta( $id, '_hwqr_pdf', "$sub/$name.pdf" );
		update_post_meta(
			$id,
			'_hwqr_opts',
			array(
				'px'      => HWQR_Renderer::png_width( $qr, $px ),
				'mm'      => $mm,
				'fg'      => $fg,
				'bg'      => $bg,
				'ecl'     => $ecl,
				'version' => $qr->version,
			)
		);

		do_action( 'hwqr_created', $id, $content );
		return $id;
	}

	private static function search_blob( $customer, $note, $content ) {
		return wp_slash( trim( $customer . "\n" . $note . "\n" . $content ) );
	}

	/**
	 * Dựng nội dung QR theo loại.
	 *
	 * @return array|WP_Error [nội dung mã hoá, mô tả ngắn]
	 */
	public static function build_payload( $type, array $in ) {
		$t = function ( $k ) use ( $in ) {
			return trim( sanitize_text_field( $in[ $k ] ?? '' ) );
		};
		$phone = function ( $k ) use ( $in ) {
			return preg_replace( '/[^0-9+]/', '', (string) ( $in[ $k ] ?? '' ) );
		};

		switch ( $type ) {
			case 'vcard':
				$name = $t( 'vc_name' );
				if ( '' === $name ) {
					return new WP_Error( 'vc_name', 'Vui lòng nhập họ tên cho danh thiếp.' );
				}
				$esc   = function ( $v ) {
					return str_replace( array( '\\', ';', ',', "\n" ), array( '\\\\', '\;', '\,', '\n' ), $v );
				};
				$lines = array( 'BEGIN:VCARD', 'VERSION:3.0', 'N:' . $esc( $name ) . ';;;;', 'FN:' . $esc( $name ) );
				if ( $t( 'vc_org' ) ) {
					$lines[] = 'ORG:' . $esc( $t( 'vc_org' ) );
				}
				if ( $t( 'vc_title' ) ) {
					$lines[] = 'TITLE:' . $esc( $t( 'vc_title' ) );
				}
				if ( $phone( 'vc_phone' ) ) {
					$lines[] = 'TEL;TYPE=CELL:' . $phone( 'vc_phone' );
				}
				if ( $t( 'vc_email' ) ) {
					if ( ! is_email( $t( 'vc_email' ) ) ) {
						return new WP_Error( 'vc_email', 'Email trong danh thiếp không hợp lệ.' );
					}
					$lines[] = 'EMAIL:' . $t( 'vc_email' );
				}
				if ( $t( 'vc_url' ) ) {
					$lines[] = 'URL:' . esc_url_raw( $t( 'vc_url' ) );
				}
				if ( $t( 'vc_addr' ) ) {
					$lines[] = 'ADR;TYPE=WORK:;;' . $esc( $t( 'vc_addr' ) ) . ';;;;';
				}
				$lines[] = 'END:VCARD';
				return array( implode( "\r\n", $lines ), 'vCard: ' . $name );

			case 'phone':
				$p = $phone( 'phone' );
				if ( strlen( $p ) < 3 ) {
					return new WP_Error( 'phone', 'Vui lòng nhập số điện thoại.' );
				}
				return array( 'tel:' . $p, 'Gọi: ' . $p );

			case 'sms':
				$p = $phone( 'phone' );
				if ( strlen( $p ) < 3 ) {
					return new WP_Error( 'phone', 'Vui lòng nhập số điện thoại nhận SMS.' );
				}
				$msg = sanitize_textarea_field( $in['sms_body'] ?? '' );
				return array( 'SMSTO:' . $p . ':' . $msg, 'SMS: ' . $p );

			case 'email':
				$to = $t( 'email' );
				if ( ! is_email( $to ) ) {
					return new WP_Error( 'email', 'Địa chỉ email không hợp lệ.' );
				}
				$q = array();
				if ( $t( 'email_subject' ) ) {
					$q[] = 'subject=' . rawurlencode( $t( 'email_subject' ) );
				}
				$body = sanitize_textarea_field( $in['email_body'] ?? '' );
				if ( '' !== $body ) {
					$q[] = 'body=' . rawurlencode( $body );
				}
				return array( 'mailto:' . $to . ( $q ? '?' . implode( '&', $q ) : '' ), 'Email: ' . $to );

			case 'zalo':
				$p = preg_replace( '/^\+?84/', '0', $phone( 'phone' ) );
				if ( strlen( $p ) < 9 ) {
					return new WP_Error( 'phone', 'Vui lòng nhập số điện thoại Zalo.' );
				}
				return array( 'https://zalo.me/' . $p, 'Zalo: ' . $p );

			default:
				$text = trim( str_replace( "\r\n", "\n", (string) ( $in['text'] ?? '' ) ) );
				$text = wp_check_invalid_utf8( $text );
				if ( '' === $text ) {
					return new WP_Error( 'text', 'Vui lòng nhập link hoặc nội dung.' );
				}
				if ( strlen( $text ) > 2900 ) {
					return new WP_Error( 'text', 'Nội dung quá dài (tối đa khoảng 2.000 ký tự).' );
				}
				return array( $text, wp_html_excerpt( preg_replace( '/\s+/', ' ', $text ), 80, '…' ) );
		}
	}

	private static function user_can_manage( $id ) {
		$post = get_post( $id );
		if ( ! $post || HWQR_CPT !== $post->post_type ) {
			return false;
		}
		return (int) $post->post_author === get_current_user_id() || current_user_can( self::manager_capability() );
	}

	/* =====================================================================
	 * Giao diện người dùng
	 * ===================================================================== */

	public static function register_assets() {
		wp_register_style( 'hwqr', HWQR_URL . 'assets/hwqr.css', array(), HWQR_VERSION );
		wp_register_script( 'hwqr', HWQR_URL . 'assets/hwqr.js', array(), HWQR_VERSION, true );
	}

	public static function admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( false !== strpos( (string) $hook, 'hwqr-create' ) || ( $screen && HWQR_CPT === $screen->post_type ) ) {
			self::register_assets();
			wp_enqueue_style( 'hwqr' );
			wp_enqueue_script( 'hwqr' );
		}
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'history' => 'yes' ), $atts, 'hw_qr_generator' );
		wp_enqueue_style( 'hwqr' );
		wp_enqueue_script( 'hwqr' );

		if ( ! is_user_logged_in() ) {
			return '<div class="hwqr"><div class="hwqr-card hwqr-login"><p>Vui lòng đăng nhập để tạo mã QR.</p><a class="hwqr-btn" href="' . esc_url( wp_login_url( get_permalink() ) ) . '">Đăng nhập</a></div></div>';
		}
		if ( ! current_user_can( self::capability() ) ) {
			return '<div class="hwqr"><div class="hwqr-card"><p>Tài khoản của bạn không có quyền tạo mã QR.</p></div></div>';
		}

		ob_start();
		echo '<div class="hwqr">';
		self::render_result();
		self::render_form();
		if ( 'no' !== $atts['history'] ) {
			self::render_history();
		}
		echo '</div>';
		return ob_get_clean();
	}

	private static function render_result() {
		$id = isset( $_GET['hwqr_id'] ) ? absint( $_GET['hwqr_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $id || ! self::user_can_manage( $id ) ) {
			return;
		}
		$png  = self::file_url( $id, 'png' );
		$pdf  = self::file_url( $id, 'pdf' );
		$opts = (array) get_post_meta( $id, '_hwqr_opts', true );
		?>
		<div class="hwqr-card hwqr-result" id="hwqr-result">
			<div class="hwqr-result__img"><img src="<?php echo esc_url( $png ); ?>" alt="Mã QR" width="220" height="220"></div>
			<div class="hwqr-result__info">
				<p class="hwqr-success">Đã tạo và lưu mã QR.</p>
				<?php self::render_details( $id ); ?>
				<p class="hwqr-muted">PNG <?php echo (int) ( $opts['px'] ?? 0 ); ?>px (300 DPI) · PDF <?php echo esc_html( (float) ( $opts['mm'] ?? 0 ) ); ?>×<?php echo esc_html( (float) ( $opts['mm'] ?? 0 ) ); ?>mm vector</p>
				<p class="hwqr-actions">
					<a class="hwqr-btn" href="<?php echo esc_url( $png ); ?>" download>Tải PNG</a>
					<a class="hwqr-btn hwqr-btn--ghost" href="<?php echo esc_url( $pdf ); ?>" download>Tải PDF (in)</a>
				</p>
			</div>
		</div>
		<?php
	}

	private static function render_details( $id ) {
		$types    = self::types();
		$type     = get_post_meta( $id, '_hwqr_type', true );
		$customer = get_post_meta( $id, '_hwqr_customer', true );
		$note     = get_post_meta( $id, '_hwqr_note', true );
		$author   = get_userdata( (int) get_post_field( 'post_author', $id ) );
		?>
		<table class="hwqr-details">
			<tr><th>Khách hàng</th><td><?php echo esc_html( $customer ? $customer : '—' ); ?></td></tr>
			<tr><th>Loại</th><td><?php echo esc_html( $types[ $type ] ?? $type ); ?></td></tr>
			<tr><th>Nội dung</th><td><code class="hwqr-payload"><?php echo esc_html( get_post_meta( $id, '_hwqr_payload', true ) ); ?></code></td></tr>
			<tr><th>Ghi chú</th><td><?php echo nl2br( esc_html( $note ? $note : '—' ) ); ?></td></tr>
			<tr><th>Người tạo</th><td><?php echo esc_html( $author ? $author->display_name : '—' ); ?> · <?php echo esc_html( get_the_date( 'd/m/Y H:i', $id ) ); ?></td></tr>
		</table>
		<?php
	}

	public static function render_form() {
		$d    = self::defaults();
		$old  = ( self::$errors && isset( $_POST['hwqr'] ) && is_array( $_POST['hwqr'] ) ) ? wp_unslash( $_POST['hwqr'] ) : array(); // phpcs:ignore
		$v    = function ( $k, $def = '' ) use ( $old ) {
			return isset( $old[ $k ] ) ? (string) $old[ $k ] : (string) $def;
		};
		$type = isset( self::types()[ $v( 'type' ) ] ) ? $v( 'type' ) : $d['type'];
		?>
		<form class="hwqr-card hwqr-form" method="post" action="">
			<h3 class="hwqr-title">Tạo mã QR</h3>
			<?php if ( self::$errors ) : ?>
				<div class="hwqr-error"><?php echo implode( '<br>', array_map( 'esc_html', self::$errors ) ); ?></div>
			<?php endif; ?>
			<?php wp_nonce_field( 'hwqr_create', 'hwqr_create_nonce' ); ?>

			<div class="hwqr-types" role="radiogroup" aria-label="Loại mã QR">
				<?php foreach ( self::types() as $key => $label ) : ?>
					<label class="hwqr-type"><input type="radio" name="hwqr[type]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $type, $key ); ?>><span><?php echo esc_html( $label ); ?></span></label>
				<?php endforeach; ?>
			</div>

			<div class="hwqr-group" data-types="text">
				<label>Link hoặc nội dung <span class="req">*</span>
					<textarea name="hwqr[text]" rows="3" placeholder="https://..."><?php echo esc_textarea( $v( 'text' ) ); ?></textarea></label>
			</div>

			<div class="hwqr-group hwqr-grid" data-types="vcard">
				<label>Họ tên <span class="req">*</span><input type="text" name="hwqr[vc_name]" value="<?php echo esc_attr( $v( 'vc_name' ) ); ?>"></label>
				<label>Số điện thoại<input type="tel" name="hwqr[vc_phone]" value="<?php echo esc_attr( $v( 'vc_phone' ) ); ?>"></label>
				<label>Công ty<input type="text" name="hwqr[vc_org]" value="<?php echo esc_attr( $v( 'vc_org' ) ); ?>"></label>
				<label>Chức vụ<input type="text" name="hwqr[vc_title]" value="<?php echo esc_attr( $v( 'vc_title' ) ); ?>"></label>
				<label>Email<input type="email" name="hwqr[vc_email]" value="<?php echo esc_attr( $v( 'vc_email' ) ); ?>"></label>
				<label>Website<input type="url" name="hwqr[vc_url]" value="<?php echo esc_attr( $v( 'vc_url' ) ); ?>"></label>
				<label class="hwqr-full">Địa chỉ<input type="text" name="hwqr[vc_addr]" value="<?php echo esc_attr( $v( 'vc_addr' ) ); ?>"></label>
			</div>

			<div class="hwqr-group" data-types="phone sms zalo">
				<label>Số điện thoại <span class="req">*</span><input type="tel" name="hwqr[phone]" value="<?php echo esc_attr( $v( 'phone' ) ); ?>" placeholder="0901 234 567"></label>
			</div>
			<div class="hwqr-group" data-types="sms">
				<label>Nội dung tin nhắn<textarea name="hwqr[sms_body]" rows="2"><?php echo esc_textarea( $v( 'sms_body' ) ); ?></textarea></label>
			</div>

			<div class="hwqr-group" data-types="email">
				<label>Email nhận <span class="req">*</span><input type="email" name="hwqr[email]" value="<?php echo esc_attr( $v( 'email' ) ); ?>"></label>
				<label>Tiêu đề<input type="text" name="hwqr[email_subject]" value="<?php echo esc_attr( $v( 'email_subject' ) ); ?>"></label>
				<label>Nội dung<textarea name="hwqr[email_body]" rows="2"><?php echo esc_textarea( $v( 'email_body' ) ); ?></textarea></label>
			</div>

			<fieldset class="hwqr-fieldset">
				<legend>Thông tin lưu trữ</legend>
				<div class="hwqr-grid">
					<label>Tên khách hàng<input type="text" name="hwqr[customer]" value="<?php echo esc_attr( $v( 'customer' ) ); ?>" placeholder="VD: Công ty ABC"></label>
					<label>Ghi chú / mã đơn<input type="text" name="hwqr[note]" value="<?php echo esc_attr( $v( 'note' ) ); ?>" placeholder="VD: ĐH-1024, in standee"></label>
				</div>
			</fieldset>

			<details class="hwqr-fieldset hwqr-advanced"<?php echo $old ? ' open' : ''; ?>>
				<summary>Tuỳ chỉnh kích thước &amp; màu</summary>
				<div class="hwqr-grid hwqr-grid--4">
					<label>PNG (px)<input type="number" name="hwqr[px]" min="200" max="4000" step="50" value="<?php echo esc_attr( $v( 'px', $d['px'] ) ); ?>"></label>
					<label>PDF in (mm)<input type="number" name="hwqr[mm]" min="10" max="500" step="1" value="<?php echo esc_attr( $v( 'mm', $d['mm'] ) ); ?>"></label>
					<label>Màu mã<input type="color" name="hwqr[fg]" value="<?php echo esc_attr( $v( 'fg', $d['fg'] ) ); ?>"></label>
					<label>Màu nền<input type="color" name="hwqr[bg]" value="<?php echo esc_attr( $v( 'bg', $d['bg'] ) ); ?>"></label>
					<label class="hwqr-full">Mức sửa lỗi
						<select name="hwqr[ecl]">
							<?php
							$ecls = array(
								'L' => 'L – 7% (mã thưa nhất)',
								'M' => 'M – 15% (khuyên dùng)',
								'Q' => 'Q – 25%',
								'H' => 'H – 30% (in ngoài trời, dễ trầy xước)',
							);
							foreach ( $ecls as $k => $label ) {
								printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $v( 'ecl', $d['ecl'] ), $k, false ), esc_html( $label ) );
							}
							?>
						</select>
					</label>
				</div>
				<p class="hwqr-muted">Kích thước PDF đã gồm viền trắng an toàn. Nên in tối thiểu 20mm; khoảng cách quét ≈ 10 × cạnh mã.</p>
			</details>

			<p><button type="submit" class="hwqr-btn hwqr-btn--lg">Tạo &amp; lưu mã QR</button></p>
		</form>
		<?php
	}

	private static function render_history() {
		$search = isset( $_GET['hwqr_s'] ) ? sanitize_text_field( wp_unslash( $_GET['hwqr_s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$paged  = isset( $_GET['hwqr_p'] ) ? max( 1, absint( $_GET['hwqr_p'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
		$all    = current_user_can( self::manager_capability() );
		$args   = array(
			'post_type'      => HWQR_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'paged'          => $paged,
			's'              => $search,
		);
		if ( ! $all ) {
			$args['author'] = get_current_user_id();
		}
		$q     = new WP_Query( $args );
		$base  = remove_query_arg( array( 'hwqr_s', 'hwqr_p', 'hwqr_id', 'hwqr_delete', '_wpnonce' ) );
		?>
		<div class="hwqr-card hwqr-history" id="hwqr-history">
			<div class="hwqr-history__head">
				<h3 class="hwqr-title"><?php echo $all ? 'Tất cả mã QR đã tạo' : 'Mã QR của tôi'; ?></h3>
				<form method="get" action="<?php echo esc_url( $base ); ?>#hwqr-history" class="hwqr-search">
					<?php
					// Giữ lại query string sẵn có (VD: ?page_id=).
					foreach ( (array) wp_parse_args( (string) wp_parse_url( $base, PHP_URL_QUERY ) ) as $k => $val ) {
						if ( is_scalar( $val ) ) {
							printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $k ), esc_attr( $val ) );
						}
					}
					?>
					<input type="search" name="hwqr_s" value="<?php echo esc_attr( $search ); ?>" placeholder="Tìm tên khách, mã đơn, nội dung…">
					<button type="submit" class="hwqr-btn hwqr-btn--ghost">Tìm</button>
				</form>
			</div>
			<?php if ( ! $q->have_posts() ) : ?>
				<p class="hwqr-muted"><?php echo $search ? 'Không tìm thấy mã QR phù hợp.' : 'Chưa có mã QR nào.'; ?></p>
			<?php else : ?>
				<div class="hwqr-table-wrap"><table class="hwqr-table">
					<thead><tr><th>QR</th><th>Khách hàng / Nội dung</th><th>Ghi chú</th><th>Người tạo</th><th>Ngày</th><th></th></tr></thead>
					<tbody>
					<?php
					foreach ( $q->posts as $p ) :
						$author = get_userdata( (int) $p->post_author );
						$del    = wp_nonce_url( add_query_arg( 'hwqr_delete', $p->ID, $base ), 'hwqr_delete_' . $p->ID );
						?>
						<tr>
							<td><a href="<?php echo esc_url( add_query_arg( 'hwqr_id', $p->ID, $base ) ); ?>#hwqr-result"><img src="<?php echo esc_url( self::file_url( $p->ID, 'png' ) ); ?>" alt="" width="48" height="48" loading="lazy"></a></td>
							<td><strong><?php echo esc_html( get_post_meta( $p->ID, '_hwqr_customer', true ) ? get_post_meta( $p->ID, '_hwqr_customer', true ) : '—' ); ?></strong><br><span class="hwqr-muted"><?php echo esc_html( get_post_meta( $p->ID, '_hwqr_summary', true ) ); ?></span></td>
							<td><?php echo esc_html( get_post_meta( $p->ID, '_hwqr_note', true ) ); ?></td>
							<td><?php echo esc_html( $author ? $author->display_name : '' ); ?></td>
							<td><?php echo esc_html( get_the_date( 'd/m/Y', $p ) ); ?></td>
							<td class="hwqr-nowrap">
								<a href="<?php echo esc_url( self::file_url( $p->ID, 'png' ) ); ?>" download>PNG</a> ·
								<a href="<?php echo esc_url( self::file_url( $p->ID, 'pdf' ) ); ?>" download>PDF</a> ·
								<a href="<?php echo esc_url( $del ); ?>" class="hwqr-del" onclick="return confirm('Xoá vĩnh viễn mã QR này và file trên host?');">Xoá</a>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table></div>
				<?php
				if ( $q->max_num_pages > 1 ) {
					echo '<div class="hwqr-pages">';
					for ( $i = 1; $i <= $q->max_num_pages; $i++ ) {
						$url = add_query_arg( array( 'hwqr_p' => $i, 'hwqr_s' => $search ? $search : null ), $base ) . '#hwqr-history';
						printf( '<a class="%s" href="%s">%d</a>', $i === $paged ? 'is-current' : '', esc_url( $url ), (int) $i );
					}
					echo '</div>';
				}
			endif;
			?>
		</div>
		<?php
	}

	/* =====================================================================
	 * Quản trị
	 * ===================================================================== */

	public static function admin_menu() {
		add_submenu_page(
			'edit.php?post_type=' . HWQR_CPT,
			'Tạo mã QR',
			'Tạo mã QR',
			'edit_posts',
			'hwqr-create',
			array( __CLASS__, 'admin_page' )
		);
	}

	public static function admin_page() {
		echo '<div class="wrap"><h1>Tạo mã QR</h1><p>Dùng shortcode <code>[hw_qr_generator]</code> để đặt trang tạo QR ngoài frontend (chỉ người đăng nhập dùng được).</p><div class="hwqr hwqr--admin">';
		self::render_result();
		self::render_form();
		echo '</div></div>';
	}

	public static function admin_columns( $cols ) {
		return array(
			'cb'            => $cols['cb'],
			'hwqr_thumb'    => 'QR',
			'title'         => 'Tiêu đề',
			'hwqr_customer' => 'Khách hàng',
			'hwqr_type'     => 'Loại',
			'hwqr_note'     => 'Ghi chú',
			'author'        => 'Người tạo',
			'date'          => 'Ngày tạo',
			'hwqr_files'    => 'File',
		);
	}

	public static function admin_column_content( $col, $id ) {
		switch ( $col ) {
			case 'hwqr_thumb':
				printf( '<img src="%s" width="48" height="48" alt="" loading="lazy" style="display:block">', esc_url( self::file_url( $id, 'png' ) ) );
				break;
			case 'hwqr_customer':
				echo esc_html( get_post_meta( $id, '_hwqr_customer', true ) );
				break;
			case 'hwqr_type':
				$t = get_post_meta( $id, '_hwqr_type', true );
				echo esc_html( self::types()[ $t ] ?? $t );
				break;
			case 'hwqr_note':
				echo esc_html( wp_html_excerpt( get_post_meta( $id, '_hwqr_note', true ), 80, '…' ) );
				break;
			case 'hwqr_files':
				printf( '<a href="%s" download>PNG</a> · <a href="%s" download>PDF</a>', esc_url( self::file_url( $id, 'png' ) ), esc_url( self::file_url( $id, 'pdf' ) ) );
				break;
		}
	}

	public static function row_actions( $actions, $post ) {
		if ( HWQR_CPT === $post->post_type ) {
			unset( $actions['inline hide-if-no-js'], $actions['view'] );
		}
		return $actions;
	}

	public static function add_meta_box() {
		add_meta_box( 'hwqr_box', 'Mã QR', array( __CLASS__, 'meta_box' ), HWQR_CPT, 'normal', 'high' );
	}

	public static function meta_box( $post ) {
		wp_nonce_field( 'hwqr_meta', 'hwqr_meta_nonce' );
		$opts = (array) get_post_meta( $post->ID, '_hwqr_opts', true );
		?>
		<div class="hwqr hwqr--admin"><div class="hwqr-result">
			<div class="hwqr-result__img"><img src="<?php echo esc_url( self::file_url( $post->ID, 'png' ) ); ?>" width="220" height="220" alt=""></div>
			<div class="hwqr-result__info">
				<p><label><strong>Khách hàng</strong><br><input type="text" class="widefat" name="hwqr_customer" value="<?php echo esc_attr( get_post_meta( $post->ID, '_hwqr_customer', true ) ); ?>"></label></p>
				<p><label><strong>Ghi chú / mã đơn</strong><br><textarea class="widefat" rows="2" name="hwqr_note"><?php echo esc_textarea( get_post_meta( $post->ID, '_hwqr_note', true ) ); ?></textarea></label></p>
				<p><strong>Nội dung mã hoá</strong> (không sửa được – muốn đổi hãy tạo mã mới):<br><code class="hwqr-payload"><?php echo esc_html( get_post_meta( $post->ID, '_hwqr_payload', true ) ); ?></code></p>
				<p class="hwqr-muted">Version <?php echo (int) ( $opts['version'] ?? 0 ); ?> · Sửa lỗi <?php echo esc_html( $opts['ecl'] ?? '' ); ?> · PNG <?php echo (int) ( $opts['px'] ?? 0 ); ?>px · PDF <?php echo esc_html( (float) ( $opts['mm'] ?? 0 ) ); ?>mm</p>
				<p class="hwqr-actions">
					<a class="button button-primary" href="<?php echo esc_url( self::file_url( $post->ID, 'png' ) ); ?>" download>Tải PNG</a>
					<a class="button" href="<?php echo esc_url( self::file_url( $post->ID, 'pdf' ) ); ?>" download>Tải PDF</a>
				</p>
			</div>
		</div></div>
		<?php
	}

	private static function meta_nonce_ok() {
		return isset( $_POST['hwqr_meta_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['hwqr_meta_nonce'] ), 'hwqr_meta' );
	}

	/** Cập nhật nội dung tìm kiếm khi sửa khách hàng/ghi chú trong admin. */
	public static function filter_post_data( $data, $postarr ) {
		if ( HWQR_CPT !== $data['post_type'] || empty( $postarr['ID'] ) || ! self::meta_nonce_ok() ) {
			return $data;
		}
		$customer             = sanitize_text_field( wp_unslash( $_POST['hwqr_customer'] ?? '' ) );
		$note                 = sanitize_textarea_field( wp_unslash( $_POST['hwqr_note'] ?? '' ) );
		$data['post_content'] = self::search_blob( $customer, $note, get_post_meta( $postarr['ID'], '_hwqr_payload', true ) );
		return $data;
	}

	public static function save_meta( $post_id, $post ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! self::meta_nonce_ok() || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_hwqr_customer', wp_slash( sanitize_text_field( wp_unslash( $_POST['hwqr_customer'] ?? '' ) ) ) );
		update_post_meta( $post_id, '_hwqr_note', wp_slash( sanitize_textarea_field( wp_unslash( $_POST['hwqr_note'] ?? '' ) ) ) );
	}
}
