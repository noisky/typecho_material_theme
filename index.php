<?php

/**
 * 一款基于 Material Design 风格的 Typecho 主题
 *
 * @package Material Theme
 * @author 饭饭
 * @version 3.0.6
 * @link https://github.com/noisky/typecho_material_theme
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
$billboardImage = materialSafeUrl($this->options->billboardImage, array('http', 'https'), true, false);
$billboardImageMobile = materialSafeUrl($this->options->billboardImageMobile, array('http', 'https'), true, false);
$billboardClasses = array('billboard');
$billboardStyles = array();

if ($billboardImage !== '') {
    $billboardClasses[] = 'billboard-custom-background';
    $billboardStyles[] = '--billboard-background-image: url(' . $billboardImage . ')';
}
if ($billboardImageMobile !== '') {
    $billboardClasses[] = 'billboard-custom-mobile-background';
    $billboardStyles[] = '--billboard-mobile-background-image: url(' . $billboardImageMobile . ')';
}
?>
<section class="<?php echo implode(' ', $billboardClasses); ?>"<?php if (!empty($billboardStyles)): ?> style="<?php echo htmlspecialchars(implode('; ', $billboardStyles) . ';', ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?>>
	<div class="container">
		<div class="row">
			<div class="col-md-7">
				<div class="intro animate fadeIn">
					<h1><?php $this->options->slogan() ?></h1>
					    <div class="lead">
					    <span class="hitokoto">
						<?php if ($this->options->leanSlogan) : ?>
							<?php $this->options->leanSlogan(); ?>
						<?php elseif (materialHitokotoEnabled($this)) : ?>
							<div id="hitokoto" data-hitokoto-url="<?php echo htmlspecialchars(materialHitokotoUrl(), ENT_QUOTES, 'UTF-8'); ?>">『Loading…』</div>
						<?php endif; ?>
						</span>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>
<div class="container" <?php if(!$this->is('index')): ?> id="main" <?php endif; ?> >
	<div class="row">
		<div class="col-md-9" role="main">
		    <?php while($this->next()): ?>
		    <div class="panel">
			    <div class="panel-body">
			        <h3 class="post-title"><a href="<?php $this->permalink() ?>"><?php $this->title() ?></a></h3>
			        <div class="post-meta">
                        <span>#&nbsp;作者：<a href="<?php $this->author->permalink(); ?>"><?php $this->author(); ?></a></span>
                        <span>/&nbsp;&nbsp;分类：<?php $this->category(','); ?></span>
                        <span>/&nbsp;&nbsp;评论：<a href="<?php $this->permalink() ?>"><?php $this->commentsNum('%d 评论'); ?></a> </span>
                        <span>/&nbsp;&nbsp;时间：<?php $this->date('Y-m-d H:i'); ?></span>
			        </div>
			        <div class="post-content">
                        <?php $this->content('- 阅读剩余部分 -'); ?>
                    </div>
			    </div>
		    </div>
		    <?php endwhile; ?>
			<?php $this->pageNav('&laquo;', '&raquo;', 3, '...', array('wrapTag' => 'ol', 'wrapClass' => 'pagination', 'itemTag' => 'li', 'textTag' => 'span', 'currentClass' => 'active', 'prevClass' => 'prev', 'nextClass' => 'next')); ?>
		</div>
		
	    <?php $this->need("sidebar.php"); ?>
   </div>
</div>
<?php $this->need('footer.php'); ?>
