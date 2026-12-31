<?php
/**
* Material Typecho Theme 
* 侧栏模板文件
* sidebar.php
*/
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
// 是否是文章详情页
$isArticleDetail = method_exists($this, 'is')
    && $this->is('single')
    && !$this->is('page');
// 包含标题的文章，才显示目录
$articleHasHeadings = false;
if ($isArticleDetail) {
    $articleHasHeadings = preg_match(
        '/<h[1-6]\b[^>]*>/i',
        (string) $this->content
    ) === 1;
}
?>

<?php
// 取有文章的标签，按文章数降序、同数按名称升序，最多显示 30 个
$this->widget(\Widget\Metas\Tag\Cloud::class, 'ignoreZeroCount=1&sort=count&desc=1&limit=0')->to($tagCloud);
$tagList = [];
while ($tagCloud->next()) {
    $tagList[] = ['name' => $tagCloud->name, 'url' => $tagCloud->permalink, 'count' => (int) $tagCloud->count];
}
usort($tagList, function ($a, $b) {
    return $b['count'] <=> $a['count'] ?: strcmp($a['name'], $b['name']);
});
$tagList = array_slice($tagList, 0, 30);
// 热度按文章数取对数后分 3 档（0 冷 / 1 温 / 2 热），避免超高频标签压扁其余
$tagMax = $tagList ? $tagList[0]['count'] : 0;
$tagMin = $tagList ? end($tagList)['count'] : 0;
$tagSpan = log(max($tagMax, 1)) - log(max($tagMin, 1));
// 预先拼接标签链接
$tagChipsHtml = '';
foreach ($tagList as $tagItem) {
    $tagRatio = $tagSpan > 0 ? (log(max($tagItem['count'], 1)) - log(max($tagMin, 1))) / $tagSpan : 0;
    $tagHeat = $tagRatio >= 0.66 ? 2 : ($tagRatio >= 0.33 ? 1 : 0);
    $tagChipsHtml .= '<a href="' . materialEsc($tagItem['url']) . '" rel="tag" class="tag-chip tag-heat-' . $tagHeat . '" title="' . $tagItem['count'] . ' 篇文章">' . materialEsc($tagItem['name']) . '</a>';
}
?>
<div class="col-md-3<?php if ($isArticleDetail): ?> article-sidebar<?php endif; ?>">
	<form method="post" action="<?php $this->options->siteUrl(); ?>" class="sidebar-search-form" role="search">
		<div class="sidebar-search-box">
			<input
				type="search"
				name="s"
				class="sidebar-search-input"
				placeholder="搜索文章…"
				aria-label="搜索文章"
				value="<?php echo $this->is('search') ? materialEsc((string) $this->getArchiveTitle()) : ''; ?>"
				required />
			<button class="sidebar-search-btn" id="search-btn" type="submit" aria-label="搜索"><?php echo materialIcon('search'); ?></button>
		</div>
	</form>
    <?php
    // 关于页面顶部已自带作者名片，侧边栏不再重复加载微主页。
    $isAboutTemplate = method_exists($this, 'is')
        && $this->is('page')
        && (string) $this->template === 'page-about.php';
    $microHomeEnabled = !$isAboutTemplate
        && !empty($this->options->microHome)
        && in_array('enable', (array) $this->options->microHome, true);
    ?>
    <?php if ($microHomeEnabled): ?>
    <?php
    $microAvatar = materialSafeUrl($this->options->microAvatar, ['http', 'https'], true, false);
    $microAvatar = $microAvatar !== '' ? $microAvatar : materialAssetUrl('img/author.png');
    $microName = trim((string) $this->options->microName);
    $microIntro = trim((string) $this->options->microIntro);
    $microProfileUrl = materialSafeUrl($this->options->microProfileUrl, ['http', 'https'], true, true);
    $microHomeUrl = materialSafeUrl($this->options->microHomeUrl, ['http', 'https'], true, true);
    $microWeiboUrl = materialSafeUrl($this->options->microWeiboUrl, ['http', 'https'], true, true);
    $microEmailUrl = materialSafeUrl($this->options->microEmailUrl, ['http', 'https', 'mailto', 'tel'], true, true);
    $microGithubUrl = materialSafeUrl($this->options->microGithubUrl, ['http', 'https'], true, true);
    ?>
    <!-- 微主页 -->
	<div class="panel panel-primary">
	<a class="panel-heading" data-sidebar-toggle=".amadeus_about" href="javascript:;">
	        <h3 class="panel-title">微主页</h3>
	    </a>
		<aside class="amadeus_about clearfix">
			<div class="photo-background" style="background:url(<?php echo materialEsc(materialAssetUrl('img/about.jpg')); ?>) no-repeat center center; background-size: cover;">
			<div class="photo-wrapper text-center">
            <?php if ($microProfileUrl !== ''): ?><a href="<?php echo materialEsc($microProfileUrl); ?>">
            <?php endif; ?>
                <img src="<?php echo materialEsc($microAvatar); ?>" decoding="async" width="110" height="110" alt="<?php echo materialEsc($microName); ?>" />
            <?php if ($microProfileUrl !== ''): ?></a><?php endif; ?>
            <!-- 纪念图标与头像共用链接 -->
            <?php if ($microProfileUrl !== ''): ?><a href="<?php echo materialEsc($microProfileUrl); ?>" class="Weibo_icon_position" target="_blank" rel="noopener noreferrer nofollow" aria-label="纪念图标"><em title="纪念图标" class="Weibo_icon Weibo_icon_logo"></em></a><?php endif; ?>
			</div>
            <?php if ($microName !== ''): ?><div class="pf_username"><div class="username"><?php echo materialEsc($microName); ?></div></div><?php endif; ?>
            <?php if ($microIntro !== ''): ?><div class="pf_intro"><?php if ($microHomeUrl !== ''): ?><a href="<?php echo materialEsc($microHomeUrl); ?>" target="_blank" rel="noopener noreferrer nofollow" title="微主页个人主页"><?php endif; ?><?php echo materialEsc($microIntro); ?><?php if ($microHomeUrl !== ''): ?></a><?php endif; ?></div><?php endif; ?>
			<?php
            $microIcons = [];
            if ($microHomeUrl !== '') $microIcons[] = [$microHomeUrl, 'home', '个人主页'];
            if ($microWeiboUrl !== '') $microIcons[] = [$microWeiboUrl, 'weibo', '微博'];
            if ($microEmailUrl !== '') $microIcons[] = [$microEmailUrl, 'envelope', '邮箱'];
            if ($microGithubUrl !== '') $microIcons[] = [$microGithubUrl, 'github', 'GitHub'];
            ?>
            <?php if (!empty($microIcons)): ?>
            <div class="user-footer">
              <div class="row micro-social-row">
                <?php foreach ($microIcons as $index => $microIcon): ?>
                <div class="micro-social-item<?php echo $index < count($microIcons) - 1 ? ' border-right' : ''; ?>">
                    <div class="description-block">
                        <a href="<?php echo materialEsc($microIcon[0]); ?>" target="_blank" rel="noopener noreferrer nofollow" title="<?php echo materialEsc($microIcon[2]); ?>" aria-label="<?php echo materialEsc($microIcon[2]); ?>" class="description-header">
                            <?php echo materialIcon($microIcon[1]); ?>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endif; ?>
			</div>
	</aside>  
    </div>
    <?php endif; ?>

	<?php if ($tagList): ?>
	<div class="panel panel-primary tag-card">
	    <a class="panel-heading" data-sidebar-toggle=".tag-card-box" href="javascript:;">
	        <h3 class="panel-title">标签云</h3>
	    </a>
	    <div class="tag-card-box">
	        <div class="tag-card-body">
	            <div class="tag-sphere" id="tag-sphere">
	                <?php echo $tagChipsHtml; ?>
	            </div>
	        </div>
	    </div>
	</div>
	<?php endif; ?>

	<div class="panel panel-primary">
	    <a class="panel-heading" data-sidebar-toggle=".recent_posts_box" href="javascript:;">
	        <h3 class="panel-title">最新文章</h3>
	    </a>
	    <div class="recent_posts_box">
	       <?php if ($isArticleDetail): ?>
	       <?php $this->widget(\Widget\Contents\Post\Recent::class, 'pageSize=10')
	        ->parse('<a href="{permalink}" class="item">{title}</a>'); ?>
	       <?php else: ?>
	       <?php $this->widget(\Widget\Contents\Post\Recent::class)
	        ->parse('<a href="{permalink}" class="item">{title}</a>'); ?>
	       <?php endif; ?>
	    </div>
	</div>

	<?php if ($isArticleDetail && $articleHasHeadings): ?>
	<div class="panel panel-primary article-toc-card" id="page-tree">
	    <button
	        type="button"
	        class="panel-heading index-box-title"
	        id="index-box-title"
	        aria-controls="article-toc"
	        aria-expanded="true">
	        <span class="panel-title">目录</span>
	    </button>
	    <nav
	        class="index-box"
	        id="article-toc"
	        aria-label="文章目录">
	    </nav>
	</div>
	<?php endif; ?>

	<?php if (!$isArticleDetail || !$articleHasHeadings): ?>
	<?php $this->widget(\Widget\Comments\Recent::class)->to($comments); ?>
	<div class="panel panel-primary">
	    <a class="panel-heading" data-sidebar-toggle=".comments_box" href="javascript:;">
	        <h3 class="panel-title">最新回复</h3>
	    </a>
	    <div class="comments_box">
			<?php while($comments->next()): ?>
			    <a href="<?php $comments->permalink(); ?>" class="item"><?php $comments->author(false); ?>: <?php $comments->excerpt(30, '...'); ?></a>
			<?php endwhile; ?>
	    </div>
	</div>

	<div class="panel panel-primary">
	    <a class="panel-heading" data-sidebar-toggle=".article_cate_box" href="javascript:;">
	        <h3 class="panel-title">归档</h3>
	    </a>
	    <div class="article_cate_box">
	       <?php $this->widget(\Widget\Contents\Post\Date::class, 'type=year&format=Y年')
	        ->parse('<a href="{permalink}" class="item">{date}</a>'); ?>
	    </div>
	</div>

	<div class="panel panel-primary">
	    <a class="panel-heading" data-sidebar-toggle=".other_box" href="javascript:;">
	        <h3 class="panel-title">其他</h3>
	    </a>

	    <div class="other_box">
		 <?php if ( !empty($this->options->misc) && in_array('ShowLogin', $this->options->misc) ) : ?>
		  <?php if($this->user->hasLogin()): ?>
		   <a href="<?php $this->options->adminUrl(); ?>" class="item"><?php _e('进入后台'); ?>（<?php $this->user->screenName(); ?>）</a>
		   <a href="<?php $this->options->logoutUrl(); ?>" class="item"><?php _e('点击注销'); ?></a>
		 <?php else: ?>
		   <a href="<?php $this->options->adminUrl('login.php'); ?>" class="item"><?php _e('登录'); ?></a>
		 <?php endif; ?>
		 <?php endif; ?>
	       <a href="<?php $this->options->feedUrl(); ?>" class="item"><?php _e('文章 RSS'); ?></a>
	       <a href="<?php $this->options->commentsFeedUrl(); ?>" class="item"><?php _e('评论 RSS'); ?></a>
           <?php $sponsorUrl = materialSafeUrl($this->options->sponsorUrl, ['http', 'https'], true, true); ?>
           <?php if ($sponsorUrl !== ''): ?>
           <a href="<?php echo materialEsc($sponsorUrl); ?>" class="item" target="_blank" rel="noopener noreferrer nofollow"><?php _e('赞助 Sponsor'); ?></a>
           <?php endif; ?>
		</div>
	</div>
	<?php endif; ?>

</div>
