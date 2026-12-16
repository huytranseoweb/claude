<?php
/**
 * Template Name: Trang giới thiệu
 * Nội dung nhập ở các trường ACF "Trang giới thiệu". Khối Giải thưởng lấy từ trình soạn thảo (chèn Thư viện ảnh).
 */
defined( 'ABSPATH' ) || exit;
get_header();
$f = function ( $k, $d = '' ) {
	$v = function_exists( 'get_field' ) ? get_field( $k ) : get_post_meta( get_the_ID(), $k, true );
	return ( null === $v || '' === $v || false === $v ) ? $d : $v;
};
$bg = function ( $k ) use ( $f ) {
	$u = fhb_img_url( $f( $k ), 'full' );
	return $u ? ' style="background-image:url(' . esc_url( $u ) . ')"' : '';
};
$lines = function ( $t ) {
	$o = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $t ) as $l ) {
		if ( '' !== trim( $l ) ) {
			$o[] = array_map( 'trim', explode( '|', $l, 2 ) );
		}
	}
	return $o;
};
?>
<div class="about">
	<section class="about-hero"<?php echo $bg( 'about_hero_image' ); // phpcs:ignore ?>>
		<div class="container about-hero__in">
			<h1><?php echo esc_html( $f( 'about_hero_title', get_the_title() ) ); ?></h1>
			<div class="about-hero__text"><?php echo wp_kses_post( wpautop( $f( 'about_intro' ) ) ); ?></div>
		</div>
	</section>

	<?php $tl = $lines( $f( 'about_timeline' ) ); if ( $tl ) : ?>
		<section class="about-hero about-timeline"<?php echo $bg( 'about_timeline_image' ); // phpcs:ignore ?>>
			<div class="container about-hero__in">
				<h2><?php echo esc_html( $f( 'about_timeline_title', 'Giai đoạn hình thành' ) ); ?></h2>
				<p class="about-timeline__lead"><?php echo esc_html( $f( 'about_timeline_desc' ) ); ?></p>
				<ol class="timeline-h">
					<?php foreach ( $tl as $t ) : ?><li><b><?php echo esc_html( $t[0] ); ?></b><p><?php echo esc_html( isset( $t[1] ) ? $t[1] : '' ); ?></p></li><?php endforeach; ?>
				</ol>
			</div>
		</section>
	<?php endif; ?>

	<section class="about-vm">
		<div class="about-vm__item"<?php echo $bg( 'about_vision_image' ); // phpcs:ignore ?>><h2>Tầm nhìn</h2><?php echo wp_kses_post( wpautop( esc_html( $f( 'about_vision' ) ) ) ); ?></div>
		<div class="about-vm__item"<?php echo $bg( 'about_mission_image' ); // phpcs:ignore ?>><h2>Sứ mệnh</h2><?php echo wp_kses_post( wpautop( esc_html( $f( 'about_mission' ) ) ) ); ?></div>
	</section>

	<section class="about-philo">
		<div class="about-philo__img"<?php echo $bg( 'about_philo_image' ); // phpcs:ignore ?>></div>
		<div class="about-philo__text">
			<h2>Triết lí kinh doanh</h2>
			<?php echo wp_kses_post( wpautop( esc_html( $f( 'about_philo' ) ) ) ); ?>
			<?php $vals = $lines( $f( 'about_values' ) ); if ( $vals ) : ?>
				<h2>Giá trị cốt lõi</h2>
				<ol><?php foreach ( $vals as $v ) : ?><li><b><?php echo esc_html( $v[0] ); ?>:</b> <?php echo esc_html( isset( $v[1] ) ? $v[1] : '' ); ?></li><?php endforeach; ?></ol>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( trim( get_the_content() ) ) : ?>
		<section class="about-awards container">
			<h2>Giải thưởng</h2>
			<p class="about-awards__lead"><?php echo esc_html( $f( 'about_awards_desc' ) ); ?></p>
			<div class="entry-content"><?php the_content(); ?></div>
		</section>
	<?php endif; ?>
</div>
<?php
get_footer();
