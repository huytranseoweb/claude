<?php
/**
 * Trang danh mục / cửa hàng.
 */
defined( 'ABSPATH' ) || exit;
get_header( 'shop' );

$term    = is_product_taxonomy() ? get_queried_object() : null;
$is_cat  = $term && 'product_cat' === $term->taxonomy;
$current = $is_cat ? $term : null;

// Danh mục con để hiển thị dạng icon.
$sub_parent = $current ? ( $current->parent && ! get_term_children( $current->term_id, 'product_cat' ) ? $current->parent : $current->term_id ) : 0;
$subcats    = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $sub_parent, 'hide_empty' => false, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );

// Sản phẩm ưu đãi của danh mục.
$sale_ids = array();
if ( $is_cat ) {
	$sale_ids = wc_get_products( array(
		'status'   => 'publish',
		'limit'    => 10,
		'return'   => 'ids',
		'category' => array( $current->slug ),
		'include'  => array_merge( array( 0 ), wc_get_product_ids_on_sale() ),
	) );
}
$cat_banner = $is_cat && function_exists( 'get_field' ) ? get_field( 'cat_banner', $current ) : '';
$cat_title  = $is_cat && function_exists( 'get_field' ) ? get_field( 'cat_banner_title', $current ) : '';
?>

<?php if ( $is_cat && ( $sale_ids || $cat_banner ) ) : ?>
	<section class="cat-hero">
		<div class="container">
			<div class="cat-hero__banner">
				<?php if ( $cat_banner ) : echo fhb_img( $cat_banner, 'full', $current->name ); else : ?>
					<span class="cat-hero__title"><b><?php echo esc_html( $current->name ); ?></b> <em><?php echo esc_html( $cat_title ? $cat_title : 'ƯU ĐÃI SỐC' ); ?></em></span>
					<span class="cat-hero__chips"><span><?php echo fhb_icon( 'tag' ); ?> Cam kết giá tốt nhất</span><span><?php echo fhb_icon( 'shield' ); ?> 100% chính hãng</span></span>
				<?php endif; ?>
			</div>
			<?php if ( $sale_ids ) : ?>
				<div class="cat-hero__slider slider" data-slider>
					<div class="slider__track"><?php foreach ( $sale_ids as $pid ) { fhb_product_card( $pid, array( 'no_cart' => 1 ) ); } ?></div>
					<button class="slider__btn prev" aria-label="Trước"><?php echo fhb_icon( 'chev-l' ); ?></button>
					<button class="slider__btn next" aria-label="Sau"><?php echo fhb_icon( 'chev-r' ); ?></button>
				</div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<div class="container page-wrap">
	<?php do_action( 'woocommerce_before_main_content' ); ?>

	<?php if ( $subcats && ! is_wp_error( $subcats ) ) : ?>
		<div class="subcats" data-slider>
			<div class="slider__track">
				<?php foreach ( $subcats as $s ) :
					$ic = fhb_term_image( $s ); ?>
					<a class="subcat<?php echo $current && $current->term_id === $s->term_id ? ' is-active' : ''; ?>" href="<?php echo esc_url( get_term_link( $s ) ); ?>">
						<span class="subcat__img"><?php echo $ic ? '<img src="' . esc_url( $ic ) . '" alt="" loading="lazy">' : fhb_icon( 'tiles', 34 ); ?></span>
						<span><?php echo esc_html( $s->name ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
			<button class="slider__btn next" aria-label="Sau"><?php echo fhb_icon( 'chev-r' ); ?></button>
		</div>
	<?php endif; ?>

	<div class="shop-layout">
		<aside class="shop-filter" id="shop-filter">
			<div class="shop-filter__head"><b>Bộ lọc</b><button type="button" data-close-filter aria-label="Đóng"><?php echo fhb_icon( 'close' ); ?></button></div>
			<?php
			$base = $is_cat ? get_term_link( $current ) : get_permalink( wc_get_page_id( 'shop' ) );
			$keep = array();
			foreach ( array( 'orderby', 'thuong-hieu', 'min_price', 'max_price', 'showroom' ) as $k ) {
				if ( isset( $_GET[ $k ] ) ) { $keep[ $k ] = sanitize_text_field( wp_unslash( $_GET[ $k ] ) ); } // phpcs:ignore
			}
			?>
			<label class="chk"><input type="checkbox" onchange="location.href=this.checked?'<?php echo esc_js( add_query_arg( 'showroom', 1, add_query_arg( $keep, $base ) ) ); ?>':'<?php echo esc_js( remove_query_arg( 'showroom', add_query_arg( $keep, $base ) ) ); ?>'" <?php checked( ! empty( $keep['showroom'] ) ); ?>> Có mẫu ở showroom</label>

			<details class="f-group" open>
				<summary>Giá</summary>
				<form class="price-form" method="get" action="<?php echo esc_url( $base ); ?>">
					<?php foreach ( $keep as $k => $v ) { if ( ! in_array( $k, array( 'min_price', 'max_price' ), true ) ) { echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; } } ?>
					<input type="number" name="min_price" min="0" step="10000" placeholder="Từ" value="<?php echo esc_attr( isset( $keep['min_price'] ) ? $keep['min_price'] : '' ); ?>">
					<input type="number" name="max_price" min="0" step="10000" placeholder="Đến" value="<?php echo esc_attr( isset( $keep['max_price'] ) ? $keep['max_price'] : '' ); ?>">
					<button class="btn btn-primary btn-sm" type="submit">Áp dụng</button>
				</form>
			</details>

			<?php
			$root = $current ? $current : null;
			if ( $root && $root->parent ) {
				$root = get_term( $root->parent, 'product_cat' );
			}
			$fcats = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $root ? $root->term_id : 0, 'hide_empty' => false, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
			if ( $fcats && ! is_wp_error( $fcats ) ) :
				?>
				<details class="f-group" open>
					<summary>Chuyên mục</summary>
					<ul class="f-radio">
						<?php if ( $root ) : ?><li><a class="<?php echo $current && $current->term_id === $root->term_id ? 'is-active' : ''; ?>" href="<?php echo esc_url( get_term_link( $root ) ); ?>">Tất cả</a></li><?php endif; ?>
						<?php foreach ( $fcats as $c ) : ?>
							<li><a class="<?php echo $current && $current->term_id === $c->term_id ? 'is-active' : ''; ?>" href="<?php echo esc_url( get_term_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</details>
			<?php endif; ?>

			<?php
			if ( taxonomy_exists( 'product_brand' ) ) :
				$bargs = array( 'taxonomy' => 'product_brand', 'hide_empty' => true );
				if ( $is_cat ) {
					$ids = get_posts( array( 'post_type' => 'product', 'numberposts' => 300, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'terms' => $current->term_id ) ) ) );
					$brands = $ids ? wp_get_object_terms( $ids, 'product_brand' ) : array();
				} else {
					$brands = get_terms( $bargs );
				}
				if ( $brands && ! is_wp_error( $brands ) ) :
					$sel = isset( $keep['thuong-hieu'] ) ? explode( ',', $keep['thuong-hieu'] ) : array();
					?>
					<details class="f-group" open>
						<summary>Thương hiệu</summary>
						<div class="f-brands">
							<?php foreach ( $brands as $b ) :
								$on  = in_array( $b->slug, $sel, true );
								$url = $on ? remove_query_arg( 'thuong-hieu', add_query_arg( $keep, $base ) ) : add_query_arg( 'thuong-hieu', $b->slug, add_query_arg( $keep, $base ) );
								$bl  = fhb_term_image( $b, 'medium' );
								?>
								<a class="<?php echo $on ? 'is-active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo $bl ? '<img src="' . esc_url( $bl ) . '" alt="' . esc_attr( $b->name ) . '">' : esc_html( $b->name ); ?></a>
							<?php endforeach; ?>
						</div>
					</details>
				<?php endif; endif; ?>
		</aside>

		<div class="shop-main">
			<div class="shop-bar">
				<?php if ( is_search() ) : ?><h1 class="shop-bar__title">Tìm: “<?php echo esc_html( get_search_query() ); ?>”</h1><?php else : ?><h1 class="shop-bar__title"><?php woocommerce_page_title(); ?></h1><?php endif; ?>
				<span class="shop-bar__count"><?php global $wp_query; echo esc_html( number_format_i18n( $wp_query->found_posts ) ); ?> sản phẩm</span>
				<button type="button" class="btn btn-light btn-sm filter-toggle" data-open-filter>Bộ lọc</button>
				<?php woocommerce_catalog_ordering(); ?>
			</div>
			<?php
			if ( woocommerce_product_loop() ) {
				wc_print_notices();
				echo '<div class="grid grid--5 products">';
				while ( have_posts() ) {
					the_post();
					fhb_product_card( get_the_ID() );
				}
				echo '</div>';
				woocommerce_pagination();
			} else {
				do_action( 'woocommerce_no_products_found' );
			}
			?>
			<?php if ( $is_cat && $current->description ) : ?>
				<div class="term-desc entry-content"><?php echo wp_kses_post( wpautop( $current->description ) ); ?></div>
			<?php endif; ?>
		</div>
	</div>
	<?php do_action( 'woocommerce_after_main_content' ); ?>
</div>
<?php
get_footer( 'shop' );
