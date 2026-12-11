<?php
/**
 * Trang chủ – toàn bộ nội dung nhập bằng ACF (Trang → Trang chủ).
 */
defined( 'ABSPATH' ) || exit;
get_header();

$hm   = (array) fhb_opt( 'hero_main', array() );
$hs1  = (array) fhb_opt( 'hero_sub1', array() );
$hs2  = (array) fhb_opt( 'hero_sub2', array() );
$lines = function ( $txt ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $txt ) as $l ) {
		if ( trim( $l ) !== '' ) {
			$out[] = array_map( 'trim', explode( '|', $l ) );
		}
	}
	return $out;
};
?>

<!-- HERO -->
<section class="hero container">
	<div class="hero__main">
		<a class="banner banner--main" href="<?php echo esc_url( ! empty( $hm['link'] ) ? $hm['link'] : '#' ); ?>">
			<?php echo fhb_img( isset( $hm['image'] ) ? $hm['image'] : '', 'full', isset( $hm['title'] ) ? $hm['title'] : '', 'banner__bg' ); ?>
			<span class="banner__content">
				<?php if ( ! empty( $hm['tag'] ) ) : ?><span class="banner__tag"><?php echo esc_html( $hm['tag'] ); ?></span><?php endif; ?>
				<?php if ( ! empty( $hm['title'] ) ) : ?><span class="banner__title"><?php echo esc_html( $hm['title'] ); ?></span><?php endif; ?>
				<?php if ( ! empty( $hm['desc'] ) ) : ?><span class="banner__desc"><?php echo esc_html( $hm['desc'] ); ?></span><?php endif; ?>
				<span class="banner__stats">
					<?php foreach ( $lines( isset( $hm['stats'] ) ? $hm['stats'] : '' ) as $s ) : ?>
						<span><b><?php echo esc_html( $s[0] ); ?></b><small><?php echo esc_html( isset( $s[1] ) ? $s[1] : '' ); ?></small></span>
					<?php endforeach; ?>
					<?php if ( ! empty( $hm['btn'] ) ) : ?><span class="banner__btn banner__btn--red"><?php echo esc_html( $hm['btn'] ); ?> ›</span><?php endif; ?>
				</span>
			</span>
		</a>
		<div class="hero__subs">
			<?php foreach ( array( $hs1, $hs2 ) as $b ) : ?>
				<a class="banner banner--sub" href="<?php echo esc_url( ! empty( $b['link'] ) ? $b['link'] : '#' ); ?>">
					<?php echo fhb_img( isset( $b['image'] ) ? $b['image'] : '', 'large', isset( $b['title'] ) ? $b['title'] : '', 'banner__bg' ); ?>
					<span class="banner__content">
						<span class="banner__title"><?php echo esc_html( isset( $b['title'] ) ? $b['title'] : '' ); ?></span>
						<?php if ( ! empty( $b['btn'] ) ) : ?><span class="banner__btn"><?php echo esc_html( $b['btn'] ); ?> ›</span><?php endif; ?>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
	<aside class="usp-box">
		<h2><?php echo esc_html( fhb_opt( 'usp_title', 'Gạch và thiết bị vệ sinh chính hãng, giá tốt' ) ); ?></h2>
		<ul>
			<?php foreach ( $lines( fhb_opt( 'usp_items', "truck|Giao hàng nhanh toàn quốc\ntag|Báo giá cạnh tranh\nshield|Cam kết chính hãng 100%\nhandshake|Nhiều năm kinh nghiệm" ) ) as $u ) : ?>
				<li><?php echo fhb_icon( $u[0], 36 ); ?><span><?php echo esc_html( isset( $u[1] ) ? $u[1] : '' ); ?></span></li>
			<?php endforeach; ?>
		</ul>
	</aside>
</section>

<!-- DỊCH VỤ -->
<section class="features container">
	<?php foreach ( $lines( fhb_opt( 'features', "cube|Phối cảnh|3D miễn phí|#\ntruck|Giao nhanh|nội thành|#\nshield|Bảo hành|chính hãng|#\nheadset|Tư vấn|nhanh chóng|#\nbuilding|Hỗ trợ|dự án lớn|#" ) ) as $f ) : ?>
		<a class="feature" href="<?php echo esc_url( isset( $f[3] ) ? $f[3] : '#' ); ?>"><?php echo fhb_icon( $f[0], 48 ); ?><span><?php echo esc_html( isset( $f[1] ) ? $f[1] : '' ); ?><br><?php echo esc_html( isset( $f[2] ) ? $f[2] : '' ); ?></span></a>
	<?php endforeach; ?>
</section>

<?php
/* DEAL HÔM NAY */
if ( fhb_flag( 'deal_show' ) && class_exists( 'WooCommerce' ) ) :
	$deal_ids = (array) fhb_opt( 'deal_products', array() );
	if ( ! $deal_ids ) {
		$deal_ids = array_slice( wc_get_product_ids_on_sale(), 0, 10 );
	}
	if ( $deal_ids ) :
		?>
		<section class="deal container">
			<div class="deal__head">
				<h2><?php echo fhb_icon( 'fire', 38 ); ?><?php echo esc_html( fhb_opt( 'deal_title', 'Deal hời hôm nay' ) ); ?></h2>
				<div class="countdown" data-countdown><span data-h>00</span>:<span data-m>00</span>:<span data-s>00</span></div>
			</div>
			<div class="deal__grid">
				<?php foreach ( array_slice( $deal_ids, 0, 10 ) as $pid ) { fhb_product_card( (int) $pid, array( 'auto_badge' => 1, 'no_brand' => 1, 'no_flag' => 1 ) ); } ?>
			</div>
		</section>
		<?php
	endif;
endif;

/* KHỐI DANH MỤC */
if ( fhb_opt( 'block1_cat' ) ) {
	get_template_part( 'template-parts/cat-block', null, array(
		'cat'         => fhb_opt( 'block1_cat' ),
		'title'       => fhb_opt( 'block1_title' ),
		'style'       => 1,
		'icon'        => 'toilet',
		'banner'      => fhb_opt( 'block1_banner' ),
		'banner_link' => fhb_opt( 'block1_banner_link' ),
		'icons'       => fhb_opt( 'block1_icons', array() ),
	) );
}
if ( fhb_opt( 'block2_cat' ) ) {
	get_template_part( 'template-parts/cat-block', null, array(
		'cat'         => fhb_opt( 'block2_cat' ),
		'title'       => fhb_opt( 'block2_title' ),
		'style'       => 2,
		'icon'        => 'tiles',
		'banner'      => fhb_opt( 'block2_banner' ),
		'banner_link' => fhb_opt( 'block2_banner_link' ),
	) );
}
?>

<!-- SHOWROOM -->
<section class="container">
	<div class="showroom">
		<div class="showroom__text">
			<h2><?php echo nl2br( esc_html( fhb_opt( 'showroom_title', "Xem tận mắt hàng nghìn mẫu gạch\nvà thiết bị vệ sinh tại showroom" ) ) ); ?></h2>
			<p><?php echo fhb_icon( 'pin', 26 ); ?><?php echo esc_html( fhb_opt( 'address', '' ) ); ?></p>
			<p><?php echo fhb_icon( 'clock', 26 ); ?><?php echo esc_html( trim( fhb_opt( 'address_time', '8:00 - 21:00' ), '()' ) ); ?></p>
			<div class="showroom__btns">
				<a class="btn btn-outline-white" href="<?php echo esc_url( fhb_opt( 'map_url', '#' ) ); ?>" target="_blank" rel="noopener">Xem chỉ đường <?php echo fhb_icon( 'nav', 18 ); ?></a>
				<a class="btn btn-outline-white" href="#" data-modal="modal-showroom">Đăng ký ghé showroom</a>
			</div>
		</div>
		<div class="showroom__img"><?php echo fhb_img( fhb_opt( 'showroom_image' ), 'large', 'Showroom' ); ?></div>
	</div>
</section>
<?php if ( fhb_opt( 'strip_text' ) ) : ?>
	<a class="strip" href="<?php echo esc_url( fhb_opt( 'strip_link', '#' ) ); ?>"><span class="container"><?php echo esc_html( fhb_opt( 'strip_text' ) ); ?> <?php echo fhb_icon( 'cube', 44 ); ?></span></a>
<?php endif; ?>

<?php
/* CẨM NANG */
$bq_args = array( 'posts_per_page' => 5, 'ignore_sticky_posts' => 1 );
if ( fhb_opt( 'blog_cat' ) ) {
	$bq_args['cat'] = (int) fhb_opt( 'blog_cat' );
}
$bq = new WP_Query( $bq_args );
if ( $bq->have_posts() ) :
	$tr = new WP_Query( array( 'posts_per_page' => 5, 'ignore_sticky_posts' => 1, 'meta_key' => 'post_trending', 'meta_value' => '1' ) );
	if ( ! $tr->have_posts() ) {
		$tr = new WP_Query( array( 'posts_per_page' => 5, 'offset' => 0, 'orderby' => 'comment_count', 'ignore_sticky_posts' => 1 ) );
	}
	$blog_url = get_option( 'page_for_posts' ) ? get_permalink( get_option( 'page_for_posts' ) ) : home_url( '/' );
	?>
	<section class="blog-home container">
		<h2 class="sec-title sec-title--plain"><span><?php echo esc_html( fhb_opt( 'blog_title', 'Cẩm nang nhà đẹp' ) ); ?></span></h2>
		<div class="blog-home__grid">
			<div class="blog-home__main">
				<?php $n = 0; while ( $bq->have_posts() ) : $bq->the_post(); $n++; ?>
					<article class="post-card<?php echo 1 === $n ? ' post-card--big' : ''; ?>">
						<a class="post-card__img" href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 1 === $n ? 'large' : 'fhb-blog' ); ?></a>
						<div><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><?php if ( 1 === $n ) : ?><p><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?></div>
					</article>
				<?php endwhile; wp_reset_postdata(); ?>
			</div>
			<aside class="trending">
				<h3><?php echo fhb_icon( 'trend' ); ?> Xu hướng <small>trong <?php echo esc_html( fhb_opt( 'blog_title', 'Cẩm nang' ) ); ?></small></h3>
				<ol>
					<?php $n = 0; while ( $tr->have_posts() ) : $tr->the_post(); $n++; ?>
						<li><b><?php echo (int) $n; ?></b><a class="trending__img" href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'thumbnail' ); ?></a><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></li>
					<?php endwhile; wp_reset_postdata(); ?>
				</ol>
			</aside>
		</div>
		<div class="center"><a class="btn btn-outline" href="<?php echo esc_url( $blog_url ); ?>">Khám phá kinh nghiệm làm nhà <?php echo fhb_icon( 'chev-r', 16 ); ?></a></div>
	</section>
<?php endif; ?>

<?php get_footer(); ?>
