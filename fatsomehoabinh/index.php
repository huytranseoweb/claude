<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="container page-wrap">
	<header class="page-head">
		<h1><?php
		if ( is_home() && get_option( 'page_for_posts' ) ) {
			echo esc_html( get_the_title( get_option( 'page_for_posts' ) ) );
		} elseif ( is_search() ) {
			echo 'Kết quả tìm kiếm: ' . esc_html( get_search_query() );
		} elseif ( is_archive() ) {
			echo wp_kses_post( get_the_archive_title() );
		} else {
			echo 'Tin tức';
		}
		?></h1>
	</header>
	<div class="layout-sidebar">
		<div>
			<?php if ( have_posts() ) : ?>
				<div class="post-grid">
					<?php while ( have_posts() ) : the_post(); ?>
						<article <?php post_class( 'post-card' ); ?>>
							<a class="post-card__img" href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'fhb-blog' ); ?></a>
							<div>
								<span class="post-card__date"><?php echo esc_html( get_the_date() ); ?></span>
								<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
								<p><?php echo esc_html( get_the_excerpt() ); ?></p>
							</div>
						</article>
					<?php endwhile; ?>
				</div>
				<div class="pagination"><?php the_posts_pagination( array( 'prev_text' => '‹', 'next_text' => '›' ) ); ?></div>
			<?php else : ?>
				<p>Không tìm thấy nội dung phù hợp.</p>
			<?php endif; ?>
		</div>
		<?php get_sidebar(); ?>
	</div>
</div>
<?php
get_footer();
