<?php
/**
 * 关于页面
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$enabledSections = materialAboutEnabledSections($this->fields);
$showProfile = in_array('profile', $enabledSections, true);
$showSponsor = in_array('sponsor', $enabledSections, true);
$showCopyright = in_array('copyright', $enabledSections, true);
$showDisclaimer = in_array('disclaimer', $enabledSections, true);
$showPrivacy = in_array('privacy', $enabledSections, true);

// 个人名片数据：单页字段优先，留空自动复用主题“微主页”与作者信息。
$aboutName = trim((string) ($this->fields->aboutName ?? ''));
if ($aboutName === '') {
    $aboutName = trim((string) $this->options->microName);
}
if ($aboutName === '') {
    $aboutName = trim((string) $this->author->screenName);
}

$aboutHandle = trim((string) ($this->fields->aboutHandle ?? ''));

$aboutHomeUrl = materialSafeUrl($this->fields->aboutHomeUrl ?? '', ['http', 'https'], true, true);
if ($aboutHomeUrl === '') {
    $aboutHomeUrl = materialSafeUrl($this->options->microHomeUrl, ['http', 'https'], true, true);
}

$aboutBio = trim((string) ($this->fields->aboutBio ?? ''));
if ($aboutBio === '') {
    $aboutBio = trim((string) $this->options->microIntro);
}
// 签名与账号标识相同时自动去重，避免名片出现重复 @handle。
if ($aboutBio !== '' && $aboutHandle !== '') {
    $normBio = ltrim(strtolower($aboutBio), '@');
    $normHandle = ltrim(strtolower($aboutHandle), '@');
    if ($normBio === $normHandle) {
        $aboutBio = '';
    }
}

$aboutAvatar = materialSafeUrl($this->fields->aboutAvatar ?? '', ['http', 'https'], true, false);
if ($aboutAvatar === '') {
    $aboutAvatar = materialSafeUrl($this->options->microAvatar, ['http', 'https'], true, false);
}
if ($aboutAvatar === '') {
    $aboutAvatar = materialAssetUrl('img/author.png');
}

// 可选三态纵向雪碧图彩蛋（默认/悬停/按下）。
$aboutSpriteAvatar = materialSafeUrl($this->fields->aboutSpriteAvatar ?? '', ['http', 'https'], true, false);

// 复用微主页社交入口，减少重复配置。
$aboutSocials = [];
if ($aboutHomeUrl !== '') {
    $aboutSocials[] = ['url' => $aboutHomeUrl, 'icon' => 'home', 'label' => '个人主页'];
}
$aboutGithubUrl = materialSafeUrl($this->options->microGithubUrl, ['http', 'https'], true, true);
if ($aboutGithubUrl !== '') {
    $aboutSocials[] = ['url' => $aboutGithubUrl, 'icon' => 'github', 'label' => 'GitHub'];
}
$aboutWeiboUrl = materialSafeUrl($this->options->microWeiboUrl, ['http', 'https'], true, true);
if ($aboutWeiboUrl !== '') {
    $aboutSocials[] = ['url' => $aboutWeiboUrl, 'icon' => 'weibo', 'label' => '微博'];
}
$aboutEmailUrl = materialSafeUrl($this->options->microEmailUrl, ['http', 'https', 'mailto', 'tel'], true, true);
if ($aboutEmailUrl !== '') {
    $aboutSocials[] = ['url' => $aboutEmailUrl, 'icon' => 'envelope', 'label' => '邮箱'];
}

$aboutContactEmail = trim((string) ($this->fields->aboutContactEmail ?? ''));
$sponsorUrl = materialSafeUrl($this->options->sponsorUrl, ['http', 'https'], true, true);
$aboutSponsorText = trim((string) ($this->fields->aboutSponsorText ?? ''));
if ($aboutSponsorText === '') {
    $aboutSponsorText = '如果我的经验之谈对你有所帮助，就请我喝杯咖啡吧~';
}

$timelineTitle = trim((string) ($this->fields->aboutTimelineTitle ?? ''));
if ($timelineTitle === '') {
    $timelineTitle = '大事件';
}
$timelineItems = materialParseTimeline($this->fields->aboutTimeline ?? '', $this);
$timelineTotalCount = count($timelineItems);

$hasContactCard = $aboutContactEmail !== '';
$hasSponsorCard = $showSponsor && $sponsorUrl !== '';

/* 独立页在 Archive::singleHandle 阶段已提前缓存 content，早于 themeInit 注册 contentEx，需显式调用 */
$aboutContentHtml = trim((string) materialAddLazyLoading($this->content, $this, null));
$aboutLeadHtml = '';
$aboutRestHtml = $aboutContentHtml;
// 立绘模式下按首个顶层标题安全拆分自我介绍与剩余正文，避免截断嵌套 HTML。
if ($showProfile && $aboutSpriteAvatar !== '' && $aboutContentHtml !== '') {
    $splitParts = materialSplitAboutLeadContent($aboutContentHtml);
    $aboutLeadHtml = $splitParts['lead'];
    $aboutRestHtml = $splitParts['rest'];
}
$copyrightInfo = materialCopyrightInfo();
$hasStatements = $showCopyright || $showDisclaimer || $showPrivacy;

$this->need('header.php'); ?>

<div class="container" id="main">
    <div class="row page-sidebar-early-row">
        <div class="col-md-9 page-content-col" role="main">
            <div class="panel panel-default about-page-panel">
                <div class="panel-body">
                    <h1 class="post-title"><a href="<?php $this->permalink(); ?>"><?php $this->title(); ?></a></h1>

                    <div class="post-content about-page-content">
                        <?php if ($showProfile && $aboutSpriteAvatar !== ''): ?>
                        <section class="about-intro-split" aria-label="关于作者">
                            <div class="about-intro-main">
                                <div class="about-intro-head">
                                    <?php if ($aboutName !== '' || $aboutHandle !== ''): ?>
                                    <div class="about-hero-name">
                                        <?php if ($aboutHomeUrl !== ''): ?>
                                        <a href="<?php echo materialEsc($aboutHomeUrl); ?>" target="_blank" rel="noopener noreferrer">
                                            <?php echo materialEsc($aboutName); ?><?php if ($aboutHandle !== ''): ?><small><?php echo materialEsc($aboutHandle); ?></small><?php endif; ?>
                                        </a>
                                        <?php else: ?>
                                        <span>
                                            <?php echo materialEsc($aboutName); ?><?php if ($aboutHandle !== ''): ?><small><?php echo materialEsc($aboutHandle); ?></small><?php endif; ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>

                                    <?php if ($aboutBio !== ''): ?>
                                    <p class="about-hero-bio"><?php echo materialEsc($aboutBio); ?></p>
                                    <?php endif; ?>

                                    <?php if (!empty($aboutSocials)): ?>
                                    <div class="about-social-links">
                                        <?php foreach ($aboutSocials as $social): ?>
                                        <a class="about-social-chip" href="<?php echo materialEsc($social['url']); ?>" target="_blank" rel="noopener noreferrer nofollow" title="<?php echo materialEsc($social['label']); ?>">
                                            <?php echo materialIcon($social['icon']); ?>
                                            <span><?php echo materialEsc($social['label']); ?></span>
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>

                                <?php if ($aboutLeadHtml !== ''): ?>
                                <div class="about-intro-lead">
                                    <?php echo $aboutLeadHtml; ?>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="about-sprite-wrap">
                                <div
                                    class="about-sprite-avatar"
                                    style="background-image:url('<?php echo materialEsc($aboutSpriteAvatar); ?>')"
                                    role="img"
                                    tabindex="0"
                                    aria-label="<?php echo materialEsc($aboutName !== '' ? $aboutName . ' 的互动立绘' : '互动立绘'); ?>"
                                    title="悬停或按住试试看"
                                ></div>
                            </div>
                        </section>
                        <?php elseif ($showProfile): ?>
                        <section class="about-hero" aria-label="作者名片">
                            <div class="about-avatar-wrap">
                                <?php if ($aboutHomeUrl !== ''): ?><a href="<?php echo materialEsc($aboutHomeUrl); ?>" target="_blank" rel="noopener noreferrer"><?php endif; ?>
                                    <img class="about-avatar-img" src="<?php echo materialEsc($aboutAvatar); ?>" width="72" height="72" decoding="async" alt="<?php echo materialEsc($aboutName); ?>" />
                                <?php if ($aboutHomeUrl !== ''): ?></a><?php endif; ?>
                            </div>

                            <div class="about-hero-meta">
                                <?php if ($aboutName !== '' || $aboutHandle !== ''): ?>
                                <div class="about-hero-name">
                                    <?php if ($aboutHomeUrl !== ''): ?>
                                    <a href="<?php echo materialEsc($aboutHomeUrl); ?>" target="_blank" rel="noopener noreferrer">
                                        <?php echo materialEsc($aboutName); ?><?php if ($aboutHandle !== ''): ?><small><?php echo materialEsc($aboutHandle); ?></small><?php endif; ?>
                                    </a>
                                    <?php else: ?>
                                    <span>
                                        <?php echo materialEsc($aboutName); ?><?php if ($aboutHandle !== ''): ?><small><?php echo materialEsc($aboutHandle); ?></small><?php endif; ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>

                                <?php if ($aboutBio !== ''): ?>
                                <p class="about-hero-bio"><?php echo materialEsc($aboutBio); ?></p>
                                <?php endif; ?>

                                <?php if (!empty($aboutSocials)): ?>
                                <div class="about-social-links">
                                    <?php foreach ($aboutSocials as $social): ?>
                                    <a class="about-social-chip" href="<?php echo materialEsc($social['url']); ?>" target="_blank" rel="noopener noreferrer nofollow" title="<?php echo materialEsc($social['label']); ?>">
                                        <?php echo materialIcon($social['icon']); ?>
                                        <span><?php echo materialEsc($social['label']); ?></span>
                                    </a>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </section>
                        <?php endif; ?>

                        <?php if ($aboutRestHtml !== ''): ?>
                        <div class="about-markdown-body">
                            <?php echo $aboutRestHtml; ?>
                        </div>
                        <?php endif; ?>

                        <?php if ($hasContactCard || $hasSponsorCard): ?>
                        <section class="about-section about-connect-grid<?php echo ($hasContactCard && $hasSponsorCard) ? ' is-dual' : ''; ?>" aria-label="联系与赞助">
                            <?php if ($hasContactCard): ?>
                            <div class="about-connect-card about-contact-card">
                                <h3 class="about-connect-title"><?php echo materialIcon('envelope'); ?><span>联系我</span></h3>
                                <p class="about-connect-desc">E-mail: <?php echo materialEsc($aboutContactEmail); ?></p>
                            </div>
                            <?php endif; ?>

                            <?php if ($hasSponsorCard): ?>
                            <div class="about-connect-card about-sponsor-card">
                                <h3 class="about-connect-title"><?php echo materialIcon('coffee'); ?><span>赞助支持</span></h3>
                                <p class="about-connect-desc"><?php echo materialEsc($aboutSponsorText); ?></p>
                                <div class="about-connect-actions">
                                    <a class="btn btn-primary about-sponsor-btn" href="<?php echo materialEsc($sponsorUrl); ?>" target="_blank" rel="noopener noreferrer">点击进入赞助页面</a>
                                </div>
                            </div>
                            <?php endif; ?>
                        </section>
                        <?php endif; ?>

                        <?php if (!empty($timelineItems)): ?>
                        <section class="about-section about-timeline-section">
                            <div class="about-timeline-header">
                                <h3><?php echo materialEsc($timelineTitle); ?></h3>
                                <span class="about-timeline-count">共 <?php echo $timelineTotalCount; ?> 条</span>
                            </div>
                            <div class="material-timeline-frame">
                                <div class="material-timeline">
                                    <ol>
                                        <?php foreach ($timelineItems as $item): ?>
                                        <li>
                                            <?php if ($item['date'] !== ''): ?><time class="material-timeline-date"><?php echo materialEsc($item['date']); ?></time><?php endif; ?>
                                            <div class="material-timeline-body"><?php echo $item['html']; ?></div>
                                        </li>
                                        <?php endforeach; ?>
                                    </ol>
                                </div>
                            </div>
                        </section>
                        <?php endif; ?>

                        <?php if ($hasStatements): ?>
                        <section class="about-section about-statements-card" aria-label="站点声明">
                            <?php if ($showCopyright): ?>
                            <div class="about-statement-copyright">
                                <div class="about-statement-heading">
                                    <h3>版权声明</h3>
                                    <?php if ($copyrightInfo['url'] !== ''): ?>
                                    <a class="about-license-badge" href="<?php echo materialEsc($copyrightInfo['url']); ?>" title="<?php echo materialEsc($copyrightInfo['name']); ?>" target="_blank" rel="noopener noreferrer external nofollow">
                                        <?php echo materialEsc($copyrightInfo['badge']); ?>
                                    </a>
                                    <?php else: ?>
                                    <span class="about-license-badge"><?php echo materialEsc($copyrightInfo['badge']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <p>
                                    网站内的所有原创内容（包括但不限于文章、图像等）除特别声明外均采用
                                    <?php if ($copyrightInfo['url'] !== ''): ?>
                                    <a href="<?php echo materialEsc($copyrightInfo['url']); ?>" target="_blank" rel="noopener noreferrer external nofollow"><?php echo materialEsc($copyrightInfo['name']); ?></a>，
                                    <?php else: ?>
                                    <strong><?php echo materialEsc($copyrightInfo['name']); ?></strong>，
                                    <?php endif; ?>
                                    <?php echo materialEsc($copyrightInfo['aboutNote']); ?>
                                </p>
                                <p>本站部分内容转载于网络，有出处的已在文中署名作者并附加原文链接，出处已不可寻的皆已标注来源于网络，若您认为本网站有部分内容侵犯了您的版权，请电邮告知，我将认真处理。</p>
                            </div>
                            <?php endif; ?>

                            <?php if ($showDisclaimer): ?>
                            <details class="about-statement-details">
                                <summary>免责声明</summary>
                                <div class="about-statement-body">
                                    <p>本网站提供的所有内容仅供学习、分享与交流，并且不保证内容的正确性。通过使用本站内容随之而来的风险与本站无关。当使用本站时，代表你已接受本站的免责声明和隐私原则等条款。</p>
                                </div>
                            </details>
                            <?php endif; ?>

                            <?php if ($showPrivacy): ?>
                            <details class="about-statement-details">
                                <summary>隐私原则</summary>
                                <div class="about-statement-body">
                                    <p>本站注重保护访问者的个人隐私，仅在必要场景下处理最少量的信息：</p>
                                    <ul>
                                        <li><strong>评论留言</strong>：当您发表评论时，系统会记录您填写的昵称、电子邮箱、网站地址以及对应的 IP 地址与 Cookie，用于评论展示、防垃圾校验、头像生成与必要的回复沟通。其中电子邮箱与 IP 地址不会对外公开展示。</li>
                                        <li><strong>访问与偏好</strong>：本站可能使用浏览器本地存储（如深色模式偏好）及基础访问日志或匿名统计服务，仅用于保障站点运行与改善阅读体验。</li>
                                    </ul>
                                    <p>除法律法规要求、司法/行政机关依法调取，或为维护本站合法权益与处理违规行为外，本站不会向任何第三方出售、出租或披露您的个人隐私信息。</p>
                                </div>
                            </details>
                            <?php endif; ?>
                        </section>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php $this->need('sidebar.php'); ?>

        <div class="col-md-9 page-comments-col">
            <?php $this->need('comments.php'); ?>
        </div>
    </div>
</div>

<?php $this->need('footer.php'); ?>
