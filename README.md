# Material Typecho Theme

一个基于 Bootstrap 3 和 Material Design 风格的 Typecho 主题，原作者 [Hanson](https://github.com/Hanson/typecho_material_theme)，并针对本地静态资源、CDN 镜像、响应式布局和常用插件进行了优化。

![主题预览](./screenshot.png)

## 主要功能

- Material Design 风格 + Bootstrap 3 响应式布局；
- 浅色 / 深色 / 跟随系统三态主题切换；
- 文章详情页自动生成右侧吸顶目录，支持层级缩进和当前章节高亮；
- 内置 QQ 评论头像同源代理，本地缓存 14 天，不暴露邮箱；
- 代码高亮、原生图片懒加载、中英文自动空格；
- 首页 PC/移动端独立背景图、标语和一言；
- 侧栏支持搜索，增加微主页、备案号、统计代码展示；
- 支持 本地/CDN 静态资源切换。

## 安装与启用

将主题目录复制到：

```text
usr/themes/Material/
```

然后在 Typecho 后台进入“控制台 → 外观”，启用 **Material** 主题。

## 主题配置

启用主题后，可以在主题设置中配置以下项目：

| 配置项 | 作用 |
| --- | --- |
| 首页图片标语文字 | 首页顶部主标题，留空时不显示主标题文字 |
| 首页图片副标语 | 首页顶部副标题；填写后优先显示自定义内容，不填写则展示一言 |
| 首页背景图片（PC 端 / 默认） | 填写图片 URL 后覆盖首页顶部背景图片；留空使用主题内置图片 |
| 首页背景图片（移动端） | 填写图片 URL 后在移动端覆盖首页顶部背景图片；留空沿用 PC 端背景图片或主题内置图片 |
| 标题栏和书签栏 Icon | 设置站点图标 |
| CDN 根地址 | 为主题静态资源启用 CDN，留空使用本地资源 |
| 备案号 | 显示页脚 ICP 备案信息 |
| 公安备案号 | 显示页脚公安备案信息，留空则不显示 |
| QQ 头像代理 | 默认关闭；开启后评论区 QQ 邮箱自动通过本地代理缓存并展示 QQ 头像，不暴露邮箱 |
| 微主页 | 默认关闭；开启后可配置头像/纪念图标及底部入口 |
| 微主页头像地址、昵称、简介 | 头像留空使用默认头像；昵称或简介留空则不显示对应内容 |
| 微主页头像/纪念图标链接 | 头像和纪念图标共用此链接，留空不显示纪念图标 |
| 微主页个人主页、微博、邮箱、GitHub 链接 | 配置后显示对应入口，留空不显示 |
| 站点统计 | 输出自定义统计代码 |
| 显示登录入口 | 在侧栏“其他”面板显示登录、后台和注销入口 |
| 页脚显示加载耗时 | 在页脚显示页面加载耗时 |
| 关闭一言 | 关闭首页的 Hitokoto 一言显示 |

保存时会自动校验 URL 协议（普通地址仅允许 `http`/`https`，邮箱链接额外允许 `mailto:`/`tel:`），填错会报错，前台也会做兜底。

### 首页标语、一言与背景图

- **副标语优先级**：填了自定义副标语 > 未勾选“关闭一言”时 `fetch` 拉取 `https://api.ffis.me/open/hitokoto/v1?encode=json` > 都不显示。
- **背景图**：默认用 `img/billboard.jpg`，可分别设置 PC 端和移动端背景图；移动端留空则沿用 PC 端。

### 文章目录与侧栏

- 文章有 `h1`～`h6` 标题时，桌面端侧栏按 `搜索框 → 微主页 → 最新文章(10条) → 文章目录` 排布；目录吸顶（距顶 80px）、内部滚动，移动端自动隐藏。
- 文章没标题时隐藏目录，恢复“最新回复 / 标签 / 归档 / 其他”等常规侧栏卡片。

### 明暗主题

主题默认跟随系统 `prefers-color-scheme`，顶部导航栏单按钮循环切换 `跟随系统 → 浅色 → 深色`，手动切换后状态储存在 `localStorage`，在 CSS 加载前初始化，主题偏好会在样式表加载前初始化，避免刷新时出现短暂的浅色闪烁。

### QQ 头像代理

默认关闭。开启后，评论者用 QQ 邮箱时会走 `/avatar/qq/{token}` 同源代理拉取头像，缓存存在 `usr/uploads/material-qq-avatar/`（保留 14 天，回源失败自动 302 走系统默认头像，不泄露 QQ/邮箱）。

开启保存时会自动检查 `openssl`（需支持 `aes-128-gcm`）、`curl`、`fileinfo` 扩展、Typecho 站点密钥和缓存目录权限。如果提示缓存目录不可写，**别给 `777`**，把目录授权给 PHP-FPM 运行用户（一般为 `www-data`，Debian 官方 PHP 镜像默认 UID/GID 为 `33:33`）就行：

```bash
mkdir -p <typecho根目录>/usr/uploads/material-qq-avatar
chown -R www-data:www-data <typecho根目录>/usr/uploads/material-qq-avatar
chmod 755 <typecho根目录>/usr/uploads/material-qq-avatar
```

宿主机操作 Docker 挂载卷且没有 `www-data` 用户时，把 `www-data:www-data` 换成 `33:33`。

## 推荐搭配插件

以下插件提供了针对 Material 主题的专属适配版本，建议与本主题搭配使用：

| 插件 | 仓库 | 适配内容 |
| --- | --- | --- |
| Smilies | [noisky/typecho-smilies](https://github.com/noisky/typecho-smilies) | 评论表情面板、表情图片和 Material 风格样式 |
| Links | [noisky/Links_for_Material_Theme](https://github.com/noisky/Links_for_Material_Theme) | Material 风格友情链接卡片和 `MATERIAL_SHOW` 输出模式 |
| Geetest | [noisky/typecho-plugin-geetest](https://github.com/noisky/typecho-plugin-geetest) | 评论表单极验验证码和主题评论模板适配 |
| SmartSpam | [noisky/typecho-SmartSpam](https://github.com/noisky/typecho-SmartSpam) | 评论内容过滤、敏感词拦截和评论失败错误回退 |

这些插件不是主题内置组件，需要单独安装和启用。插件资源、配置项和升级方式以各自仓库说明为准。

## 插件集成

以下插件均需单独安装启用，未安装时主题会自动跳过调用，不会报错：

- **Smilies**：启用后评论框自动显示表情面板，表情图片 CDN 由插件自己管。
- **Geetest**：启用后评论表单自动渲染极验验证码，JS SDK 由插件按需加载。
- **SmartSpam**：启用后负责评论过滤，主题通过下方的 `prg-v1` 协议承接错误提示。

### `prg-v1` 评论错误回退协议

维护者自定义的轻量协议（不改 Typecho 核心），目前 Geetest 和 SmartSpam 均已支持。表单提交时携带：

```html
<input type="hidden" name="comment_error_protocol" value="prg-v1">
<input type="hidden" name="comment_error_anchor" value="comment_form">
```

插件拦截评论失败后，把错误文案写进一次性 Cookie `__typecho_comment_error` 并 `goBack()`；主题读取转义展示后立刻删除 Cookie，同时保留 Typecho 原生的评论内容回填。

## 静态资源与 CDN

### 运行时加载文件

```text
css/bootstrap.min.css
css/material.min.css
css/customs.min.css
css/customs-blue.min.css

js/jquery-2.2.4.min.js
js/bootstrap.min.js
js/merge.min.js
js/highlight.min.js
js/custom.min.js
```

- `merge.min.js`：合并了 Material、Ripples、HeadIndex（目录）、`findAndReplaceDOMText` 等模块，**不要**再单独引入 `material.min.js`、`ripples.min.js`、`jquery.headindex.js`、`jquery.scrollUp.min.js`。
- `highlight.min.js`：独立加载的代码高亮脚本。
- `custom.min.js`：负责明暗主题切换、目录初始化、中英文自动空格（异步空闲执行，不卡首屏）、返回顶部、一言拉取，以及懒加载图片完成后移除 `loading.svg` 占位背景。
- 不再兼容 IE8 及以下。

### 图片懒加载

全站图片直接使用原生 `loading="lazy" decoding="async"`（通过 `contentEx`/`excerptEx` 过滤器和正文二次补齐，不做整页缓冲正则替换）。图片加载完成或失败后会追加 `material-lazy-loaded` 清除占位图，透明 PNG（如表情）不会透出 loading 图标。

### CDN 与 DNS 预解析

后台填写 **CDN 根地址**（如 `https://cdn.example.com/typecho-material`，需保留 `css/`、`js/`、`img/`、`fonts/` 目录结构）后，主题自身静态资源自动走 CDN，留空或格式无效回退本地。插件资源不归主题 CDN 管。

DNS 预解析按需动态输出，只包含有效的 CDN 域名和首页启用时的一言接口域名，不写死无关第三方域名。

## 二次开发注意

- 线上跑的是 `*.min.css` / `*.min.js`，改了源文件记得重新压缩；改了 `jquery.headindex.js` 要重新合并进 `js/merge.min.js`。
- 静态资源版本号统一写在 `functions.php` 的 `materialAssetVersionMap()` 里，改完静态文件顺手更新对应版本号清缓存。

## 版本记录

### 2026-12-09

#### v3.0.6

- 新增内置 QQ 头像同源代理 `/avatar/qq/{token}`，本地缓存 14 天，后台开启自动检查扩展依赖与目录权限，请求失败时 302 回退系统默认头像（零隐私泄露）；
- 移除对外部 `api.ffis.me` QQ 头像接口和 `qqAvatarKey` 的依赖；
- 新增首页移动端独立背景图配置，修复深色模式横幅遮罩与文字层级；
- 一言改为 `fetch` 拉取 JSON 接口；独立 `highlight.min.js` 代码高亮。

### 2026-09-12

#### v3.0.5

- 修复移动端导航展开时主题按钮跟随菜单移动的问题；
- 修复移动端汉堡菜单三条横线不是纯白色的问题。

#### v3.0.4

- 增加跟随系统、浅色和深色三态主题切换，支持单按钮循环、浏览器持久化和无闪烁初始化；
- 主题按钮适配桌面端导航栏右侧和移动端折叠按钮旁的位置。


### 2026-09-11

#### v3.0.3
- 文章详情页采用搜索框、微主页、最新文章和文章目录的专用侧栏；无有效标题时隐藏空目录并恢复其他侧栏卡片；
- 目录固定在右侧栏，支持多级层级线、当前章节高亮、目录内部滚动和 80px 跳转偏移，移动端由 CSS 隐藏；
- 增加 `1600～2249px` 的 1500px 中宽屏档位，移除旧的目录左右切换和定位监听，改善响应式过渡与目录跳转定位。

#### v3.0.2
- 修复文章详情和独立页面正文图片因 Typecho 提前缓存内容而未添加懒加载属性的问题；
- 在详情模板最终输出正文时补充 `loading="lazy"` 和 `decoding="async"` 属性处理，确保正文图片与首页行为一致。

### 2026-09-10 v3.0.1

- 修复懒加载图片完成后仍显示 `loading.svg` 背景的问题；
- 新增 `material-lazy-loaded` 完成状态类，兼容缓存命中、加载成功和加载失败场景；
- 新增 `tools/minify-js.js` 和 `minify-js` npm 脚本，用于安全压缩单个 JavaScript 文件；
- 同步更新主题自定义 JavaScript 和 CSS 的压缩资源。

### 2026-09-08 v3.0.0

- 移除页脚对整页 HTML 的输出缓冲和图片正则替换；
- 改用浏览器原生 `loading="lazy"` 和 `decoding="async"` 图片懒加载；
- 通过 Typecho `contentEx` 和 `excerptEx` 过滤器处理文章、摘要和评论内容中的图片；
- 移除主题对 LazySizes 和 `data-src` 的依赖。
- 根据实际功能 URL 动态生成 DNS 预解析，移除无实际依赖的固定第三方域名。
- 移除 IE8 及更早版本专用的 `html5shiv.js`、`respond.js` 和 `X-UA-Compatible` 配置。
- 新增 `materialAssetUrl()` 资源 URL 生成机制，默认使用本地资源，也支持通过主题配置切换到 CDN；
- 将头部、页脚、侧栏中的主题静态资源统一接入本地/CDN 资源路由；
- 将 CDN 的 DNS 预解析扩展到所有页面，并保留首页专属外部服务的预解析；
- 整理并删除未使用的 CSS、JavaScript、图片和字体资源；
- 统一 Bootstrap 3.3.7 的 CSS、JavaScript 和 Glyphicons 字体资源；
- 将 Bootstrap 样式文件统一为 `bootstrap.min.css`；
- 补齐 Bootstrap 字体文件和主题合并资源所需的 Source Map；
- 更新主题静态资源路径、缓存版本和本地图片/字体引用，减少对旧外部 CDN 的依赖；
- 修复 Material 主题评论表情插件的输出兼容性；
- 更新评论模板中的插件调用命名空间；
- 移除页脚中的旧又拍云资源引用并整理页脚显示；
- 更新主题 README、资源说明和推荐插件说明。

### 2026-07-26

- 更新主题静态资源链接和资源版本号；
- 清理模板中的旧 CDN 引用和注释代码；
- 优化导航栏样式；
- 更新 `customs.min.css`。

### 2025-12-31

- 合并前端功能脚本，统一 Material、Ripples、文章目录、代码高亮、图片懒加载等运行时资源。

## 已知限制

- 一言依赖外部 `api.ffis.me` 接口；
- QQ 头像代理首次回源依赖腾讯头像接口（`q2.qlogo.cn`），失败会回退 Typecho 默认头像；
- CDN 挂了不会自动回退本地，也不管插件自己的资源；
- 插件生成的图片不走主题的懒加载过滤器。

## 目录结构

```text
Material/
├─ css/          样式文件（运行时加载 .min.css）
├─ fonts/        Glyphicons、FontAwesome、Roboto 字体
├─ img/          背景图、默认头像和图标
├─ inc/
│  └─ qq-avatar.php  QQ 头像同源代理与本地缓存模块
├─ js/           jQuery、Bootstrap、merge/highlight/custom 脚本
├─ header.php    头部、导航和 CSS 入口
├─ footer.php    页脚、统计代码和 JS 入口
├─ index.php     首页
├─ archive.php   分类 / 标签 / 搜索归档页
├─ post.php      文章详情页
├─ page.php      独立页面
├─ sidebar.php   侧栏与文章目录
├─ comments.php  评论列表、表单与插件挂载
├─ copyright.php 文章版权声明
└─ functions.php 主题配置、CDN/版本清单与钩子
```

## 致谢

本主题的上游项目是 Hanson 的 [typecho_material_theme](https://github.com/Hanson/typecho_material_theme)。

相关资源和原作者信息请以各自仓库的许可与说明为准。
