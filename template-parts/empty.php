<?php
/**
 * 空状态
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="card empty">
	<p class="empty-face text-gradient">Nothing</p>
	<p><?php echo is_search() ? '没有找到相关文章，换个关键词试试？' : '这里还没有文章。'; ?></p>
	<?php if ( is_search() ) : ?><?php get_search_form(); ?><?php endif; ?>
</div>
