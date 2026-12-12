<?php
/**
 * Mega menu cho menu chính (bấm để mở, giống mẫu).
 *
 * Quy ước trong Giao diện → Menu (bật "Lớp CSS" ở Tùy chọn hiển thị):
 *  - Mục cấp 1 có lớp "mega-icon": các mục cấp 2 là tiêu đề nhóm, cấp 3 hiển thị dạng icon (ảnh danh mục).
 *  - Mục cấp 1 không có lớp: mục cấp 2 là tiêu đề cột, cấp 3 là liên kết chữ.
 *  - Mục cấp 2 có lớp "mega-brands" + "brands-{nhóm}" (tbvs|bep|gach): hiển thị logo thương hiệu của nhóm.
 *  - Mục cấp 1 có lớp "is-hot": icon lửa màu đỏ.
 */
defined( 'ABSPATH' ) || exit;

function fhb_menu_tree( $location ) {
	$locs = get_nav_menu_locations();
	if ( empty( $locs[ $location ] ) ) {
		return array();
	}
	$items = wp_get_nav_menu_items( $locs[ $location ] );
	if ( ! $items ) {
		return array();
	}
	_wp_menu_item_classes_by_context( $items );
	$by = array();
	foreach ( $items as $it ) {
		$it->kids        = array();
		$by[ $it->ID ] = $it;
	}
	$tree = array();
	foreach ( $by as $it ) {
		if ( $it->menu_item_parent && isset( $by[ $it->menu_item_parent ] ) ) {
			$by[ $it->menu_item_parent ]->kids[] = $it;
		} else {
			$tree[] = $it;
		}
	}
	return $tree;
}

function fhb_item_has( $it, $class ) {
	return in_array( $class, (array) $it->classes, true );
}

function fhb_item_url( $it ) {
	return ( $it->url && '#' !== $it->url ) ? $it->url : '';
}

function fhb_item_icon( $it ) {
	if ( 'taxonomy' === $it->type ) {
		$t = get_term( (int) $it->object_id, $it->object );
		if ( $t && ! is_wp_error( $t ) ) {
			return fhb_term_image( $t, 'thumbnail' );
		}
	}
	return '';
}

function fhb_brand_logos( $group, $limit = 12 ) {
	if ( ! taxonomy_exists( 'product_brand' ) ) {
		return array();
	}
	$terms = get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => false ) );
	$out   = array();
	foreach ( (array) $terms as $t ) {
		$groups = (array) get_term_meta( $t->term_id, 'brand_groups', true );
		if ( $group && ! in_array( $group, $groups, true ) ) {
			continue;
		}
		$out[] = $t;
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

function fhb_render_primary_menu() {
	$tree = fhb_menu_tree( 'primary' );
	if ( ! $tree ) {
		return;
	}
	echo '<ul class="menu menu-primary">';
	foreach ( $tree as $it ) {
		$cls = array( 'menu-item' );
		if ( fhb_item_has( $it, 'is-hot' ) ) {
			$cls[] = 'is-hot';
		}
		if ( $it->current || $it->current_item_ancestor ) {
			$cls[] = 'current-menu-item';
		}
		if ( ! $it->kids ) {
			echo '<li class="' . esc_attr( implode( ' ', $cls ) ) . '"><a href="' . esc_url( $it->url ) . '">' . esc_html( $it->title ) . '</a></li>';
			continue;
		}
		$id    = 'mega-' . $it->ID;
		$icon  = fhb_item_has( $it, 'mega-icon' );
		$cls[] = 'has-mega';
		echo '<li class="' . esc_attr( implode( ' ', $cls ) ) . '">';
		echo '<button type="button" class="mega-toggle" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '">' . esc_html( $it->title ) . fhb_icon( 'chev-d', 14 ) . '</button>';
		echo '<div class="mega" id="' . esc_attr( $id ) . '"><div class="container">';

		$groups = array();
		$brands = array();
		foreach ( $it->kids as $k ) {
			if ( fhb_item_has( $k, 'mega-brands' ) ) {
				$brands[] = $k;
			} else {
				$groups[] = $k;
			}
		}

		if ( $icon ) {
			echo '<div class="mega__icon' . ( $brands ? ' has-brands' : '' ) . '"><div class="mega__groups">';
			foreach ( $groups as $g ) {
				echo '<div class="mega__group">';
				$gu = fhb_item_url( $g );
				echo '<h4>' . ( $gu ? '<a href="' . esc_url( $gu ) . '">' . esc_html( $g->title ) . '</a>' : esc_html( $g->title ) ) . '</h4><div class="mega__icons">';
				foreach ( $g->kids as $c ) {
					$img = fhb_item_icon( $c );
					echo '<a href="' . esc_url( $c->url ) . '"><span class="mega__img">' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="" loading="lazy">' : fhb_icon( 'tiles', 30 ) ) . '</span><span>' . esc_html( $c->title ) . '</span></a>';
				}
				echo '</div></div>';
			}
			echo '</div>';
			foreach ( $brands as $b ) {
				$grp = '';
				foreach ( (array) $b->classes as $c ) {
					if ( 0 === strpos( $c, 'brands-' ) ) {
						$grp = substr( $c, 7 );
					}
				}
				echo '<div class="mega__brands"><h4><a href="' . esc_url( $b->url ) . '">' . esc_html( $b->title ) . '</a></h4><div class="mega__logos">';
				foreach ( fhb_brand_logos( $grp ) as $t ) {
					$logo = fhb_term_image( $t, 'medium' );
					echo '<a href="' . esc_url( get_term_link( $t ) ) . '" title="' . esc_attr( $t->name ) . '">' . ( $logo ? '<img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $t->name ) . '" loading="lazy">' : esc_html( $t->name ) ) . '</a>';
				}
				echo '</div></div>';
			}
			echo '</div>';
		} else {
			echo '<div class="mega__text">';
			foreach ( $groups as $g ) {
				echo '<div class="mega__col"><h4>' . esc_html( $g->title ) . '</h4>';
				foreach ( $g->kids as $c ) {
					echo '<a href="' . esc_url( $c->url ) . '">' . esc_html( $c->title ) . '</a>';
				}
				if ( ! $g->kids && fhb_item_url( $g ) ) {
					echo '<a href="' . esc_url( $g->url ) . '">' . esc_html( $g->title ) . '</a>';
				}
				echo '</div>';
			}
			echo '</div>';
		}
		if ( fhb_item_url( $it ) ) {
			echo '<a class="mega__all" href="' . esc_url( $it->url ) . '">Xem tất cả ' . esc_html( mb_strtolower( $it->title ) ) . fhb_icon( 'chev-r', 16 ) . '</a>';
		}
		echo '</div></div></li>';
	}
	echo '</ul>';
}
