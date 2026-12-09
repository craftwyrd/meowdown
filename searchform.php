<?php
/**
 * 搜索表单
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form class="search-form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<input class="input" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="搜索文章" aria-label="搜索文章">
	<button class="btn btn-primary" type="submit">搜索</button>
</form>
