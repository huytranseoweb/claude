<?php defined( 'ABSPATH' ) || exit; ?>
<aside class="sidebar">
	<?php if ( is_active_sidebar( 'blog' ) ) : dynamic_sidebar( 'blog' ); else : ?>
		<div class="widget">
			<h3 class="widget-title">Bài viết mới</h3>
			<ul class="side-posts">
				<?php foreach ( get_posts( array( 'numberposts' => 6 ) ) as $p ) : ?>
					<li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo get_the_post_thumbnail( $p, 'thumbnail' ); ?><span><?php echo esc_html( get_the_title( $p ) ); ?></span></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<div class="widget widget-cta">
			<h3 class="widget-title">Cần tư vấn?</h3>
			<p>Gọi ngay <a href="<?php echo esc_attr( fhb_tel( fhb_opt( 'hotline', '' ) ) ); ?>"><b><?php echo esc_html( fhb_opt( 'hotline', '' ) ); ?></b></a> hoặc để lại thông tin để nhận báo giá.</p>
			<a href="#" class="btn btn-primary btn-block" data-modal="modal-quote">Nhận báo giá</a>
		</div>
	<?php endif; ?>
</aside>
