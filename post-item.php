<?php
/**
 * Material Typecho Theme
 * 文章列表卡片局部模板
 * post-item.php
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
?>
<div class="panel panel-default">
    <div class="panel-body">
        <h2 class="post-title"><a href="<?php $this->permalink(); ?>"><?php $this->title(); ?></a></h2>
        <div class="post-meta">
            <span>#&nbsp;作者：<a href="<?php $this->author->permalink(); ?>"><?php $this->author(); ?></a></span>
            <span>/&nbsp;&nbsp;分类：<?php $this->category(','); ?></span>
            <span>/&nbsp;&nbsp;评论：<a href="<?php $this->permalink(); ?>"><?php $this->commentsNum('%d 评论'); ?></a> </span>
            <span>/&nbsp;&nbsp;时间：<?php $this->date('Y-m-d H:i'); ?></span>
        </div>
        <div class="post-content">
            <?php $this->content('- 阅读剩余部分 -'); ?>
        </div>
    </div>
</div>
