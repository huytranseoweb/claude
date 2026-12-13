<?php
/**
 * Trang danh mục / cửa hàng / kết quả tìm kiếm sản phẩm.
 */
defined( 'ABSPATH' ) || exit;
get_header( 'shop' );

$term    = is_product_taxonomy() ? get_queried_object() : null;
$is_cat  = $term && 'product_cat' === $term->taxonomy;
$current = $is_cat ? $term : null;
$is_tile = $is_cat && fhb_is_tile_cat( $current );
$exclude = array( (int) get_option( 'default_product_cat' ) );

// Hàng danh mục dạng icon: anh em cùng cấp (kèm "Tất cả ..."), hoặc con của danh mục gốc.
$sub_parent = 0;
$all_link   = null;
if ( $current ) {
	if ( $current->parent ) {
		$sub_parent = $current->parent;
		$all_link   = get_term( $current->parent, 'product_cat' );
	} else {
		$sub_parent = $current->term_id;
		$all_link   = $current;
	}
}
$subcats = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $sub_parent, 'hide_empty' => false, 'exclude' => $exclude, 'orderby' => 'menu_order' ) );

// Khối ưu đãi đầu trang: tự động (ẩn với nhánh gạch, trừ Gạch xả kho) hoặc theo cài đặt danh mục.
$hero_mode = $is_cat && function_exists( 'get_field' ) ? get_field( 'cat_hero', $current ) : '';
$show_hero = $is_cat && ( 'show' === $hero_mode || ( 'hide' !== $hero_mode && ( ! $is_tile || 'gach-xa-kho' === $current->slug ) ) );
$sale_ids  = array();
if ( $show_hero ) {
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
$hot        = $is_cat && 'gach-xa-kho' === $current->slug;
?>

<?php if ( $show_hero && ( $sale_ids || $cat_banner ) ) : ?>
	<section class="cat-hero<?php echo $hot ? ' cat-hero--hot' : ''; ?>">
		<div class="container">
			<div class="cat-hero__banner">
				<?php if ( $cat_banner ) : echo fhb_img( $cat_banner, 'full', $current->name ); else : ?>
					<span class="cat-hero__title"><b><?php echo esc_html( $hot ? 'Gạch đẹp' : $current->name ); ?></b> <em><?php echo esc_html( $cat_title ? $cat_title : ( $hot ? 'GIÁ TỐT' : 'ƯU ĐÃI SỐC' ) ); ?></em></span>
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
		<div class="subcats<?php echo $is_tile ? ' subcats--round' : ''; ?>" data-slider>
			<div class="slider__track">
				<?php if ( $all_link && $current->parent ) : ?>
					<a class="subcat" href="<?php echo esc_url( get_term_link( $all_link ) ); ?>">
						<span class="subcat__img subcat__img--all"><?php echo fhb_icon( 'tiles', 30 ); ?></span>
						<span>Tất cả <?php echo esc_html( mb_strtolower( $all_link->name ) ); ?></span>
					</a>
				<?php endif; ?>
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
		<?php get_template_part( 'template-parts/shop-filter' ); ?>

		<div class="shop-main">
			<h1 class="screen-reader-text"><?php is_search() ? printf( 'Tìm: %s', esc_html( get_search_query() ) ) : woocommerce_page_title(); ?></h1>
			<?php get_template_part( 'template-parts/shop-chips' ); ?>
			<div class="shop-bar">
				<span class="shop-bar__count"><b><?php global $wp_query; echo esc_html( number_format_i18n( $wp_query->found_posts ) ); ?></b> sản phẩm<?php echo is_search() ? ' cho “' . esc_html( get_search_query() ) . '”' : ''; ?></span>
				<?php fhb_sort_bar(); ?>
			</div>
			<?php
			if ( woocommerce_product_loop() ) {
				wc_print_notices();
				echo '<div class="grid ' . ( $is_tile ? 'grid--tiles' : 'grid--5' ) . ' products" data-infinite>';
				while ( have_posts() ) {
					the_post();
					fhb_product_card( get_the_ID(), $is_tile ? array( 'class' => 'p-card--tile', 'no_flag' => 1 ) : array() );
				}
				echo '</div>';
				echo '<div class="infinite-status" data-infinite-status></div>';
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
