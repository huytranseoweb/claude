<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="container page-wrap center notfound">
	<h1>404</h1>
	<p>Trang bạn tìm không tồn tại hoặc đã được di chuyển.</p>
	<a class="btn btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">Về trang chủ</a>
</div>
<?php
get_footer();
