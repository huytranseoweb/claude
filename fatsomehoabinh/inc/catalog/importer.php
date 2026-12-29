<?php
/**
 * Sản phẩm → Nhập từ Google Sheet.
 * Đọc trực tiếp file Google Sheet (chia sẻ "Bất kỳ ai có đường liên kết"), khớp cột theo tên, cập nhật theo SKU.
 * Chạy theo từng đợt nhỏ qua AJAX để không quá thời gian xử lý.
 */
defined( 'ABSPATH' ) || exit;

/* ================================================================ Đọc Google Sheet */
function fhb_sheet_id( $url ) {
	if ( preg_match( '#/d/([a-zA-Z0-9_-]{20,})#', $url, $m ) ) {
		return $m[1];
	}
	return preg_match( '/^[a-zA-Z0-9_-]{20,}$/', $url ) ? $url : '';
}

/** Trả về mảng dòng (header => giá trị), header lấy ở dòng 4 của sheet. */
function fhb_sheet_rows( $url, $sheet, $range = 'A4:CZ3000' ) {
	$id = fhb_sheet_id( $url );
	if ( ! $id ) {
		return new WP_Error( 'url', 'Link Google Sheet không hợp lệ.' );
	}
	$csv_url = 'https://docs.google.com/spreadsheets/d/' . $id . '/gviz/tq?tqx=out:csv&headers=1&sheet=' . rawurlencode( $sheet ) . '&range=' . rawurlencode( $range );
	$res     = wp_remote_get( $csv_url, array( 'timeout' => 60 ) );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$body = wp_remote_retrieve_body( $res );
	if ( 200 !== (int) wp_remote_retrieve_response_code( $res ) || false !== stripos( substr( $body, 0, 200 ), '<html' ) ) {
		return new WP_Error( 'http', 'Không đọc được sheet "' . $sheet . '". Kiểm tra file đã chia sẻ "Bất kỳ ai có đường liên kết đều xem được".' );
	}
	$fh = fopen( 'php://temp', 'r+' );
	fwrite( $fh, $body );
	rewind( $fh );
	$head = fgetcsv( $fh, 0, ',', '"', '' );
	$rows = array();
	if ( ! $head ) {
		return $rows;
	}
	$head = array_map( function ( $h ) {
		return trim( preg_replace( '/\s+/u', ' ', $h ) );
	}, $head );
	while ( ( $r = fgetcsv( $fh, 0, ',', '"', '' ) ) !== false ) {
		if ( ! array_filter( $r, function ( $c ) { return '' !== trim( $c ); } ) ) {
			continue;
		}
		$row = array();
		foreach ( $head as $i => $h ) {
			if ( '' !== $h ) {
				$row[ $h ] = isset( $r[ $i ] ) ? trim( $r[ $i ] ) : '';
			}
		}
		$rows[] = $row;
	}
	fclose( $fh );
	return $rows;
}

function fhb_imp_sources() {
	$saved = (array) get_option( 'fhb_import_sources', array() );
	$out   = array();
	foreach ( fhb_schema() as $k => $g ) {
		$out[ $k ] = ! empty( $saved[ $k ] ) ? $saved[ $k ] : $g['sheet'];
	}
	return $out;
}

/* ================================================================ Danh mục */
function fhb_root_cat( $group ) {
	$r = fhb_schema()[ $group ]['root'];
	$t = get_term_by( 'slug', $r[1], 'product_cat' );
	if ( $t ) {
		return (int) $t->term_id;
	}
	$x = wp_insert_term( $r[0], 'product_cat', array( 'slug' => $r[1] ) );
	return is_wp_error( $x ) ? 0 : (int) $x['term_id'];
}

/** Tìm danh mục theo tên trong một nhánh gốc. */
function fhb_find_cat_in_roots( $name, $root_slugs ) {
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'name' => $name, 'hide_empty' => false ) );
	foreach ( (array) $terms as $t ) {
		$anc = get_ancestors( $t->term_id, 'product_cat' );
		$top = get_term( $anc ? end( $anc ) : $t->term_id, 'product_cat' );
		if ( $top && in_array( $top->slug, $root_slugs, true ) ) {
			return (int) $t->term_id;
		}
	}
	return 0;
}

/** Danh mục sơn chuẩn hoá từ cột "Danh mục" (bỏ tên thương hiệu). */
function fhb_paint_path( $cat, $brands = array() ) {
	$c = ' ' . mb_strtolower( $cat ) . ' ';
	foreach ( $brands as $b ) {
		$c = str_replace( mb_strtolower( $b ), '', $c );
	}
	if ( false !== mb_strpos( $c, 'chống thấm' ) ) {
		return array( 'Sơn chống thấm' );
	}
	if ( false !== mb_strpos( $c, 'bột trét' ) || false !== mb_strpos( $c, 'bả' ) ) {
		return array( 'Bột trét (bả)' );
	}
	if ( false !== mb_strpos( $c, 'gỗ' ) || false !== mb_strpos( $c, 'kim loại' ) ) {
		return array( 'Sơn gỗ & kim loại' );
	}
	$area = false !== mb_strpos( $c, 'ngoại thất' ) && false === mb_strpos( $c, 'nội' ) ? 'ngoại thất' : 'nội thất';
	$type = false !== mb_strpos( $c, 'lót' ) ? 'Sơn lót' : 'Sơn phủ';
	return array( 'Sơn ' . $area, $type . ' ' . $area );
}

/** Trả về term_id danh mục sâu nhất (tạo nếu chưa có). */
function fhb_resolve_cat( $group, $value, $brands = array(), $dry = false ) {
	$value = trim( $value );
	if ( '' === $value ) {
		return array( 0, '' );
	}
	if ( 'gach' === $group ) {
		$path = array( $value );
	} elseif ( 'son' === $group ) {
		$path = fhb_paint_path( $value, $brands );
	} else {
		$path = array_values( array_filter( array_map( 'trim', explode( '>', $value ) ), function ( $x ) {
			return '' !== $x && 'khác' !== mb_strtolower( $x );
		} ) );
	}
	$label = implode( ' > ', $path );
	if ( $dry ) {
		return array( 0, $label );
	}
	$root   = fhb_root_cat( $group );
	$parent = $root;
	foreach ( $path as $i => $name ) {
		$id = 0;
		if ( 0 === $i && 'tbvs' === $group ) {
			$id = fhb_find_cat_in_roots( $name, array( 'thiet-bi-ve-sinh', 'phu-kien-ve-sinh', 'bep-gia-dung' ) );
			if ( ! $id && 0 === mb_stripos( $name, 'Phụ kiện' ) ) {
				$pk     = get_term_by( 'slug', 'phu-kien-ve-sinh', 'product_cat' );
				$parent = $pk ? (int) $pk->term_id : $root;
			}
		}
		$parent = $id ? $id : fhb_ensure_term( $name, 'product_cat', $parent );
	}
	return array( $parent, $label );
}

/* ================================================================ Thương hiệu, ảnh */
function fhb_brand_id( $name, $group ) {
	if ( ! taxonomy_exists( 'product_brand' ) || fhb_is_blank_value( $name ) ) {
		return 0;
	}
	$existing = get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => false ) );
	$id       = 0;
	foreach ( (array) $existing as $t ) {
		if ( mb_strtolower( $t->name ) === mb_strtolower( trim( $name ) ) ) {
			$id = (int) $t->term_id;
			break;
		}
	}
	if ( ! $id ) {
		$id = fhb_ensure_term( $name, 'product_brand' );
	}
	if ( $id ) {
		$map    = array( 'gach' => 'gach', 'tbvs' => 'tbvs', 'son' => 'son' );
		$groups = (array) get_term_meta( $id, 'brand_groups', true );
		if ( ! in_array( $map[ $group ], $groups, true ) ) {
			$groups[] = $map[ $group ];
			update_term_meta( $id, 'brand_groups', array_values( array_filter( $groups ) ) );
			update_term_meta( $id, '_brand_groups', 'field_fhb_brand_groups' );
		}
	}
	return $id;
}

function fhb_import_image( $url, $title = '' ) {
	$url = trim( $url );
	if ( ! preg_match( '#^https?://#', $url ) ) {
		return 0;
	}
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_fhb_src', 'meta_value' => $url ) );
	if ( $found ) {
		return (int) $found[0];
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = download_url( $url, 45 );
	if ( is_wp_error( $tmp ) ) {
		return 0;
	}
	$name = basename( wp_parse_url( $url, PHP_URL_PATH ) );
	if ( ! preg_match( '/\.(jpe?g|png|webp|gif)$/i', $name ) ) {
		$name = sanitize_title( $title ? $title : 'anh-san-pham' ) . '.jpg';
	}
	$id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), 0, $title );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore
		return 0;
	}
	update_post_meta( $id, '_fhb_src', $url );
	return (int) $id;
}

/* ================================================================ Ghi một sản phẩm */
function fhb_num( $v ) {
	$v = trim( (string) $v );
	if ( '' === $v ) {
		return '';
	}
	if ( preg_match( '/^\d{1,3}(\.\d{3})+$/', $v ) ) {
		$v = str_replace( '.', '', $v );
	}
	$v = str_replace( array( ' ', 'đ', 'VNĐ', 'vnđ' ), '', $v );
	$v = str_replace( ',', '.', $v );
	return is_numeric( $v ) ? (float) $v : '';
}

/** Thuộc tính sản phẩm từ 1 dòng. Trả về [ tax => [term_id...] ]. */
function fhb_row_attributes( $group, $row, $dry ) {
	$out = array();
	foreach ( fhb_schema()[ $group ]['attrs'] as $col => $a ) {
		if ( ! isset( $row[ $col ] ) || fhb_is_blank_value( $row[ $col ] ) ) {
			continue;
		}
		$vals = $a[3] ? fhb_split_values( $row[ $col ] ) : array( $row[ $col ] );
		if ( 'khu-vuc' === $a[0] ) {
			$tmp = array();
			foreach ( $vals as $v ) {
				$tmp = array_merge( $tmp, false !== mb_stripos( $v, 'nội & ngoại' ) ? array( 'Nội thất', 'Ngoại thất' ) : array( $v ) );
			}
			$vals = $tmp;
		}
		foreach ( $vals as $v ) {
			$v = fhb_normalize_value( $v, $a[0] );
			if ( fhb_is_blank_value( $v ) ) {
				continue;
			}
			if ( $dry ) {
				$out[ $a[1] ][] = $v;
				continue;
			}
			$tax = fhb_ensure_attribute( $a[0], $a[1] );
			$tid = $tax ? fhb_ensure_term( $v, $tax ) : 0;
			if ( $tid ) {
				$out[ $tax ][] = $tid;
			}
		}
	}
	return $out;
}

function fhb_build_wc_attributes( $map, $variation_tax = array() ) {
	$attrs = array();
	$pos   = 0;
	foreach ( $map as $tax => $ids ) {
		$at = new WC_Product_Attribute();
		$at->set_id( wc_attribute_taxonomy_id_by_name( substr( $tax, 3 ) ) );
		$at->set_name( $tax );
		$at->set_options( array_values( array_unique( array_map( 'intval', $ids ) ) ) );
		$at->set_position( $pos++ );
		$at->set_visible( true );
		$at->set_variation( in_array( $tax, $variation_tax, true ) );
		$attrs[ $tax ] = $at;
	}
	return $attrs;
}

function fhb_row_specs( $group, $row ) {
	$out = array();
	foreach ( fhb_schema()[ $group ]['specs'] as $col => $s ) {
		if ( isset( $row[ $col ] ) && ! fhb_is_blank_value( $row[ $col ] ) ) {
			$out[ $s[0] ] = trim( $row[ $col ] );
		}
	}
	return $out;
}

function fhb_stock_status( $v ) {
	$v = mb_strtolower( trim( $v ) );
	if ( 'hết hàng' === $v ) {
		return 'outofstock';
	}
	if ( 'đặt trước' === $v ) {
		return 'onbackorder';
	}
	return 'instock';
}

function fhb_short_desc( $v ) {
	$parts = array_filter( array_map( 'trim', preg_split( '/\s*;\s*/u', (string) $v ) ) );
	if ( count( $parts ) > 1 ) {
		return '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $parts ) ) . '</li></ul>';
	}
	return esc_html( $v );
}

function fhb_find_by_sku( $sku ) {
	$id = wc_get_product_id_by_sku( $sku );
	return $id ? wc_get_product( $id ) : null;
}

/** Nhập 1 sản phẩm thường (gạch, TBVS). */
function fhb_import_simple( $group, $row, $opt ) {
	$dry  = ! empty( $opt['dry'] );
	$sku  = isset( $row['Mã sản phẩm (SKU)'] ) ? trim( $row['Mã sản phẩm (SKU)'] ) : '';
	$name = isset( $row['Tên sản phẩm'] ) ? trim( $row['Tên sản phẩm'] ) : '';
	if ( '' === $sku || '' === $name ) {
		return array( 'skip', 'Thiếu SKU hoặc tên – bỏ qua.' );
	}
	$warn   = array();
	$brands = array_filter( array( isset( $row['Thương hiệu'] ) ? $row['Thương hiệu'] : '' ) );
	$catcol = 'gach' === $group ? 'Loại gạch' : 'Danh mục / Chuyên mục';
	list( $cat_id, $cat_label ) = fhb_resolve_cat( $group, isset( $row[ $catcol ] ) ? $row[ $catcol ] : '', $brands, $dry );
	if ( '' === $cat_label ) {
		$warn[] = 'chưa có danh mục';
	}

	// Giá & đơn vị.
	$unit_out = '';
	$meta     = array();
	if ( 'gach' === $group ) {
		$price = fhb_num( isset( $row['Giá (VNĐ)'] ) ? $row['Giá (VNĐ)'] : '' );
		$unit  = mb_strtolower( trim( isset( $row['Đơn vị tính giá'] ) ? $row['Đơn vị tính giá'] : 'm²' ) );
		$unit  = in_array( $unit, array( 'm2', 'm²' ), true ) ? 'm²' : $unit;
		$pcs   = fhb_num( isset( $row['Quy cách đóng gói (viên/thùng)'] ) ? $row['Quy cách đóng gói (viên/thùng)'] : '' );
		$dm    = fhb_num( isset( $row['Định mức gạch (viên/m²)'] ) ? $row['Định mức gạch (viên/m²)'] : '' );
		$m2pt  = ( $pcs && $dm ) ? $pcs / $dm : 0;
		$sale  = $price;
		$reg   = '';
		if ( $price && 'm²' === $unit && $m2pt ) {
			$sale     = round( $price * $m2pt );
			$unit_out = 'thùng';
		} elseif ( $price && 'viên' === $unit && $pcs ) {
			$sale     = round( $price * $pcs );
			$unit_out = 'thùng';
		} else {
			$unit_out = $unit;
			if ( 'm²' === $unit && $price ) {
				$warn[] = 'thiếu viên/thùng hoặc định mức → bán theo m²';
			}
		}
		$meta['_fhb_unit_price']      = $price;
		$meta['_fhb_unit_price_unit'] = $unit;
		$meta['spec_m2_thung']        = $m2pt ? round( $m2pt, 3 ) : '';
		$meta['product_pcs']          = $pcs ? (int) $pcs : '';
		$size                         = isset( $row['Kích thước (cm)'] ) ? fhb_normalize_value( $row['Kích thước (cm)'], 'kich-thuoc' ) : '';
		$meta['product_size']         = $size ? str_replace( 'x', ' x ', $size ) . ' cm' : '';
	} else {
		$sale = fhb_num( isset( $row['Giá bán (VND)'] ) ? $row['Giá bán (VND)'] : '' );
		$reg  = fhb_num( isset( $row['Giá gốc (VND)'] ) ? $row['Giá gốc (VND)'] : '' );
		$unit_out = mb_strtolower( trim( isset( $row['Đơn vị bán'] ) ? $row['Đơn vị bán'] : '' ) );
	}
	if ( ! $sale ) {
		$warn[] = 'chưa có giá (hiện "Liên hệ")';
	}

	$exists = fhb_find_by_sku( $sku );
	$attrs  = fhb_row_attributes( $group, $row, $dry );
	if ( $dry ) {
		$a = array();
		foreach ( $attrs as $k => $v ) {
			$a[] = $k . ': ' . implode( ', ', $v );
		}
		return array( $exists ? 'update' : 'create', $name . ' · ' . $cat_label . ( $a ? ' · ' . implode( ' | ', $a ) : '' ) . ( $warn ? ' ⚠ ' . implode( '; ', $warn ) : '' ) );
	}

	$p = $exists && $exists->is_type( 'simple' ) ? $exists : new WC_Product_Simple();
	$p->set_name( $name );
	$p->set_sku( $sku );
	$status = isset( $row['Tình trạng hàng'] ) ? $row['Tình trạng hàng'] : '';
	$p->set_status( 'ngừng kinh doanh' === mb_strtolower( trim( $status ) ) ? 'draft' : 'publish' );
	$p->set_stock_status( fhb_stock_status( $status ) );
	if ( $reg && $sale && $reg > $sale ) {
		$p->set_regular_price( (string) $reg );
		$p->set_sale_price( (string) $sale );
	} else {
		$p->set_regular_price( $sale ? (string) $sale : '' );
		$p->set_sale_price( '' );
	}
	if ( $cat_id ) {
		$p->set_category_ids( array( $cat_id ) );
	}
	if ( ! empty( $row['Mô tả ngắn'] ) ) {
		$p->set_short_description( fhb_short_desc( $row['Mô tả ngắn'] ) );
	}
	if ( ! empty( $row['Mô tả chi tiết'] ) ) {
		$p->set_description( wpautop( esc_html( $row['Mô tả chi tiết'] ) ) );
	}
	$p->set_attributes( fhb_build_wc_attributes( $attrs ) );
	if ( ! empty( $opt['images'] ) ) {
		$img = fhb_import_image( isset( $row['Ảnh đại diện URL'] ) ? $row['Ảnh đại diện URL'] : '', $name );
		if ( $img ) {
			$p->set_image_id( $img );
		}
		$gal = array();
		foreach ( fhb_split_values( isset( $row['Ảnh phụ URL'] ) ? str_replace( ' ', ',', $row['Ảnh phụ URL'] ) : '' ) as $u ) {
			$g = fhb_import_image( $u, $name );
			if ( $g ) {
				$gal[] = $g;
			}
		}
		if ( $gal ) {
			$p->set_gallery_image_ids( $gal );
		}
	}
	$pid = $p->save();
	foreach ( $brands as $b ) {
		$bid = fhb_brand_id( $b, $group );
		if ( $bid ) {
			wp_set_object_terms( $pid, array( $bid ), 'product_brand' );
		}
	}
	update_post_meta( $pid, '_fhb_group', $group );
	update_post_meta( $pid, 'product_unit', $unit_out );
	update_post_meta( $pid, '_product_unit', 'field_fhb_product_unit' );
	if ( isset( $row['Có mẫu tại showroom'] ) || isset( $row['Có mẫu showroom'] ) ) {
		$sr = isset( $row['Có mẫu tại showroom'] ) ? $row['Có mẫu tại showroom'] : $row['Có mẫu showroom'];
		update_post_meta( $pid, 'product_showroom', 'có' === mb_strtolower( trim( $sr ) ) ? '1' : '0' );
		update_post_meta( $pid, '_product_showroom', 'field_fhb_product_showroom' );
	}
	foreach ( $meta as $k => $v ) {
		update_post_meta( $pid, $k, $v );
	}
	if ( isset( $meta['product_pcs'] ) ) {
		update_post_meta( $pid, '_product_pcs', 'field_fhb_product_pcs' );
		update_post_meta( $pid, '_product_size', 'field_fhb_product_size' );
	}
	fhb_save_specs( $pid, fhb_row_specs( $group, $row ), $group );
	return array( $exists ? 'update' : 'create', $name . ' (#' . $pid . ')' . ( $warn ? ' ⚠ ' . implode( '; ', $warn ) : '' ) );
}

/** Ghi thông số riêng (xoá các khoá cũ của nhóm không còn trong sheet). */
function fhb_save_specs( $pid, $specs, $group ) {
	foreach ( fhb_schema()[ $group ]['specs'] as $s ) {
		if ( isset( $specs[ $s[0] ] ) ) {
			update_post_meta( $pid, $s[0], $specs[ $s[0] ] );
		} else {
			delete_post_meta( $pid, $s[0] );
		}
	}
}

/** Nhập 1 dòng sơn (sản phẩm biến thể theo dung tích). $rows = các dòng cùng "Mã dòng cha". */
function fhb_import_paint( $parent_code, $rows, $opt ) {
	$dry   = ! empty( $opt['dry'] );
	$first = $rows[0];
	$strip = function ( $n ) {
		return trim( preg_replace( '/\s*[\d]+([,.]\d+)?\s*(L|lít|kg)\s*$/iu', '', $n ) );
	};
	$name   = $strip( $first['Tên sản phẩm'] );
	$brands = array_filter( array( $first['Thương hiệu'] ) );
	list( $cat_id, $cat_label ) = fhb_resolve_cat( 'son', $first['Danh mục / Chuyên mục'], $brands, $dry );
	$sizes = array();
	foreach ( $rows as $r ) {
		$q = trim( $r['Quy cách (số)'] );
		$u = trim( $r['Đơn vị quy cách'] ) ? trim( $r['Đơn vị quy cách'] ) : 'L';
		$sizes[] = $q . ' ' . $u;
	}
	$exists = fhb_find_by_sku( $parent_code );
	if ( $dry ) {
		return array( $exists ? 'update' : 'create', $name . ' · ' . $cat_label . ' · ' . count( $rows ) . ' dung tích: ' . implode( ', ', $sizes ) );
	}
	// Thuộc tính: gộp mọi dòng.
	$attrs = array();
	foreach ( $rows as $r ) {
		foreach ( fhb_row_attributes( 'son', $r, false ) as $tax => $ids ) {
			$attrs[ $tax ] = array_merge( isset( $attrs[ $tax ] ) ? $attrs[ $tax ] : array(), $ids );
		}
	}
	$dt_tax  = fhb_ensure_attribute( 'dung-tich', 'Dung tích' );
	$dt_ids  = array();
	$dt_slug = array();
	foreach ( $sizes as $i => $s ) {
		$tid           = fhb_ensure_term( $s, $dt_tax );
		$dt_ids[]      = $tid;
		$t             = get_term( $tid, $dt_tax );
		$dt_slug[ $i ] = $t ? $t->slug : sanitize_title( $s );
	}
	$attrs = array( $dt_tax => $dt_ids ) + $attrs;

	$p = $exists && $exists->is_type( 'variable' ) ? $exists : new WC_Product_Variable();
	$p->set_name( $name );
	$p->set_sku( $parent_code );
	$p->set_status( 'publish' );
	if ( $cat_id ) {
		$p->set_category_ids( array( $cat_id ) );
	}
	if ( ! empty( $first['Mô tả ngắn'] ) ) {
		$p->set_short_description( fhb_short_desc( $first['Mô tả ngắn'] ) );
	}
	if ( ! empty( $first['Mô tả chi tiết'] ) ) {
		$desc = $first['Mô tả chi tiết'];
		$desc = preg_replace( '/^' . preg_quote( $first['Tên sản phẩm'], '/' ) . '\.\s*/u', '', $desc );
		$p->set_description( wpautop( esc_html( $desc ) ) );
	}
	$p->set_attributes( fhb_build_wc_attributes( $attrs, array( $dt_tax ) ) );
	$img_parent = 0;
	if ( ! empty( $opt['images'] ) ) {
		foreach ( $rows as $r ) {
			if ( ! $img_parent && ! empty( $r['Ảnh đại diện URL'] ) ) {
				$img_parent = fhb_import_image( $r['Ảnh đại diện URL'], $name );
			}
		}
		if ( $img_parent ) {
			$p->set_image_id( $img_parent );
		}
	}
	$pid = $p->save();

	// Biến thể theo dung tích, sắp xếp từ nhỏ đến lớn.
	$order = array_keys( $rows );
	usort( $order, function ( $a, $b ) use ( $rows ) {
		return fhb_num( $rows[ $a ]['Quy cách (số)'] ) <=> fhb_num( $rows[ $b ]['Quy cách (số)'] );
	} );
	foreach ( $order as $pos => $i ) {
		$r   = $rows[ $i ];
		$vid = wc_get_product_id_by_sku( $r['Mã sản phẩm (SKU)'] );
		$v   = $vid ? wc_get_product( $vid ) : null;
		if ( ! $v || ! $v->is_type( 'variation' ) ) {
			$v = new WC_Product_Variation();
		}
		$v->set_parent_id( $pid );
		$v->set_sku( $r['Mã sản phẩm (SKU)'] );
		$v->set_attributes( array( $dt_tax => $dt_slug[ $i ] ) );
		$sale = fhb_num( $r['Giá bán (VND)'] );
		$reg  = fhb_num( $r['Giá gốc (VND)'] );
		if ( $reg && $sale && $reg > $sale ) {
			$v->set_regular_price( (string) $reg );
			$v->set_sale_price( (string) $sale );
		} else {
			$v->set_regular_price( $sale ? (string) $sale : '' );
			$v->set_sale_price( '' );
		}
		$st = mb_strtolower( trim( $r['Tình trạng hàng'] ) );
		$v->set_status( 'ngừng kinh doanh' === $st ? 'private' : 'publish' );
		$v->set_stock_status( fhb_stock_status( $st ) );
		$v->set_menu_order( $pos );
		$v->set_description( trim( $r['Hình thức màu'] ) && ! fhb_is_blank_value( $r['Hình thức màu'] ) ? 'Màu: ' . $r['Hình thức màu'] . ' · Đơn vị: ' . $r['Đơn vị bán'] : '' );
		if ( ! empty( $opt['images'] ) && ! empty( $r['Ảnh đại diện URL'] ) ) {
			$vi = fhb_import_image( $r['Ảnh đại diện URL'], $name );
			if ( $vi && $vi !== $img_parent ) {
				$v->set_image_id( $vi );
			}
		}
		$v->save();
	}
	WC_Product_Variable::sync( $pid );
	foreach ( $brands as $b ) {
		$bid = fhb_brand_id( $b, 'son' );
		if ( $bid ) {
			wp_set_object_terms( $pid, array( $bid ), 'product_brand' );
		}
	}
	update_post_meta( $pid, '_fhb_group', 'son' );
	$specs = fhb_row_specs( 'son', $first );
	if ( ! empty( $first['Bộ sưu tập / Dòng'] ) ) {
		$specs['spec_bo_suu_tap'] = $first['Bộ sưu tập / Dòng'];
	}
	fhb_save_specs( $pid, $specs, 'son' );
	wc_delete_product_transients( $pid );
	return array( $exists ? 'update' : 'create', $name . ' (#' . $pid . ', ' . count( $rows ) . ' dung tích)' );
}

/* ================================================================ Đồng bộ danh mục & giá trị lọc */
function fhb_sync_lists( $group, $dry ) {
	$g    = fhb_schema()[ $group ];
	$url  = fhb_imp_sources()[ $group ];
	$log  = array();
	$made = array( 'cat' => 0, 'term' => 0, 'brand' => 0 );
	foreach ( $g['lists'] as $sheet ) {
		$rows = fhb_sheet_rows( $url, $sheet, 'A4:BZ600' );
		if ( is_wp_error( $rows ) ) {
			$log[] = '✗ ' . $rows->get_error_message();
			continue;
		}
		foreach ( $rows as $row ) {
			foreach ( $row as $col => $val ) {
				if ( fhb_is_blank_value( $val ) && 'Danh mục / Chuyên mục' !== $col ) {
					continue;
				}
				if ( 'Thương hiệu' === $col ) {
					foreach ( preg_split( '/\s*,\s*/u', $val ) as $b ) {
						if ( '' !== trim( $b ) && ! preg_match( '/^gạch\s/iu', trim( $b ) ) ) {
							$made['brand']++;
							if ( ! $dry ) {
								fhb_brand_id( trim( $b ), $group );
							}
						}
					}
				} elseif ( ( 'Loại gạch' === $col && 'gach' === $group ) || ( 'Danh mục / Chuyên mục' === $col && '' !== trim( $val ) ) ) {
					$made['cat']++;
					if ( ! $dry ) {
						fhb_resolve_cat( $group, $val, array( 'Dulux', 'Maxilite' ) );
					}
				} elseif ( isset( $g['attrs'][ $col ] ) ) {
					$a = $g['attrs'][ $col ];
					foreach ( preg_split( '/\s*;\s*|,\s+/u', $val ) as $v ) {
						$v = fhb_normalize_value( $v, $a[0] );
						if ( fhb_is_blank_value( $v ) ) {
							continue;
						}
						$made['term']++;
						if ( ! $dry ) {
							$tax = fhb_ensure_attribute( $a[0], $a[1] );
							if ( $tax ) {
								fhb_ensure_term( $v, $tax );
							}
						}
					}
				}
			}
		}
		$log[] = '✓ Đọc sheet "' . $sheet . '": ' . count( $rows ) . ' dòng.';
	}
	$log[] = sprintf( '→ %s %d danh mục, %d giá trị lọc, %d thương hiệu (giá trị đã có sẽ bỏ qua).', $dry ? 'Sẽ xử lý' : 'Đã xử lý', $made['cat'], $made['term'], $made['brand'] );
	return $log;
}

/* ================================================================ Trang quản trị */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=product', 'Nhập từ Google Sheet', 'Nhập từ Google Sheet', 'manage_woocommerce', 'fhb-import', 'fhb_import_page' );
} );

add_action( 'admin_post_fhb_import_sources', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Không có quyền.' );
	}
	check_admin_referer( 'fhb_import_sources' );
	$in  = isset( $_POST['src'] ) ? (array) wp_unslash( $_POST['src'] ) : array(); // phpcs:ignore
	$out = array();
	foreach ( fhb_schema() as $k => $g ) {
		$out[ $k ] = isset( $in[ $k ] ) ? esc_url_raw( trim( $in[ $k ] ) ) : '';
	}
	update_option( 'fhb_import_sources', $out, false );
	wp_safe_redirect( admin_url( 'edit.php?post_type=product&page=fhb-import&saved=1' ) );
	exit;
} );

function fhb_import_page() {
	$src   = fhb_imp_sources();
	$nonce = wp_create_nonce( 'fhb_import' );
	?>
	<div class="wrap fhb-imp">
		<h1>Nhập sản phẩm từ Google Sheet</h1>
		<p class="description">File Google Sheet cần chia sẻ <b>"Bất kỳ ai có đường liên kết đều xem được"</b>. Dòng 4 là tên cột, dữ liệu từ dòng 5. Sản phẩm được khớp theo <b>SKU</b>: có rồi thì cập nhật, chưa có thì tạo mới. Nên bấm <b>Chạy thử</b> trước để xem trước kết quả.</p>
		<?php if ( isset( $_GET['saved'] ) ) : ?><div class="notice notice-success is-dismissible"><p>Đã lưu link nguồn.</p></div><?php endif; // phpcs:ignore ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fhb-card">
			<h2>Link file nguồn</h2>
			<input type="hidden" name="action" value="fhb_import_sources">
			<?php wp_nonce_field( 'fhb_import_sources' ); ?>
			<?php foreach ( fhb_schema() as $k => $g ) : ?>
				<p><label><b><?php echo esc_html( $g['label'] ); ?></b> <small>(sheet nhập: "<?php echo esc_html( $g['input'] ); ?>")</small><br>
				<input type="url" class="large-text" name="src[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $src[ $k ] ); ?>"></label></p>
			<?php endforeach; ?>
			<p><button class="button">Lưu link</button></p>
		</form>

		<div class="fhb-card">
			<h2>Chạy nhập</h2>
			<p>
				<label>Nhóm sản phẩm
					<select id="fhb-group"><?php foreach ( fhb_schema() as $k => $g ) { echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $g['label'] ) . '</option>'; } ?></select>
				</label>
				&nbsp; <label><input type="checkbox" id="fhb-images" checked> Tải ảnh từ link trong sheet</label>
			</p>
			<p>
				<button class="button" data-run="lists" data-dry="1">1a. Chạy thử: danh mục & giá trị lọc</button>
				<button class="button button-primary" data-run="lists" data-dry="0">1b. Đồng bộ danh mục & giá trị lọc</button>
				&nbsp;&nbsp;
				<button class="button" data-run="products" data-dry="1">2a. Chạy thử: sản phẩm</button>
				<button class="button button-primary" data-run="products" data-dry="0">2b. Nhập sản phẩm</button>
			</p>
			<div class="fhb-progress" hidden><span></span></div>
			<pre id="fhb-log" class="fhb-log">Chưa chạy.</pre>
		</div>
	</div>
	<style>
		.fhb-imp .fhb-card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:8px 20px 16px;margin:16px 0;max-width:1100px}
		.fhb-imp .fhb-log{background:#1e1e1e;color:#d4d4d4;padding:12px;border-radius:6px;max-height:460px;overflow:auto;white-space:pre-wrap;font-size:12.5px}
		.fhb-imp .fhb-progress{height:8px;background:#e5e5e5;border-radius:4px;overflow:hidden;margin:8px 0}
		.fhb-imp .fhb-progress span{display:block;height:100%;width:0;background:#2271b1;transition:width .3s}
	</style>
	<script>
	(function ($) {
		var log = $('#fhb-log'), bar = $('.fhb-progress'), busy = false;
		function out(t) { log.append(t + '\n'); log.scrollTop(log[0].scrollHeight); }
		function post(data) { data.action = 'fhb_import'; data._ajax_nonce = '<?php echo esc_js( $nonce ); ?>'; 
			// Tự thử lại tối đa 3 lần khi máy chủ/mạng chập chờn (nhập theo SKU nên chạy lại không bị trùng).
			var d = $.Deferred(), n = 0;
			(function go() { $.post(ajaxurl, data).done(d.resolve).fail(function (x) { if (++n < 4 && x.status !== 403) { out('… mất kết nối, thử lại lần ' + n); setTimeout(go, 6000 * n); } else { d.reject(x); } }); })();
			return d.promise(); }
		$('[data-run]').on('click', function () {
			if (busy) return;
			var run = $(this).data('run'), dry = $(this).data('dry'), group = $('#fhb-group').val(), images = $('#fhb-images').is(':checked') ? 1 : 0;
			if (!dry && !confirm('Ghi dữ liệu vào website?')) return;
			busy = true; log.text(''); out((dry == 1 ? '[CHẠY THỬ – không lưu] ' : '[NHẬP THẬT] ') + $('#fhb-group option:selected').text());
			post({ step: run === 'lists' ? 'lists' : 'start', group: group, dry: dry, images: images }).done(function (r) {
				if (!r.success) { out('✗ ' + r.data); busy = false; return; }
				(r.data.log || []).forEach(out);
				if (run === 'lists') { busy = false; return; }
				var job = r.data.job, total = r.data.total, done = 0, stats = { create: 0, update: 0, skip: 0, error: 0 };
				bar.prop('hidden', false).find('span').css('width', '0');
				(function next() {
					post({ step: 'batch', job: job, offset: done }).done(function (b) {
						if (!b.success) { out('✗ ' + b.data); busy = false; return; }
						b.data.items.forEach(function (it) { stats[it[0]] = (stats[it[0]] || 0) + 1; out((it[0] === 'create' ? '＋ ' : it[0] === 'update' ? '↻ ' : it[0] === 'error' ? '✗ ' : '· ') + it[1]); });
						done = b.data.next; bar.find('span').css('width', Math.round(done / total * 100) + '%');
						if (done < total) { next(); return; }
						post({ step: 'finish', job: job }).always(function () {
							out('\nXONG: tạo mới ' + stats.create + ', cập nhật ' + stats.update + ', bỏ qua ' + stats.skip + ', lỗi ' + stats.error + '.');
							busy = false;
						});
					}).fail(function (x) { out('✗ Lỗi máy chủ (' + x.status + '). Thử lại, hoặc tắt "Tải ảnh".'); busy = false; });
				})();
			}).fail(function (x) { out('✗ Lỗi máy chủ (' + x.status + ').'); busy = false; });
		});
	})(jQuery);
	</script>
	<?php
}

add_action( 'wp_ajax_fhb_import', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_send_json_error( 'Không có quyền.' );
	}
	check_ajax_referer( 'fhb_import' );
	@set_time_limit( 300 ); // phpcs:ignore
	wp_raise_memory_limit( 'admin' );
	$step  = isset( $_POST['step'] ) ? sanitize_key( $_POST['step'] ) : ''; // phpcs:ignore
	$group = isset( $_POST['group'] ) ? sanitize_key( $_POST['group'] ) : ''; // phpcs:ignore
	$dry   = ! empty( $_POST['dry'] ); // phpcs:ignore

	if ( 'lists' === $step ) {
		if ( ! isset( fhb_schema()[ $group ] ) ) {
			wp_send_json_error( 'Nhóm không hợp lệ.' );
		}
		$log = fhb_sync_lists( $group, $dry );
		if ( ! $dry ) {
			fhb_after_import( $group );
		}
		wp_send_json_success( array( 'log' => $log ) );
	}

	if ( 'start' === $step ) {
		if ( ! isset( fhb_schema()[ $group ] ) ) {
			wp_send_json_error( 'Nhóm không hợp lệ.' );
		}
		$g    = fhb_schema()[ $group ];
		$rows = fhb_sheet_rows( fhb_imp_sources()[ $group ], $g['input'] );
		if ( is_wp_error( $rows ) ) {
			wp_send_json_error( $rows->get_error_message() );
		}
		$units = array();
		if ( 'son' === $group ) {
			$grp = array();
			foreach ( $rows as $r ) {
				$code = trim( isset( $r['Mã dòng cha (Product ID)'] ) ? $r['Mã dòng cha (Product ID)'] : '' );
				if ( '' === $code ) {
					$code = trim( isset( $r['Mã sản phẩm (SKU)'] ) ? $r['Mã sản phẩm (SKU)'] : '' );
				}
				if ( '' !== $code ) {
					$grp[ $code ][] = $r;
				}
			}
			foreach ( $grp as $code => $rs ) {
				$units[] = array( 'paint', $code, $rs );
			}
		} else {
			foreach ( $rows as $r ) {
				$units[] = array( 'simple', '', $r );
			}
		}
		$job = 'fhb_imp_' . strtolower( wp_generate_password( 10, false ) );
		set_transient( $job, array( 'group' => $group, 'dry' => $dry, 'images' => ! empty( $_POST['images'] ), 'units' => $units ), HOUR_IN_SECONDS ); // phpcs:ignore
		wp_send_json_success( array( 'job' => $job, 'total' => count( $units ), 'log' => array( 'Đọc được ' . count( $rows ) . ' dòng → ' . count( $units ) . ( 'son' === $group ? ' sản phẩm (gộp theo Mã dòng cha).' : ' sản phẩm.' ) ) ) );
	}

	if ( 'batch' === $step || 'finish' === $step ) {
		$job = isset( $_POST['job'] ) ? sanitize_key( $_POST['job'] ) : ''; // phpcs:ignore
		$d   = get_transient( $job );
		if ( ! $d ) {
			wp_send_json_error( 'Phiên nhập đã hết hạn, chạy lại.' );
		}
		if ( 'finish' === $step ) {
			if ( ! $d['dry'] ) {
				fhb_after_import( $d['group'] );
			}
			delete_transient( $job );
			wp_send_json_success( array() );
		}
		$off   = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0; // phpcs:ignore
		$size  = $d['dry'] ? 50 : ( $d['images'] ? 3 : 10 );
		$items = array();
		$opt   = array( 'dry' => $d['dry'], 'images' => $d['images'] );
		foreach ( array_slice( $d['units'], $off, $size ) as $u ) {
			try {
				$items[] = 'paint' === $u[0] ? fhb_import_paint( $u[1], $u[2], $opt ) : fhb_import_simple( $d['group'], $u[2], $opt );
			} catch ( Throwable $e ) {
				$items[] = array( 'error', ( $u[1] ? $u[1] : ( $u[2]['Mã sản phẩm (SKU)'] ?? '' ) ) . ': ' . $e->getMessage() );
			}
		}
		wp_send_json_success( array( 'items' => $items, 'next' => min( count( $d['units'] ), $off + $size ) ) );
	}
	wp_send_json_error( 'Bước không hợp lệ.' );
} );

/** Sau khi nhập: làm mới bộ đếm & bảng tra cứu của WooCommerce, thêm menu Sơn nếu cần. */
function fhb_after_import( $group ) {
	foreach ( array( 'dung-tich' => 'Dung tích', 'kich-thuoc' => 'Kích thước' ) as $slug => $label ) {
		$aid = wc_attribute_taxonomy_id_by_name( $slug );
		$att = $aid ? wc_get_attribute( $aid ) : null;
		if ( $att && 'name_num' !== $att->order_by ) {
			wc_update_attribute( $aid, array( 'name' => $label, 'slug' => $slug, 'type' => 'select', 'order_by' => 'name_num', 'has_archives' => false ) );
		}
	}
	delete_transient( 'wc_attribute_taxonomies' );
	wc_delete_product_transients();
	if ( function_exists( 'wc_update_product_lookup_tables_is_running' ) && ! wc_update_product_lookup_tables_is_running() ) {
		wc_update_product_lookup_tables();
	}
	if ( 'son' === $group ) {
		fhb_ensure_paint_menu();
	}
	_wc_term_recount( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'id=>parent' ) ), get_taxonomy( 'product_cat' ), true, false );
}

/** Thêm mục "Sơn" (mega menu dạng cột chữ) vào Menu chính, trước mục "Thương hiệu". */
function fhb_ensure_paint_menu() {
	$locs = get_nav_menu_locations();
	$root = get_term_by( 'slug', 'son', 'product_cat' );
	if ( empty( $locs['primary'] ) || ! $root ) {
		return;
	}
	$menu  = (int) $locs['primary'];
	$items = (array) wp_get_nav_menu_items( $menu );
	foreach ( $items as $it ) {
		if ( 'product_cat' === $it->object && (int) $it->object_id === (int) $root->term_id && ! $it->menu_item_parent ) {
			return;
		}
	}
	$top = wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object' => 'product_cat', 'menu-item-object-id' => $root->term_id, 'menu-item-type' => 'taxonomy', 'menu-item-status' => 'publish' ) );
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $root->term_id, 'hide_empty' => false ) ) as $c ) {
		$col = wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object' => 'product_cat', 'menu-item-object-id' => $c->term_id, 'menu-item-type' => 'taxonomy', 'menu-item-parent-id' => $top, 'menu-item-status' => 'publish' ) );
		foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $c->term_id, 'hide_empty' => false ) ) as $g ) {
			wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object' => 'product_cat', 'menu-item-object-id' => $g->term_id, 'menu-item-type' => 'taxonomy', 'menu-item-parent-id' => $col, 'menu-item-status' => 'publish' ) );
		}
	}
	// Đặt "Sơn" đứng trước "Thương hiệu".
	$order = 1;
	foreach ( (array) wp_get_nav_menu_items( $menu ) as $it ) {
		if ( $it->menu_item_parent ) {
			continue;
		}
		if ( 'Thương hiệu' === $it->title ) {
			wp_update_post( array( 'ID' => $top, 'menu_order' => $order++ ) );
		}
		if ( (int) $it->ID !== (int) $top ) {
			wp_update_post( array( 'ID' => $it->ID, 'menu_order' => $order++ ) );
		}
	}
}
