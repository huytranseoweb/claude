<?php
/**
 * Cột bộ lọc trang danh mục sản phẩm.
 */
defined( 'ABSPATH' ) || exit;
$st      = fhb_filter_state();
$base    = fhb_filter_base();
$current = is_product_taxonomy() && 'product_cat' === get_queried_object()->taxonomy ? get_queried_object() : null;
$chev    = fhb_icon( 'chev-d', 16 );
$check   = '<i class="fbox"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3"><path d="m5 12 5 5 9-10"/></svg></i>';
?>
<aside class="shop-filter" id="shop-filter">
	<div class="shop-filter__head"><b>Bộ lọc</b><button type="button" data-close-filter aria-label="Đóng"><?php echo fhb_icon( 'close' ); ?></button></div>

	<?php $on = ! empty( $st['showroom'] ); ?>
	<a class="f-check f-check--top<?php echo $on ? ' is-on' : ''; ?>" rel="nofollow" href="<?php echo esc_url( $on ? fhb_filter_without( 'showroom' ) : add_query_arg( fhb_filter_encode( array_merge( $st, array( 'showroom' => '1' ) ) ), $base ) ); ?>"><?php echo $check; // phpcs:ignore ?>Có mẫu ở showroom</a>

	<?php
	list( $pmin, $pmax ) = fhb_filter_price_range();
	if ( $pmax > $pmin ) :
		$vmin = isset( $st['min_price'] ) ? max( $pmin, (int) $st['min_price'] ) : $pmin;
		$vmax = isset( $st['max_price'] ) ? min( $pmax, (int) $st['max_price'] ) : $pmax;
		$keep = $st;
		unset( $keep['min_price'], $keep['max_price'] );
		?>
		<details class="f-group" open>
			<summary>Giá <?php echo $chev; // phpcs:ignore ?></summary>
			<form class="f-price" method="get" action="<?php echo esc_url( $base ); ?>" data-price-filter data-min="<?php echo (int) $pmin; ?>" data-max="<?php echo (int) $pmax; ?>">
				<?php foreach ( $keep as $k => $v ) : ?><input type="hidden" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( $v ); ?>"><?php endforeach; ?>
				<div class="f-price__inputs">
					<input type="text" inputmode="numeric" data-price-text="min" value="<?php echo esc_attr( fhb_money( $vmin ) ); ?>" aria-label="Giá từ">
					<input type="text" inputmode="numeric" data-price-text="max" value="<?php echo esc_attr( fhb_money( $vmax ) ); ?>" aria-label="Giá đến">
				</div>
				<div class="f-range">
					<div class="f-range__bar"><span data-range-fill></span></div>
					<input type="range" min="<?php echo (int) $pmin; ?>" max="<?php echo (int) $pmax; ?>" step="any" value="<?php echo (int) $vmin; ?>" data-range="min" aria-label="Giá thấp nhất">
					<input type="range" min="<?php echo (int) $pmin; ?>" max="<?php echo (int) $pmax; ?>" step="any" value="<?php echo (int) $vmax; ?>" data-range="max" aria-label="Giá cao nhất">
				</div>
				<input type="hidden" name="min_price" value="<?php echo isset( $st['min_price'] ) ? (int) $vmin : ''; ?>" data-price-val="min">
				<input type="hidden" name="max_price" value="<?php echo isset( $st['max_price'] ) ? (int) $vmax : ''; ?>" data-price-val="max">
			</form>
		</details>
	<?php endif; ?>

	<?php
	$root = $current;
	if ( $root && $root->parent && ! get_term_children( $root->term_id, 'product_cat' ) ) {
		$root = get_term( $root->parent, 'product_cat' );
	}
	$fcats = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $root ? $root->term_id : 0, 'hide_empty' => false, 'exclude' => array( (int) get_option( 'default_product_cat' ) ), 'orderby' => 'menu_order' ) );
	if ( $fcats && ! is_wp_error( $fcats ) ) :
		$qs = fhb_filter_encode( array_intersect_key( $st, array_flip( array( 'orderby', 'showroom' ) ) ) );
		?>
		<details class="f-group" open>
			<summary>Chuyên mục <?php echo $chev; // phpcs:ignore ?></summary>
			<ul class="f-radio">
				<?php if ( $root ) : ?><li><a class="<?php echo $current && $current->term_id === $root->term_id ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( $qs, get_term_link( $root ) ) ); ?>">Tất cả</a></li><?php endif; ?>
				<?php foreach ( $fcats as $c ) : ?>
					<li><a class="<?php echo $current && $current->term_id === $c->term_id ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( $qs, get_term_link( $c ) ) ); ?>"><?php echo esc_html( $c->name ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</details>
	<?php endif; ?>

	<?php
	if ( taxonomy_exists( 'product_brand' ) ) :
		$ids    = fhb_filter_scope_ids();
		$brands = $ids ? wp_get_object_terms( $ids, 'product_brand', array( 'orderby' => 'count', 'order' => 'DESC' ) ) : array();
		if ( $brands && ! is_wp_error( $brands ) ) :
			$sel   = fhb_filter_selected( 'thuong-hieu' );
			$shown = 8;
			?>
			<details class="f-group" open>
				<summary>Thương hiệu<?php echo $sel ? ' <em class="f-count">' . count( $sel ) . '</em>' : ''; ?> <?php echo $chev; // phpcs:ignore ?></summary>
				<div class="f-brands" data-more-wrap>
					<?php foreach ( $brands as $i => $b ) :
						$on = in_array( $b->slug, $sel, true );
						$bl = fhb_term_image( $b, 'medium' );
						?>
						<a rel="nofollow" class="<?php echo $on ? 'is-active' : ''; ?><?php echo $i >= $shown ? ' is-more' : ''; ?>" href="<?php echo esc_url( fhb_filter_toggle_url( 'thuong-hieu', $b->slug ) ); ?>" title="<?php echo esc_attr( $b->name ); ?>"><?php echo $bl ? '<img src="' . esc_url( $bl ) . '" alt="' . esc_attr( $b->name ) . '" loading="lazy">' : esc_html( $b->name ); ?></a>
					<?php endforeach; ?>
				</div>
				<?php if ( count( $brands ) > $shown ) : ?><button type="button" class="f-more" data-more data-more-text="Thu gọn">Xem thêm (<?php echo count( $brands ) - $shown; ?>) <?php echo $chev; // phpcs:ignore ?></button><?php endif; ?>
			</details>
			<?php
		endif;
	endif;
	?>

	<?php
	foreach ( fhb_filter_attribute_groups() as $tax => $g ) :
		list( $label, $terms, $slug ) = $g;
		$key   = 'filter_' . $slug;
		$sel   = fhb_filter_selected( $key );
		$shown = 6;
		?>
		<details class="f-group" open>
			<summary><?php echo esc_html( $label ); ?><?php echo $sel ? ' <em class="f-count">' . count( $sel ) . '</em>' : ''; ?> <?php echo $chev; // phpcs:ignore ?></summary>
			<div class="f-list" data-more-wrap>
				<?php foreach ( $terms as $i => $t ) :
					$on = in_array( $t->slug, $sel, true );
					?>
					<a rel="nofollow" class="f-check<?php echo $on ? ' is-on' : ''; ?><?php echo $i >= $shown ? ' is-more' : ''; ?>" href="<?php echo esc_url( fhb_filter_toggle_url( $key, $t->slug ) ); ?>"><?php echo $check; // phpcs:ignore ?><?php echo esc_html( $t->name ); ?></a>
				<?php endforeach; ?>
			</div>
			<?php if ( count( $terms ) > $shown ) : ?><button type="button" class="f-more" data-more data-more-text="Thu gọn">Xem thêm <?php echo $chev; // phpcs:ignore ?></button><?php endif; ?>
		</details>
	<?php endforeach; ?>

	<?php
	$active = array_diff_key( $st, array_flip( array( 'orderby', 's', 'post_type' ) ) );
	if ( $active ) :
		?>
		<a class="f-clear" href="<?php echo esc_url( fhb_filter_without( array_keys( $active ) ) ); ?>">Xóa tất cả bộ lọc</a>
	<?php endif; ?>
	<div class="shop-filter__apply"><button type="button" class="btn btn-primary btn-block" data-close-filter>Xem kết quả</button></div>
</aside>
