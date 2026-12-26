<?php
/**
 * Material Typecho Theme
 * 404 错误页模板文件
 * 404.php
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php'); ?>

<div class="container" id="main">
    <div class="row">
        <div class="col-md-9" role="main">
            <div class="panel panel-default error-404-card">
                <div class="panel-body error-404-body">
                    <div class="error-404-code" aria-hidden="true">404</div>
                    <h1 class="error-404-title"><?php _e('页面未找到'); ?></h1>
                    <p class="error-404-desc"><?php _e('你访问的页面可能已被移动、删除，或地址拼写有误。'); ?></p>
                    <div class="error-404-actions">
                        <a class="btn btn-primary error-404-btn" href="<?php $this->options->siteUrl(); ?>"><?php _e('返回首页'); ?></a>
                        <a class="btn btn-default error-404-btn error-404-btn-secondary" href="<?php $this->options->siteUrl(); ?>" onclick="if(window.history.length>1){window.history.back();return false;}"><?php _e('返回上一页'); ?></a>
                    </div>
                </div>
            </div>
        </div>
        <?php $this->need('sidebar.php'); ?>
    </div>
</div>

<?php $this->need('footer.php'); ?>
