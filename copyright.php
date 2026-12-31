<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $copyrightInfo = materialCopyrightInfo(); ?>

<div class="post-copyright">
    本文由
    <strong><a href="<?php $this->author->permalink(); ?>"><?php $this->author(); ?></a></strong>
    创作，<?php if ($copyrightInfo['url'] !== ''): ?>采用
    <strong><a target="_blank" href="<?php echo materialEsc($copyrightInfo['url']); ?>" title="<?php echo materialEsc($copyrightInfo['name']); ?>" rel="noopener noreferrer external nofollow"><?php echo materialEsc($copyrightInfo['shortName']); ?></a></strong>
    协议许可。<?php else: ?><strong><?php echo materialEsc($copyrightInfo['shortName']); ?></strong>。<?php endif; ?>
    <?php echo materialEsc($copyrightInfo['postNote']); ?>
</div>
