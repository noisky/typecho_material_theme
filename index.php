<?php

/**
 * 一款基于 Material Design 风格的 Typecho 主题
 *
 * @package Material Theme
 * @author 饭饭
 * @version 3.0.7
 * @link https://github.com/noisky/typecho_material_theme
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
$billboardImage = materialSafeUrl($this->options->billboardImage, ['http', 'https'], true, false);
$billboardImageMobile = materialSafeUrl($this->options->billboardImageMobile, ['http', 'https'], true, false);
$billboardClasses = ['billboard'];
$billboardStyles = [];

if ($billboardImage !== '') {
    $billboardClasses[] = 'billboard-custom-background';
    $billboardStyles[] = '--billboard-background-image: url(' . $billboardImage . ')';
}
if ($billboardImageMobile !== '') {
    $billboardClasses[] = 'billboard-custom-mobile-background';
    $billboardStyles[] = '--billboard-mobile-background-image: url(' . $billboardImageMobile . ')';
}
?>
<section class="<?php echo implode(' ', $billboardClasses); ?>"<?php if (!empty($billboardStyles)): ?> style="<?php echo materialEsc(implode('; ', $billboardStyles) . ';'); ?>"<?php endif; ?>>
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
							<span id="hitokoto" data-hitokoto-url="<?php echo materialEsc(materialHitokotoUrl()); ?>">『Loading…』</span>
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
		    <?php $this->need('post-item.php'); ?>
		    <?php endwhile; ?>
			<?php materialPageNav($this); ?>
		</div>
		
	    <?php $this->need("sidebar.php"); ?>
   </div>
</div>
<?php $this->need('footer.php'); ?>
