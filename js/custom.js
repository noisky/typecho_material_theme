/* 自定义js合并 */
/* scrollup */
!function (l, o, e) {
    "use strict";
    l.fn.scrollUp = function (o) {
        l.data(e.body, "scrollUp") || (l.data(e.body, "scrollUp", !0), l.fn.scrollUp.init(o))
    }, l.fn.scrollUp.init = function (r) {
        var s, t, c, i, n, a, d, p = l.fn.scrollUp.settings = l.extend({}, l.fn.scrollUp.defaults, r), f = !1;
        switch (d = p.scrollTrigger ? l(p.scrollTrigger) : l("<a/>", {
            id: p.scrollName,
            href: "#top"
        }), p.scrollTitle && d.attr("title", p.scrollTitle), d.appendTo("body"), p.scrollImg || p.scrollTrigger || d.html(p.scrollText), d.css({
            display: "none",
            position: "fixed",
            zIndex: p.zIndex
        }), p.activeOverlay && l("<div/>", {id: p.scrollName + "-active"}).css({
            position: "absolute",
            top: p.scrollDistance + "px",
            width: "100%",
            borderTop: "1px dotted" + p.activeOverlay,
            zIndex: p.zIndex
        }).appendTo("body"), p.animation) {
            case"fade":
                s = "fadeIn", t = "fadeOut", c = p.animationSpeed;
                break;
            case"slide":
                s = "slideDown", t = "slideUp", c = p.animationSpeed;
                break;
            default:
                s = "show", t = "hide", c = 0
        }
        i = "top" === p.scrollFrom ? p.scrollDistance : l(e).height() - l(o).height() - p.scrollDistance, n = l(o).scroll(function () {
            l(o).scrollTop() > i ? f || (d[s](c), f = !0) : f && (d[t](c), f = !1)
        }), p.scrollTarget ? "number" == typeof p.scrollTarget ? a = p.scrollTarget : "string" == typeof p.scrollTarget && (a = Math.floor(l(p.scrollTarget).offset().top)) : a = 0, d.click(function (o) {
            o.preventDefault(), l("html, body").animate({scrollTop: a}, p.scrollSpeed, p.easingType)
        })
    }, l.fn.scrollUp.defaults = {
        scrollName: "scrollUp",
        scrollDistance: 300,
        scrollFrom: "top",
        scrollSpeed: 300,
        easingType: "linear",
        animation: "fade",
        animationSpeed: 200,
        scrollTrigger: !1,
        scrollTarget: !1,
        scrollText: "Scroll to top",
        scrollTitle: !1,
        scrollImg: !1,
        activeOverlay: !1,
        zIndex: 2147483647
    }, l.fn.scrollUp.destroy = function (r) {
        l.removeData(e.body, "scrollUp"), l("#" + l.fn.scrollUp.settings.scrollName).remove(), l("#" + l.fn.scrollUp.settings.scrollName + "-active").remove(), l.fn.jquery.split(".")[1] >= 7 ? l(o).off("scroll", r) : l(o).unbind("scroll", r)
    }, l.scrollUp = l.fn.scrollUp
}(jQuery, window, document);
$.material.init();

/* 代码高亮：仅当页面存在 pre code 时按需异步加载 Highlight.js。 */
(function (window, document) {
    if (!document.querySelector('pre code')) {
        return;
    }

    var runHighlight = function () {
        if (window.hljs && typeof window.hljs.highlightAll === 'function') {
            window.hljs.highlightAll();
        }
    };

    if (window.hljs) {
        runHighlight();
        return;
    }

    var hljsMeta = document.querySelector('meta[name="material-hljs-src"]');
    var hljsSrc = hljsMeta ? (hljsMeta.getAttribute('content') || '') : '';
    if (!hljsSrc) {
        return;
    }

    var script = document.createElement('script');
    script.src = hljsSrc;
    script.async = true;
    script.onload = runHighlight;
    document.body.appendChild(script);
}(window, document));

$.scrollUp({
    scrollImg: true,
    scrollText: "回顶部"
});
var iconSpriteMeta = document.querySelector('meta[name="material-icon-sprite"]');
var iconSpriteUrl = iconSpriteMeta ? (iconSpriteMeta.getAttribute('content') || '') : '';
var $scrollUp = $('#scrollUp')
    .addClass('btn btn-info btn-fab btn-raised material-icon-btn')
    .attr('aria-label', '返回顶部')
    .empty();
if (iconSpriteUrl && document.createElementNS) {
    var svgNs = 'http://www.w3.org/2000/svg';
    var scrollUpSvg = document.createElementNS(svgNs, 'svg');
    scrollUpSvg.setAttribute('class', 'material-icon material-icon-angle-up');
    scrollUpSvg.setAttribute('aria-hidden', 'true');
    scrollUpSvg.setAttribute('focusable', 'false');
    var scrollUpUse = document.createElementNS(svgNs, 'use');
    scrollUpUse.setAttribute('href', iconSpriteUrl + '#icon-angle-up');
    scrollUpSvg.appendChild(scrollUpUse);
    $scrollUp.append(scrollUpSvg);
}

/* 文本自动间距：先处理静态 DOM，一言完成后只处理其容器。 */
(function (window, document, $) {
    'use strict';

    var finder = window.findAndReplaceDOMText;
    var processedAttribute = 'data-material-autospace-ready';
    var initialRenderComplete = false;
    var hitokotoRenderPending = false;
    var textAutospaceLogEnabled = false; // 改为 false 可关闭自动空格日志。
    var log = function (message) {
        if (textAutospaceLogEnabled && window.console && typeof window.console.log === 'function') {
            window.console.log('[Material] ' + message);
        }
    };
    var now = function () {
        if (window.performance && typeof window.performance.now === 'function') {
            return window.performance.now();
        }

        return new Date().getTime();
    };

    if (typeof finder !== 'function') {
        return;
    }

    var hanzi = '[\\u2E80-\\u2FFF\\u31C0-\\u31EF\\u3300-\\u4DBF\\u4E00-\\u9FFF\\uF900-\\uFAFF\\uFE30-\\uFE4F]';
    var punc = {
        base: '[@&=_,.?!$%^*-+/]',
        open: "[([{'\\\"<‘“]",
        close: "[)]}'\\\">’”]"
    };
    var latin = '[A-Za-z0-9\\u00C0-\\u00FF\\u0100-\\u017F\\u0180-\\u024F\\u1E00-\\u1EFF]|' + punc.base;
    var autospacePatterns = [
        new RegExp('(' + hanzi + ')(' + latin + '|' + punc.open + ')', 'ig'),
        new RegExp('(' + latin + '|' + punc.close + ')(' + hanzi + ')', 'ig')
    ];

    function filterElements(element, skipHitokoto) {
        var name = element.nodeName.toLowerCase();
        var classes = element.nodeType === 1 ? element.getAttribute('class') : '';
        var charized = classes && classes.indexOf('han-js-charized') !== -1;
        var isHitokoto = skipHitokoto && element.id === 'hitokoto';

        return name !== 'style' && name !== 'script' && !charized && !isHitokoto;
    }

    function render(root, skipHitokoto) {
        if (!root) {
            return;
        }

        $(root).each(function () {
            var filter;

            if (this.getAttribute(processedAttribute) === 'true') {
                return;
            }

            filter = function (element) {
                return filterElements(element, skipHitokoto);
            };

            for (var i = 0; i < autospacePatterns.length; i++) {
                autospacePatterns[i].lastIndex = 0;
                finder(this, {
                    find: autospacePatterns[i],
                    replace: '$1<space>$2',
                    filterElements: filter
                });
            }

            finder(this, {
                find: '<space>',
                replace: function () {
                    return document.createElement('space');
                },
                filterElements: filter
            });

            this.normalize();
            $('* > space:first-child', this).parent().each(function () {
                if (this.firstChild && this.firstChild.nodeType === 1) {
                    $(this).before($('<space/>'));
                    $(this).find('space:first-child').remove();
                }
            });

            this.setAttribute(processedAttribute, 'true');
        });
    }

    function renderHitokoto() {
        var hitokoto;
        var startedAt;

        if (!initialRenderComplete) {
            hitokotoRenderPending = true;
            log('文本自动间距：一言已加载，等待首轮扫描完成');
            return;
        }

        hitokoto = document.getElementById('hitokoto');
        if (!hitokoto) {
            log('文本自动间距：二次扫描跳过，未找到 #hitokoto');
            return;
        }

        startedAt = now();
        log('文本自动间距：二次扫描开始，目标为 #hitokoto');
        render(hitokoto, false);
        log('文本自动间距：二次扫描完成，目标为 #hitokoto，耗时 ' + (now() - startedAt).toFixed(2) + ' ms');
    }

    window.MaterialTextAutospace = {
        render: render,
        renderHitokoto: renderHitokoto
    };

    function renderInitialContent() {
        var startedAt = now();
        var targets = document.querySelectorAll('.billboard .intro, .post-title, .post-meta, .post-content, .post-copyright, #comments, .col-md-3 .panel');

        /* 首轮扫描放到空闲任务，优先扫描正文与侧栏容器，避免遍历整棵 body。 */
        log('文本自动间距：首轮扫描开始（跳过 #hitokoto）');
        render(targets.length ? targets : document.body, true);
        initialRenderComplete = true;
        log('文本自动间距：首轮扫描完成，耗时 ' + (now() - startedAt).toFixed(2) + ' ms');

        if (hitokotoRenderPending) {
            hitokotoRenderPending = false;
            renderHitokoto();
        }
    }

    if (typeof window.requestIdleCallback === 'function') {
        window.requestIdleCallback(renderInitialContent, {timeout: 1000});
    } else {
        window.setTimeout(renderInitialContent, 0);
    }
}(window, document, jQuery));

/* 原生懒加载图片：加载完成或失败后移除占位背景。 */
(function () {
    function markLazyImageFinished(image) {
        if (image.classList) {
            image.classList.add('material-lazy-loaded');
        } else if (!/(^|\s)material-lazy-loaded(?:\s|$)/.test(image.className)) {
            image.className += ' material-lazy-loaded';
        }
    }

    function initLazyImageState() {
        var images = document.querySelectorAll('img[loading="lazy"]');

        for (var i = 0; i < images.length; i++) {
            (function (image) {
                image.addEventListener('load', function () {
                    markLazyImageFinished(image);
                }, false);
                image.addEventListener('error', function () {
                    markLazyImageFinished(image);
                }, false);

                // 图片可能在脚本执行前已经从缓存加载完成。
                if (image.complete) {
                    markLazyImageFinished(image);
                }
            }(images[i]));
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initLazyImageState, false);
    } else {
        initLazyImageState();
    }
}());

/* 侧栏面板折叠与悬停展开：统一收口内联事件，避免依赖底部 jQuery 时序。 */
(function ($, document) {
    'use strict';

    $(document)
        .on('click.materialSidebar', '[data-sidebar-toggle]', function (event) {
            var selector = $(this).attr('data-sidebar-toggle');
            if (!selector) {
                return;
            }
            event.preventDefault();
            $(selector).stop(true, true).slideToggle();
        });
}(jQuery, document));

/* 鼠标点击特效（由后台杂项开关控制） */
(function ($, document) {
    'use strict';

    var clickEffectMeta = document.querySelector('meta[name="material-click-effect"]');
    if (!clickEffectMeta || clickEffectMeta.getAttribute('content') !== '1') {
        return;
    }

    var words = ['富强', '民主', '文明', '和谐', '自由', '平等', '公正', '法治', '爱国', '敬业', '诚信', '友善'];
    var wordIndex = 0;

    $(document).ready(function () {
        $('body').on('click.materialClickEffect', function (event) {
            var $tag = $('<span/>').text(words[wordIndex]);
            var x = event.pageX;
            var y = event.pageY;

            wordIndex = (wordIndex + 1) % words.length;
            $tag.css({
                'z-index': 9999,
                top: y - 20,
                left: x,
                position: 'absolute',
                'font-weight': 'bold',
                color: '#ff6651',
                'pointer-events': 'none',
                'user-select': 'none'
            });
            $('body').append($tag);
            $tag.animate({
                top: y - 180,
                opacity: 0
            }, 1500, function () {
                $tag.remove();
            });
        });
    });
}(jQuery, document));
/* 文章详情页目录：由 CSS 负责响应式显示，由此处负责生成和交互。 */
(function ($, window, document) {
    'use strict';

    function initArticleToc() {
        var $card = $('.article-toc-card');
        var $article = $('.post-content');
        var $toc = $card.find('.index-box');
        var $toggle = $card.find('.index-box-title');

        if (!$card.length || !$article.length || !$toc.length) {
            return;
        }

        if (typeof $.fn.headIndex !== 'function') {
            $card.hide();
            return;
        }

        if ($toc.data('article-toc-ready')) {
            return;
        }

        $(document).headIndex({
            articleWrapSelector: '.post-content',
            indexBoxSelector: '.article-toc-card .index-box',
            scrollSelector: 'body,html',
            scrollWrap: window,
            offset: 80
        });

        $toc.data('article-toc-ready', true);

        $toggle.on('click.articleToc', function () {
            $toc.stop(true, true).slideToggle(200, function () {
                $toggle.attr('aria-expanded', $toc.is(':visible') ? 'true' : 'false');
            });
        });

        if (!$card.find('.index-item').length) {
            $card.hide();
        }
    }

    $(initArticleToc);
}(jQuery, window, document));

/* 主题色切换：默认跟随系统，手动选择后保存在当前浏览器。 */
(function (window, document) {
    'use strict';

    var storageKey = 'material-theme';
    var preferences = ['system', 'light', 'dark'];
    var root = document.documentElement;
    var control = document.getElementById('material-theme-control');
    var toggle;
    var systemQuery = window.matchMedia
        ? window.matchMedia('(prefers-color-scheme: dark)')
        : null;
    var labels = {
        system: '跟随系统',
        light: '浅色模式',
        dark: '深色模式'
    };
    var shortLabels = {
        system: '自动',
        light: '浅色',
        dark: '深色'
    };
    if (!control || control.getAttribute('data-theme-ready') === 'true') {
        return;
    }

    toggle = document.getElementById('material-theme-toggle');

    if (!toggle) {
        return;
    }

    control.setAttribute('data-theme-ready', 'true');

    function readPreference() {
        var value;

        try {
            value = window.localStorage.getItem(storageKey);
        } catch (error) {
            value = null;
        }

        return value === 'light' || value === 'dark' ? value : 'system';
    }

    function savePreference(preference) {
        try {
            if (preference === 'light' || preference === 'dark') {
                window.localStorage.setItem(storageKey, preference);
            } else {
                window.localStorage.removeItem(storageKey);
            }
        } catch (error) {
            // localStorage 不可用时仅在当前页面应用主题。
        }
    }

    function resolveTheme(preference) {
        if (preference === 'dark' || preference === 'light') {
            return preference;
        }

        return systemQuery && systemQuery.matches ? 'dark' : 'light';
    }

    function updateControl(preference) {
        var effectiveTheme = resolveTheme(preference);
        var label = toggle.querySelector('.material-theme-label');

        if (label) {
            label.textContent = shortLabels[preference];
        }

        toggle.setAttribute('data-theme-mode', preference);
        toggle.setAttribute(
            'aria-label',
            '主题模式：' + labels[preference] + '，当前显示' + labels[effectiveTheme] + '，点击切换'
        );
        toggle.setAttribute('title', '主题：' + labels[preference] + '，点击切换');
    }

    function applyTheme(preference, persist) {
        if (preference === 'light' || preference === 'dark') {
            root.setAttribute('data-theme', preference);
        } else {
            root.removeAttribute('data-theme');
            preference = 'system';
        }

        if (persist) {
            savePreference(preference);
        }

        updateControl(preference);
    }

    function nextPreference(preference) {
        var index = preferences.indexOf(preference);

        return preferences[(index + 1) % preferences.length];
    }

    function handleSystemChange() {
        if (readPreference() === 'system') {
            updateControl('system');
        }
    }

    applyTheme(readPreference(), false);

    toggle.addEventListener('click', function (event) {
        event.preventDefault();
        applyTheme(nextPreference(readPreference()), true);
    }, false);

    if (systemQuery) {
        if (typeof systemQuery.addEventListener === 'function') {
            systemQuery.addEventListener('change', handleSystemChange, false);
        } else if (typeof systemQuery.addListener === 'function') {
            systemQuery.addListener(handleSystemChange);
        }
    }

    window.addEventListener('storage', function (event) {
        if (event.key === storageKey || event.key === null) {
            applyTheme(readPreference(), false);
        }
    }, false);
}(window, document));

/* 首页一言：通过 fetch 获取 JSON 并安全渲染，失败或超时时隐藏文本并保留占高。 */
(function (window, document) {
    'use strict';

    var TIMEOUT_MS = 10000;

    function clearFallback(el) {
        // 使用不换行空格配合 visibility: hidden 维持单行高度，避免顶部横幅塌陷抖动。
        el.textContent = '\u00a0';
        el.style.visibility = 'hidden';
        el.setAttribute('aria-hidden', 'true');
        el.setAttribute('data-hitokoto-state', 'error');
    }

    function initHitokoto() {
        var el = document.getElementById('hitokoto');
        var url;
        var controller = null;
        var timerId = null;
        var fetchOptions;

        if (!el || el.getAttribute('data-hitokoto-ready') === 'true') {
            return;
        }

        url = el.getAttribute('data-hitokoto-url');
        if (!url || typeof window.fetch !== 'function') {
            clearFallback(el);
            return;
        }

        el.setAttribute('data-hitokoto-ready', 'true');
        el.setAttribute('data-hitokoto-state', 'loading');

        fetchOptions = {
            method: 'GET',
            mode: 'cors',
            credentials: 'omit',
            cache: 'no-store',
            headers: {
                Accept: 'application/json'
            }
        };

        if (typeof window.AbortController === 'function') {
            controller = new window.AbortController();
            fetchOptions.signal = controller.signal;
            timerId = window.setTimeout(function () {
                controller.abort();
            }, TIMEOUT_MS);
        }

        window.fetch(url, fetchOptions)
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Hitokoto HTTP ' + response.status);
                }
                return response.json();
            })
            .then(function (data) {
                var text = data && typeof data.hitokoto === 'string'
                    ? data.hitokoto.trim()
                    : '';

                if (!text) {
                    throw new Error('Hitokoto empty payload');
                }

                // 仅写入纯文本，避免外部响应带来 XSS 风险。
                el.textContent = text;
                el.style.visibility = '';
                el.removeAttribute('aria-hidden');
                el.setAttribute('data-hitokoto-state', 'loaded');

                // 一言渲染完成后触发文本自动间距二次扫描。
                if (window.MaterialTextAutospace
                    && typeof window.MaterialTextAutospace.renderHitokoto === 'function') {
                    window.MaterialTextAutospace.renderHitokoto();
                }
            })
            .catch(function () {
                clearFallback(el);
            })
            .then(function () {
                if (timerId !== null) {
                    window.clearTimeout(timerId);
                }
            });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initHitokoto, false);
    } else {
        initHitokoto();
    }
}(window, document));

/* 标签云：球面均匀分布，鼠标控制旋转方向，悬停暂停并高亮 */
(function () {
    'use strict';

    function init() {
        var box = document.getElementById('tag-sphere');
        if (!box) {
            return;
        }
        var items = box.querySelectorAll('.tag-chip');
        var count = items.length;
        // 无标签或用户要求减少动效时保持静态排布
        if (!count || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
            return;
        }
        box.classList.add('is-ready');

        var width = 0;
        var height = 0;
        var radius = 0;
        var points = [];
        var halves = [];
        var active = -1;
        var speedX = 0;
        var speedY = 0;
        var targetX = 0.004;
        var targetY = 0.006;
        var idleX = 0.004;
        var idleY = 0.006;
        var i;

        // 斐波那契球面算法：让标签均匀分布在球面上
        function layout() {
            width = box.clientWidth;
            height = box.clientHeight;
            radius = Math.max(Math.min(width, height) / 2 - 12, 20);
            for (i = 0; i < count; i++) {
                if (!box.tagOrder) {
                    box.tagOrder = [];
                    box.tagDepth = [];
                    for (var s = 0; s < count; s++) {
                        box.tagOrder.push(s);
                        // 保持偏外层球壳轮廓，同时留适量内层点填补中心
                        box.tagDepth.push(0.68 + 0.32 * Math.random());
                    }
                    for (var r = count - 1; r > 0; r--) {
                        var j = Math.floor(Math.random() * (r + 1));
                        var tmp = box.tagOrder[r];
                        box.tagOrder[r] = box.tagOrder[j];
                        box.tagOrder[j] = tmp;
                    }
                }
var phi = Math.acos(-1 + (2 * box.tagOrder[i] + 1) / count);
                var theta = Math.sqrt(count * Math.PI) * phi;
                var old = points[i];
                points[i] = old ? old : {x: 0, y: 0, z: 0};
                if (!old) {
                    points[i].x = Math.cos(theta) * Math.sin(phi) * box.tagDepth[i];
                    points[i].y = Math.sin(theta) * Math.sin(phi) * box.tagDepth[i];
                    points[i].z = Math.cos(phi) * box.tagDepth[i];
                }
                halves[i] = [items[i].offsetWidth / 2, items[i].offsetHeight / 2];
            }
        }

        function rotate(ax, ay) {
            var sinX = Math.sin(ax);
            var cosX = Math.cos(ax);
            var sinY = Math.sin(ay);
            var cosY = Math.cos(ay);
            for (var k = 0; k < count; k++) {
                var p = points[k];
                var y1 = p.y * cosX - p.z * sinX;
                var z1 = p.y * sinX + p.z * cosX;
                var x2 = p.x * cosY + z1 * sinY;
                var z2 = -p.x * sinY + z1 * cosY;
                p.x = x2;
                p.y = y1;
                p.z = z2;
            }
        }

        function render() {
            for (var k = 0; k < count; k++) {
                var p = points[k];
                // 深度 0~1：越靠前越大越清晰
                var depth = (p.z + 1) / 2;
                var scale = 0.75 + 0.45 * depth;
                var opacity = 0.35 + 0.65 * depth;
                if (k === active) {
                    scale = 1.3;
                    opacity = 1;
                }
                var spanX = Math.max(width / 2 - halves[k][0] - 4, 12);
                var spanY = Math.max(height / 2 - halves[k][1] - 4, 12);
                var tx = width / 2 + p.x * spanX - halves[k][0];
                var ty = height / 2 + p.y * spanY - halves[k][1];
                items[k].style.transform = 'translate3d(' + tx.toFixed(1) + 'px,' + ty.toFixed(1) + 'px,0) scale(' + scale.toFixed(3) + ')';
                items[k].style.opacity = opacity.toFixed(2);
                items[k].style.zIndex = k === active ? 200 : Math.round(depth * 100);
            }
        }

        function tick() {
            // 速度平滑逼近目标值，避免鼠标切换时突变
            speedX += (targetX - speedX) * 0.06;
            speedY += (targetY - speedY) * 0.06;
            rotate(speedX, speedY);
            render();
            window.requestAnimationFrame(tick);
        }

        layout();
        rotate(0.6, 0.4);

        box.addEventListener('mousemove', function (event) {
            var rect = box.getBoundingClientRect();
            targetY = ((event.clientX - rect.left) / rect.width - 0.5) * 0.04;
            targetX = -((event.clientY - rect.top) / rect.height - 0.5) * 0.04;
        }, false);
        box.addEventListener('mouseleave', function () {
            targetX = idleX;
            targetY = idleY;
            active = -1;
        }, false);

        for (i = 0; i < count; i++) {
            (function (index) {
                items[index].addEventListener('mouseenter', function () {
                    active = index;
                    items[index].classList.add('is-active');
                    targetX = 0;
                    targetY = 0;
                }, false);
                items[index].addEventListener('mouseleave', function () {
                    active = -1;
                    items[index].classList.remove('is-active');
                }, false);
            }(i));
        }

        window.addEventListener('resize', layout, false);
        tick();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, false);
    } else {
        init();
    }
}());

/* 正文中文页内锚点兼容 & GFM 任务列表轻量前端渲染 */
(function (window, document) {
    'use strict';

    function normalizeAnchor(text) {
        return String(text || '')
            .trim()
            .toLowerCase()
            .replace(/[\u3000\s]+/g, '-')
            .replace(/[、。，,.:：;；!?！？()（）【】\[\]'""“”‘’`]/g, '');
    }

    function decodeHash(raw) {
        try {
            return decodeURIComponent(raw);
        } catch (err) {
            return raw;
        }
    }

    function findHeadingTarget(rawHash) {
        var key = String(rawHash || '').replace(/^#/, '');
        if (!key) {
            return null;
        }
        var decoded = decodeHash(key);
        if (document.getElementById(key) || document.getElementById(decoded)) {
            return null;
        }
        var headings = document.querySelectorAll('.post-content h1, .post-content h2, .post-content h3, .post-content h4, .post-content h5, .post-content h6');
        var targetNorm = normalizeAnchor(decoded);
        var fallback = null;
        for (var i = 0; i < headings.length; i++) {
            var text = (headings[i].textContent || '').trim();
            if (text === decoded || text === key) {
                return headings[i];
            }
            if (!fallback && targetNorm && normalizeAnchor(text) === targetNorm) {
                fallback = headings[i];
            }
        }
        return fallback;
    }

    function initAnchorCompat() {
        var contents = document.querySelectorAll('.post-content');
        if (!contents.length) {
            return;
        }

        document.addEventListener('click', function (event) {
            var node = event.target;
            while (node && node !== document && node.nodeName !== 'A') {
                node = node.parentNode;
            }
            if (!node || node.nodeName !== 'A') {
                return;
            }
            var href = node.getAttribute('href') || '';
            if (href.charAt(0) !== '#' || href.length < 2) {
                return;
            }
            if (node.closest && !node.closest('.post-content')) {
                return;
            }
            var target = findHeadingTarget(href);
            if (!target) {
                return;
            }
            event.preventDefault();
            if (typeof target.scrollIntoView === 'function') {
                target.scrollIntoView({behavior: 'smooth', block: 'start'});
            }
            if (window.history && typeof window.history.pushState === 'function') {
                try {
                    window.history.pushState(null, '', href);
                } catch (err) {
                    // 忽略受限环境下的历史记录异常
                }
            }
        }, false);

        if (window.location.hash && window.location.hash.length > 1) {
            var initialTarget = findHeadingTarget(window.location.hash);
            if (initialTarget && typeof initialTarget.scrollIntoView === 'function') {
                window.setTimeout(function () {
                    initialTarget.scrollIntoView({behavior: 'auto', block: 'start'});
                }, 60);
            }
        }
    }

    function initTaskLists() {
        var items = document.querySelectorAll('.post-content li');
        var pattern = /^\s*\[([ xX])\]\s+/;
        for (var i = 0; i < items.length; i++) {
            var li = items[i];
            if (li.classList.contains('task-list-item')) {
                continue;
            }
            var container = li;
            var firstNode = li.firstChild;
            while (firstNode && firstNode.nodeType === 3 && !firstNode.nodeValue.trim()) {
                firstNode = firstNode.nextSibling;
            }
            if (firstNode && firstNode.nodeType === 1 && firstNode.nodeName === 'P') {
                container = firstNode;
                firstNode = container.firstChild;
            }
            if (!firstNode || firstNode.nodeType !== 3) {
                continue;
            }
            var match = firstNode.nodeValue.match(pattern);
            if (!match) {
                continue;
            }
            firstNode.nodeValue = firstNode.nodeValue.replace(pattern, '');
            var checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.className = 'task-list-checkbox';
            checkbox.disabled = true;
            checkbox.checked = match[1].toLowerCase() === 'x';
            container.insertBefore(checkbox, firstNode);
            li.classList.add('task-list-item');
            if (li.parentNode && li.parentNode.nodeName === 'UL') {
                li.parentNode.classList.add('task-list');
            }
        }
    }

    function run() {
        initTaskLists();
        initAnchorCompat();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, false);
    } else {
        run();
    }
}(window, document));