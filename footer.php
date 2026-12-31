<?php
/**
* Material Typecho Theme 
* 尾部文件
* footer.php
*/
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
?>

<?php
$currentYear = (int) date('Y');
$startYearRaw = trim((string) $this->options->siteStartYear);
$copyrightYears = (preg_match('/^(19|20)\d{2}$/', $startYearRaw) && (int) $startYearRaw < $currentYear)
    ? ($startYearRaw . '-' . $currentYear)
    : (string) $currentYear;
?>
<footer>
	<div class="footer-bottom">
		<div class="container">
			<div class="pull-left copyright">Copyright &copy; <?php echo $copyrightYears; ?>&nbsp;<?php $this->options->title(); ?></div>
			<ul class="footer-nav pull-right">
				<li>Powered by <a href="https://typecho.org/" rel="nofollow">Typecho)))</a></li>
                <?php $policeBeian = trim((string) $this->options->policebeian); ?>
                <?php $miibeian = trim((string) $this->options->miibeian); ?>
                <?php if ($miibeian !== '') : ?>
                    <li><a href="https://beian.miit.gov.cn/" rel="nofollow"><?php echo materialEsc($miibeian); ?></a></li>
                <?php endif; ?>
                <?php if ($policeBeian !== '') : ?>
                    <?php
                    $policeRecordCode = preg_replace('/\\D+/', '', $policeBeian);
                    $policeBeianUrl = 'http://www.beian.gov.cn/portal/registerSystemInfo';
                    if ($policeRecordCode !== '') {
                        $policeBeianUrl .= '?recordcode=' . rawurlencode($policeRecordCode);
                    }
                    ?>
                    <li><a target="_blank" href="<?php echo materialEsc($policeBeianUrl); ?>" rel="noopener noreferrer nofollow"><img src="<?php echo materialEsc(materialAssetUrl('img/policebeian.png', '20261226')); ?>" alt="" width="20" height="20" loading="lazy" decoding="async"/> <?php echo materialEsc($policeBeian); ?></a></li>
                <?php endif; ?>
				<?php if ( !empty($this->options->misc) && in_array('ShowLoadTime', $this->options->misc) ) : ?>
				<li>加载耗时：<?php echo timer_stop(); ?></li>
				<?php endif; ?>
			</ul>

		</div>
	</div>
</footer>
<?php $this->footer(); ?>
<!--加载静态资源-->
	<script src="<?php echo materialEsc(materialAssetUrl('js/jquery-3.7.1.min.js')); ?>" defer></script>
	<script src="<?php echo materialEsc(materialAssetUrl('js/bootstrap.min.js')); ?>" defer></script>
	<script src="<?php echo materialEsc(materialAssetUrl('js/merge.min.js')); ?>" defer></script>
	<script src="<?php echo materialEsc(materialAssetUrl('js/custom.min.js')); ?>" defer></script>
<!-- 统计代码：保持原样输出 -->
<?php $this->options->statiStics(); ?>
</body>
</html>
