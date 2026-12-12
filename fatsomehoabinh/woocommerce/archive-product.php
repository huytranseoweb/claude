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
		<?php get_template_part( 'template-parts/shop-filter' ); ?>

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
