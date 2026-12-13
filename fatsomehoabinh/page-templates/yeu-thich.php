<?php
/**
 * Template Name: Trang yêu thích
 * Danh sách sản phẩm khách đã bấm ♡ (lưu trên trình duyệt, không cần đăng nhập).
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="container page-wrap">
	<h1 class="entry-title"><?php the_title(); ?></h1>
	<div class="grid grid--5" data-wishlist-grid></div>
	<div class="empty wish-empty" data-wishlist-empty hidden>
		<?php echo fhb_icon( 'heart', 48 ); ?>
		<p>Bạn chưa có sản phẩm yêu thích nào. Bấm biểu tượng ♡ trên sản phẩm để lưu lại.</p>
		<a class="btn btn-primary" href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>">Khám phá sản phẩm</a>
	</div>
</div>
<?php
get_footer();
