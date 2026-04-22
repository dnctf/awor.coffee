<?php
/**
 * The sidebar containing the main widget area for the shop.
 * VERSI BARU: Langsung memanggil dynamic_sidebar tanpa wrapper tambahan.
 *
 * @package AworCoffee
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check if the sidebar has any widgets. If not, do nothing.
if ( ! is_active_sidebar( 'shop-sidebar' ) ) {
	return;
}

dynamic_sidebar( 'shop-sidebar' );