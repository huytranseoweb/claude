<?php
/**
 * Template Name: Trang thương hiệu
 * Logo lấy từ ảnh đại diện của Thương hiệu (Sản phẩm → Thương hiệu); nhóm & "nổi bật" chọn ở trường ACF của từng thương hiệu.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$groups = array(
	'tbvs' => 'Thiết bị vệ sinh',
	'bep'  => 'Thiết bị bếp & gia dụng',
	'gach' => 'Gạch ốp lát',
	'son'  => 'Sơn',
);
$data = array();
foreach ( $groups as $k => $label ) {
	$list = fhb_brand_logos( $k, 200 );
	if ( $list ) {
		usort( $list, function ( $a, $b ) {
			return (int) get_term_meta( $b->term_id, 'brand_featured', true ) - (int) get_term_meta( $a->term_id, 'brand_featured', true );
		} );
		$data[ $k ] = $list;
	}
}
?>
<div class="brand-page">
	<div class="brand-page__head">
		<div class="container center">
			<h1><?php the_title(); ?></h1>
			<div class="chip-tabs" data-anchor-tabs>
				<?php $i = 0; foreach ( $data as $k => $list ) : ?>
					<a href="#brand-<?php echo esc_attr( $k ); ?>" class="chip<?php echo 0 === $i++ ? ' is-active' : ''; ?>"><?php echo esc_html( $groups[ $k ] ); ?></a>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<div class="container">
		<?php if ( get_the_content() ) : ?><div class="entry-content brand-page__intro"><?php the_content(); ?></div><?php endif; ?>
		<?php foreach ( $data as $k => $list ) : ?>
			<section class="card-box" id="brand-<?php echo esc_attr( $k ); ?>">
				<h2 class="card-box__title"><?php echo esc_html( $groups[ $k ] ); ?></h2>
				<div class="brand-grid">
					<?php foreach ( $list as $t ) :
						$logo = fhb_term_image( $t, 'medium' );
						$big  = (int) get_term_meta( $t->term_id, 'brand_featured', true );
						?>
						<a class="brand-tile<?php echo $big ? ' brand-tile--big' : ''; ?>" href="<?php echo esc_url( get_term_link( $t ) ); ?>" title="<?php echo esc_attr( $t->name ); ?>">
							<?php echo $logo ? '<img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $t->name ) . '" loading="lazy">' : '<b>' . esc_html( $t->name ) . '</b>'; ?>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endforeach; ?>
		<?php if ( ! $data ) : ?><p class="empty">Chưa có thương hiệu nào được gán nhóm. Vào Sản phẩm → Thương hiệu để chọn nhóm cho từng thương hiệu.</p><?php endif; ?>
	</div>
</div>
<?php
get_footer();
