<?php
/**
 * Định nghĩa dữ liệu sản phẩm theo 3 nhóm: Gạch, Thiết bị vệ sinh, Sơn.
 * Theo quy chuẩn trong 3 file Google Sheet của khách.
 *
 * - attrs : cột "Dropdown" -> thuộc tính WooCommerce (pa_*) dùng cho bộ lọc & bảng thông số.
 *           [slug, nhãn, lọc (true/false), chọn nhiều (true/false)]
 * - specs : cột "Nhập trực tiếp" -> thông số riêng (post meta), chỉ hiển thị.
 *           [meta_key, nhãn, đơn vị, kiểu (text|url|list)]
 */
defined( 'ABSPATH' ) || exit;

function fhb_schema() {
	static $s = null;
	if ( null !== $s ) {
		return $s;
	}
	$s = array(
		'gach' => array(
			'label'  => 'Gạch',
			'root'   => array( 'Gạch, đá & sàn gỗ', 'gach' ),
			'sheet'  => 'https://docs.google.com/spreadsheets/d/1LeSl7MMvejMMMQpxpVEtGLQM6dzYPN7ZuaTGGdxHdhg/edit',
			'input'  => '02. Bảng Nhập sản phẩm mẫu',
			'lists'  => array( '01. Điều chỉnh danh mục/ phân loại theo trường' ),
			'attrs'  => array(
				'Kích thước (cm)'           => array( 'kich-thuoc', 'Kích thước', true, false ),
				'Chất liệu'                 => array( 'chat-lieu', 'Chất liệu', true, false ),
				'Bề mặt'                    => array( 'be-mat', 'Bề mặt', true, false ),
				'Vân gạch'                  => array( 'van-gach', 'Vân gạch', true, true ),
				'Màu sắc'                   => array( 'mau-sac', 'Màu sắc', true, true ),
				'Hình dạng'                 => array( 'hinh-dang', 'Hình dạng', true, false ),
				'Phong cách'                => array( 'phong-cach', 'Phong cách', true, true ),
				'Không gian sử dụng'        => array( 'khong-gian', 'Không gian sử dụng', true, true ),
				'Khả năng chống trơn trượt' => array( 'chong-tron', 'Chống trơn trượt', true, false ),
				'Độ thấm hút nước'          => array( 'do-tham-hut', 'Độ thấm hút nước', false, false ),
				'Khả năng chịu lực'         => array( 'chiu-luc', 'Khả năng chịu lực', false, false ),
				'Xuất xứ'                   => array( 'xuat-xu', 'Xuất xứ', true, false ),
			),
			'specs'  => array(
				'Bộ sưu tập'                     => array( 'spec_bo_suu_tap', 'Bộ sưu tập', '', 'text' ),
				'Độ dày (mm)'                    => array( 'spec_do_day', 'Độ dày', 'mm', 'text' ),
				'Trọng lượng thùng (kg)'         => array( 'spec_trong_luong', 'Trọng lượng thùng', 'kg', 'text' ),
				'Định mức gạch (viên/m²)'        => array( 'spec_dinh_muc', 'Định mức', 'viên/m²', 'text' ),
				'Bảo hành (tháng)'               => array( 'spec_bao_hanh', 'Bảo hành', 'tháng', 'text' ),
				'Nguồn thông số URL'             => array( 'spec_nguon', 'Thông số hãng', '', 'url' ),
			),
		),
		'tbvs' => array(
			'label'  => 'Thiết bị vệ sinh',
			'root'   => array( 'Thiết bị vệ sinh', 'thiet-bi-ve-sinh' ),
			'sheet'  => 'https://docs.google.com/spreadsheets/d/1Lq27qu3qfjK7RfUZABvuS6_pEaMPekvO_beSuV7pP0w/edit',
			'input'  => 'Nhập sản phẩm',
			'lists'  => array( '01. Phân loại chung', '02. Bồn cầu', '03. Lavabo', '04. Sen vòi', '05. Bồn tắm', '06. Nắp và bồn tiểu', '07. Máy nước nóng', '08. Phụ kiện' ),
			'attrs'  => array(
				'Nơi sản xuất'              => array( 'xuat-xu', 'Xuất xứ', true, false ),
				'Kiểu thoát'                => array( 'kieu-thoat', 'Kiểu thoát', true, false ),
				'Hệ thống xả'               => array( 'he-thong-xa', 'Hệ thống xả', true, false ),
				'Kiểu xả'                   => array( 'kieu-xa', 'Kiểu xả', true, false ),
				'Loại nắp'                  => array( 'loai-nap', 'Loại nắp', true, false ),
				'Công nghệ vành'            => array( 'cong-nghe-vanh', 'Công nghệ vành', true, false ),
				'Kiểu dáng'                 => array( 'kieu-dang', 'Kiểu dáng', true, false ),
				'Kích thước (nhóm)'         => array( 'kich-thuoc-bon-cau', 'Kích thước bồn cầu', true, false ),
				'Tính năng nắp rửa'         => array( 'tinh-nang-nap', 'Tính năng nắp rửa', true, true ),
				'Vòi xịt'                   => array( 'kem-voi-xit', 'Kèm vòi xịt', true, false ),
				'Kích thước lavabo (nhóm)'  => array( 'kich-thuoc-lavabo', 'Kích thước lavabo', true, false ),
				'Lỗ xả tràn'                => array( 'lo-xa-tran', 'Lỗ xả tràn', true, false ),
				'Số lỗ cắm vòi'             => array( 'so-lo-voi', 'Số lỗ cắm vòi', true, false ),
				'Hình dáng'                 => array( 'hinh-dang', 'Hình dạng', true, false ),
				'Kèm bộ xả'                 => array( 'kem-bo-xa', 'Kèm bộ xả', true, false ),
				'Kèm vòi'                   => array( 'kem-voi', 'Kèm vòi', true, false ),
				'Chế độ nước'               => array( 'che-do-nuoc', 'Chế độ nước', true, false ),
				'Điều khiển'                => array( 'dieu-khien', 'Điều khiển', true, false ),
				'Vị trí lắp'                => array( 'vi-tri-lap', 'Vị trí lắp', true, false ),
				'Vị trí lắp vòi'            => array( 'vi-tri-lap-voi', 'Vị trí lắp vòi', true, false ),
				'Thiết kế bồn tắm'          => array( 'thiet-ke-bon-tam', 'Thiết kế bồn tắm', true, false ),
				'Kết hợp van xả'            => array( 'ket-hop-van-xa', 'Kết hợp van xả', true, false ),
				'Đầu nước vào'              => array( 'dau-nuoc-vao', 'Đầu nước vào', true, false ),
				'Loại van xả tiểu'          => array( 'loai-van-xa', 'Loại van xả tiểu', true, false ),
				'Bơm trợ lực'               => array( 'bom-tro-luc', 'Bơm trợ lực', true, false ),
				'Kiểu lắp'                  => array( 'kieu-lap', 'Kiểu lắp', true, false ),
				'Chất liệu'                 => array( 'chat-lieu', 'Chất liệu', true, false ),
				'Màu sắc'                   => array( 'mau-sac', 'Màu sắc', true, true ),
				'Công nghệ / Tiện ích'      => array( 'cong-nghe', 'Công nghệ', false, true ),
				'Công nghệ nổi bật'         => array( 'cong-nghe', 'Công nghệ', false, true ),
			),
			'specs'  => array(
				'Bộ sưu tập / Dòng'                 => array( 'spec_bo_suu_tap', 'Dòng sản phẩm', '', 'text' ),
				'Kích thước chính xác (mm)'         => array( 'spec_kich_thuoc', 'Kích thước', 'mm', 'text' ),
				'Thông số lượng nước xả (L)'        => array( 'spec_luong_nuoc', 'Lượng nước xả', 'L', 'text' ),
				'Tâm xả (mm)'                       => array( 'spec_tam_xa', 'Tâm xả', 'mm', 'text' ),
				'Chế độ phun nước bát sen'          => array( 'spec_phun_bat_sen', 'Chế độ phun bát sen', '', 'text' ),
				'Chế độ phun nước tay sen'          => array( 'spec_phun_tay_sen', 'Chế độ phun tay sen', '', 'text' ),
				'Số đường nước'                     => array( 'spec_so_duong_nuoc', 'Số đường nước', '', 'text' ),
				'Số chế độ phun'                    => array( 'spec_so_che_do_phun', 'Số chế độ phun', '', 'text' ),
				'Áp lực nước (MPa)'                 => array( 'spec_ap_luc', 'Áp lực nước', 'MPa', 'text' ),
				'Lớp mạ / hoàn thiện'               => array( 'spec_lop_ma', 'Lớp mạ / hoàn thiện', '', 'text' ),
				'Dung tích (L)'                     => array( 'spec_dung_tich', 'Dung tích', 'L', 'text' ),
				'Chức năng'                         => array( 'spec_chuc_nang', 'Chức năng', '', 'text' ),
				'Model tương thích'                 => array( 'spec_model', 'Model tương thích', '', 'text' ),
				'Công suất (W)'                     => array( 'spec_cong_suat', 'Công suất', 'W', 'text' ),
				'Điện áp (V)'                       => array( 'spec_dien_ap', 'Điện áp', 'V', 'text' ),
				'Tính năng an toàn'                 => array( 'spec_an_toan', 'Tính năng an toàn', '', 'text' ),
				'Bảo hành (tháng)'                  => array( 'spec_bao_hanh', 'Bảo hành', 'tháng', 'text' ),
				'Nguồn thông số URL'                => array( 'spec_nguon', 'Thông số hãng', '', 'url' ),
			),
		),
		'son'  => array(
			'label'  => 'Sơn',
			'root'   => array( 'Sơn', 'son' ),
			'sheet'  => 'https://docs.google.com/spreadsheets/d/1NbzrTnd-dCaJEoDDADdwBH8C2zgz1J3761oq6lgn96Q/edit',
			'input'  => 'Nhập sản phẩm',
			'lists'  => array( '01. Phân loại chung' ),
			'attrs'  => array(
				'Loại sơn'          => array( 'loai-son', 'Loại sơn', true, true ),
				'Khu vực sử dụng'   => array( 'khu-vuc', 'Khu vực sử dụng', true, true ),
				'Bề mặt hoàn thiện' => array( 'be-mat', 'Bề mặt', true, true ),
				'Phân khúc'         => array( 'phan-khuc', 'Phân khúc', true, true ),
				'Gốc sơn'           => array( 'goc-son', 'Gốc sơn', true, false ),
				'Hình thức màu'     => array( 'hinh-thuc-mau', 'Hình thức màu', true, true ),
				'Nơi sản xuất'      => array( 'xuat-xu', 'Xuất xứ', true, false ),
			),
			'specs'  => array(
				'Bộ sưu tập / Dòng'             => array( 'spec_bo_suu_tap', 'Dòng sản phẩm', '', 'text' ),
				'Độ phủ thấp (m²/đv/lớp)'       => array( 'spec_do_phu', 'Độ phủ lý thuyết', '', 'text' ),
				'Đơn vị độ phủ'                 => array( 'spec_do_phu_dv', 'Đơn vị độ phủ', '', 'hidden' ),
				'Số lớp khuyến nghị'            => array( 'spec_so_lop', 'Số lớp khuyến nghị', 'lớp', 'text' ),
				'Khô bề mặt (phút)'             => array( 'spec_kho_be_mat', 'Khô bề mặt', 'phút', 'text' ),
				'Thời gian sơn lớp tiếp (giờ)'  => array( 'spec_son_lop_tiep', 'Sơn lớp tiếp sau', 'giờ', 'text' ),
				'Bề mặt thi công'               => array( 'spec_be_mat_thi_cong', 'Bề mặt thi công', '', 'text' ),
				'Dụng cụ thi công'              => array( 'spec_dung_cu', 'Dụng cụ thi công', '', 'text' ),
				'Pha loãng / Tỷ lệ'             => array( 'spec_pha_loang', 'Pha loãng', '', 'text' ),
				'Điều kiện thi công'            => array( 'spec_dieu_kien', 'Điều kiện thi công', '', 'text' ),
				'Tính năng / Công nghệ'         => array( 'spec_tinh_nang', 'Tính năng', '', 'list' ),
				'Hệ sơn khuyến nghị'            => array( 'spec_he_son', 'Hệ sơn khuyến nghị', '', 'text' ),
				'TDS URL'                       => array( 'spec_tds', 'Tài liệu kỹ thuật (TDS)', '', 'url' ),
				'Nguồn thông số URL'            => array( 'spec_nguon', 'Thông số hãng', '', 'url' ),
			),
		),
	);
	return $s;
}

/** Giá trị coi như "không có" (không tạo giá trị lọc). */
function fhb_is_blank_value( $v ) {
	$v = function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( (string) $v ) ) : strtolower( trim( (string) $v ) );
	return '' === $v || in_array( $v, array( 'không áp dụng', 'khác', 'theo thông số hãng', 'n/a', '-' ), true );
}

/** Danh sách thuộc tính duy nhất (slug => [nhãn, lọc]) theo thứ tự khai báo. */
function fhb_schema_attributes() {
	$out = array();
	foreach ( fhb_schema() as $g ) {
		foreach ( $g['attrs'] as $a ) {
			if ( ! isset( $out[ $a[0] ] ) ) {
				$out[ $a[0] ] = array( 'label' => $a[1], 'filter' => $a[2], 'multi' => $a[3] );
			}
		}
	}
	$out['dung-tich'] = array( 'label' => 'Dung tích', 'filter' => true, 'multi' => true );
	return $out;
}

/** Nhóm của sản phẩm (gach|tbvs|son) theo meta, hoặc theo danh mục gốc. */
function fhb_product_group( $pid ) {
	$g = get_post_meta( $pid, '_fhb_group', true );
	if ( $g && isset( fhb_schema()[ $g ] ) ) {
		return $g;
	}
	$roots = array();
	foreach ( fhb_schema() as $k => $c ) {
		$roots[ $c['root'][1] ] = $k;
	}
	$roots['phu-kien-ve-sinh'] = 'tbvs';
	$roots['bep-gia-dung']     = 'tbvs';
	foreach ( (array) wp_get_post_terms( $pid, 'product_cat', array( 'fields' => 'ids' ) ) as $tid ) {
		$anc  = get_ancestors( $tid, 'product_cat' );
		$top  = $anc ? end( $anc ) : $tid;
		$term = get_term( $top, 'product_cat' );
		if ( $term && isset( $roots[ $term->slug ] ) ) {
			return $roots[ $term->slug ];
		}
		if ( $term && in_array( $term->slug, array( 'gach-xa-kho', 'kich-thuoc-gach', 'van-gach', 'be-mat-gach' ), true ) ) {
			return 'gach';
		}
	}
	return '';
}

/** Tạo (nếu chưa có) thuộc tính toàn cục & đăng ký taxonomy ngay trong request. */
function fhb_ensure_attribute( $slug, $label ) {
	$tax = wc_attribute_taxonomy_name( $slug );
	if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
		$r = wc_create_attribute( array( 'name' => $label, 'slug' => $slug, 'type' => 'select', 'order_by' => in_array( $slug, array( 'dung-tich', 'kich-thuoc' ), true ) ? 'name_num' : 'name', 'has_archives' => false ) );
		if ( is_wp_error( $r ) ) {
			return '';
		}
		delete_transient( 'wc_attribute_taxonomies' );
	}
	if ( ! taxonomy_exists( $tax ) ) {
		register_taxonomy( $tax, array( 'product' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false ) );
	}
	return $tax;
}

/** Lấy/tạo term theo tên. */
function fhb_ensure_term( $name, $tax, $parent = 0 ) {
	$name = trim( preg_replace( '/\s+/u', ' ', (string) $name ) );
	if ( '' === $name ) {
		return 0;
	}
	$args = array( 'taxonomy' => $tax, 'name' => $name, 'hide_empty' => false, 'number' => 1 );
	if ( is_taxonomy_hierarchical( $tax ) ) {
		$args['parent'] = (int) $parent;
	}
	$found = get_terms( $args );
	if ( $found && ! is_wp_error( $found ) ) {
		return (int) $found[0]->term_id;
	}
	$r = wp_insert_term( $name, $tax, array( 'parent' => (int) $parent ) );
	if ( is_wp_error( $r ) ) {
		if ( 'term_exists' === $r->get_error_code() ) {
			return (int) $r->get_error_data();
		}
		return 0;
	}
	if ( 'product_cat' === $tax ) {
		update_term_meta( $r['term_id'], 'order', 100 ); // Danh mục mới xếp sau danh mục đã có.
	}
	return (int) $r['term_id'];
}

/** Tách ô nhiều giá trị: "A, B; C" */
function fhb_split_values( $v ) {
	$parts = preg_split( '/\s*[,;\n]\s*/u', (string) $v );
	return array_values( array_filter( array_map( 'trim', $parts ), function ( $x ) {
		return ! fhb_is_blank_value( $x );
	} ) );
}

/** Chuẩn hoá giá trị: bỏ khoảng trắng thừa, "80 × 80" -> "80x80", viết hoa chữ đầu nếu cả chuỗi IN HOA. */
function fhb_normalize_value( $v, $slug = '' ) {
	$v = trim( preg_replace( '/\s+/u', ' ', (string) $v ) );
	if ( in_array( $slug, array( 'kich-thuoc' ), true ) ) {
		$v = preg_replace( '/\s*[x×X\*]\s*/u', 'x', $v );
	}
	if ( 'phong-cach' === $slug ) {
		$v = preg_replace( '/^PHONG CÁCH\s*/u', '', $v );
		$v = trim( $v, " ()" );
		$v = preg_replace( '/\s*\(([^)]*)$/u', ' ($1)', $v );
	}
	if ( $v === mb_strtoupper( $v ) && mb_strlen( $v ) > 3 && preg_match( '/[A-ZÀ-Ỹ]{3,}/u', $v ) && 'kich-thuoc' !== $slug ) {
		$v = mb_strtoupper( mb_substr( $v, 0, 1 ) ) . mb_strtolower( mb_substr( $v, 1 ) );
	}
	if ( 'phong-cach' === $slug ) {
		$v = preg_replace_callback( '/\(([^)]*)\)/u', function ( $m ) {
			return '(' . mb_convert_case( $m[1], MB_CASE_TITLE ) . ')';
		}, $v );
	}
	if ( 'matt min' === mb_strtolower( $v ) ) {
		$v = 'Mờ mịn';
	}
	return $v;
}
