<?php
/**
 * Template Name: Trang showroom
 */
defined( 'ABSPATH' ) || exit;
get_header();
$f = function ( $k, $d = '' ) {
	$v = function_exists( 'get_field' ) ? get_field( $k ) : get_post_meta( get_the_ID(), $k, true );
	return ( null === $v || '' === $v || false === $v ) ? $d : $v;
};
$hero = fhb_img_url( $f( 'sr_hero_image' ), 'full' );
?>
<div class="showroom-page">
	<section class="sr-hero"<?php echo $hero ? ' style="background-image:url(' . esc_url( $hero ) . ')"' : ''; ?>>
		<div class="container sr-hero__in">
			<h1><?php echo nl2br( esc_html( $f( 'sr_hero_title', get_the_title() ) ) ); ?></h1>
			<a href="<?php echo esc_url( fhb_opt( 'map_url', '#' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( fhb_opt( 'address' ) ); ?></a>
			<p>Mở cửa: <?php echo esc_html( trim( fhb_opt( 'address_time', '8:00 - 21:00' ), '()' ) ); ?></p>
			<a class="btn btn-white" href="#dat-lich"><?php echo fhb_icon( 'building', 16 ); ?> Đặt lịch đến showroom <?php echo fhb_icon( 'chev-d', 14 ); ?></a>
		</div>
	</section>

	<?php
	$cat = (int) $f( 'sr_block_cat' );
	if ( $cat ) {
		get_template_part( 'template-parts/cat-block', null, array( 'cat' => $cat, 'title' => '', 'style' => 2, 'icon' => 'tiles', 'banner' => $f( 'sr_block_banner' ), 'banner_link' => '', 'no_title' => 1 ) );
	}
	fhb_tour_section();
	?>

	<section class="container" id="dat-lich">
		<div class="sr-book">
			<div class="sr-book__map">
				<?php if ( $f( 'sr_map_embed' ) ) : ?>
					<iframe src="<?php echo esc_url( $f( 'sr_map_embed' ) ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Bản đồ showroom"></iframe>
				<?php else : echo fhb_img( $f( 'sr_map_image' ), 'large', 'Bản đồ showroom' ); endif; ?>
				<div class="sr-book__addr">
					<?php echo fhb_img( fhb_opt( 'showroom_image' ), 'thumbnail', 'Showroom' ); ?>
					<div><b><?php echo esc_html( fhb_opt( 'address' ) ); ?></b><small><?php echo esc_html( trim( fhb_opt( 'address_time' ), '()' ) ); ?></small>
					<a class="btn btn-primary btn-sm" href="<?php echo esc_url( fhb_opt( 'map_url', '#' ) ); ?>" target="_blank" rel="noopener">Xem chỉ đường <?php echo fhb_icon( 'nav', 14 ); ?></a></div>
				</div>
			</div>
			<div class="sr-book__form">
				<h2>Đăng ký ghé showroom</h2>
				<?php echo fhb_cf7( 'form_showroom' ); // phpcs:ignore ?>
				<p class="muted center"><small>Chúng tôi sẽ xác nhận lịch hẹn qua Zalo/điện thoại trong ít phút.</small></p>
			</div>
		</div>
	</section>
</div>
<?php
get_footer();
