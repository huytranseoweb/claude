<?php
/**
 * Khu vực Cẩm nang nhà đẹp (blog).
 */
defined( 'ABSPATH' ) || exit;

function fhb_is_blog() {
	return is_home() || is_category() || is_tag() || is_singular( 'post' ) || ( is_search() && 'post' === get_query_var( 'post_type' ) ) || is_author() || is_date();
}

function fhb_blog_url() {
	$id = (int) get_option( 'page_for_posts' );
	return $id ? get_permalink( $id ) : home_url( '/' );
}

function fhb_blog_name() {
	$id = (int) get_option( 'page_for_posts' );
	return $id ? get_the_title( $id ) : 'Cẩm nang';
}

/** Thanh điều hướng riêng của Cẩm nang. */
function fhb_blog_nav() {
	$words = preg_split( '/\s+/u', trim( fhb_blog_name() ) );
	$small = implode( ' ', array_slice( $words, 0, count( $words ) > 2 ? 2 : 1 ) );
	$big   = implode( ' ', array_slice( $words, count( $words ) > 2 ? 2 : 1 ) );
	$big   = mb_strtoupper( mb_substr( $big, 0, 1 ) ) . mb_substr( $big, 1 );
	$parts = array( $small, $big );
	?>
	<div class="blog-nav">
		<div class="container blog-nav__in">
			<a class="blog-nav__logo" href="<?php echo esc_url( fhb_blog_url() ); ?>"><small><?php echo esc_html( $parts[0] ); ?></small><b><?php echo esc_html( isset( $parts[1] ) ? $parts[1] : '' ); ?></b></a>
			<button class="blog-nav__toggle" type="button" aria-label="Chuyên mục" data-blog-toggle><?php echo fhb_icon( 'menu', 22 ); ?></button>
			<?php
			wp_nav_menu( array(
				'theme_location' => 'blog',
				'container'      => false,
				'menu_class'     => 'blog-nav__menu',
				'fallback_cb'    => 'fhb_blog_nav_fallback',
				'depth'          => 2,
			) );
			?>
			<form class="blog-nav__search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" role="search">
				<?php echo fhb_icon( 'search', 16 ); ?>
				<input type="search" name="s" placeholder="Tìm kinh nghiệm làm nhà…" value="<?php echo esc_attr( get_search_query() ); ?>" aria-label="Tìm bài viết">
				<input type="hidden" name="post_type" value="post">
				<button type="submit">Tìm kiếm</button>
			</form>
		</div>
	</div>
	<?php
}

function fhb_blog_nav_fallback() {
	echo '<ul class="blog-nav__menu">';
	foreach ( get_categories( array( 'number' => 6, 'hide_empty' => true ) ) as $c ) {
		echo '<li><a href="' . esc_url( get_category_link( $c ) ) . '">' . esc_html( $c->name ) . '</a></li>';
	}
	echo '</ul>';
}

/** Bài xu hướng: bài gắn cờ ACF, nếu thiếu thì lấy bài mới. */
function fhb_trending_posts( $n = 5 ) {
	$ids = get_posts( array( 'numberposts' => $n, 'fields' => 'ids', 'meta_key' => 'post_trending', 'meta_value' => '1' ) );
	if ( count( $ids ) < $n ) {
		$ids = array_merge( $ids, get_posts( array( 'numberposts' => $n - count( $ids ), 'fields' => 'ids', 'post__not_in' => $ids ?: array( 0 ) ) ) );
	}
	return $ids;
}

function fhb_trending_box( $context = '' ) {
	$ids = fhb_trending_posts();
	if ( ! $ids ) {
		return;
	}
	echo '<aside class="trending"><h3>' . fhb_icon( 'trend' ) . ' Xu hướng' . ( $context ? ' <small>trong ' . esc_html( $context ) . '</small>' : '' ) . '</h3><ol>';
	foreach ( $ids as $n => $id ) {
		echo '<li><b>' . (int) ( $n + 1 ) . '</b><a class="trending__img" href="' . esc_url( get_permalink( $id ) ) . '">' . get_the_post_thumbnail( $id, 'thumbnail' ) . '</a><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></li>';
	}
	echo '</ol></aside>';
}

/** Thẻ bài viết dạng card (ảnh trên, tiêu đề dưới). */
function fhb_post_tile( $id ) {
	echo '<article class="post-tile"><a class="post-tile__img" href="' . esc_url( get_permalink( $id ) ) . '">' . get_the_post_thumbnail( $id, 'fhb-blog', array( 'loading' => 'lazy' ) ) . '</a><h3><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></h3></article>';
}

/** Banner showroom ở sidebar bài viết. */
function fhb_showroom_side() {
	?>
	<div class="side-showroom">
		<h3><?php echo nl2br( esc_html( fhb_opt( 'showroom_title', "Xem tận mắt hàng nghìn mẫu gạch\nvà TBVS tại showroom" ) ) ); ?></h3>
		<p><?php echo esc_html( fhb_opt( 'address', '' ) ); ?></p>
		<p><small><?php echo esc_html( trim( fhb_opt( 'address_time', '' ), '()' ) ); ?></small></p>
		<div class="side-showroom__btns">
			<a class="btn btn-outline-white btn-sm" href="<?php echo esc_url( fhb_opt( 'map_url', '#' ) ); ?>" target="_blank" rel="noopener">Xem chỉ đường</a>
			<a class="btn btn-outline-white btn-sm" href="#" data-modal="modal-showroom">Đăng ký ghé showroom</a>
		</div>
		<?php echo fhb_img( fhb_opt( 'showroom_image' ), 'large', 'Showroom' ); ?>
	</div>
	<?php
}

/**
 * Mục lục tự động từ H2/H3 trong bài.
 * Trả về [nội dung đã gắn id, html mục lục].
 */
function fhb_toc( $content ) {
	$items = array();
	$used  = array();
	$content = preg_replace_callback( '/<h([23])([^>]*)>(.*?)<\/h\1>/is', function ( $m ) use ( &$items, &$used ) {
		$text = wp_strip_all_tags( $m[3] );
		if ( preg_match( '/id="([^"]+)"/', $m[2], $idm ) ) {
			$id = $idm[1];
			$attrs = $m[2];
		} else {
			$id = sanitize_title( remove_accents( $text ) );
			$base = $id ? $id : 'muc';
			$i = 2;
			while ( isset( $used[ $id ] ) || ! $id ) {
				$id = $base . '-' . $i++;
			}
			$attrs = $m[2] . ' id="' . esc_attr( $id ) . '"';
		}
		$used[ $id ] = 1;
		$items[]     = array( (int) $m[1], $id, $text );
		return '<h' . $m[1] . $attrs . '>' . $m[3] . '</h' . $m[1] . '>';
	}, $content );
	if ( count( $items ) < 2 ) {
		return array( $content, '' );
	}
	$h = '<nav class="toc"><button type="button" class="toc__head" data-toc-toggle>' . fhb_icon( 'menu', 18 ) . ' Mục lục</button><ol class="toc__list">';
	$n = 0;
	foreach ( $items as $it ) {
		if ( 2 === $it[0] ) {
			$n++;
		}
		$h .= '<li class="toc--h' . $it[0] . '"><a href="#' . esc_attr( $it[1] ) . '">' . esc_html( $it[2] ) . '</a></li>';
	}
	$h .= '</ol></nav>';
	return array( $content, $h );
}

/** Chuyên mục hiển thị trên trang Cẩm nang: theo thứ tự Menu Cẩm nang (cấp 1), nếu chưa có thì theo số bài. */
function fhb_blog_sections() {
	$out  = array();
	$locs = get_nav_menu_locations();
	if ( ! empty( $locs['blog'] ) ) {
		foreach ( (array) wp_get_nav_menu_items( $locs['blog'] ) as $it ) {
			if ( ! $it->menu_item_parent && 'category' === $it->object ) {
				$t = get_term( (int) $it->object_id, 'category' );
				if ( $t && ! is_wp_error( $t ) ) {
					$out[] = $t;
				}
			}
		}
	}
	return $out ? $out : get_categories( array( 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC', 'parent' => 0 ) );
}
