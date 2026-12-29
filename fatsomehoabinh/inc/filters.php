<?php
/**
 * Bộ lọc trang danh mục (giống mẫu): showroom, giá (thanh kéo), chuyên mục, thương hiệu, thuộc tính sản phẩm.
 * Thuộc tính lọc theo chuẩn WooCommerce: ?filter_{thuoc-tinh}=a,b&query_type_{thuoc-tinh}=or
 */
defined( 'ABSPATH' ) || exit;

/** Các tham số lọc đang áp dụng. */
function fhb_filter_state() {
	static $s = null;
	if ( null !== $s ) {
		return $s;
	}
	$s = array();
	foreach ( $_GET as $k => $v ) { // phpcs:ignore
		if ( is_array( $v ) ) {
			continue;
		}
		if ( in_array( $k, array( 'showroom', 'min_price', 'max_price', 'thuong-hieu', 'orderby', 's', 'post_type' ), true ) || 0 === strpos( $k, 'filter_' ) || 0 === strpos( $k, 'query_type_' ) ) {
			$s[ sanitize_key( $k ) ] = sanitize_text_field( wp_unslash( $v ) );
		}
	}
	return $s;
}

/** URL gốc của trang danh mục hiện tại. */
function fhb_filter_base() {
	if ( is_product_taxonomy() ) {
		return get_term_link( get_queried_object() );
	}
	return is_search() ? home_url( '/' ) : get_permalink( wc_get_page_id( 'shop' ) );
}

/** URL bật/tắt 1 giá trị trong nhóm lọc nhiều lựa chọn. */
function fhb_filter_toggle_url( $key, $value ) {
	$st  = fhb_filter_state();
	$cur = isset( $st[ $key ] ) && '' !== $st[ $key ] ? explode( ',', $st[ $key ] ) : array();
	if ( in_array( $value, $cur, true ) ) {
		$cur = array_values( array_diff( $cur, array( $value ) ) );
	} else {
		$cur[] = $value;
	}
	unset( $st[ $key ] );
	if ( $cur ) {
		$st[ $key ] = implode( ',', $cur );
		if ( 0 === strpos( $key, 'filter_' ) ) {
			$st[ 'query_type_' . substr( $key, 7 ) ] = 'or';
		}
	} elseif ( 0 === strpos( $key, 'filter_' ) ) {
		unset( $st[ 'query_type_' . substr( $key, 7 ) ] );
	}
	return add_query_arg( fhb_filter_encode( $st ), fhb_filter_base() );
}

function fhb_filter_selected( $key ) {
	$st = fhb_filter_state();
	return isset( $st[ $key ] ) && '' !== $st[ $key ] ? explode( ',', $st[ $key ] ) : array();
}

/** ID sản phẩm trong danh mục hiện tại (dùng để tìm thương hiệu, thuộc tính, khoảng giá). */
function fhb_filter_scope_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$args = array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 1000, 'fields' => 'ids' );
	if ( is_search() ) {
		$args['s'] = get_search_query();
	}
	if ( is_product_taxonomy() ) {
		$t                 = get_queried_object();
		$args['tax_query'] = array( array( 'taxonomy' => $t->taxonomy, 'field' => 'term_id', 'terms' => $t->term_id ) );
	}
	$ids = get_posts( $args );
	return $ids;
}

/** Khoảng giá [min, max] của danh mục. */
function fhb_filter_price_range() {
	global $wpdb;
	$ids = array_map( 'intval', fhb_filter_scope_ids() );
	if ( ! $ids ) {
		return array( 0, 0 );
	}
	$in  = implode( ',', $ids );
	$row = $wpdb->get_row( "SELECT MIN(min_price) mn, MAX(max_price) mx FROM {$wpdb->wc_product_meta_lookup} WHERE product_id IN ($in)" ); // phpcs:ignore
	return array( (int) floor( (float) $row->mn ), (int) ceil( (float) $row->mx ) );
}

/** Nhóm thuộc tính có trong danh mục: [ taxonomy => [label, terms[]] ] */
function fhb_filter_attribute_groups() {
	$ids = fhb_filter_scope_ids();
	$out = array();
	if ( ! $ids || ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
		return $out;
	}
	$atts = wc_get_attribute_taxonomies();
	usort( $atts, function ( $x, $y ) {
		return (int) $x->attribute_id - (int) $y->attribute_id;
	} );
	// Thứ tự nhóm lọc theo khai báo của nhóm sản phẩm (Gạch/TBVS/Sơn).
	$grp = function_exists( 'fhb_product_group' ) ? fhb_product_group( $ids[0] ) : '';
	if ( $grp && ! is_search() ) {
		$rank = array();
		foreach ( fhb_schema()[ $grp ]['attrs'] as $x ) {
			$rank[ $x[0] ] = isset( $rank[ $x[0] ] ) ? $rank[ $x[0] ] : count( $rank );
		}
		if ( 'son' === $grp ) {
			$rank['dung-tich'] = 3.5;
		}
		usort( $atts, function ( $x, $y ) use ( $rank ) {
			$a = isset( $rank[ $x->attribute_name ] ) ? $rank[ $x->attribute_name ] : 99;
			$b = isset( $rank[ $y->attribute_name ] ) ? $rank[ $y->attribute_name ] : 99;
			return $a <=> $b;
		} );
	}
	// Cấu hình bộ lọc theo danh mục (Sản phẩm → Danh mục → "Bộ lọc hiển thị"); không có thì tự động theo bản định nghĩa.
	$conf   = is_product_taxonomy() && 'product_cat' === get_queried_object()->taxonomy ? fhb_cat_filter_slugs( get_queried_object() ) : null;
	$schema = function_exists( 'fhb_schema_attributes' ) ? fhb_schema_attributes() : array();
	foreach ( $atts as $a ) {
		if ( null !== $conf ) {
			if ( ! in_array( $a->attribute_name, $conf, true ) ) {
				continue;
			}
		} elseif ( isset( $schema[ $a->attribute_name ] ) && ! $schema[ $a->attribute_name ]['filter'] ) {
			continue;
		}
		$tax = wc_attribute_taxonomy_name( $a->attribute_name );
		if ( ! taxonomy_exists( $tax ) ) {
			continue;
		}
		$terms = wp_get_object_terms( $ids, $tax, array( 'orderby' => 'name' ) );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$uniq = array();
			foreach ( $terms as $t ) {
				$uniq[ $t->term_id ] = $t;
			}
			// Giá trị bắt đầu bằng số (dung tích, kích thước) xếp theo số.
			usort( $uniq, function ( $x, $y ) {
				$m = (float) str_replace( ',', '.', $x->name );
				$n = (float) str_replace( ',', '.', $y->name );
				return $m === $n ? strnatcasecmp( $x->name, $y->name ) : $m <=> $n;
			} );
			$out[ $tax ] = array( $a->attribute_label, array_values( $uniq ), $a->attribute_name );
		}
	}
	return $out;
}

/** Đổi chữ dạng tiền: 1250000 -> 1.250.000đ */
function fhb_money( $n ) {
	return number_format( (float) $n, 0, ',', '.' ) . 'đ';
}

function fhb_filter_encode( $st ) {
	return array_map( function ( $v ) {
		return str_replace( '%2C', ',', rawurlencode( $v ) );
	}, $st );
}

/** URL bỏ 1 hoặc nhiều tham số. */
function fhb_filter_without( $keys ) {
	$st = fhb_filter_state();
	foreach ( (array) $keys as $k ) {
		unset( $st[ $k ] );
	}
	return add_query_arg( fhb_filter_encode( $st ), fhb_filter_base() );
}
