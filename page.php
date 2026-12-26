<?php
/**
 * Material Typecho Theme
 * 独立页面模板文件
 * page.php
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php'); ?>

<div class="container" id="main">
    <div class="row page-sidebar-early-row">

        <div class="col-md-9 page-content-col" role="main">
            <div class="panel panel-default">
                <div class="panel-body">
                    <h1 class="post-title"><a href="<?php $this->permalink(); ?>"><?php $this->title(); ?></a></h1>
                    <div class="post-content">
                        <?php /* 独立页在 Archive::singleHandle 阶段已提前缓存 content，早于 themeInit 注册 contentEx，需显式调用 */ echo materialAddLazyLoading($this->content, $this, null); ?>
                    </div>
                </div>
                <?php $this->need('copyright.php'); ?>
            </div>

        </div>
        <?php $this->need('sidebar.php'); ?>
        <div class="col-md-9 page-comments-col">
            <?php $this->need('comments.php'); ?>
        </div>
	</div>
</div>
    <?php $this->need('footer.php'); ?>

