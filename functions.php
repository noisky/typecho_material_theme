<?php
/**
 * Material Typecho Theme
 * 主题功能设置文件
 * functions.php
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
use Typecho\Common;
use Typecho\Plugin;
use Typecho\Widget\Helper\Form\Element\Checkbox;
use Typecho\Widget\Helper\Form\Element\Radio;
use Typecho\Widget\Helper\Form\Element\Text;
use Typecho\Widget\Helper\Form\Element\Textarea;
use Typecho\Widget\Helper\Layout;
use Utils\Helper;
use Utils\Markdown;
use Widget\Base\Comments;
use Widget\Base\Contents;

require_once __DIR__ . '/inc/qq-avatar.php';

function themeConfig($form) {
    $slogan = new Text('slogan', null, null, _t('首页图片标语文字'), _t('在这里填入一段文字，作为首页图片中的主要文字，留空则不显示'));
    $form->addInput($slogan);
    $leanSlogan = new Text('leanSlogan', null, null, _t('首页图片副标语'), _t('在这里填入一段文字，作为首页图片中的附加文字，留空则显示一言'));
    $form->addInput($leanSlogan);
    $billboardImage = new Text(
        'billboardImage',
        null,
        null,
        _t('首页背景图片（PC 端 / 默认）'),
        _t('填写图片 URL 后覆盖首页顶部背景图片，留空则使用主题内置的 img/billboard.jpg')
    );
    $form->addInput($billboardImage->addRule('materialValidateImageUrl', _t('请填写合法的 HTTP/HTTPS 图片地址')));
    $billboardImageMobile = new Text(
        'billboardImageMobile',
        null,
        null,
        _t('首页背景图片（移动端）'),
        _t('填写图片 URL 后在移动端覆盖首页顶部背景图片，留空则沿用 PC 端背景图片或主题内置图片')
    );
    $form->addInput($billboardImageMobile->addRule('materialValidateImageUrl', _t('请填写合法的 HTTP/HTTPS 图片地址')));
    $siteIcon = new Text('siteIcon', null, null, _t('标题栏和书签栏Icon'), _t('在这里填入一个图片URL地址, 作为标题栏和书签栏Icon, 默认不显示'));
    $form->addInput($siteIcon->addRule('materialValidateImageUrl', _t('请填写合法的 HTTP/HTTPS 图片地址')));

    $cdnBase = new Text(
        'materialCdnBase',
        null,
        null,
        _t('CDN 根地址'),
        _t('填写后使用 CDN，留空则使用本地资源；例如：https://cdn.example.com/typecho-material')
    );
    $form->addInput($cdnBase->addRule('materialValidateCdnUrl', _t('请填写合法的 HTTP/HTTPS CDN 根地址，且不能包含查询字符串或片段')));

    $miibeian = new Text('miibeian', null, null, _t('备案号'), _t('在这里填入备案号，不显示则留空'));
    $form->addInput($miibeian);
    $policeBeian = new Text('policebeian', null, null, _t('公安备案号'), _t('在这里填入公安备案展示内容，不显示则留空，例如：豫公网安备41019702******号'));
    $form->addInput($policeBeian);
    $siteStartYear = new Text(
        'siteStartYear',
        null,
        null,
        _t('建站年份'),
        _t('填写 4 位建站年份后页脚显示为“起始年份-当前年份”，留空则仅显示当前年份，例如：2018')
    );
    $form->addInput($siteStartYear->addRule('materialValidateYear', _t('请填写合法的 4 位建站年份（1900 至当前年份），或留空')));
    $qqAvatar = new Radio(
        'qqAvatar',
        [
            '1' => _t('开启'),
            '0' => _t('关闭')
        ],
        '0',
        _t('QQ 头像代理'),
        _t('默认关闭。开启后评论区 QQ 邮箱自动通过本地代理缓存并展示 QQ 头像，不暴露邮箱。')
    );
    $qqAvatar->addRule('materialValidateQqAvatarExtensions', _t('无法开启 QQ 头像代理：缺少必需的 PHP 扩展（openssl/aes-128-gcm、curl、fileinfo）'));
    $qqAvatar->addRule('materialValidateQqAvatarSecret', _t('无法开启 QQ 头像代理：Typecho 站点密钥（secret）未配置或加解密自检失败'));
    $qqAvatar->addRule('materialValidateQqAvatarCacheDir', _t('无法开启 QQ 头像代理：缓存目录 usr/uploads/material-qq-avatar 不可创建或不可读写'));
    $form->addInput($qqAvatar);

    $microHome = new Checkbox(
        'microHome',
        ['enable' => _t('显示微主页')],
        [],
        _t('微主页'),
        _t('默认关闭。开启后，可通过下方入口配置显示微主页中的链接图标。')
    );
    $form->addInput($microHome->multiMode());

    $microProfile = [
        'microAvatar' => ['微主页-头像Url', '留空使用主题默认头像 img/author.png，可自行替换'],
        'microName' => ['微主页-昵称', '留空则不显示昵称'],
        'microIntro' => ['微主页-简介', '留空则不显示简介']
    ];
    foreach ($microProfile as $name => $config) {
        $input = new Text($name, null, null, _t($config[0]), _t($config[1]));
        if ($name === 'microAvatar') {
            $input->addRule('materialValidateImageUrl', _t('请填写合法的 HTTP/HTTPS 图片地址'));
        }
        $form->addInput($input);
    }

    $microLinks = [
        'microProfileUrl' => ['微主页-头像链接', '头像和纪念图标共用此链接，留空则不显示链接和纪念图标'],
        'microHomeUrl' => ['微主页-个人主页链接', '简介和底部主页图标的跳转地址，留空则不显示对应入口'],
        'microWeiboUrl' => ['微主页-微博链接', '底部微博图标的跳转地址，留空则不显示图标'],
        'microEmailUrl' => ['微主页-邮箱链接', '底部邮箱图标的跳转地址，留空则不显示图标'],
        'microGithubUrl' => ['微主页-GitHub链接', '底部GitHub图标的跳转地址，留空则不显示图标']
    ];
    foreach ($microLinks as $name => $config) {
        $input = new Text($name, null, null, _t($config[0]), _t($config[1]));
        $rule = $name === 'microEmailUrl'
            ? 'materialValidateContactUrl'
            : 'materialValidateUrl';
        $message = $name === 'microEmailUrl'
            ? _t('请填写合法的 HTTP/HTTPS、mailto: 或 tel: 链接，例如：https://example.com 或 mailto:name@example.com')
            : _t('请填写合法的 HTTP/HTTPS 链接，例如：https://example.com');
        $form->addInput($input->addRule($rule, $message));
    }

    $sponsorUrl = new Text(
        'sponsorUrl',
        null,
        null,
        _t('赞助链接'),
        _t('填写后在侧栏“其他”面板显示赞助入口，留空则不显示，例如：https://example.com/sponsor/')
    );
    $form->addInput($sponsorUrl->addRule('materialValidateUrl', _t('请填写合法的 HTTP/HTTPS 链接，例如：https://example.com/sponsor/')));

    $copyrightLicense = new Radio(
        'copyrightLicense',
        [
            'cc-by-nc-sa-4.0' => _t('CC BY-NC-SA 4.0（署名-非商业性使用-相同方式共享）'),
            'cc-by-4.0' => _t('CC BY 4.0（署名）'),
            'cc-by-nc-4.0' => _t('CC BY-NC 4.0（署名-非商业性使用）'),
            'all-rights-reserved' => _t('保留所有权利（未经许可禁止转载）')
        ],
        'cc-by-nc-sa-4.0',
        _t('全站版权协议'),
        _t('统一控制文章页、普通独立页底部版权条以及“关于页面”模板中的版权声明，默认采用 CC BY-NC-SA 4.0。')
    );
    $form->addInput($copyrightLicense);

    $statiStics = new Textarea('statiStics', null, null, _t('站点统计'), _t('请填写可信统计代码，代码将原样输出'));
    $form->addInput($statiStics);
    $misc = new Checkbox(
        'misc',
        [
            'ShowLogin' => _t('侧栏显示登录入口'),
            'ShowLoadTime' => _t('页脚显示加载耗时'),
            'Showyiyan' => _t('关闭一言'),
            'DisableClickEffect' => _t('关闭鼠标点击文字特效')
        ],
        ['ShowLogin'],
        _t('杂项')
    );
    $form->addInput($misc->multiMode());
}

/**
 * 独立页面专属自定义字段（仅在编辑独立页面时显示，用于“关于页面”等自定义模板）。
 */
function themePageFields($layout) {
    $aboutSections = new Checkbox(
        'aboutSections',
        [
            'profile' => _t('顶部个人名片'),
            'sponsor' => _t('赞助提示（需在主题外观设置中填写赞助链接）'),
            'copyright' => _t('版权声明（与全站版权协议同步）'),
            'disclaimer' => _t('免责声明'),
            'privacy' => _t('隐私原则')
        ],
        ['profile', 'sponsor', 'copyright', 'disclaimer', 'privacy'],
        _t('内置区块'),
        _t('以下字段仅在选择右侧「关于页面」自定义模板时生效，内置区块默认全部显示。')
    );
    $aboutSections->multiMode();

    // 哨兵隐藏域：确保用户取消勾选全部内置区块时仍提交该字段，避免被 Typecho 删除后回退默认全显。
    $aboutSectionsSentinel = new Layout('input', [
        'type' => 'hidden',
        'name' => 'fields[aboutSections][]',
        'value' => '__configured__'
    ]);
    $aboutSections->container->addItem($aboutSectionsSentinel);

    // 仅作用于后台“编辑独立页面”的自定义字段区域，同时兼容 Typecho 1.2（表格）与 1.3（列表）结构。
    $fieldStyle = new Layout('style');
    $fieldStyle->html(
        '#custom-field .fields .field{align-items:flex-start;gap:14px;padding:10px 0 12px;}'
        . '#custom-field .fields .field .field-name{flex:0 0 110px;width:110px;padding-top:6px;}'
        . '#custom-field .fields .field .field-name .typecho-label,#custom-field table.typecho-list-table td:first-child .typecho-label{font-weight:600;color:#444;line-height:1.5;}'
        . '#custom-field table.typecho-list-table td{vertical-align:top;}'
        . '#custom-field .fields .field .field-value{margin-left:0;flex:1;min-width:0;}'
        . '#custom-field .fields .field .field-value>div{flex:1;min-width:0;width:100%;}'
        . '#custom-field input.material-page-field-input{width:100%;max-width:680px;height:32px;padding:4px 10px;box-sizing:border-box;}'
        . '#custom-field textarea.material-page-field-timeline{width:100%;min-height:360px;padding:10px 12px;font-size:13px;line-height:1.7;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;white-space:pre-wrap;resize:vertical;box-sizing:border-box;}'
        . '#custom-field span.multiline{display:inline-flex;align-items:center;gap:4px;margin:2px 16px 6px 0;}'
        . '#custom-field p.description{margin:6px 0 0;color:#888;font-size:12px;line-height:1.55;text-align:left;}'
        . '@media (max-width:767px){#custom-field .fields .field .field-name{flex:none;width:auto;padding-top:0;}}'
    );
    $aboutSections->container->addItem($fieldStyle);
    $layout->addItem($aboutSections);

    $textFields = [
        ['aboutName', '展示昵称', '留空则自动复用主题设置中的微主页昵称或当前页面作者名', null],
        ['aboutHandle', '账号标识', '显示在昵称右侧，例如：@yourname，留空则不显示', null],
        ['aboutHomeUrl', '个人主页', '昵称点击跳转的 HTTP/HTTPS 地址，留空则自动复用微主页个人主页链接', null],
        ['aboutBio', '一句话签名', '显示在名片中（与账号标识相同时自动隐藏），留空则自动复用微主页简介', null],
        ['aboutAvatar', '标准头像', '填写完整 HTTP/HTTPS 图片地址；留空则自动复用微主页头像或主题默认头像', null],
        ['aboutSpriteAvatar', '三态立绘', '可选彩蛋：填写 3 帧纵向 1:3 拼图（默认/悬停/按下）的完整 HTTP/HTTPS 地址；留空则显示标准圆形头像', null],
        ['aboutContactEmail', '联系邮箱', '防采集展示文案，例如：name&example.com（请将 & 换成 @）；留空则不显示联系卡片', null],
        ['aboutSponsorText', '赞助文案', '留空使用默认引导文案，按钮链接自动读取主题设置中的“赞助链接”', null],
        ['aboutTimelineTitle', '时间轴标题', '留空默认显示“大事件”', null]
    ];
    foreach ($textFields as $fieldDef) {
        $input = new Text($fieldDef[0], null, $fieldDef[3] !== null ? _t($fieldDef[3]) : null, _t($fieldDef[1]), _t($fieldDef[2]));
        $input->input->setAttribute('class', 'text-s material-page-field-input');
        $layout->addItem($input);
    }

    $aboutTimeline = new Textarea(
        'aboutTimeline',
        null,
        null,
        _t('大事件时间轴'),
        _t('每行一条，格式为“日期 | 内容”（无日期但内容含 | 时可在行首写 |），支持 Markdown 链接、删除线与表情代码，留空则不显示时间轴。可拖拽右下角调整编辑框高度。')
    );
    $aboutTimeline->input->setAttribute('class', 'material-page-field-timeline');
    $aboutTimeline->input->setAttribute('rows', 16);
    $layout->addItem($aboutTimeline);
}

/**
 * 获取全站统一版权协议配置，供文章底部版权条与关于页面共用。
 */
function materialCopyrightInfo(): array {
    $options = Helper::options();
    $licenseKey = is_object($options) ? trim((string) $options->copyrightLicense) : '';

    $licenses = [
        'cc-by-nc-sa-4.0' => [
            'code' => 'cc-by-nc-sa-4.0',
            'badge' => 'CC BY-NC-SA 4.0',
            'name' => '知识共享署名-非商业性使用-相同方式共享 4.0 国际许可协议',
            'shortName' => 'CC BY-NC-SA 4.0',
            'url' => 'https://creativecommons.org/licenses/by-nc-sa/4.0/deed.zh-hans',
            'postNote' => '转载或演绎须署名注明出处，禁止商用且须相同方式共享。',
            'aboutNote' => '任何人都可以自由分享与演绎，但不得用于商业用途，且必须署名作者、注明出处并以相同方式共享。'
        ],
        'cc-by-4.0' => [
            'code' => 'cc-by-4.0',
            'badge' => 'CC BY 4.0',
            'name' => '知识共享署名 4.0 国际许可协议',
            'shortName' => 'CC BY 4.0',
            'url' => 'https://creativecommons.org/licenses/by/4.0/deed.zh-hans',
            'postNote' => '转载或演绎须署名作者并注明文章出处。',
            'aboutNote' => '任何人都可以自由分享与演绎，但必须给出适当的署名并注明原始出处。'
        ],
        'cc-by-nc-4.0' => [
            'code' => 'cc-by-nc-4.0',
            'badge' => 'CC BY-NC 4.0',
            'name' => '知识共享署名-非商业性使用 4.0 国际许可协议',
            'shortName' => 'CC BY-NC 4.0',
            'url' => 'https://creativecommons.org/licenses/by-nc/4.0/deed.zh-hans',
            'postNote' => '转载或演绎须署名注明出处，禁止用于商业用途。',
            'aboutNote' => '任何人都可以自由分享与演绎，但不得用于商业用途，且必须署名作者并注明出处。'
        ],
        'all-rights-reserved' => [
            'code' => 'all-rights-reserved',
            'badge' => 'ALL RIGHTS RESERVED',
            'name' => '保留所有权利',
            'shortName' => '保留所有权利',
            'url' => '',
            'postNote' => '未经作者明确许可，禁止转载或商业使用。',
            'aboutNote' => '未经本站作者明确书面许可，禁止以任何形式转载、镜像、摘编或用于商业用途。'
        ]
    ];

    return $licenses[$licenseKey] ?? $licenses['cc-by-nc-sa-4.0'];
}

/**
 * 解析“关于页面”启用的内置区块集合。
 */
function materialAboutEnabledSections($fields): array {
    $defaults = ['profile', 'sponsor', 'copyright', 'disclaimer', 'privacy'];

    if (!is_object($fields) || !isset($fields->aboutSections)) {
        return $defaults;
    }

    $raw = $fields->aboutSections;
    if (is_array($raw)) {
        return array_values(array_intersect($defaults, array_map('strval', $raw)));
    }

    $text = trim((string) $raw);
    if ($text === '') {
        return $defaults;
    }

    $decoded = json_decode($text, true);
    if (is_array($decoded)) {
        return array_values(array_intersect($defaults, array_map('strval', $decoded)));
    }

    $parts = array_map('trim', explode(',', $text));
    return array_values(array_intersect($defaults, $parts));
}

/**
 * 将关于页正文按首个顶层标题（h1-h6）安全拆分为首屏简介与剩余正文，避免截断嵌套 HTML。
 */
function materialSplitAboutLeadContent(string $html): array {
    $trimmed = trim($html);
    if ($trimmed === '') {
        return ['lead' => '', 'rest' => ''];
    }

    if (!class_exists('DOMDocument')) {
        return ['lead' => '', 'rest' => $trimmed];
    }

    $previousUseErrors = libxml_use_internal_errors(true);
    $doc = new \DOMDocument('1.0', 'UTF-8');
    $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>'
        . $trimmed
        . '</body></html>';
    $loaded = $doc->loadHTML($wrapped);
    libxml_clear_errors();
    libxml_use_internal_errors($previousUseErrors);

    if (!$loaded) {
        return ['lead' => '', 'rest' => $trimmed];
    }

    $body = $doc->getElementsByTagName('body')->item(0);
    if (!$body) {
        return ['lead' => '', 'rest' => $trimmed];
    }

    $lead = '';
    $rest = '';
    $inRest = false;
    foreach ($body->childNodes as $child) {
        if (
            !$inRest
            && $child->nodeType === XML_ELEMENT_NODE
            && preg_match('/^h[1-6]$/i', $child->nodeName) === 1
        ) {
            $inRest = true;
        }
        $chunk = $doc->saveHTML($child);
        if ($chunk === false) {
            continue;
        }
        if ($inRest) {
            $rest .= $chunk;
        } else {
            $lead .= $chunk;
        }
    }

    return [
        'lead' => trim($lead),
        'rest' => trim($rest)
    ];
}

/**
 * 将关于页面自定义字段中的纯文本时间轴（每行“日期 | 内容”）解析为 HTML 列表。
 */
function materialParseTimeline($rawText, $widget = null): array {
    $text = trim((string) $rawText);
    if ($text === '') {
        return [];
    }

    $lines = preg_split('/\r\n|\r|\n/', $text);
    if (!is_array($lines)) {
        return [];
    }

    $items = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }

        $date = '';
        $bodyRaw = $line;
        $sepPos = strpos($line, '|');
        if ($sepPos !== false) {
            $date = trim(substr($line, 0, $sepPos));
            $bodyRaw = trim(substr($line, $sepPos + 1));
        }

        if ($date === '' && $bodyRaw === '') {
            continue;
        }

        $bodyHtml = '';
        if ($bodyRaw !== '') {
            $bodyHtml = trim((string) Markdown::convert($bodyRaw));
            // 仅包含单段 <p>...</p> 时剥离外层段落标签，便于与时间轴容器排版对齐。
            if (preg_match('/^<p>([\s\S]*)<\/p>$/i', $bodyHtml, $match) && stripos($match[1], '</p>') === false) {
                $bodyHtml = $match[1];
            }

            if (is_object($widget)) {
                $contentPlugin = Plugin::factory(Contents::class);
                $bodyHtml = method_exists($contentPlugin, 'filter')
                    ? (string) $contentPlugin->filter('contentEx', $bodyHtml, $widget)
                    : (string) $contentPlugin->contentEx($bodyHtml, $widget);
            } else {
                $bodyHtml = materialAddLazyLoading($bodyHtml, null, null);
            }
        }

        $items[] = [
            'date' => $date,
            'html' => $bodyHtml
        ];
    }

    return $items;
}

/**
 * 统一 HTML 转义输出辅助函数。
 */
function materialEsc($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * 统一输出分页导航。
 */
function materialPageNav($widget): void {
    $widget->pageNav('&laquo;', '&raquo;', 3, '...', [
        'wrapTag' => 'ol',
        'wrapClass' => 'pagination',
        'itemTag' => 'li',
        'textTag' => 'span',
        'currentClass' => 'active',
        'prevClass' => 'prev',
        'nextClass' => 'next'
    ]);
}

/**
 * 为单个图片标签补充原生懒加载属性。
 */
function materialLazyImageTag($matches) {
    $tag = $matches[0];
    $attributes = $tag;
    $append = '';

    if (!preg_match('/\sloading\s*=/i', $attributes)) {
        $append .= ' loading="lazy"';
    }

    if (!preg_match('/\sdecoding\s*=/i', $attributes)) {
        $append .= ' decoding="async"';
    }

    if ($append === '') {
        return $tag;
    }

    return preg_replace('/\s*\/?>$/', $append . '$0', $tag);
}

/**
 * 为文章、摘要和评论内容中的图片增加原生懒加载属性。
 */
function materialAddLazyLoading($content, $widget, $lastResult) {
    $content = $lastResult !== null ? $lastResult : $content;

    if (!is_string($content) || strpos($content, '<img') === false) {
        return $content;
    }

    if ($widget instanceof Comments) {
        static $commentsAllowedUpdated = false;
        if (!$commentsAllowedUpdated) {
            $commentsAllowedUpdated = true;
            $options = Helper::options();
            $allowedTags = (string) $options->commentsHTMLTagAllowed;
            $updatedTags = preg_replace_callback(
                '/<img\b[^>]*>/i',
                'materialLazyImageTag',
                $allowedTags
            );

            if ($updatedTags !== null && $updatedTags !== $allowedTags) {
                $options->commentsHTMLTagAllowed = $updatedTags;
            }
        }
    }

    return preg_replace_callback('/<img\b[^>]*>/i', 'materialLazyImageTag', $content);
}

/**
 * 注册 Typecho 内容过滤器，避免对整个页面进行 HTML 改写。
 */
function themeInit($archive) {
    materialHandleQqAvatarRequest($archive);

    static $registered = false;

    if ($registered) {
        return;
    }

    $registered = true;
    Plugin::factory(Contents::class)->contentEx = 'materialAddLazyLoading';
    Plugin::factory(Contents::class)->excerptEx = 'materialAddLazyLoading';
    Plugin::factory(Comments::class)->contentEx = 'materialAddLazyLoading';
}

/**
 * Hitokoto 实际请求地址（JSON 接口），DNS 预解析从该地址提取 origin。
 */
function materialHitokotoUrl() {
    return 'https://api.ffis.me/open/hitokoto/v1?encode=json';
}

/**
 * 判断当前是否启用首页一言（未设置副标语且未勾选关闭一言）。
 */
function materialHitokotoEnabled($archive = null) {
    $options = Helper::options();
    if (!is_object($options)) {
        return false;
    }

    if ($archive !== null && (!is_object($archive) || !method_exists($archive, 'is') || !$archive->is('index'))) {
        return false;
    }

    $misc = (array) $options->misc;
    return empty($options->leanSlogan) && !in_array('Showyiyan', $misc, true);
}

/**
 * 从合法 HTTP/HTTPS URL 中提取 origin。
 */
function materialUrlOrigin($url) {
    $url = materialSafeUrl($url, ['http', 'https'], true, true);
    if ($url === '') {
        return '';
    }

    $parts = parse_url($url);
    $origin = strtolower($parts['scheme']) . '://' . $parts['host'];

    if (!empty($parts['port'])) {
        $origin .= ':' . $parts['port'];
    }

    return $origin;
}

/**
 * 返回首页首屏横幅图（LCP）预加载列表，按断点分端预加载避免双端重复下载。
 */
function materialBillboardPreloads($archive) {
    if (!is_object($archive) || !method_exists($archive, 'is') || !$archive->is('index')) {
        return [];
    }

    $options = Helper::options();
    if (!is_object($options)) {
        return [];
    }

    $pcImage = materialSafeUrl($options->billboardImage, ['http', 'https'], true, false);
    if ($pcImage === '') {
        $pcImage = materialAssetUrl('img/billboard.jpg');
    }

    $mobileImage = materialSafeUrl($options->billboardImageMobile, ['http', 'https'], true, false);
    if ($mobileImage !== '' && $mobileImage !== $pcImage) {
        return [
            ['href' => $pcImage, 'media' => '(min-width: 768px)'],
            ['href' => $mobileImage, 'media' => '(max-width: 767px)']
        ];
    }

    return [['href' => $pcImage, 'media' => '']];
}

/**
 * 返回需要提前建立 TCP+TLS 连接的关键静态资源 origin（主题 CDN 及首页横幅图来源）。
 */
function materialPreconnectOrigins($archive = null) {
    $origins = [];
    $addOrigin = function ($url) use (&$origins) {
        $origin = materialUrlOrigin($url);
        if ($origin !== '') {
            $origins[$origin] = true;
        }
    };

    $addOrigin(materialCdnBase());

    if ($archive !== null) {
        foreach (materialBillboardPreloads($archive) as $preload) {
            $addOrigin($preload['href']);
        }
    }

    return array_keys($origins);
}

/**
 * 根据当前页面和已启用功能收集 DNS 预解析 origin。
 */
function materialDnsPrefetchOrigins($archive) {
    $origins = [];
    $options = Helper::options();

    if (!is_object($options)) {
        return $origins;
    }

    $addOrigin = function ($url) use (&$origins) {
        $origin = materialUrlOrigin($url);
        if ($origin !== '') {
            $origins[$origin] = true;
        }
    };

    // 主题 CDN 用于当前页面的 CSS、JavaScript、字体或图片。
    $addOrigin(materialCdnBase());

    if (materialHitokotoEnabled($archive)) {
        $addOrigin(materialHitokotoUrl());
    }

    return array_keys($origins);
}

/**
 * 返回经过校验的用户配置 URL。
 *
 * 仅允许指定协议，HTTP/HTTPS 地址必须包含主机名；默认允许查询字符串
 * 和片段，以兼容普通链接。返回空字符串表示配置无效。
 */
function materialSafeUrl($value, $schemes = ['http', 'https'], $allowQuery = true, $allowFragment = true) {
    $url = trim((string) $value);

    if ($url === '' || preg_match('/[\x00-\x20\x7F"\'<>`(){}\\;]/', $url)) {
        return '';
    }

    $parts = parse_url($url);
    if (!$parts || empty($parts['scheme'])) {
        return '';
    }

    $scheme = strtolower($parts['scheme']);
    if (!in_array($scheme, $schemes, true)) {
        return '';
    }

    if (in_array($scheme, ['http', 'https'], true) && empty($parts['host'])) {
        return '';
    }

    if (isset($parts['user']) || isset($parts['pass'])) {
        return '';
    }

    if (!$allowQuery && array_key_exists('query', $parts)) {
        return '';
    }

    if (!$allowFragment && array_key_exists('fragment', $parts)) {
        return '';
    }

    return $url;
}

/**
 * 主题设置保存时使用的普通 URL 校验规则。
 */
function materialValidateUrl($value) {
    return materialSafeUrl($value, ['http', 'https'], true, true) !== '';
}

/**
 * 校验图片或图标地址。
 */
function materialValidateImageUrl($value) {
    return materialSafeUrl($value, ['http', 'https'], true, false) !== '';
}

/**
 * 校验邮箱或电话链接。
 */
function materialValidateContactUrl($value) {
    return materialSafeUrl($value, ['http', 'https', 'mailto', 'tel'], true, true) !== '';
}

/**
 * 校验 CDN 根地址。
 */
function materialValidateCdnUrl($value) {
    return materialSafeUrl($value, ['http', 'https'], false, false) !== '';
}

/**
 * 校验 4 位建站起始年份（留空放行，填写时须在 1900 至当前年份之间）。
 */
function materialValidateYear($value) {
    $year = trim((string) $value);
    if ($year === '') {
        return true;
    }

    if (!preg_match('/^(19|20)\d{2}$/', $year)) {
        return false;
    }

    $yearInt = (int) $year;
    $currentYear = (int) date('Y');
    return $yearInt >= 1900 && $yearInt <= $currentYear;
}

/**
 * 返回经过校验的 CDN 根地址（单请求内缓存，避免重复解析）。
 */
function materialCdnBase() {
    static $cachedRaw = null;
    static $cachedBase = '';

    $raw = (string) Helper::options()->materialCdnBase;
    if ($cachedRaw === $raw) {
        return $cachedBase;
    }

    $cachedRaw = $raw;
    $base = materialSafeUrl($raw, ['http', 'https'], false, false);
    $cachedBase = $base !== '' ? rtrim($base, '/') : '';

    return $cachedBase;
}

/**
 * 判断当前是否启用 CDN 静态资源。
 */
function materialAssetUsesCdn() {
    return materialCdnBase() !== '';
}

/**
 * 获取指定静态资源的版本号。
 */
function materialAssetVersion($path) {
    $path = ltrim($path, '/');
    $versions = materialAssetVersionMap();

    return $versions[$path] ?? null;
}

/**
 * 根据当前资源模式生成静态资源 URL。
 * CDN 镜像必须保持主题目录结构，例如 css/foo.css 对应 CDN 根地址下的 css/foo.css。
 * 第二个参数保留用于兼容旧调用；省略时自动从版本清单读取。
 */
function materialAssetUrl($path, $version = null) {
    $path = ltrim($path, '/');

    if ($version === null) {
        $version = materialAssetVersion($path);
    }

    $cdnBase = materialCdnBase();
    if ($cdnBase !== '') {
        $url = $cdnBase . '/' . $path;
    } else {
        $url = Common::url($path, Helper::options()->themeUrl);
    }

    if ($version !== null && $version !== '') {
        $url .= (strpos($url, '?') === false ? '?' : '&')
            . 'v=' . rawurlencode($version);
    }

    return $url;
}

/**
 * 返回图标 Sprite 的同源根相对地址（避免跨域 CDN 或协议不一致触发浏览器 <use> 同源拦截）。
 */
function materialIconSpriteUrl() {
    static $cachedUrl = null;
    if ($cachedUrl !== null) {
        return $cachedUrl;
    }

    $path = 'img/icons.svg';
    $url = Common::url($path, Helper::options()->themeUrl);
    $spritePath = parse_url($url, PHP_URL_PATH);
    if (is_string($spritePath) && $spritePath !== '') {
        $url = '/' . ltrim($spritePath, '/');
    }

    $version = materialAssetVersion($path);
    if ($version !== null && $version !== '') {
        $url .= (strpos($url, '?') === false ? '?' : '&')
            . 'v=' . rawurlencode($version);
    }

    $cachedUrl = $url;
    return $cachedUrl;
}

/**
 * 渲染单文件 SVG Sprite 图标引用。
 */
function materialIcon($name, $extraClass = '') {
    $safeName = preg_replace('/[^a-z0-9_-]/i', '', (string) $name);
    $class = trim('material-icon material-icon-' . $safeName . ' ' . $extraClass);
    $href = materialIconSpriteUrl() . '#icon-' . $safeName;

    return '<svg class="' . materialEsc($class) . '" aria-hidden="true" focusable="false">'
        . '<use href="' . materialEsc($href) . '"></use>'
        . '</svg>';
}

/**
 * 记录或读取页面加载起始时间（优先复用请求起始时间，避免全局变量污染）。
 */
function timer_start($reset = false) {
    static $startedAt = null;
    if ($reset || $startedAt === null) {
        $startedAt = (!$reset && isset($_SERVER['REQUEST_TIME_FLOAT']))
            ? (float) $_SERVER['REQUEST_TIME_FLOAT']
            : microtime(true);
    }
    return $startedAt;
}
timer_start();

function timer_stop($display = 0, $precision = 3) {
    $elapsed = max(0.0, microtime(true) - timer_start());
    $r = $elapsed < 1
        ? round($elapsed * 1000, max(0, $precision - 3)) . ' ms'
        : number_format($elapsed, $precision, '.', '') . ' s';
    if ($display) {
        echo $r;
    }
    return $r;
}

/**
 * Material 静态资源版本清单。
 *
 * 版本号属于主题代码和部署信息，不作为主题后台配置保存。
 * 资源实际变更时，只需更新这里对应资源的版本号。
 */
function materialAssetVersionMap() {
    static $versions = [
        // 第三方资源：保留现有缓存标识。
        'css/bootstrap.min.css' => '2026122603',
        'css/material.min.css' => '2026122601',
        'js/jquery-3.7.1.min.js' => '2026122603',
        'js/bootstrap.min.js' => '2026122603',
        'js/highlight.min.js' => '2026092201',

        // 主题维护资源：文件变更时更新对应版本号。
        'css/customs.min.css' => '2026122701',
        'js/merge.min.js' => '2026121001',
        'js/custom.min.js' => '2026122701',
        'img/icons.svg' => '2026122603'
    ];

    return $versions;
}
