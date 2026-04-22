<?php
/**
 * Template for displaying search forms in Awor Coffee Theme
 */
?>

<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="search-form-input" class="screen-reader-text"><?php echo _x( 'Search for:', 'label', 'awor-coffee' ); ?></label>
	<input type="search" id="search-form-input" class="search-field" placeholder="<?php echo esc_attr_x( 'Cari produk...', 'placeholder', 'awor-coffee' ); ?>" value="<?php echo get_search_query(); ?>" name="s" />
    <input type="hidden" name="post_type" value="product" />
	<button type="submit" class="search-submit"><i class="fas fa-search"></i></button>
</form>