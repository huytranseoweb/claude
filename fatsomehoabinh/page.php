<?php
defined( 'ABSPATH' ) || exit;
get_header();
$is_wc = function_exists( 'is_woocommerce' ) && ( is_cart() || is_checkout() || is_account_page() );
while ( have_posts() ) :
	the_post();
	$group = $is_wc ? null : fhb_page_menu_group( get_the_ID() );
	if ( $group ) :
		?>
		<div class="doc-page">
			<div class="container doc-layout">
				<article <?php post_class( 'doc-card entry' ); ?>>
					<h1 class="entry-title"><?php the_title(); ?></h1>
					<div class="entry-content"><?php the_content(); ?></div>
				</article>
				<aside class="doc-nav">
					<h2><?php echo esc_html( $group[0] ); ?></h2>
					<?php foreach ( $group[1] as $it ) : ?>
						<a class="<?php echo (int) $it->object_id === get_the_ID() ? 'is-active' : ''; ?>" href="<?php echo esc_url( $it->url ); ?>"><?php echo esc_html( $it->title ); ?></a>
					<?php endforeach; ?>
				</aside>
			</div>
		</div>
	<?php else : ?>
		<div class="container page-wrap<?php echo $is_wc ? ' page-wc' : ''; ?>">
			<article <?php post_class( 'entry entry--page' ); ?>>
				<h1 class="entry-title"><?php the_title(); ?></h1>
				<div class="entry-content"><?php the_content(); ?></div>
			</article>
		</div>
		<?php
	endif;
endwhile;
get_footer();
