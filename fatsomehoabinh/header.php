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
<?php if ( fhb_flag( 'topbar_show' ) ) :
	$tb_img  = fhb_opt( 'topbar_image' );
	$tb_link = fhb_opt( 'topbar_link', '#' );
	?>
	<a class="topbar<?php echo $tb_img ? ' topbar--img' : ''; ?>" href="<?php echo esc_url( $tb_link ); ?>">
		<?php if ( $tb_img ) : echo fhb_img( $tb_img, 'full', fhb_opt( 'topbar_text' ) ); else : ?>
			<span class="topbar__inner container">
				<span class="topbar__pill">Gạch mới giá kho</span>
				<span class="topbar__text"><?php echo esc_html( fhb_opt( 'topbar_text', 'GẠCH XẢ KHO – SALE ĐẾN 50%' ) ); ?></span>
				<span class="topbar__btn"><?php echo esc_html( fhb_opt( 'topbar_btn', 'Xem ngay' ) ); ?> ›</span>
				<span class="topbar__pill">Sẵn hàng giao ngay</span>
			</span>
		<?php endif; ?>
	</a>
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
			<input type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Tìm gạch, thiết bị vệ sinh chính hãng…" aria-label="Tìm kiếm">
			<?php if ( class_exists( 'WooCommerce' ) ) : ?><input type="hidden" name="post_type" value="product"><?php endif; ?>
			<button type="submit">Tìm kiếm</button>
		</form>
		<a class="hotline" href="<?php echo esc_attr( fhb_tel( fhb_opt( 'hotline', '0900000000' ) ) ); ?>">
			<?php echo fhb_icon( 'phone', 24 ); ?>
			<span><b><?php echo esc_html( fhb_opt( 'hotline', '0900.000.000' ) ); ?></b><small><?php echo esc_html( fhb_opt( 'hotline_time', '(8:00-22:00)' ) ); ?></small></span>
		</a>
		<?php if ( class_exists( 'WooCommerce' ) ) : ?>
			<a class="hbtn hbtn-wish" href="<?php echo esc_url( fhb_wishlist_url() ); ?>"><span>Yêu thích</span><?php echo fhb_icon( 'heart', 18 ); ?><span class="wish-count" data-wish-count hidden>0</span></a>
			<a class="hbtn hbtn-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><span>Giỏ hàng</span><?php echo fhb_icon( 'cart', 18 ); ?><span class="cart-count"><?php echo WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0; ?></span></a>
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
			<a class="showroom-btn" href="<?php echo esc_url( fhb_showroom_url() ); ?>"><b><?php echo esc_html( fhb_opt( 'showroom_label', 'Showroom Hòa Bình' ) ); ?></b><small><?php echo esc_html( trim( fhb_opt( 'address_time', '8:00 - 21:00' ), '()' ) ); ?></small></a>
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
		<a class="btn btn-primary btn-block" href="<?php echo esc_attr( fhb_tel( fhb_opt( 'hotline', '' ) ) ); ?>"><?php echo fhb_icon( 'phone' ); ?> <?php echo esc_html( fhb_opt( 'hotline', '' ) ); ?></a>
	</div>
</div>

<?php if ( fhb_is_blog() ) { fhb_blog_nav(); } ?>
<?php fhb_breadcrumb(); ?>
<main id="main" class="site-main">
