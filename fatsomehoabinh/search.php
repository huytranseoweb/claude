<?php
/**
 * Chuyên mục / thẻ / tìm kiếm bài viết.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$title = is_search() ? 'Kết quả cho “' . get_search_query() . '”' : wp_strip_all_tags( get_the_archive_title() );
$title = preg_replace( '/^(Chuyên mục|Danh mục|Thẻ|Category|Tag):\s*/u', '', $title );
?>
<div class="container blog-layout">
	<div class="blog-layout__main">
		<h1 class="blog-archive__title"><?php echo esc_html( $title ); ?></h1>
		<?php if ( is_category() && category_description() ) : ?><div class="blog-archive__desc"><?php echo wp_kses_post( category_description() ); ?></div><?php endif; ?>
		<?php if ( have_posts() ) : ?>
			<div class="post-tiles">
				<?php while ( have_posts() ) : the_post(); fhb_post_tile( get_the_ID() ); endwhile; ?>
			</div>
			<div class="pagination"><?php the_posts_pagination( array( 'prev_text' => '‹', 'next_text' => '›' ) ); ?></div>
		<?php else : ?>
			<p class="empty">Chưa có bài viết phù hợp.</p>
		<?php endif; ?>
	</div>
	<div class="blog-layout__side"><?php fhb_trending_box( $title ); ?></div>
</div>
<?php
get_footer();
