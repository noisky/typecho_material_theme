<?php
/**
 * Material Typecho Theme
 * 搜索结果显示模板文件
 * archive.php
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php'); ?>

<div class="container" id="main">
    <div class="row">
        <div class="col-md-9">
            <div class="panel panel-default archive-header-bar">
                <div class="archive-header-body">
                    您正在查看：<?php $this->archiveTitle([
                        'category'  =>  _t('分类<span class="archive-header-badge">%s</span>下的文章'),
                        'search'    =>  _t('包含关键字<span class="archive-header-badge">%s</span>的文章'),
                        'tag'       =>  _t('标签<span class="archive-header-badge">%s</span>下的文章'),
                        'author'    =>  _t('作者<span class="archive-header-badge">%s</span>发布的文章')
                    ], '', ''); ?>
                </div>
            </div>
            <?php if ($this->have()): ?>
                <?php while($this->next()): ?>
                <?php $this->need('post-item.php'); ?>
                <?php endwhile; ?>
                <?php else: ?>
                    <div class="panel panel-default archive-empty-card">
                        <div class="panel-body archive-empty-body">
                            <div class="archive-empty-icon" aria-hidden="true">
                                <?php echo materialIcon('search'); ?>
                            </div>
                            <h3 class="archive-empty-title"><?php _e('未找到相关文章'); ?></h3>
                            <p class="archive-empty-desc">
                                <?php if ($this->is('search')): ?>
                                    没有找到与<span class="archive-empty-keyword"><?php echo materialEsc((string) $this->getArchiveTitle()); ?></span>匹配的内容，可以换个关键词试试。
                                <?php elseif ($this->is('category')): ?>
                                    当前分类下暂时还没有文章。
                                <?php elseif ($this->is('tag')): ?>
                                    当前标签下暂时还没有文章。
                                <?php else: ?>
                                    当前条件下暂时还没有文章。
                                <?php endif; ?>
                            </p>
                            <a class="btn btn-primary archive-empty-action" href="<?php $this->options->siteUrl(); ?>"><?php _e('返回首页'); ?></a>
                        </div>
                    </div>
                <?php endif; ?>
            <?php materialPageNav($this); ?>

        </div>
        <?php $this->need('sidebar.php'); ?>
    </div>
</div>

<?php $this->need('footer.php'); ?>
