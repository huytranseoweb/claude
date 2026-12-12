<?php
/**
 * Template Name: Trang lắp đặt
 * Nội dung nhập ở các trường ACF "Trang lắp đặt". Phần "Công trình thực tế" lấy từ trình soạn thảo (chèn khối Thư viện ảnh).
 */
defined( 'ABSPATH' ) || exit;
get_header();
$f = function ( $k, $d = '' ) {
	$v = function_exists( 'get_field' ) ? get_field( $k ) : get_post_meta( get_the_ID(), $k, true );
	return ( null === $v || '' === $v || false === $v ) ? $d : $v;
};
$lines = function ( $txt ) {
	$o = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $txt ) as $l ) {
		if ( '' !== trim( $l ) ) {
			$o[] = array_map( 'trim', explode( '|', $l ) );
		}
	}
	return $o;
};
// Nhóm theo dòng "# Tên nhóm".
$sections = function ( $txt ) use ( $lines ) {
	$out = array();
	$cur = '';
	foreach ( $lines( $txt ) as $l ) {
		if ( 0 === strpos( $l[0], '#' ) ) {
			$cur         = trim( ltrim( $l[0], '#' ) );
			$out[ $cur ] = array();
		} elseif ( $cur ) {
			$out[ $cur ][] = $l;
		}
	}
	return $out;
};
$hero_img = $f( 'install_hero_image' );
$prices   = $sections( $f( 'install_prices' ) );
$steps    = $lines( $f( 'install_steps' ) );
$process  = $sections( $f( 'install_process' ) );
$policies = $lines( $f( 'install_policies' ) );
$faqs     = $lines( $f( 'install_faq' ) );
$badge    = array( 'lắp đặt' => 'b-blue', 'tháo dỡ' => 'b-red', 'lắp thay thế' => 'b-orange' );
?>
<div class="install">
	<div class="container"><h1 class="install__title"><?php the_title(); ?></h1></div>

	<section class="install-hero" style="<?php echo $hero_img ? 'background-image:url(' . esc_url( fhb_img_url( $hero_img, 'full' ) ) . ')' : ''; ?>">
		<div class="container install-hero__in">
			<div class="install-hero__text">
				<h2><?php echo esc_html( $f( 'install_hero_title', 'Dịch vụ lắp đặt thiết bị vệ sinh chuyên nghiệp' ) ); ?></h2>
				<p><?php echo nl2br( esc_html( $f( 'install_hero_desc', 'Tận tâm, chuyên nghiệp. Đội ngũ kỹ thuật tay nghề cao, giá cả minh bạch.' ) ) ); ?></p>
				<a class="btn btn-white" href="#bang-gia">Xem bảng giá <?php echo fhb_icon( 'chev-d', 16 ); ?></a>
			</div>
			<div class="install-hero__cards">
				<?php foreach ( $lines( $f( 'install_hero_cards', "award|Thợ giỏi|Có bằng cấp, đào tạo kỹ năng\nshield|Thẩm mỹ an toàn|Lắp đặt đúng kỹ thuật\ntag|Không phí ẩn|Công khai mọi mức phí\nclock|Nhanh, đúng hẹn|Triển khai đúng lịch" ) ) as $c ) : ?>
					<div class="install-hero__card"><?php echo fhb_icon( $c[0], 40 ); ?><b><?php echo esc_html( isset( $c[1] ) ? $c[1] : '' ); ?></b><span><?php echo esc_html( isset( $c[2] ) ? $c[2] : '' ); ?></span></div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<?php if ( $prices ) : ?>
		<section class="container" id="bang-gia">
			<div class="install-box tabs-lite" data-tabs-lite>
				<h2 class="install-h2">Bảng giá dịch vụ lắp đặt</h2>
				<p class="install-sub"><?php echo esc_html( $f( 'install_price_note_short', '(*) Giá chưa bao gồm vật tư phát sinh' ) ); ?></p>
				<div class="chip-tabs">
					<?php $i = 0; foreach ( $prices as $name => $rows ) : ?>
						<button type="button" class="chip<?php echo 0 === $i ? ' is-active' : ''; ?>" data-tab-lite="pt-<?php echo (int) $i++; ?>"><?php echo esc_html( $name ); ?></button>
					<?php endforeach; ?>
				</div>
				<?php $i = 0; foreach ( $prices as $name => $rows ) : ?>
					<div class="price-table<?php echo 0 === $i ? ' is-active' : ''; ?>" id="pt-<?php echo (int) $i++; ?>">
						<div class="price-table__row price-table__head"><span>Hạng mục</span><span>Dịch vụ</span><span>Đơn giá</span></div>
						<?php foreach ( $rows as $r ) :
							$svc = isset( $r[1] ) ? $r[1] : '';
							$bc  = isset( $badge[ mb_strtolower( $svc ) ] ) ? $badge[ mb_strtolower( $svc ) ] : 'b-blue';
							?>
							<div class="price-table__row"><span><?php echo esc_html( $r[0] ); ?></span><span><em class="<?php echo esc_attr( $bc ); ?>"><?php echo esc_html( $svc ); ?></em></span><span><b><?php echo esc_html( isset( $r[2] ) ? $r[2] : '' ); ?></b></span></div>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
				<?php if ( $f( 'install_price_note' ) ) : ?><div class="note-warn">⚠ <b>Lưu ý:</b> <?php echo esc_html( $f( 'install_price_note' ) ); ?></div><?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $steps ) : ?>
		<section class="install-steps">
			<div class="container">
				<h2 class="install-h2">Quy trình đặt lịch lắp đặt</h2>
				<div class="steps">
					<?php foreach ( $steps as $n => $s ) : ?>
						<div class="step"><span class="step__no"><?php echo (int) $n + 1; ?></span><b><?php echo esc_html( $s[0] ); ?></b><p><?php echo esc_html( isset( $s[1] ) ? $s[1] : '' ); ?></p></div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $process ) : ?>
		<section class="container install-process tabs-lite" data-tabs-lite>
			<h2 class="install-h2">Quy trình lắp đặt</h2>
			<div class="chip-tabs">
				<?php $i = 0; foreach ( $process as $name => $rows ) : ?>
					<button type="button" class="chip<?php echo 0 === $i ? ' is-active' : ''; ?>" data-tab-lite="pr-<?php echo (int) $i++; ?>"><?php echo esc_html( $name ); ?></button>
				<?php endforeach; ?>
			</div>
			<?php $i = 0; foreach ( $process as $name => $rows ) : ?>
				<ol class="timeline<?php echo 0 === $i ? ' is-active' : ''; ?>" id="pr-<?php echo (int) $i++; ?>">
					<?php foreach ( $rows as $n => $r ) : ?><li><span><?php echo (int) $n + 1; ?></span><?php echo esc_html( $r[0] ); ?></li><?php endforeach; ?>
				</ol>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>

	<?php if ( trim( get_the_content() ) ) : ?>
		<section class="install-gallery">
			<div class="container">
				<h2 class="install-h2"><?php echo esc_html( $f( 'install_gallery_title', 'Các công trình thực tế' ) ); ?></h2>
				<p class="install-sub"><?php echo esc_html( $f( 'install_gallery_desc', 'Phục vụ nhà phố, chung cư, biệt thự, nhà hàng, khách sạn, tòa nhà văn phòng…' ) ); ?></p>
				<div class="entry-content"><?php the_content(); ?></div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $policies ) : ?>
		<section class="install-steps">
			<div class="container">
				<h2 class="install-h2">Chính sách dịch vụ lắp đặt</h2>
				<div class="policies">
					<?php $cols = array( '#f5c400', '#e3262b', '#0f5c99', '#1e9e57' ); foreach ( $policies as $n => $p ) : ?>
						<div class="policy"><span class="policy__ico" style="background:<?php echo esc_attr( $cols[ $n % 4 ] ); ?>"><?php echo fhb_icon( $p[0], 28 ); ?></span><div><b><?php echo esc_html( isset( $p[1] ) ? $p[1] : '' ); ?></b><p><?php echo esc_html( isset( $p[2] ) ? $p[2] : '' ); ?></p></div></div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $faqs ) : ?>
		<section class="container">
			<div class="install-box">
				<h2 class="install-h2 install-h2--sm">Câu hỏi về dịch vụ lắp đặt</h2>
				<div class="faq-grid">
					<?php foreach ( $faqs as $q ) : ?><div class="faq"><h3><?php echo esc_html( $q[0] ); ?></h3><p><?php echo esc_html( isset( $q[1] ) ? $q[1] : '' ); ?></p></div><?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="container">
		<div class="cta-blue">
			<h2><?php echo esc_html( 'Liên hệ ' . get_bloginfo( 'name' ) . ' ngay!' ); ?></h2>
			<p>Hotline/Zalo: <a href="<?php echo esc_attr( fhb_tel( fhb_opt( 'hotline', '' ) ) ); ?>"><b><?php echo esc_html( fhb_opt( 'hotline', '' ) ); ?></b></a><br><small><?php echo esc_html( fhb_opt( 'hotline_time', '' ) ); ?></small></p>
			<a href="#" class="btn btn-white" data-modal="modal-quote"><?php echo fhb_icon( 'phone', 16 ); ?> Gửi tư vấn miễn phí</a>
			<?php if ( fhb_opt( 'zalo' ) ) : ?><a class="btn btn-outline-white btn-sm" target="_blank" rel="noopener" href="<?php echo esc_url( preg_match( '/^https?:/', fhb_opt( 'zalo' ) ) ? fhb_opt( 'zalo' ) : 'https://zalo.me/' . preg_replace( '/\D/', '', fhb_opt( 'zalo' ) ) ); ?>">Nhắn Zalo</a><?php endif; ?>
		</div>
	</section>
</div>
<?php
get_footer();
