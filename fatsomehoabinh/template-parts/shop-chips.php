<?php
/**
 * Thanh lọc nhanh trên mobile (giống mẫu): Lọc · Giá · Chuyên mục · thuộc tính… + showroom + xếp theo.
 */
defined( 'ABSPATH' ) || exit;
$st     = fhb_filter_state();
$groups = fhb_filter_attribute_groups();
$cur    = isset( $st['orderby'] ) ? $st['orderby'] : 'popularity';
?>
<div class="shop-chips">
	<div class="shop-chips__row">
		<button type="button" class="chip-sm" data-open-filter><?php echo fhb_icon( 'menu', 14 ); ?> Lọc<?php echo count( array_diff_key( $st, array_flip( array( 'orderby', 's', 'post_type' ) ) ) ) ? ' <em>' . (int) count( array_diff_key( $st, array_flip( array( 'orderby', 's', 'post_type' ) ) ) ) . '</em>' : ''; ?></button>
		<button type="button" class="chip-sm" data-open-filter="Giá">Giá <?php echo fhb_icon( 'chev-d', 12 ); ?></button>
		<button type="button" class="chip-sm" data-open-filter="Chuyên mục">Chuyên mục <?php echo fhb_icon( 'chev-d', 12 ); ?></button>
		<button type="button" class="chip-sm" data-open-filter="Thương hiệu">Thương hiệu <?php echo fhb_icon( 'chev-d', 12 ); ?></button>
		<?php foreach ( $groups as $g ) : ?>
			<button type="button" class="chip-sm" data-open-filter="<?php echo esc_attr( $g[0] ); ?>"><?php echo esc_html( $g[0] ); ?> <?php echo fhb_icon( 'chev-d', 12 ); ?></button>
		<?php endforeach; ?>
	</div>
	<div class="shop-chips__row2">
		<?php $on = ! empty( $st['showroom'] ); ?>
		<a rel="nofollow" class="f-check<?php echo $on ? ' is-on' : ''; ?>" href="<?php echo esc_url( $on ? fhb_filter_without( 'showroom' ) : add_query_arg( fhb_filter_encode( array_merge( $st, array( 'showroom' => '1' ) ) ), fhb_filter_base() ) ); ?>"><i class="fbox"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3"><path d="m5 12 5 5 9-10"/></svg></i>Có ở showroom</a>
		<label class="sort-pill">Xếp theo:
			<select onchange="location.href=this.value" aria-label="Xếp theo">
				<?php foreach ( array( 'popularity' => 'Bán chạy', 'discount' => '% giảm giá', 'price' => 'Giá tăng dần', 'price-desc' => 'Giá giảm dần', 'date' => 'Mới nhất' ) as $k => $l ) : ?>
					<option value="<?php echo esc_url( add_query_arg( 'orderby', $k ) ); ?>" <?php selected( $cur, $k ); ?>><?php echo esc_html( $l ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
	</div>
</div>
