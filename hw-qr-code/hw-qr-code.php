<?php
/**
 * Plugin Name: HW QR Code
 * Description: Trang tạo mã QR cho người dùng đã đăng nhập (link, văn bản, vCard, SĐT, Email, SMS, Zalo). Xuất PNG + PDF để in, tự lưu trên host kèm tên khách, ghi chú, người tạo – tìm lại dễ dàng. Shortcode: [hw_qr_generator]
 * Version:     1.0.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author:      Huy Tran
 * License:     GPL-2.0-or-later
 * Text Domain: hw-qr-code
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HWQR_VERSION', '1.0.0' );
define( 'HWQR_FILE', __FILE__ );
define( 'HWQR_DIR', plugin_dir_path( __FILE__ ) );
define( 'HWQR_URL', plugin_dir_url( __FILE__ ) );
define( 'HWQR_CPT', 'hwqr_code' );

require_once HWQR_DIR . 'includes/class-hwqr-encoder.php';
require_once HWQR_DIR . 'includes/class-hwqr-renderer.php';
require_once HWQR_DIR . 'includes/class-hwqr-plugin.php';

HWQR_Plugin::init();
register_activation_hook( __FILE__, array( 'HWQR_Plugin', 'activate' ) );
