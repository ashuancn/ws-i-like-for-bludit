<?php

class pluginWSILike extends Plugin {

    public function init()
    {
        global $plugins;

        // 注册自定义钩子 pageMetaBottom，用于在文章底部的分类/标签行显示点赞按钮
        if (!isset($plugins['pageMetaBottom'])) {
            $plugins['pageMetaBottom'] = array();
        }
        $plugins['pageMetaBottom'][] = $this;

        $this->dbFields = array(
            'enabled' => true,
            'label' => '点赞',
            'showCount' => true,
            'hideWhenLiked' => false,
        );
    }

    /**
     * 后台设置界面
     * 注意：Bludit 的 post() 只对 dbFields 里声明过的字段做保存，
     * 因此新增配置项必须先在上面 $this->dbFields 里登记。
     */
    public function form()
    {
        $html = '<div class="ws-i-like-form">';

        // Bludit 的 post() 只保存 $_POST 里存在的字段，
        // 复选框取消勾选时浏览器不提交该字段，所以每个 checkbox 前放一个 hidden=false 兜底。
        $html .= '<style>'
              . '.ws-i-like-form .form-group{margin-bottom:1.25rem;}'
              . '.ws-i-like-form .form-group>label.title{display:block;font-weight:600;margin-bottom:.4rem;}'
              . '.ws-i-like-form .opt{display:flex;align-items:flex-start;gap:.5rem;cursor:pointer;}'
              . '.ws-i-like-form .opt input{margin-top:.28rem;flex:0 0 auto;}'
              . '.ws-i-like-form .tip{display:block;color:#6c757d;font-size:.875rem;line-height:1.45;}'
              . '.ws-i-like-form code{display:block;background:#f6f8fa;padding:.3rem .5rem;border-radius:4px;margin:.35rem 0;word-break:break-all;font-size:.8125rem;}'
              . '</style>';

        // 总开关
        $html .= '<div class="form-group">';
        $html .= '<label class="title">启用点赞按钮</label>';
        $html .= '<input type="hidden" name="enabled" value="false">';
        $html .= '<label class="opt">';
        $html .= '<input type="checkbox" name="enabled" value="true" ' . ($this->getValue('enabled') ? 'checked' : '') . '>';
        $html .= '<span>在文章页显示点赞按钮</span>';
        $html .= '</label>';
        $html .= '<small class="tip">关闭后文章页不再输出按钮，已有计数保留。</small>';
        $html .= '</div>';

        // 按钮文字
        $html .= '<div class="form-group">';
        $html .= '<label class="title" for="ws-i-like-label">按钮文字</label>';
        $html .= '<input type="text" id="ws-i-like-label" name="label" class="form-control" maxlength="20"';
        // getValue() 返回的已经是 HTML 转义过的值，直接放进属性即可（与其它 Bludit 插件一致），
        // 再套一层 htmlspecialchars 会导致每次保存多一层 &amp;
        $html .= ' value="' . $this->getValue('label') . '" placeholder="点赞">';
        $html .= '<small class="tip">显示在图标后面的文字，留空则只显示图标。</small>';
        $html .= '</div>';

        // 显示计数
        $html .= '<div class="form-group">';
        $html .= '<label class="title">显示点赞数</label>';
        $html .= '<input type="hidden" name="showCount" value="false">';
        $html .= '<label class="opt">';
        $html .= '<input type="checkbox" name="showCount" value="true" ' . ($this->getValue('showCount') ? 'checked' : '') . '>';
        $html .= '<span>在按钮后面显示累计点赞数</span>';
        $html .= '</label>';
        $html .= '<small class="tip">取消勾选后只显示按钮，不显示数字。</small>';
        $html .= '</div>';

        // 已赞后的行为
        $html .= '<div class="form-group">';
        $html .= '<label class="title">已点赞后隐藏按钮</label>';
        $html .= '<input type="hidden" name="hideWhenLiked" value="false">';
        $html .= '<label class="opt">';
        $html .= '<input type="checkbox" name="hideWhenLiked" value="true" ' . ($this->getValue('hideWhenLiked') ? 'checked' : '') . '>';
        $html .= '<span>读者点过赞后，按钮从页面消失</span>';
        $html .= '</label>';
        $html .= '<small class="tip">默认保持主题色高亮；勾选后点过即隐藏。</small>';
        $html .= '</div>';

        // 数据位置提示
        $html .= '<div class="form-group">';
        $html .= '<label class="title">数据文件</label>';
        $html .= '<code>' . htmlspecialchars($this->workspace() . 'likes.json', ENT_QUOTES, 'UTF-8') . '</code>';
        $html .= '<small class="tip">停用插件会连同该文件一起删除，请先备份。</small>';
        $html .= '</div>';

        $html .= '</div>';

        return $html;
    }

    /**
     * 输出大拇指图标（内联 SVG，不依赖任何图标字体）
     *
     * 为什么不继续用 <i class="bi bi-hand-thumbs-up">：
     * 1. 依赖主题内置的 Bootstrap Icons 字体，版本不一致时字形会错位或显示方块；
     * 2. 本站主题的图标字体与 CSS 版本不匹配，硬编码码点（之前写 0xf5ca）
     *    实际指向 textarea-resize，渲染出来是「方框+三角」而不是大拇指。
     * 内联 SVG 只靠浏览器原生渲染，fill 跟随 currentColor，能自动继承主题色。
     */
    private function iconSvg()
    {
        // Bootstrap Icons v1 的 hand-thumbs-up / hand-thumbs-up-fill 原始路径（16x16 viewBox）
        $outline = 'M8.864.046C7.908-.193 7.02.53 6.956 1.466c-.072 1.051-.23 2.016-.428 2.59-.125.36-.479 1.013-1.04 1.639-.557.623-1.282 1.178-2.131 1.41C2.685 7.288 2 7.87 2 8.72v4.001c0 .845.682 1.464 1.448 1.545 1.07.114 1.564.415 2.068.723l.048.03c.272.165.578.348.97.484.397.136.861.217 1.466.217h3.5c.937 0 1.599-.477 1.934-1.064a1.86 1.86 0 0 0 .254-.912c0-.152-.023-.312-.077-.464.201-.263.38-.578.488-.901.11-.33.172-.762.004-1.149.069-.13.12-.269.159-.403.077-.27.113-.568.113-.857 0-.288-.036-.585-.113-.856a2.144 2.144 0 0 0-.138-.362 1.9 1.9 0 0 0 .234-1.734c-.206-.592-.682-1.1-1.2-1.272-.847-.282-1.803-.276-2.516-.211a9.84 9.84 0 0 0-.443.05 9.365 9.365 0 0 0-.062-4.509A1.38 1.38 0 0 0 9.125.111L8.864.046zM11.5 14.721H8c-.51 0-.863-.069-1.14-.164-.281-.097-.506-.228-.776-.393l-.04-.024c-.555-.339-1.198-.731-2.49-.868-.333-.036-.554-.29-.554-.55V8.72c0-.254.226-.543.62-.65 1.095-.3 1.977-.996 2.614-1.708.635-.71 1.064-1.475 1.238-1.978.243-.7.407-1.768.482-2.85.025-.362.36-.594.667-.518l.262.066c.16.04.258.143.288.255a8.34 8.34 0 0 1-.145 4.725.5.5 0 0 0 .595.644l.003-.001.014-.003.058-.014a8.908 8.908 0 0 1 1.036-.157c.663-.06 1.457-.054 2.11.164.175.058.45.3.57.65.107.308.087.67-.266 1.022l-.353.353.353.354c.043.043.105.141.154.315.048.167.075.37.075.581 0 .212-.027.414-.075.582-.05.174-.111.272-.154.315l-.353.353.353.354c.047.047.109.177.005.488a2.224 2.224 0 0 1-.505.805l-.353.353.353.354c.006.005.041.05.041.17a.866.866 0 0 1-.121.416c-.165.288-.503.56-1.066.56z';
        $fill = 'M6.956 1.745C7.021.81 7.908.087 8.864.325l.261.066c.463.116.874.456 1.012.965.22.816.533 2.511.062 4.51a9.84 9.84 0 0 1 .443-.051c.713-.065 1.669-.072 2.516.21.518.173.994.681 1.2 1.273.184.532.16 1.162-.234 1.733.058.119.103.242.138.363.077.27.113.567.113.856 0 .289-.036.586-.113.856-.039.135-.09.273-.16.404.169.387.107.819-.003 1.148a3.163 3.163 0 0 1-.488.901c.054.152.076.312.076.465 0 .305-.089.625-.253.912C13.1 15.522 12.437 16 11.5 16H8c-.605 0-1.07-.081-1.466-.218a4.82 4.82 0 0 1-.97-.484l-.048-.03c-.504-.307-.999-.609-2.068-.722C2.682 14.464 2 13.846 2 13V9c0-.85.685-1.432 1.357-1.615.849-.232 1.574-.787 2.132-1.41.56-.627.914-1.28 1.039-1.639.199-.575.356-1.539.428-2.59z';

        return '<svg class="ws-i-like-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" focusable="false">'
             . '<path class="ws-i-like-icon-outline" d="' . $outline . '"/>'
             . '<path class="ws-i-like-icon-fill" d="' . $fill . '" style="display:none"/>'
             . '</svg>';
    }

    /**
     * 只在文章详情页（page）的分类/标签行显示点赞按钮
     */
    public function pageMetaBottom()
    {
        global $page, $url;

        if (!$this->getValue('enabled')) return '';
        if ($url->whereAmI() !== 'page') return '';
        if (!$page) return '';

        $pageKey = $page->key();
        $likes = $this->getLikeCount($pageKey);

        // 后台存的是转义过的值，取原文（htmlDecode）后再统一转义一次
        $label = trim((string)$this->getValue('label', false));
        $showCount = (bool)$this->getValue('showCount');

        $html  = '<span class="ws-i-like" data-page="' . htmlspecialchars($pageKey, ENT_QUOTES, 'UTF-8') . '" data-hide-liked="' . ($this->getValue('hideWhenLiked') ? '1' : '0') . '">';
        $html .= '<span class="ws-i-like-btn" title="' . htmlspecialchars($label !== '' ? $label . '这篇文章' : '点赞这篇文章', ENT_QUOTES, 'UTF-8') . '">';
        $html .= $this->iconSvg();
        if ($label !== '') {
            $html .= ' <span class="ws-i-like-label">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
        }
        $html .= '</span>';
        if ($showCount) {
            $html .= '<span class="ws-i-like-count">' . (int)$likes . '</span>';
        }
        $html .= '</span>';

        return $html;
    }

    /**
     * 在页面底部注入 CSS 和 JS
     */
    public function siteBodyEnd()
    {
        global $url;

        if ($url->whereAmI() !== 'page') return '';

        $ajaxUrl = DOMAIN_PLUGINS . 'ws-i-like/ajax.php';
        ?>
        <style>
        .ws-i-like {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-left: 12px;
            font-size: 14px;
            color: var(--dooo-text-secondary, #8E8879);
            user-select: none;
        }
        .ws-i-like-btn {
            display: inline-flex;
            align-items: center;
            gap: 2px;
            cursor: pointer;
            padding: 2px 8px;
            border-radius: 16px;
            border: 1px solid var(--dooo-border, #e0e0e0);
            background: var(--dooo-card, #fff);
            transition: all 0.2s ease;
            color: var(--dooo-text-secondary, #8E8879);
        }
        .ws-i-like-btn:hover {
            border-color: var(--dooo-accent, #F06445);
            color: var(--dooo-accent, #F06445);
            background: #fff5f3;
        }
        .ws-i-like-btn.ws-liked {
            border-color: var(--dooo-accent, #F06445);
            color: var(--dooo-accent, #F06445);
            background: #fff5f3;
        }
        /* 图标：内联 SVG，尺寸跟随 font-size，颜色跟随 currentColor */
        .ws-i-like-icon {
            width: 1em;
            height: 1em;
            display: inline-block;
            vertical-align: -0.125em;
            flex: 0 0 auto;
            pointer-events: none;
        }
        /* 默认显示轮廓，已赞时切换为实心 */
        .ws-i-like-btn.ws-liked .ws-i-like-icon-outline {
            display: none;
        }
        .ws-i-like-btn.ws-liked .ws-i-like-icon-fill {
            display: inline !important;
        }
        .ws-i-like-count {
            font-weight: 600;
            min-width: 20px;
            text-align: center;
            color: var(--dooo-accent, #F06445);
        }
        @keyframes ws-like-pop {
            0% { transform: scale(1); }
            50% { transform: scale(1.3); }
            100% { transform: scale(1); }
        }
        .ws-i-like-btn.ws-liking {
            animation: ws-like-pop 0.3s ease;
        }
        /* 后台开启「已点赞后隐藏」时使用 */
        .ws-i-like[data-hide-liked="1"].ws-i-hidden {
            display: none !important;
        }
        </style>
        <script>
        (function() {
            var btns = document.querySelectorAll('.ws-i-like');
            btns.forEach(function(container) {
                var pageKey = container.getAttribute('data-page');
                if (!pageKey) return;

                var btn = container.querySelector('.ws-i-like-btn');
                var countEl = container.querySelector('.ws-i-like-count');
                if (!btn) return;
                // 计数可能被后台配置关掉，countEl 允许为空

                var hideWhenLiked = container.getAttribute('data-hide-liked') === '1';

                // 已点赞的处置：保持高亮 或 整个隐藏
                function applyLikedState() {
                    if (hideWhenLiked) {
                        container.classList.add('ws-i-hidden');
                    } else {
                        btn.classList.add('ws-liked');
                    }
                }

                // 检查是否已点赞
                var storageKey = 'ws_i_like_' + pageKey;
                if (localStorage.getItem(storageKey)) {
                    applyLikedState();
                }

                btn.addEventListener('click', function() {
                    if (btn.classList.contains('ws-liked') || container.classList.contains('ws-i-hidden')) return;

                    // 乐观更新（计数被关闭时跳过）
                    if (countEl) {
                        var currentCount = parseInt(countEl.textContent, 10) || 0;
                        countEl.textContent = currentCount + 1;
                    }
                    btn.classList.add('ws-liked', 'ws-liking');
                    localStorage.setItem(storageKey, '1');
                    if (hideWhenLiked) {
                        setTimeout(function() {
                            container.classList.add('ws-i-hidden');
                        }, 320);
                    }

                    setTimeout(function() {
                        btn.classList.remove('ws-liking');
                    }, 300);

                    // 异步发送到服务器
                    var xhr = new XMLHttpRequest();
                    xhr.open('POST', <?php echo json_encode($ajaxUrl); ?>);
                    xhr.setRequestHeader('Content-Type', 'application/json');
                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            try {
                                var resp = JSON.parse(xhr.responseText);
                                if (resp.success && countEl) {
                                    countEl.textContent = resp.likes;
                                }
                            } catch(e) {}
                        }
                    };
                    xhr.send(JSON.stringify({page_key: pageKey}));
                });
            });
        })();
        </script>
        <?php
    }

    /**
     * 从 JSON 文件读取某篇文章的点赞数
     */
    private function getLikeCount($pageKey)
    {
        $file = $this->workspace() . 'likes.json';
        if (!file_exists($file)) return 0;

        $data = json_decode(file_get_contents($file), true);
        if (!is_array($data)) return 0;

        return isset($data[$pageKey]) ? (int)$data[$pageKey] : 0;
    }
}
