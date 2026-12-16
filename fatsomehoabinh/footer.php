<?php defined( 'ABSPATH' ) || exit; ?>
</main>

<?php
$zalo = fhb_opt( 'zalo' );
$soc  = array( 'zalo' => $zalo ? ( preg_match( '/^https?:/', $zalo ) ? $zalo : 'https://zalo.me/' . preg_replace( '/\D/', '', $zalo ) ) : '' );
fhb_render_footer();
?>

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
