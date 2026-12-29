<?php
/**
 * Thông số riêng theo nhóm: khung nhập trong admin, hiển thị ngoài site, giá /m², ô tính toán, cấu hình bộ lọc theo danh mục.
 */
defined( 'ABSPATH' ) || exit;

/* ================================================================ Khung nhập thông số (admin) */
add_action( 'add_meta_boxes_product', function () {
	add_meta_box( 'fhb-specs', 'Thông số kỹ thuật (theo nhóm sản phẩm)', 'fhb_specs_metabox', 'product', 'normal', 'high' );
} );

function fhb_specs_metabox( $post ) {
	wp_nonce_field( 'fhb_specs', 'fhb_specs_nonce' );
	$cur = fhb_product_group( $post->ID );
	echo '<p><label><b>Nhóm sản phẩm:</b> <select name="fhb_group" id="fhb-group-sel"><option value="">— Chọn —</option>';
	foreach ( fhb_schema() as $k => $g ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $g['label'] ) . '</option>';
	}
	echo '</select></label> <span class="description">Ô thông số bên dưới đổi theo nhóm. Thuộc tính dùng để lọc (Bề mặt, Kiểu thoát…) nhập ở tab <b>Thuộc tính</b> trong khung Dữ liệu sản phẩm.</span></p>';
	foreach ( fhb_schema() as $k => $g ) {
		echo '<div class="fhb-spec-group" data-group="' . esc_attr( $k ) . '"' . ( $cur === $k ? '' : ' hidden' ) . '><div class="fhb-spec-grid">';
		$done = array();
		foreach ( $g['specs'] as $s ) {
			if ( isset( $done[ $s[0] ] ) ) {
				continue;
			}
			$done[ $s[0] ] = 1;
			$v = get_post_meta( $post->ID, $s[0], true );
			echo '<label>' . esc_html( $s[1] ) . ( $s[2] ? ' <small>(' . esc_html( $s[2] ) . ')</small>' : '' );
			if ( 'list' === $s[3] ) {
				echo '<textarea name="fhb_spec[' . esc_attr( $s[0] ) . ']" rows="2" placeholder="Phân cách bằng dấu ;">' . esc_textarea( $v ) . '</textarea>';
			} else {
				echo '<input type="text" name="fhb_spec[' . esc_attr( $s[0] ) . ']" value="' . esc_attr( $v ) . '">';
			}
			echo '</label>';
		}
		if ( 'gach' === $k ) {
			echo '<label>Giá theo đơn vị gốc <small>(đ, ví dụ giá/m²)</small><input type="text" name="fhb_spec[_fhb_unit_price]" value="' . esc_attr( get_post_meta( $post->ID, '_fhb_unit_price', true ) ) . '"></label>';
			echo '<label>Đơn vị gốc<input type="text" name="fhb_spec[_fhb_unit_price_unit]" value="' . esc_attr( get_post_meta( $post->ID, '_fhb_unit_price_unit', true ) ) . '" placeholder="m²"></label>';
			echo '<label>Diện tích 1 thùng <small>(m²)</small><input type="text" name="fhb_spec[spec_m2_thung]" value="' . esc_attr( get_post_meta( $post->ID, 'spec_m2_thung', true ) ) . '" placeholder="Tự tính = viên/thùng ÷ viên/m²"></label>';
		}
		echo '</div></div>';
	}
	?>
	<style>#fhb-specs .fhb-spec-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}#fhb-specs label{display:block;font-weight:500}#fhb-specs input,#fhb-specs textarea{display:block;width:100%;margin-top:4px}@media(max-width:1200px){#fhb-specs .fhb-spec-grid{grid-template-columns:1fr 1fr}}</style>
	<script>jQuery(function($){$('#fhb-group-sel').on('change',function(){$('.fhb-spec-group').prop('hidden',true).filter('[data-group="'+this.value+'"]').prop('hidden',false);});});</script>
	<?php
}

add_action( 'save_post_product', function ( $pid ) {
	if ( ! isset( $_POST['fhb_specs_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fhb_specs_nonce'] ) ), 'fhb_specs' ) || ! current_user_can( 'edit_post', $pid ) ) {
		return;
	}
	$group = isset( $_POST['fhb_group'] ) ? sanitize_key( $_POST['fhb_group'] ) : '';
	update_post_meta( $pid, '_fhb_group', $group );
	$in = isset( $_POST['fhb_spec'] ) ? (array) wp_unslash( $_POST['fhb_spec'] ) : array(); // phpcs:ignore
	if ( ! $group || ! isset( fhb_schema()[ $group ] ) ) {
		return;
	}
	$keys = array();
	foreach ( fhb_schema()[ $group ]['specs'] as $s ) {
		$keys[] = $s[0];
	}
	if ( 'gach' === $group ) {
		$keys = array_merge( $keys, array( '_fhb_unit_price', '_fhb_unit_price_unit', 'spec_m2_thung' ) );
	}
	foreach ( array_unique( $keys ) as $k ) {
		$v = isset( $in[ $k ] ) ? sanitize_textarea_field( $in[ $k ] ) : '';
		'' === $v ? delete_post_meta( $pid, $k ) : update_post_meta( $pid, $k, $v );
	}
	// Tự tính m²/thùng nếu trống.
	if ( 'gach' === $group && '' === (string) get_post_meta( $pid, 'spec_m2_thung', true ) ) {
		$pcs = (float) str_replace( ',', '.', (string) get_post_meta( $pid, 'product_pcs', true ) );
		$dm  = (float) str_replace( ',', '.', (string) get_post_meta( $pid, 'spec_dinh_muc', true ) );
		if ( $pcs && $dm ) {
			update_post_meta( $pid, 'spec_m2_thung', round( $pcs / $dm, 3 ) );
		}
	}
}, 20 );

/* ================================================================ Hiển thị trong bảng thông số */
/** Các dòng thông số riêng của sản phẩm: [[nhãn, giá trị, kiểu]] */
function fhb_spec_rows( $pid ) {
	$group = fhb_product_group( $pid );
	if ( ! $group ) {
		return array();
	}
	$rows = array();
	$done = array();
	foreach ( fhb_schema()[ $group ]['specs'] as $s ) {
		if ( isset( $done[ $s[0] ] ) || 'hidden' === $s[3] ) {
			continue;
		}
		$done[ $s[0] ] = 1;
		$v = trim( (string) get_post_meta( $pid, $s[0], true ) );
		if ( '' === $v || fhb_is_blank_value( $v ) ) {
			continue;
		}
		if ( 'spec_do_phu' === $s[0] ) {
			$u = get_post_meta( $pid, 'spec_do_phu_dv', true );
			$v .= ' ' . ( $u ? $u : 'm²/L/lớp' );
		} elseif ( $s[2] && ! preg_match( '/[a-zA-Zđ²]/u', $v ) ) {
			$v .= ' ' . $s[2];
		}
		$rows[] = array( $s[1], $v, $s[3] );
	}
	if ( 'gach' === $group ) {
		$pcs = get_post_meta( $pid, 'product_pcs', true );
		$m2  = get_post_meta( $pid, 'spec_m2_thung', true );
		if ( $pcs ) {
			array_unshift( $rows, array( 'Quy cách đóng gói', $pcs . ' viên/thùng' . ( $m2 ? ' (≈ ' . str_replace( '.', ',', round( (float) $m2, 2 ) ) . ' m²)' : '' ), 'text' ) );
		}
	}
	return $rows;
}

/* ================================================================ Gạch: giá /m² */
function fhb_unit_price_line( $product ) {
	$pid = $product->get_id();
	$up  = (float) get_post_meta( $pid, '_fhb_unit_price', true );
	$uu  = get_post_meta( $pid, '_fhb_unit_price_unit', true );
	$m2  = (float) get_post_meta( $pid, 'spec_m2_thung', true );
	if ( ! $up || ! $uu || fhb_unit( $pid ) === $uu ) {
		return '';
	}
	return '<p class="sp-perunit">≈ <b>' . wc_price( $up ) . '/' . esc_html( $uu ) . '</b>' . ( $m2 ? ' · 1 thùng ≈ ' . esc_html( str_replace( '.', ',', round( $m2, 2 ) ) ) . ' m²' : '' ) . '</p>';
}
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	echo fhb_unit_price_line( $product ); // phpcs:ignore
}, 7 );

/* ================================================================ Ô tính toán */
add_action( 'woocommerce_single_product_summary', 'fhb_calculators', 31 );
function fhb_calculators() {
	global $product;
	$pid   = $product->get_id();
	$group = fhb_product_group( $pid );
	if ( 'gach' === $group ) {
		$m2 = (float) get_post_meta( $pid, 'spec_m2_thung', true );
		if ( $m2 > 0 && 'thùng' === fhb_unit( $pid ) ) {
			?>
			<div class="calc" data-calc-tile data-m2="<?php echo esc_attr( $m2 ); ?>" data-price="<?php echo esc_attr( wc_get_price_to_display( $product ) ); ?>">
				<div class="calc__head"><?php echo fhb_icon( 'tiles', 18 ); ?> Tính số thùng cần mua</div>
				<div class="calc__row">
					<label>Diện tích cần lát <span><input type="number" min="0" step="0.1" placeholder="0" data-calc-area> m²</span></label>
					<label>Hao hụt <span><select data-calc-waste><option value="0">0%</option><option value="0.05" selected>5%</option><option value="0.1">10%</option></select></span></label>
				</div>
				<p class="calc__out" data-calc-out>Nhập diện tích để tính số thùng.</p>
				<button type="button" class="btn btn-light btn-sm" data-calc-apply hidden>Chọn số lượng này</button>
			</div>
			<?php
		}
	}
	if ( 'son' === $group ) {
		$cov    = (float) str_replace( ',', '.', (string) get_post_meta( $pid, 'spec_do_phu', true ) );
		$layers = (int) get_post_meta( $pid, 'spec_so_lop', true );
		$unit   = get_post_meta( $pid, 'spec_do_phu_dv', true );
		$per    = ( false !== mb_stripos( (string) $unit, 'kg' ) ) ? 'kg' : 'L';
		if ( $cov > 0 ) {
			?>
			<div class="calc" data-calc-paint data-cov="<?php echo esc_attr( $cov ); ?>" data-unit="<?php echo esc_attr( $per ); ?>">
				<div class="calc__head"><?php echo fhb_icon( 'tag', 18 ); ?> Tính lượng sơn cần dùng</div>
				<div class="calc__row">
					<label>Diện tích cần sơn <span><input type="number" min="0" step="1" placeholder="0" data-calc-area> m²</span></label>
					<label>Số lớp <span><input type="number" min="1" max="5" step="1" value="<?php echo (int) ( $layers ? $layers : 2 ); ?>" data-calc-layers></span></label>
				</div>
				<p class="calc__out" data-calc-out>Độ phủ lý thuyết <?php echo esc_html( str_replace( '.', ',', $cov ) ); ?> m²/<?php echo esc_html( $per ); ?>/lớp. Nhập diện tích để tính.</p>
			</div>
			<?php
		}
	}
}

/* ================================================================ Bộ lọc theo danh mục */
/** Thuộc tính được bật lọc cho danh mục hiện tại (null = tự động). */
function fhb_cat_filter_slugs( $term ) {
	while ( $term && ! is_wp_error( $term ) ) {
		$v = function_exists( 'get_field' ) ? get_field( 'cat_filters', $term ) : get_term_meta( $term->term_id, 'cat_filters', true );
		if ( $v ) {
			return (array) $v;
		}
		$term = $term->parent ? get_term( $term->parent, 'product_cat' ) : null;
	}
	return null;
}

add_filter( 'acf/load_field/name=cat_filters', function ( $field ) {
	$choices = array();
	if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
		$atts = wc_get_attribute_taxonomies();
		usort( $atts, function ( $x, $y ) {
			return (int) $x->attribute_id - (int) $y->attribute_id;
		} );
		foreach ( $atts as $a ) {
			$choices[ $a->attribute_name ] = $a->attribute_label;
		}
	}
	$field['choices'] = $choices;
	return $field;
} );
