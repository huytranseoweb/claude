<?php
/**
 * Khai báo trường ACF bằng code (không cần import JSON).
 * Dùng các loại trường có trong ACF miễn phí (không dùng Repeater/Options Page).
 */
defined( 'ABSPATH' ) || exit;

/** Tạo nhanh 1 field. */
function fhb_f( $name, $label, $type = 'text', $extra = array() ) {
	return array_merge( array(
		'key'   => 'field_fhb_' . $name,
		'name'  => $name,
		'label' => $label,
		'type'  => $type,
	), $extra );
}
function fhb_tab( $label ) {
	return array( 'key' => 'field_fhb_tab_' . sanitize_title( $label ), 'label' => $label, 'type' => 'tab', 'placement' => 'left' );
}
function fhb_imgf( $name, $label, $extra = array() ) {
	return fhb_f( $name, $label, 'image', array_merge( array( 'return_format' => 'array', 'preview_size' => 'medium', 'library' => 'all' ), $extra ) );
}
function fhb_group( $name, $label, $subs, $extra = array() ) {
	foreach ( $subs as &$s ) {
		$s['key'] = 'field_fhb_' . $name . '_' . $s['name'];
	}
	return fhb_f( $name, $label, 'group', array_merge( array( 'layout' => 'block', 'sub_fields' => $subs ), $extra ) );
}

add_action( 'acf/init', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	$half = array( 'wrapper' => array( 'width' => 50 ) );
	$third = array( 'wrapper' => array( 'width' => 33 ) );

	/* ================= TRANG CHỦ + CÀI ĐẶT CHUNG ================= */
	$fields = array(
		fhb_tab( 'Thông tin chung' ),
		fhb_f( 'hotline', 'Hotline', 'text', $half ),
		fhb_f( 'hotline_time', 'Giờ hotline', 'text', $half + array( 'placeholder' => '(8:00 - 22:00)' ) ),
		fhb_f( 'address', 'Địa chỉ showroom', 'text' ),
		fhb_f( 'address_time', 'Giờ mở cửa showroom', 'text', $half ),
		fhb_f( 'map_url', 'Link Google Maps', 'url', $half ),
		fhb_f( 'showroom_label', 'Nút showroom trên menu', 'text', $half + array( 'placeholder' => 'Showroom Hòa Bình' ) ),
		fhb_f( 'email', 'Email', 'email', $half ),
		fhb_f( 'zalo', 'Zalo (số điện thoại hoặc link)', 'text', $third ),
		fhb_f( 'facebook', 'Facebook', 'url', $third ),
		fhb_f( 'youtube', 'Youtube', 'url', $third ),
		fhb_f( 'tiktok', 'TikTok', 'url', $half ),
		fhb_f( 'instagram', 'Instagram', 'url', $half ),

		fhb_tab( 'Thanh khuyến mãi' ),
		fhb_f( 'topbar_show', 'Hiện thanh khuyến mãi đầu trang', 'true_false', array( 'ui' => 1, 'default_value' => 1 ) ),
		fhb_imgf( 'topbar_image', 'Ảnh banner đầu trang (1920x60) – nếu có sẽ thay thế chữ' ),
		fhb_f( 'topbar_text', 'Nội dung chữ', 'text', array( 'default_value' => 'GẠCH XẢ KHO – SALE ĐẾN 50%' ) ),
		fhb_f( 'topbar_btn', 'Chữ nút', 'text', $half + array( 'default_value' => 'Xem ngay' ) ),
		fhb_f( 'topbar_link', 'Link', 'url', $half ),

		fhb_tab( 'Banner đầu trang' ),
		fhb_group( 'hero_main', 'Banner lớn', array(
			fhb_imgf( 'image', 'Ảnh nền (1000x400)' ),
			fhb_f( 'tag', 'Nhãn nhỏ', 'text', array( 'wrapper' => array( 'width' => 50 ) ) ),
			fhb_f( 'title', 'Tiêu đề', 'text', array( 'wrapper' => array( 'width' => 50 ) ) ),
			fhb_f( 'desc', 'Mô tả', 'text' ),
			fhb_f( 'stats', 'Số liệu (mỗi dòng: Số|Nhãn)', 'textarea', array( 'rows' => 3, 'wrapper' => array( 'width' => 50 ) ) ),
			fhb_f( 'btn', 'Chữ nút', 'text', array( 'wrapper' => array( 'width' => 25 ) ) ),
			fhb_f( 'link', 'Link nút', 'url', array( 'wrapper' => array( 'width' => 25 ) ) ),
		) ),
		fhb_group( 'hero_sub1', 'Banner nhỏ 1', array(
			fhb_imgf( 'image', 'Ảnh nền (500x210)' ),
			fhb_f( 'title', 'Tiêu đề', 'text', array( 'wrapper' => array( 'width' => 40 ) ) ),
			fhb_f( 'btn', 'Chữ nút', 'text', array( 'wrapper' => array( 'width' => 30 ) ) ),
			fhb_f( 'link', 'Link', 'url', array( 'wrapper' => array( 'width' => 30 ) ) ),
		) ),
		fhb_group( 'hero_sub2', 'Banner nhỏ 2', array(
			fhb_imgf( 'image', 'Ảnh nền (500x210)' ),
			fhb_f( 'title', 'Tiêu đề', 'text', array( 'wrapper' => array( 'width' => 40 ) ) ),
			fhb_f( 'btn', 'Chữ nút', 'text', array( 'wrapper' => array( 'width' => 30 ) ) ),
			fhb_f( 'link', 'Link', 'url', array( 'wrapper' => array( 'width' => 30 ) ) ),
		) ),
		fhb_f( 'usp_title', 'Tiêu đề khối cam kết (bên phải banner)', 'text' ),
		fhb_f( 'usp_items', 'Các cam kết (mỗi dòng: tên icon|nội dung) – icon: truck, tag, shield, handshake, award, headset', 'textarea', array( 'rows' => 4 ) ),

		fhb_tab( 'Dịch vụ nổi bật' ),
		fhb_f( 'features', 'Dịch vụ (mỗi dòng: tên icon|Dòng 1|Dòng 2|link) – icon: cube, truck, shield, headset, building', 'textarea', array( 'rows' => 6 ) ),

		fhb_tab( 'Deal hôm nay' ),
		fhb_f( 'deal_show', 'Hiển thị', 'true_false', array( 'ui' => 1, 'default_value' => 1 ) ),
		fhb_f( 'deal_title', 'Tiêu đề', 'text', array( 'default_value' => 'Deal hời hôm nay' ) ),
		fhb_f( 'deal_products', 'Chọn sản phẩm (để trống = tự lấy sản phẩm đang giảm giá)', 'relationship', array( 'post_type' => array( 'product' ), 'filters' => array( 'search', 'taxonomy' ), 'return_format' => 'id', 'max' => 15 ) ),

		fhb_tab( 'Khối danh mục 1' ),
		fhb_f( 'block1_title', 'Tiêu đề', 'text', $half ),
		fhb_f( 'block1_cat', 'Danh mục cha (các danh mục con sẽ thành tab)', 'taxonomy', $half + array( 'taxonomy' => 'product_cat', 'field_type' => 'select', 'return_format' => 'id', 'add_term' => 0, 'load_terms' => 0, 'save_terms' => 0 ) ),
		fhb_imgf( 'block1_banner', 'Banner quảng cáo (630x320)', $half ),
		fhb_f( 'block1_banner_link', 'Link banner', 'url', $half ),
		fhb_f( 'block1_icons', 'Danh mục phụ kiện hiển thị dạng icon', 'taxonomy', array( 'taxonomy' => 'product_cat', 'field_type' => 'multi_select', 'return_format' => 'id', 'add_term' => 0, 'load_terms' => 0, 'save_terms' => 0 ) ),

		fhb_tab( 'Khối danh mục 2' ),
		fhb_f( 'block2_title', 'Tiêu đề', 'text', $half ),
		fhb_f( 'block2_cat', 'Danh mục cha', 'taxonomy', $half + array( 'taxonomy' => 'product_cat', 'field_type' => 'select', 'return_format' => 'id', 'add_term' => 0, 'load_terms' => 0, 'save_terms' => 0 ) ),
		fhb_imgf( 'block2_banner', 'Banner dọc bên trái (300x620)', $half ),
		fhb_f( 'block2_banner_link', 'Link banner', 'url', $half ),

		fhb_tab( 'Showroom' ),
		fhb_imgf( 'showroom_image', 'Ảnh showroom (700x450)' ),
		fhb_f( 'showroom_title', 'Tiêu đề', 'textarea', array( 'rows' => 2 ) ),
		fhb_f( 'strip_text', 'Dải chữ bên dưới', 'text', $half ),
		fhb_f( 'tour_url', 'Link tham quan 360° (iframe: Matterport, Kuula, Google Street View…)', 'url', $half ),
		fhb_imgf( 'tour_image', 'Ảnh bìa khối tham quan 360° (1920x600)', $half ),
		fhb_f( 'tour_title', 'Chữ trên nút tham quan', 'text', $half + array( 'placeholder' => 'Bắt đầu trải nghiệm không gian' ) ),
		fhb_f( 'strip_link', 'Link dải chữ', 'url', $half ),

		fhb_tab( 'Cẩm nang' ),
		fhb_f( 'blog_title', 'Tiêu đề', 'text', $half ),
		fhb_f( 'blog_cat', 'Chuyên mục bài viết (để trống = mới nhất)', 'taxonomy', $half + array( 'taxonomy' => 'category', 'field_type' => 'select', 'return_format' => 'id', 'add_term' => 0, 'load_terms' => 0, 'save_terms' => 0, 'allow_null' => 1 ) ),

		fhb_tab( 'Chân trang & Form' ),
		fhb_f( 'feedback_title', 'Tiêu đề góp ý', 'text', $half ),
		fhb_f( 'feedback_desc', 'Mô tả góp ý', 'text', $half ),
		fhb_f( 'company_info', 'Thông tin công ty (cuối trang)', 'textarea', array( 'rows' => 3 ) ),
		fhb_imgf( 'cert_image', 'Ảnh chứng nhận (Bộ Công Thương…)', $half ),
		fhb_f( 'cert_link', 'Link chứng nhận', 'url', $half ),
		fhb_f( 'form_showroom', 'Form đăng ký ghé showroom', 'post_object', $third + array( 'post_type' => array( 'wpcf7_contact_form' ), 'return_format' => 'id', 'allow_null' => 1 ) ),
		fhb_f( 'form_feedback', 'Form góp ý', 'post_object', $third + array( 'post_type' => array( 'wpcf7_contact_form' ), 'return_format' => 'id', 'allow_null' => 1 ) ),
		fhb_f( 'form_quote', 'Form nhận báo giá', 'post_object', $third + array( 'post_type' => array( 'wpcf7_contact_form' ), 'return_format' => 'id', 'allow_null' => 1 ) ),
	);

	acf_add_local_field_group( array(
		'key'      => 'group_fhb_home',
		'title'    => 'Cài đặt giao diện & Trang chủ',
		'fields'   => $fields,
		'location' => array( array( array( 'param' => 'page_type', 'operator' => '==', 'value' => 'front_page' ) ) ),
		'style'    => 'seamless',
		'position' => 'acf_after_title',
		'hide_on_screen' => array( 'the_content', 'excerpt', 'discussion', 'comments', 'featured_image' ),
	) );

	/* ================= SẢN PHẨM ================= */
	acf_add_local_field_group( array(
		'key'      => 'group_fhb_product',
		'title'    => 'Thông tin bổ sung sản phẩm',
		'fields'   => array(
			fhb_f( 'product_unit', 'Đơn vị tính', 'text', array( 'wrapper' => array( 'width' => 25 ), 'placeholder' => 'm², thùng, bộ…' ) ),
			fhb_f( 'product_size', 'Kích thước (gạch)', 'text', array( 'wrapper' => array( 'width' => 25 ), 'placeholder' => '60 x 60 cm' ) ),
			fhb_f( 'product_badge', 'Nhãn nổi bật', 'select', array( 'wrapper' => array( 'width' => 25 ), 'choices' => array( '' => 'Không', 'hot' => 'Sản phẩm HOT', 'soc' => 'Giảm SỐC', 'new' => 'Mới về' ), 'allow_null' => 1 ) ),
			fhb_f( 'product_showroom', 'Có mẫu ở showroom', 'true_false', array( 'wrapper' => array( 'width' => 25 ), 'ui' => 1 ) ),
			fhb_f( 'product_pcs', 'Số viên / thùng (gạch bán theo thùng – để quy đổi thùng ⇄ viên)', 'number', array( 'wrapper' => array( 'width' => 50 ), 'min' => 0 ) ),
			fhb_f( 'product_specs', 'Thông số kỹ thuật (mỗi dòng: Tên|Giá trị)', 'textarea', array( 'rows' => 8 ) ),
		),
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'product' ) ) ),
		'position' => 'normal',
	) );

	/* ================= DANH MỤC SẢN PHẨM ================= */
	acf_add_local_field_group( array(
		'key'      => 'group_fhb_cat',
		'title'    => 'Giao diện danh mục',
		'fields'   => array(
			fhb_imgf( 'cat_banner', 'Banner đầu trang danh mục (1200x150)' ),
			fhb_f( 'cat_banner_title', 'Tiêu đề khối ưu đãi', 'text', array( 'placeholder' => 'ƯU ĐÃI SỐC' ) ),
			fhb_f( 'cat_filters', 'Bộ lọc hiển thị ở danh mục này (để trống = tự động theo sản phẩm; danh mục con dùng theo danh mục cha nếu để trống)', 'checkbox', array( 'choices' => array(), 'layout' => 'horizontal', 'return_format' => 'value' ) ),
			fhb_f( 'cat_hero', 'Khối ưu đãi đầu trang', 'select', array( 'choices' => array( '' => 'Tự động (ẩn với nhánh Gạch)', 'show' => 'Luôn hiện', 'hide' => 'Ẩn' ), 'allow_null' => 0 ) ),
		),
		'location' => array( array( array( 'param' => 'taxonomy', 'operator' => '==', 'value' => 'product_cat' ) ) ),
	) );

	/* ================= BÀI VIẾT ================= */
	acf_add_local_field_group( array(
		'key'      => 'group_fhb_post',
		'title'    => 'Tùy chọn bài viết',
		'fields'   => array(
			fhb_f( 'post_trending', 'Đưa vào mục Xu hướng', 'true_false', array( 'ui' => 1 ) ),
			fhb_f( 'post_related_products', 'Sản phẩm liên quan trong bài', 'relationship', array( 'post_type' => array( 'product' ), 'return_format' => 'id', 'max' => 8 ) ),
		),
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) ),
		'position' => 'side',
	) );

	/* ================= THƯƠNG HIỆU ================= */
	acf_add_local_field_group( array(
		'key'      => 'group_fhb_brand',
		'title'    => 'Hiển thị thương hiệu',
		'fields'   => array(
			fhb_f( 'brand_groups', 'Nhóm (trang Thương hiệu & mega menu)', 'checkbox', array( 'choices' => array( 'tbvs' => 'Thiết bị vệ sinh', 'bep' => 'Thiết bị bếp & gia dụng', 'gach' => 'Gạch ốp lát', 'son' => 'Sơn' ), 'return_format' => 'value' ) ),
			fhb_f( 'brand_featured', 'Thương hiệu nổi bật (ô logo lớn)', 'true_false', array( 'ui' => 1 ) ),
		),
		'location' => array( array( array( 'param' => 'taxonomy', 'operator' => '==', 'value' => 'product_brand' ) ) ),
	) );

	/* ================= TRANG LẮP ĐẶT ================= */
	acf_add_local_field_group( array(
		'key'      => 'group_fhb_install',
		'title'    => 'Nội dung trang lắp đặt',
		'fields'   => array(
			fhb_tab( 'Banner' ),
			fhb_imgf( 'install_hero_image', 'Ảnh nền banner (1920x500)' ),
			fhb_f( 'install_hero_title', 'Tiêu đề', 'text' ),
			fhb_f( 'install_hero_desc', 'Mô tả', 'textarea', array( 'rows' => 2 ) ),
			fhb_f( 'install_hero_cards', 'Thẻ nổi bật (mỗi dòng: icon|Tiêu đề|Mô tả) – icon: award, shield, tag, clock, truck, headset', 'textarea', array( 'rows' => 4 ) ),
			fhb_tab( 'Bảng giá' ),
			fhb_f( 'install_price_note_short', 'Ghi chú dưới tiêu đề', 'text' ),
			fhb_f( 'install_prices', 'Bảng giá – dòng "# Tên tab" để tạo tab, các dòng sau: Hạng mục|Dịch vụ (Lắp đặt/Tháo dỡ/Lắp thay thế)|Đơn giá', 'textarea', array( 'rows' => 16 ) ),
			fhb_f( 'install_price_note', 'Lưu ý cuối bảng giá', 'textarea', array( 'rows' => 2 ) ),
			fhb_tab( 'Quy trình' ),
			fhb_f( 'install_steps', 'Quy trình đặt lịch (mỗi dòng: Tiêu đề|Mô tả)', 'textarea', array( 'rows' => 4 ) ),
			fhb_f( 'install_process', 'Quy trình lắp đặt – dòng "# Tên tab", các dòng sau là từng bước', 'textarea', array( 'rows' => 12 ) ),
			fhb_tab( 'Công trình & chính sách' ),
			fhb_f( 'install_gallery_title', 'Tiêu đề công trình thực tế (ảnh chèn ở trình soạn thảo bằng khối Thư viện ảnh)', 'text' ),
			fhb_f( 'install_gallery_desc', 'Mô tả công trình', 'text' ),
			fhb_f( 'install_policies', 'Chính sách (mỗi dòng: icon|Tiêu đề|Mô tả) – icon: tag, shield, headset, user', 'textarea', array( 'rows' => 4 ) ),
			fhb_tab( 'Hỏi đáp' ),
			fhb_f( 'install_faq', 'Câu hỏi (mỗi dòng: Câu hỏi|Trả lời)', 'textarea', array( 'rows' => 8 ) ),
		),
		'location' => array( array( array( 'param' => 'page_template', 'operator' => '==', 'value' => 'page-templates/lap-dat.php' ) ) ),
		'position' => 'normal',
	) );

	/* ================= TRANG GIỚI THIỆU ================= */
	acf_add_local_field_group( array(
		'key'      => 'group_fhb_about',
		'title'    => 'Nội dung trang giới thiệu',
		'fields'   => array(
			fhb_tab( 'Mở đầu' ),
			fhb_imgf( 'about_hero_image', 'Ảnh nền (1920x700)' ),
			fhb_f( 'about_hero_title', 'Tiêu đề', 'text' ),
			fhb_f( 'about_intro', 'Đoạn giới thiệu', 'textarea', array( 'rows' => 6 ) ),
			fhb_tab( 'Giai đoạn hình thành' ),
			fhb_imgf( 'about_timeline_image', 'Ảnh nền' ),
			fhb_f( 'about_timeline_title', 'Tiêu đề', 'text' ),
			fhb_f( 'about_timeline_desc', 'Mô tả', 'textarea', array( 'rows' => 2 ) ),
			fhb_f( 'about_timeline', 'Mốc thời gian (mỗi dòng: Năm 1990|Nội dung)', 'textarea', array( 'rows' => 4 ) ),
			fhb_tab( 'Tầm nhìn – Sứ mệnh' ),
			fhb_imgf( 'about_vision_image', 'Ảnh nền Tầm nhìn', array( 'wrapper' => array( 'width' => 50 ) ) ),
			fhb_imgf( 'about_mission_image', 'Ảnh nền Sứ mệnh', array( 'wrapper' => array( 'width' => 50 ) ) ),
			fhb_f( 'about_vision', 'Tầm nhìn', 'textarea', array( 'rows' => 3, 'wrapper' => array( 'width' => 50 ) ) ),
			fhb_f( 'about_mission', 'Sứ mệnh', 'textarea', array( 'rows' => 3, 'wrapper' => array( 'width' => 50 ) ) ),
			fhb_tab( 'Triết lí & giá trị' ),
			fhb_imgf( 'about_philo_image', 'Ảnh đội ngũ' ),
			fhb_f( 'about_philo', 'Triết lí kinh doanh', 'textarea', array( 'rows' => 3 ) ),
			fhb_f( 'about_values', 'Giá trị cốt lõi (mỗi dòng: Tên|Mô tả)', 'textarea', array( 'rows' => 5 ) ),
			fhb_tab( 'Giải thưởng' ),
			fhb_f( 'about_awards_desc', 'Mô tả khối Giải thưởng (ảnh giải thưởng chèn ở trình soạn thảo bằng khối Thư viện ảnh)', 'textarea', array( 'rows' => 3 ) ),
		),
		'location' => array( array( array( 'param' => 'page_template', 'operator' => '==', 'value' => 'page-templates/gioi-thieu.php' ) ) ),
		'position' => 'normal',
	) );

	/* ================= TRANG SHOWROOM ================= */
	acf_add_local_field_group( array(
		'key'      => 'group_fhb_showroom',
		'title'    => 'Nội dung trang showroom',
		'fields'   => array(
			fhb_imgf( 'sr_hero_image', 'Ảnh nền đầu trang (1920x500)' ),
			fhb_f( 'sr_hero_title', 'Tiêu đề', 'textarea', array( 'rows' => 2 ) ),
			fhb_f( 'sr_block_cat', 'Khối sản phẩm (danh mục cha)', 'taxonomy', array( 'taxonomy' => 'product_cat', 'field_type' => 'select', 'return_format' => 'id', 'add_term' => 0, 'load_terms' => 0, 'save_terms' => 0, 'allow_null' => 1, 'wrapper' => array( 'width' => 50 ) ) ),
			fhb_imgf( 'sr_block_banner', 'Banner dọc khối sản phẩm (300x620)', array( 'wrapper' => array( 'width' => 50 ) ) ),
			fhb_f( 'sr_map_embed', 'Link nhúng Google Maps (src của iframe)', 'url' ),
			fhb_imgf( 'sr_map_image', 'Ảnh bản đồ (dùng khi không có link nhúng)' ),
		),
		'location' => array( array( array( 'param' => 'page_template', 'operator' => '==', 'value' => 'page-templates/showroom.php' ) ) ),
		'position' => 'normal',
	) );
} );
