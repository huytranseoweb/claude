<?php
/**
 * Hàm dùng cho các trang nội dung: chính sách/hướng dẫn, tham quan 360°, yêu thích.
 */
defined( 'ABSPATH' ) || exit;

/** Trang nằm trong menu footer cột 2/3 (Hướng dẫn, Chính sách) → trả về [tên menu, items]. */
function fhb_page_menu_group( $page_id ) {
	$locs = get_nav_menu_locations();
	foreach ( array( 'footer_2', 'footer_3' ) as $loc ) {
		if ( empty( $locs[ $loc ] ) ) {
			continue;
		}
		$items = wp_get_nav_menu_items( $locs[ $loc ] );
		foreach ( (array) $items as $it ) {
			if ( 'page' === $it->object && (int) $it->object_id === (int) $page_id ) {
				$m = wp_get_nav_menu_object( $locs[ $loc ] );
				return array( $m ? $m->name : '', $items );
			}
		}
	}
	return null;
}

/** Khối tham quan showroom 360° (ảnh bìa + nút play, bấm để tải iframe). */
function fhb_tour_section( $with_strip = true ) {
	$url   = fhb_opt( 'tour_url' );
	$cover = fhb_opt( 'tour_image' );
	if ( $with_strip && fhb_opt( 'strip_text' ) ) {
		echo '<a class="strip" href="' . esc_url( $url ? '#tour' : fhb_opt( 'strip_link', '#' ) ) . '"><span class="container">' . esc_html( fhb_opt( 'strip_text' ) ) . ' <span class="strip__360">360°</span></span></a>';
	}
	if ( ! $url && ! $cover ) {
		return;
	}
	?>
	<section class="tour" id="tour" data-tour="<?php echo esc_url( $url ); ?>">
		<?php echo fhb_img( $cover, 'full', 'Tham quan showroom 360°', 'tour__bg' ); ?>
		<<?php echo $url ? 'button type="button" data-tour-play' : 'a href="' . esc_url( fhb_showroom_url() ) . '"'; ?> class="tour__play" aria-label="Bắt đầu tham quan">
			<span class="tour__btn"><svg viewBox="0 0 24 24" width="34" height="34" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>
			<b><?php echo esc_html( fhb_opt( 'tour_title', 'Bắt đầu trải nghiệm không gian' ) ); ?></b>
			<small>Bấm vào để khám phá showroom</small>
		</<?php echo $url ? 'button' : 'a'; ?>>
	</section>
	<?php
}

/** URL trang Showroom (trang dùng mẫu Showroom), nếu chưa có thì dùng link bản đồ. */
function fhb_showroom_url() {
	$p = get_posts( array( 'post_type' => 'page', 'numberposts' => 1, 'meta_key' => '_wp_page_template', 'meta_value' => 'page-templates/showroom.php', 'fields' => 'ids' ) );
	return $p ? get_permalink( $p[0] ) : fhb_opt( 'map_url', home_url( '/' ) );
}

/** URL trang Yêu thích. */
function fhb_wishlist_url() {
	$p = get_posts( array( 'post_type' => 'page', 'numberposts' => 1, 'meta_key' => '_wp_page_template', 'meta_value' => 'page-templates/yeu-thich.php', 'fields' => 'ids' ) );
	return $p ? get_permalink( $p[0] ) : home_url( '/' );
}
