<?php defined( 'ABSPATH' ) || exit; ?>
</main>

<footer class="site-footer">
	<div class="footer-top">
		<div class="container footer-top__grid">
			<div class="footer-feedback">
				<h3><?php echo esc_html( fhb_opt( 'feedback_title', get_bloginfo( 'name' ) . ' luôn lắng nghe bạn!' ) ); ?></h3>
				<p><?php echo esc_html( fhb_opt( 'feedback_desc', 'Chúng tôi trân trọng mọi ý kiến đóng góp từ Quý khách để không ngừng hoàn thiện sản phẩm và dịch vụ.' ) ); ?></p>
				<a href="#" class="btn btn-white" data-modal="modal-feedback">Đóng góp ý kiến <?php echo fhb_icon( 'chev-r', 16 ); ?></a>
			</div>
			<div class="footer-contact">
				<div class="fc-item"><?php echo fhb_icon( 'phone', 30 ); ?><div><small>Số điện thoại</small><a href="<?php echo esc_attr( fhb_tel( fhb_opt( 'hotline', '' ) ) ); ?>"><b><?php echo esc_html( fhb_opt( 'hotline', '' ) ); ?></b></a><span><?php echo esc_html( fhb_opt( 'hotline_time', '' ) ); ?></span></div></div>
				<div class="fc-item"><?php echo fhb_icon( 'pin', 30 ); ?><div><small>Địa chỉ</small><b><?php echo esc_html( fhb_opt( 'address', '' ) ); ?></b><span><?php echo esc_html( fhb_opt( 'address_time', '' ) ); ?></span></div></div>
			</div>
			<div class="footer-social">
				<?php
				$zalo = fhb_opt( 'zalo' );
				$soc  = array(
					'zalo'      => $zalo ? ( preg_match( '/^https?:/', $zalo ) ? $zalo : 'https://zalo.me/' . preg_replace( '/\D/', '', $zalo ) ) : '',
					'facebook'  => fhb_opt( 'facebook' ),
					'youtube'   => fhb_opt( 'youtube' ),
					'tiktok'    => fhb_opt( 'tiktok' ),
					'instagram' => fhb_opt( 'instagram' ),
				);
				foreach ( $soc as $k => $u ) {
					if ( $u ) {
						echo '<a href="' . esc_url( $u ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( ucfirst( $k ) ) . '">' . ( 'zalo' === $k ? '<span class="zalo-txt">Zalo</span>' : fhb_icon( $k, 26 ) ) . '</a>';
					}
				}
				?>
			</div>
		</div>
	</div>
	<div class="container footer-menus">
		<?php for ( $i = 1; $i <= 4; $i++ ) :
			$loc = 'footer_' . $i;
			if ( ! has_nav_menu( $loc ) ) { continue; }
			$locs = get_nav_menu_locations();
			$m    = wp_get_nav_menu_object( $locs[ $loc ] );
			?>
			<div class="footer-col">
				<?php if ( 4 !== $i ) : ?><h4><?php echo esc_html( $m ? $m->name : '' ); ?></h4><?php endif; ?>
				<?php wp_nav_menu( array( 'theme_location' => $loc, 'container' => false, 'menu_class' => 'footer-menu' . ( 4 === $i ? ' footer-menu--heads' : '' ), 'depth' => 1 ) ); ?>
			</div>
		<?php endfor; ?>
	</div>
	<div class="container footer-bottom">
		<div class="footer-copy"><?php echo wp_kses_post( nl2br( fhb_opt( 'company_info', '© ' . date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ) ) ); ?></div>
		<?php $cert = fhb_opt( 'cert_image' ); if ( $cert ) : ?>
			<a class="footer-cert" href="<?php echo esc_url( fhb_opt( 'cert_link', '#' ) ); ?>" target="_blank" rel="noopener"><?php echo fhb_img( $cert, 'medium', 'Chứng nhận' ); ?></a>
		<?php endif; ?>
	</div>
</footer>

<nav class="mbar" aria-label="Thanh công cụ">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo fhb_icon( 'building', 22 ); ?><span>Trang chủ</span></a>
	<?php $xk = get_term_by( 'slug', 'gach-xa-kho', 'product_cat' ); ?>
	<a href="<?php echo esc_url( $xk ? get_term_link( $xk ) : home_url( '/' ) ); ?>" class="mbar__hot"><?php echo fhb_icon( 'fire', 22 ); ?><span>Gạch xả kho</span></a>
	<a href="#" class="mbar__main" data-modal="modal-showroom"><span class="mbar__circle"><?php echo fhb_icon( 'building', 22 ); ?></span><span>Ghé showroom</span></a>
	<a href="<?php echo esc_attr( fhb_tel( fhb_opt( 'hotline', '' ) ) ); ?>" class="mbar__call"><?php echo fhb_icon( 'phone', 22 ); ?><span>Gọi ngay</span></a>
	<?php if ( fhb_opt( 'zalo' ) ) : ?><a href="<?php echo esc_url( preg_match( '/^https?:/', fhb_opt( 'zalo' ) ) ? fhb_opt( 'zalo' ) : 'https://zalo.me/' . preg_replace( '/\D/', '', fhb_opt( 'zalo' ) ) ); ?>" target="_blank" rel="noopener" class="mbar__zalo"><span class="zalo-txt">Zalo</span><span>Chat Zalo</span></a><?php endif; ?>
</nav>

<div class="lightbox" data-lightbox-box hidden><button type="button" class="lightbox__x" data-lightbox-close aria-label="Đóng">×</button><button type="button" class="lightbox__nav prev" data-lightbox-prev aria-label="Ảnh trước">‹</button><img alt=""><button type="button" class="lightbox__nav next" data-lightbox-next aria-label="Ảnh sau">›</button></div>

<div class="float-cta">
	<a href="#" class="float-cta__showroom" data-modal="modal-showroom"><?php echo fhb_icon( 'building', 22 ); ?><span>Đăng ký<br>ghé showroom</span></a>
	<?php if ( $zalo ) : ?><a class="float-cta__zalo" href="<?php echo esc_url( $soc['zalo'] ); ?>" target="_blank" rel="noopener" aria-label="Chat Zalo">Zalo</a><?php endif; ?>
	<a class="float-cta__phone" href="<?php echo esc_attr( fhb_tel( fhb_opt( 'hotline', '' ) ) ); ?>" aria-label="Gọi hotline"><?php echo fhb_icon( 'phone', 24 ); ?></a>
	<a class="float-cta__top" href="#top" aria-label="Lên đầu trang"><?php echo fhb_icon( 'chev-l', 20 ); ?></a>
</div>

<?php
fhb_modal( 'modal-showroom', 'Đăng ký ghé showroom', fhb_cf7( 'form_showroom' ), 'Để lại thông tin, chuyên viên sẽ liên hệ xác nhận lịch hẹn và chuẩn bị mẫu theo nhu cầu của bạn.' );
fhb_modal( 'modal-feedback', 'Đóng góp ý kiến', fhb_cf7( 'form_feedback' ), 'Mọi góp ý của bạn đều được ban quản lý đọc và phản hồi.' );
fhb_modal( 'modal-quote', 'Nhận báo giá riêng', fhb_cf7( 'form_quote' ), 'Gửi nhu cầu, chúng tôi báo giá tốt nhất trong 30 phút (giờ hành chính).' );
wp_footer();
?>
</body>
</html>
