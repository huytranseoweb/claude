<?php
/**
 * Fatsome Hòa Bình - functions
 */
defined( 'ABSPATH' ) || exit;

define( 'FHB_VER', '1.0.1' );
define( 'FHB_DIR', get_template_directory() );
define( 'FHB_URI', get_template_directory_uri() );

require FHB_DIR . '/inc/helpers.php';
require FHB_DIR . '/inc/acf-fields.php';
require FHB_DIR . '/inc/woocommerce.php';
require FHB_DIR . '/inc/demo-import.php';
require FHB_DIR . '/inc/menu.php';
require FHB_DIR . '/inc/filters.php';
require FHB_DIR . '/inc/single.php';
require FHB_DIR . '/inc/pages.php';
require FHB_DIR . '/inc/footer-settings.php';
require FHB_DIR . '/inc/header-settings.php';
require FHB_DIR . '/inc/catalog/schema.php';
require FHB_DIR . '/inc/catalog/specs.php';
require FHB_DIR . '/inc/catalog/importer.php';
require FHB_DIR . '/inc/blog.php';

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'fatsomehoabinh', FHB_DIR . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'height' => 90, 'width' => 260, 'flex-width' => true, 'flex-height' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 400,
		'single_image_width'    => 800,
		'product_grid'          => array( 'default_columns' => 5, 'default_rows' => 4 ),
	) );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-zoom' );

	register_nav_menus( array(
		'primary'   => 'Menu chính (trái)',
		'secondary' => 'Menu phụ (phải)',
		'footer_1'  => 'Footer cột 1',
		'footer_2'  => 'Footer cột 2',
		'footer_3'  => 'Footer cột 3',
		'footer_4'  => 'Footer cột 4 (dạng tiêu đề)',
		'blog'      => 'Menu Cẩm nang',
	) );
	add_image_size( 'fhb-card', 400, 400, true );
	add_image_size( 'fhb-blog', 640, 420, true );
} );

add_action( 'widgets_init', function () {
	register_sidebar( array(
		'name'          => 'Sidebar bài viết',
		'id'            => 'blog',
		'before_widget' => '<div class="widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h3 class="widget-title">',
		'after_title'   => '</h3>',
	) );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'fhb-font', 'https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap', array(), null );
	wp_enqueue_style( 'fhb-main', FHB_URI . '/assets/css/main.css', array(), filemtime( FHB_DIR . '/assets/css/main.css' ) );
	wp_enqueue_script( 'fhb-main', FHB_URI . '/assets/js/main.js', array(), filemtime( FHB_DIR . '/assets/js/main.js' ), true );
	wp_localize_script( 'fhb-main', 'FHB', array( 'ajax' => admin_url( 'admin-ajax.php' ) ) );
	if ( function_exists( 'is_woocommerce' ) ) {
		wp_enqueue_script( 'wc-cart-fragments' );
	}
} );

// Không dùng block editor cho trang chủ (nhập liệu bằng ACF).
add_filter( 'use_block_editor_for_post', function ( $use, $post ) {
	if ( $post && (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
		return false;
	}
	return $use;
}, 10, 2 );
add_action( 'admin_init', function () {
	$id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
	if ( $id && $id === (int) get_option( 'page_on_front' ) ) {
		remove_post_type_support( 'page', 'editor' );
	}
} );

add_filter( 'excerpt_length', function () { return 28; } );
add_filter( 'excerpt_more', function () { return '…'; } );

// Contact Form 7: không tự chèn <p>/<br> để layout form gọn.
add_filter( 'wpcf7_autop_or_not', '__return_false' );
