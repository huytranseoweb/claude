<?php defined( 'ABSPATH' ) || exit; ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">Bỏ qua tới nội dung</a>
<?php
$hd = fhb_header();
if ( $hd['tb_show'] ) :
	$tb_tag = $hd['tb_link'] ? 'a' : 'div';
	?>
	<<?php echo $tb_tag; ?> class="topbar<?php echo $hd['tb_img'] ? ' topbar--img' : ''; ?>"<?php echo $hd['tb_link'] ? ' href="' . esc_url( $hd['tb_link'] ) . '"' : ''; ?>>
		<?php if ( $hd['tb_img'] ) : ?>
			<picture>
				<?php if ( $hd['tb_img_m'] ) : ?><source media="(max-width:640px)" srcset="<?php echo esc_url( wp_get_attachment_image_url( $hd['tb_img_m'], 'full' ) ); ?>"><?php endif; ?>
				<img src="<?php echo esc_url( wp_get_attachment_image_url( $hd['tb_img'], 'full' ) ); ?>" alt="<?php echo esc_attr( $hd['tb_text'] ); ?>">
			</picture>
		<?php else : ?>
			<span class="topbar__inner container">
				<?php if ( $hd['tb_pill_l'] ) : ?><span class="topbar__pill"><?php echo esc_html( $hd['tb_pill_l'] ); ?></span><?php endif; ?>
				<span class="topbar__text"><?php echo esc_html( $hd['tb_text'] ); ?></span>
				<?php if ( $hd['tb_btn'] ) : ?><span class="topbar__btn"><?php echo esc_html( $hd['tb_btn'] ); ?> ›</span><?php endif; ?>
				<?php if ( $hd['tb_pill_r'] ) : ?><span class="topbar__pill"><?php echo esc_html( $hd['tb_pill_r'] ); ?></span><?php endif; ?>
			</span>
		<?php endif; ?>
	</<?php echo $tb_tag; ?>>
<?php endif; ?>

<header class="site-header" id="top">
	<div class="container header-main">
		<button class="nav-toggle" aria-label="Mở menu" data-open-nav><?php echo fhb_icon( 'menu', 22 ); ?><small>Menu</small></button>
		<div class="logo">
			<?php if ( has_custom_logo() ) : the_custom_logo(); else : ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="logo-text" rel="home"><span class="logo-mark">HB</span><span><b><?php bloginfo( 'name' ); ?></b><small>HOME</small></span></a>
			<?php endif; ?>
		</div>
		<form class="hsearch" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get">
			<?php echo fhb_icon( 'search' ); ?>
			<input type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php echo esc_attr( $hd['search_ph'] ); ?>" aria-label="Tìm kiếm">
			<?php if ( class_exists( 'WooCommerce' ) && 'product' === $hd['search_scope'] ) : ?><input type="hidden" name="post_type" value="product"><?php endif; ?>
			<?php if ( $hd['search_btn'] ) : ?><button type="submit"><?php echo esc_html( $hd['search_btn'] ); ?></button><?php endif; ?>
		</form>
		<?php if ( $hd['hl_show'] && $hd['hl_number'] ) : ?>
		<a class="hotline" href="<?php echo esc_attr( fhb_tel( $hd['hl_number'] ) ); ?>">
			<?php echo fhb_icon( 'phone', 24 ); ?>
			<span><b><?php echo esc_html( $hd['hl_number'] ); ?></b><?php if ( $hd['hl_sub'] ) : ?><small><?php echo esc_html( $hd['hl_sub'] ); ?></small><?php endif; ?></span>
		</a>
		<?php endif; ?>
		<?php if ( class_exists( 'WooCommerce' ) ) : ?>
			<?php if ( $hd['acc_show'] ) : ?><a class="hbtn hbtn-account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><span><?php echo esc_html( $hd['acc_label'] ); ?></span><?php echo fhb_icon( 'user', 18 ); ?></a><?php endif; ?>
			<?php if ( $hd['wish_show'] ) : ?><a class="hbtn hbtn-wish" href="<?php echo esc_url( fhb_wishlist_url() ); ?>"><span><?php echo esc_html( $hd['wish_label'] ); ?></span><?php echo fhb_icon( 'heart', 18 ); ?><span class="wish-count" data-wish-count hidden>0</span></a><?php endif; ?>
			<a class="hbtn hbtn-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><span><?php echo esc_html( $hd['cart_label'] ); ?></span><?php echo fhb_icon( 'cart', 18 ); ?><span class="cart-count"><?php echo WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0; ?></span></a>
		<?php endif; ?>
	</div>
	<nav class="container header-nav" aria-label="Menu chính">
		<?php fhb_render_primary_menu(); ?>
		<div class="header-nav__right">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'secondary',
				'container'      => false,
				'menu_class'     => 'menu menu-secondary',
				'fallback_cb'    => false,
				'depth'          => 1,
			) );
			?>
			<?php if ( $hd['sr_show'] ) : ?><a class="showroom-btn" href="<?php echo esc_url( $hd['sr_link'] ? $hd['sr_link'] : fhb_showroom_url() ); ?>"><b><?php echo esc_html( $hd['sr_title'] ); ?></b><?php if ( $hd['sr_sub'] ) : ?><small><?php echo esc_html( $hd['sr_sub'] ); ?></small><?php endif; ?></a><?php endif; ?>
		</div>
	</nav>
</header>
<div class="mega-backdrop" data-mega-close></div>

<div class="mnav" id="mnav" aria-hidden="true">
	<div class="mnav__bg" data-close-nav></div>
	<div class="mnav__panel">
		<div class="mnav__head"><b>Danh mục</b><button data-close-nav aria-label="Đóng"><?php echo fhb_icon( 'close' ); ?></button></div>
		<?php
		wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'mnav__menu', 'fallback_cb' => false ) );
		wp_nav_menu( array( 'theme_location' => 'secondary', 'container' => false, 'menu_class' => 'mnav__menu', 'fallback_cb' => false ) );
		?>
		<?php if ( class_exists( 'WooCommerce' ) ) : ?><a class="mnav__acc" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php echo fhb_icon( 'user', 18 ); ?> Tài khoản</a><?php endif; ?>
		<?php if ( $hd['hl_number'] ) : ?><a class="btn btn-primary btn-block" href="<?php echo esc_attr( fhb_tel( $hd['hl_number'] ) ); ?>"><?php echo fhb_icon( 'phone' ); ?> <?php echo esc_html( $hd['hl_number'] ); ?></a><?php endif; ?>
	</div>
</div>

<?php if ( fhb_is_blog() ) { fhb_blog_nav(); } ?>
<?php fhb_breadcrumb(); ?>
<main id="main" class="site-main">
