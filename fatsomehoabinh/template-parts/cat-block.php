<?php
/**
 * Khối danh mục trên trang chủ (tab danh mục con + slider sản phẩm).
 * Biến: $args['cat'], $args['title'], $args['style'] (1|2), $args['icon']
 */
defined( 'ABSPATH' ) || exit;
$parent = get_term( (int) $args['cat'], 'product_cat' );
if ( ! $parent || is_wp_error( $parent ) ) {
	return;
}
$style = (int) $args['style'];
$tabs  = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $parent->term_id, 'hide_empty' => false, 'number' => 5, 'orderby' => 'menu_order' ) );
if ( ! $tabs ) {
	$tabs = array( $parent );
}
$uid = 'cb' . $parent->term_id;
?>
<section class="cat-block cat-block--<?php echo (int) $style; ?>">
	<div class="container">
		<?php if ( empty( $args['no_title'] ) ) : ?><h2 class="sec-title"><span><?php echo fhb_icon( $args['icon'], 34 ); ?><?php echo esc_html( $args['title'] ? $args['title'] : $parent->name ); ?></span></h2><?php endif; ?>
		<div class="cat-block__wrap">
			<?php if ( 2 === $style ) : ?>
				<a class="cat-block__side" href="<?php echo esc_url( $args['banner_link'] ? $args['banner_link'] : get_term_link( $parent ) ); ?>">
					<?php if ( $args['banner'] ) : echo fhb_img( $args['banner'], 'large', $parent->name ); else : ?>
						<span class="side-banner"><small>Hơn</small><b>2000</b><em>MẪU GẠCH</em><span>Đa dạng phong cách, phù hợp mọi không gian</span><i>SALE ĐẾN <strong>50%</strong></i><u>Xem ngay ›</u></span>
					<?php endif; ?>
				</a>
			<?php endif; ?>
			<div class="cat-block__box tabs" data-tabs>
				<div class="tabs__nav" role="tablist">
					<?php foreach ( $tabs as $i => $t ) : ?>
						<button role="tab" class="<?php echo 0 === $i ? 'is-active' : ''; ?>" data-tab="<?php echo esc_attr( $uid . '-' . $t->term_id ); ?>"><?php echo esc_html( $t->name ); ?></button>
					<?php endforeach; ?>
				</div>
				<?php foreach ( $tabs as $i => $t ) :
					$q = new WP_Query( array(
						'post_type'      => 'product',
						'posts_per_page' => 12,
						'post_status'    => 'publish',
						'tax_query'      => array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $t->term_id ) ),
						'fields'         => 'ids',
					) );
					$subs   = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $t->term_id, 'hide_empty' => false, 'number' => 8 ) );
					$brands = ( $q->posts && taxonomy_exists( 'product_brand' ) ) ? wp_get_object_terms( $q->posts, 'product_brand' ) : array();
					$tlink  = get_term_link( $t );
					?>
					<div class="tabs__panel<?php echo 0 === $i ? ' is-active' : ''; ?>" id="<?php echo esc_attr( $uid . '-' . $t->term_id ); ?>" role="tabpanel">
						<?php if ( $subs || $brands ) : ?>
							<div class="pills" data-slider><div class="slider__track">
								<?php foreach ( $subs as $s ) :
									$ic = fhb_term_image( $s ); ?>
									<a class="pill" href="<?php echo esc_url( get_term_link( $s ) ); ?>"><?php if ( $ic && 1 === $style ) : ?><img src="<?php echo esc_url( $ic ); ?>" alt="" loading="lazy"><?php endif; ?><?php echo esc_html( $s->name ); ?></a>
								<?php endforeach; ?>
								<?php foreach ( array_slice( $brands, 0, 8 ) as $b ) :
									$bl = fhb_term_image( $b, 'medium' ); ?>
									<a class="pill pill--brand" href="<?php echo esc_url( add_query_arg( 'thuong-hieu', $b->slug, $tlink ) ); ?>"><?php echo $bl ? '<img src="' . esc_url( $bl ) . '" alt="' . esc_attr( $b->name ) . '" loading="lazy">' : '<b>' . esc_html( $b->name ) . '</b>'; ?></a>
								<?php endforeach; ?>
							</div><button class="slider__btn next" aria-label="Sau"><?php echo fhb_icon( 'chev-r' ); ?></button></div>
						<?php endif; ?>
						<?php if ( $q->posts ) : ?>
							<div class="slider<?php echo 2 === $style ? ' slider--2rows' : ''; ?>" data-slider>
								<div class="slider__track">
									<?php
									if ( 2 === $style ) {
										foreach ( array_chunk( $q->posts, 2 ) as $pair ) {
											echo '<div class="slider__col">';
											foreach ( $pair as $pid ) { fhb_product_card( $pid ); }
											echo '</div>';
										}
									} else {
										foreach ( $q->posts as $pid ) { fhb_product_card( $pid ); }
									}
									?>
								</div>
								<button class="slider__btn prev" aria-label="Trước"><?php echo fhb_icon( 'chev-l' ); ?></button>
								<button class="slider__btn next" aria-label="Sau"><?php echo fhb_icon( 'chev-r' ); ?></button>
							</div>
						<?php else : ?>
							<p class="empty">Đang cập nhật sản phẩm.</p>
						<?php endif; ?>
						<a class="view-all" href="<?php echo esc_url( $tlink ); ?>">Xem tất cả <?php echo esc_html( mb_strtolower( $t->name ) ); ?> <?php echo fhb_icon( 'chev-r', 16 ); ?></a>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<?php if ( 1 === $style && ( $args['banner'] || ! empty( $args['icons'] ) ) ) : ?>
			<div class="cat-block__extra">
				<a class="promo-banner" href="<?php echo esc_url( $args['banner_link'] ? $args['banner_link'] : get_term_link( $parent ) ); ?>">
					<?php echo fhb_img( $args['banner'], 'large', $parent->name ); ?>
				</a>
				<?php if ( ! empty( $args['icons'] ) ) : ?>
					<div class="icon-grid" data-slider>
						<div class="slider__track">
							<?php foreach ( (array) $args['icons'] as $tid ) :
								$it = get_term( (int) $tid, 'product_cat' );
								if ( ! $it || is_wp_error( $it ) ) { continue; }
								$ic = fhb_term_image( $it, 'medium' ); ?>
								<a class="icon-grid__item" href="<?php echo esc_url( get_term_link( $it ) ); ?>">
									<span class="icon-grid__img"><?php echo $ic ? '<img src="' . esc_url( $ic ) . '" alt="" loading="lazy">' : fhb_icon( 'toilet', 40 ); ?></span>
									<span><?php echo esc_html( $it->name ); ?></span>
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
