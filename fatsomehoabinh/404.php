<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="notfound-page">
	<div class="container center notfound">
		<?php if ( has_custom_logo() ) { the_custom_logo(); } ?>
		<h1>404</h1>
		<h2>Ôi, có vẻ như trang này đang đi vắng rồi!</h2>
		<p>Đừng lo lắng, có thể nội dung đã được cập nhật hoặc chuyển sang nhà mới.<br>Hãy quay lại trang chủ để khám phá tiếp nhé.</p>
		<div class="notfound__btns">
			<a class="btn btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">Về trang chủ</a>
			<a class="btn btn-outline" href="<?php echo esc_url( fhb_showroom_url() ); ?>">Ghé showroom</a>
		</div>
	</div>
</div>
<?php
get_footer();
