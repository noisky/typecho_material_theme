# Material Typecho Theme

基于 Bootstrap 3 和 Material Design 的 Typecho 主题，改自 [Hanson/typecho_material_theme](https://github.com/Hanson/typecho_material_theme)。

![主题预览](./screenshot.png)

## 环境与安装

- **环境要求**：Typecho 1.2+ / PHP 7.4+（需现代浏览器，不支持 IE）
- **安装方式**：将主题目录放到 `usr/themes/Material/`，在 Typecho 后台 **控制台 → 外观** 中启用 **Material**。

## 特性概览

- 浅色 / 深色 / 跟随系统三态切换，样式加载前初始化（无闪屏）
- 文章页右侧吸顶目录（有标题时自动显示，移动端隐藏）与侧栏 3D 球形标签云（最多 30 个标签）
- 内置 QQ 评论头像同源代理，本地缓存 14 天，不暴露邮箱
- 首页支持 PC / 移动端分设横幅图、自定义标语与 Hitokoto 一言
- 全站图标使用单文件 SVG Sprite（零字体请求），代码高亮按需加载，图片原生懒加载，中英文自动空格
- 内置通用关于页面模板（含时间轴与可选立绘）及全站版权协议统一配置
- 支持主题静态资源一键切换 CDN

## 配置说明

常规选项后台自带说明，这里只列有特殊逻辑的配置项：

- **首页副标语优先级**：自定义副标语 > 未勾选“关闭一言”时请求 `api.ffis.me` 一言 > 不显示。
- **首页横幅图**：移动端留空则沿用 PC 端，都留空使用内置 `img/billboard.jpg`。
- **全站版权协议**：统一控制文章页、普通独立页底部版权条以及“关于页面”模板中的版权声明，默认 `CC BY-NC-SA 4.0`，可在主题外观设置中一键切换。
- **关于页面模板（`page-about.php`）**：编辑独立页面时自动挂载专属自定义字段，选择 **关于页面** 模板后在前台生效，且侧栏自动隐藏微主页。支持复用微主页/赞助配置、三态 1:3 拼图立绘、纯文本 Markdown 时间轴（`日期 | 内容`）与可开关站点声明。
- **URL 校验**：保存时自动校验协议（仅允许 `http`/`https`，邮箱链接额外允许 `mailto:`/`tel:`）。
- **QQ 头像代理**：默认关闭。开启后通过 `/avatar/qq/{token}` 回源缓存，失败自动 302 走默认头像。需开启 `openssl`（`aes-128-gcm`）、`curl`、`fileinfo` 扩展，且缓存目录对 PHP-FPM 用户可写（别给 `777`，Docker 常见 UID/GID 为 `33:33`）：

```bash
mkdir -p <typecho根目录>/usr/uploads/material-qq-avatar
chown -R www-data:www-data <typecho根目录>/usr/uploads/material-qq-avatar
chmod 755 <typecho根目录>/usr/uploads/material-qq-avatar
```

## 配套插件

以下插件均为可选，未安装时主题自动跳过，不报错：

| 插件 | 仓库 | 说明 |
| --- | --- | --- |
| Smilies | [noisky/typecho-smilies](https://github.com/noisky/typecho-smilies) | 评论表情面板与雪碧图样式 |
| Links | [noisky/Links_for_Material_Theme](https://github.com/noisky/Links_for_Material_Theme) | 友链卡片（`MATERIAL_SHOW`） |
| Geetest | [noisky/typecho-plugin-geetest](https://github.com/noisky/typecho-plugin-geetest) | 评论极验验证码 |
| SmartSpam | [noisky/typecho-SmartSpam](https://github.com/noisky/typecho-SmartSpam) | 评论过滤与敏感词拦截 |

> Geetest / SmartSpam 拦截评论失败后，通过 `prg-v1` 协议回显错误提示并保留用户已填内容。

## 静态资源与缓存

- **CDN 切换**：后台填写 **CDN 根地址**（需保留 `css/`、`js/`、`img/` 目录）即可走 CDN，留空回退本地；插件资源不归主题管。
- **同源图标强缓存**：`img/icons.svg` 固定走主站同源（避开 `<svg><use>` 跨域限制）且带 `?v=` 版本号，建议在 Nginx `server` 块中加长期强缓存：

```nginx
location = /usr/themes/Material/img/icons.svg {
    add_header Cache-Control "public, max-age=31536000, immutable";
    access_log off;
}
```

## 二次开发

- 线上实际加载 `*.min.css` / `*.min.js`。改动 `css/customs.css`、`js/custom.js` 或 `js/jquery.headindex.js` 后，执行 `node tools/build-assets.js`（零依赖，仅需 Node.js）重新压缩并同步 `js/merge.min.js`。
- 静态资源版本号统一写在 `functions.php` 的 `materialAssetVersionMap()`，改完静态文件顺手更新版本号清缓存。

```text
Material/
├─ css/                   样式文件（运行时加载 .min.css）
├─ js/                    jQuery、Bootstrap、merge/highlight/custom 脚本
├─ img/                   默认图片与图标库（icons.svg）
├─ inc/qq-avatar.php      QQ 头像代理与缓存
├─ tools/build-assets.js  资源压缩合并脚本
├─ docs/CHANGELOG.md      版本更新记录
├─ index.php / archive.php / 404.php / post.php / page.php / page-about.php  页面模板
├─ header.php / footer.php / sidebar.php / comments.php / copyright.php      公共部件
└─ functions.php          配置项、资源路由与版本号清单
```

## 更新记录

完整变更见 [docs/CHANGELOG.md](./docs/CHANGELOG.md)。

## 致谢与许可

- 本项目基于 [MIT License](./LICENSE) 开源。
- 上游项目：[Hanson/typecho_material_theme](https://github.com/Hanson/typecho_material_theme)（相关许可与版权归原作者所有）。
