(function () {
    'use strict';

    var cfg = window.FORMATTER_CONFIG || { default: '', templates: {} };
    var source = document.getElementById('source');
    var preview = document.getElementById('preview');
    var previewScroll = document.getElementById('preview-scroll');
    var output = document.getElementById('output');
    var select = document.getElementById('template-select');
    var modal = document.getElementById('image-modal');
    var urlInput = document.getElementById('image-url');
    var nameInput = document.getElementById('image-name');
    var thumb = document.getElementById('image-thumb');
    var toast = document.getElementById('toast');
    var timer = null;

    function currentTemplate() {
        return cfg.templates[select.value] || cfg.templates[cfg.default] || { styles: {} };
    }

    function escapeHtml(value) {
        return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function escapeAttr(value) {
        return escapeHtml(value).replace(/"/g, '&quot;');
    }

    function showToast(message) {
        toast.textContent = message;
        toast.hidden = false;
        clearTimeout(showToast._timer);
        showToast._timer = setTimeout(function () { toast.hidden = true; }, 2000);
    }

    // ===== 界面主题：浅色 / 夜间 / 跟随系统 =====
    // 只改变工具界面配色，与「主题自适应 / 默认模式」（控制导出文章正文色）相互独立
    (function () {
        var root = document.documentElement;
        var buttons = document.querySelectorAll('.theme-btn');
        var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
        var current = root.getAttribute('data-theme') || 'system';

        function apply(mode, save) {
            current = mode;
            root.setAttribute('data-theme', mode);
            var dark = mode === 'dark' || (mode === 'system' && media && media.matches);
            if (dark) root.classList.add('dark');
            else root.classList.remove('dark');
            for (var i = 0; i < buttons.length; i++) {
                buttons[i].classList.toggle('active', buttons[i].getAttribute('data-theme') === mode);
            }
            if (save) {
                try { localStorage.setItem('EditorOnline-theme', mode); } catch (e) {}
            }
        }

        for (var j = 0; j < buttons.length; j++) {
            buttons[j].addEventListener('click', function () {
                var mode = this.getAttribute('data-theme');
                apply(mode, true);
                showToast('界面主题：' + (mode === 'light' ? '浅色' : mode === 'dark' ? '夜间' : '跟随系统'));
            });
        }

        if (media) {
            var onChange = function () { if (current === 'system') apply('system', false); };
            if (media.addEventListener) media.addEventListener('change', onChange);
            else if (media.addListener) media.addListener(onChange);
        }
        apply(current, false);
    })();

    // ===== 文字颜色模式：默认模式保留模板预设色；主题自适应模式不写死正文色 =====
    var adaptiveMode = false;
    var adaptiveDefaultColors = ['#333', '#2f3431', '#555', '#3f5a4d', '#8a8a8a', '#7d8a84', '#888'];
    var btnAdaptive = document.getElementById('btn-mode-adaptive');
    var btnDefault = document.getElementById('btn-mode-default');
    if (btnAdaptive) {
        btnAdaptive.onclick = function () {
            adaptiveMode = true;
            btnAdaptive.classList.add('active');
            if (btnDefault) btnDefault.classList.remove('active');
            preview.classList.add('theme-adaptive');
            output.value = getCleanHtml();
            showToast('主题自适应：正文颜色跟随博客主题，夜间自动变浅');
        };
    }
    if (btnDefault) {
        btnDefault.onclick = function () {
            adaptiveMode = false;
            btnDefault.classList.add('active');
            if (btnAdaptive) btnAdaptive.classList.remove('active');
            preview.classList.remove('theme-adaptive');
            output.value = getCleanHtml();
            showToast('默认模式：保留模板预设文字颜色');
        };
    }

    // ===== 图片拖拽缩放：编辑区专用装饰，导出时会自动清除 =====
    // 三个手柄：右侧只调宽、底部只调高、右下角自由拉伸（宽高独立，不再锁定比例）
    function decorateImages() {
        var images = preview.querySelectorAll('img');
        var handles = [
            { cls: 'img-handle-e', axis: 'e', title: '左右拖动：只调整宽度' },
            { cls: 'img-handle-s', axis: 's', title: '上下拖动：只调整高度' },
            { cls: 'img-handle-se', axis: 'se', title: '自由拖动：同时调整宽高' }
        ];
        for (var i = 0; i < images.length; i++) {
            var img = images[i];
            var parent = img.parentNode;
            if (!parent || (parent.classList && parent.classList.contains('img-wrap'))) continue;
            var wrap = document.createElement('span');
            wrap.className = 'img-wrap';
            parent.insertBefore(wrap, img);
            wrap.appendChild(img);
            for (var h = 0; h < handles.length; h++) {
                var handle = document.createElement('span');
                handle.className = 'img-resize-handle ' + handles[h].cls;
                handle.setAttribute('data-axis', handles[h].axis);
                handle.setAttribute('contenteditable', 'false');
                handle.title = handles[h].title;
                wrap.appendChild(handle);
            }
        }
    }

    // 去掉编辑区专用装饰（手柄、包裹层、临时标记），返回清理后的副本
    function cleanClone(root) {
        var clone = root.cloneNode(true);
        var handles = clone.querySelectorAll('.img-resize-handle');
        for (var i = 0; i < handles.length; i++) {
            if (handles[i].parentNode) handles[i].parentNode.removeChild(handles[i]);
        }
        var wraps = clone.querySelectorAll('.img-wrap');
        for (var j = 0; j < wraps.length; j++) {
            var w = wraps[j];
            var img = w.querySelector('img');
            if (!w.parentNode) continue;
            if (img) w.parentNode.insertBefore(img, w);
            w.parentNode.removeChild(w);
        }
        var temps = clone.querySelectorAll('[data-ft-figure],[data-ft-manual],[data-ft-marker]');
        for (var t = 0; t < temps.length; t++) {
            temps[t].removeAttribute('data-ft-figure');
            temps[t].removeAttribute('data-ft-manual');
            temps[t].removeAttribute('data-ft-marker');
        }
        return clone;
    }

    function getCleanHtml() {
        var clone = cleanClone(preview);
        var html = clone.innerHTML;
        if (adaptiveMode) {
            // 仅替换模板预设的默认正文灰/黑色，保留用户主动设置的强调色（金句红、核心白等）
            for (var k = 0; k < adaptiveDefaultColors.length; k++) {
                var c = adaptiveDefaultColors[k];
                html = html.replace(new RegExp('color:\\s*' + c + '(?![0-9a-f])', 'gi'), 'color:inherit');
            }
            html = html.replace(/background:\s*#(f8faf9|f2f8f5|fdf2f4)/gi, 'background:transparent');
        }
        return html;
    }

    preview.addEventListener('mousedown', function (event) {
        var target = event.target;
        if (!target || !target.classList || !target.classList.contains('img-resize-handle')) return;
        event.preventDefault();
        event.stopPropagation();
        var wrap = target.parentNode;
        var img = wrap ? wrap.querySelector('img') : null;
        if (!img) return;
        var axis = target.getAttribute('data-axis') || 'se';
        var rect = img.getBoundingClientRect();
        var startX = event.clientX;
        var startY = event.clientY;
        var startW = rect.width || img.offsetWidth || 320;
        var startH = rect.height || img.offsetHeight || 240;
        var maxW = Math.max(120, preview.clientWidth - 52);

        // 单轴调整前先把另一边钉成固定 px，避免 auto 带来的等比联动
        if ((axis === 'e' || axis === 'se') && !img.style.height) {
            img.style.height = Math.round(startH) + 'px';
        }
        if ((axis === 's' || axis === 'se') && !img.style.width) {
            img.style.width = Math.round(startW) + 'px';
        }

        function onMove(e) {
            if (axis === 'e' || axis === 'se') {
                var w = Math.max(40, Math.min(maxW, startW + (e.clientX - startX)));
                img.style.width = Math.round(w) + 'px';
            }
            if (axis === 's' || axis === 'se') {
                var h = Math.max(30, startH + (e.clientY - startY));
                img.style.height = Math.round(h) + 'px';
            }
        }
        function onUp() {
            document.removeEventListener('mousemove', onMove);
            document.removeEventListener('mouseup', onUp);
            output.value = getCleanHtml();
            showToast('图片尺寸已更新');
        }
        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
    });

    // ===== 分栏拖动：只改 CSS 列宽，不重建编辑区 DOM，排版状态保持不变 =====
    var workspace = document.querySelector('.workspace');
    var splitter = document.getElementById('splitter');
    if (workspace && splitter) {
        splitter.addEventListener('mousedown', function (event) {
            event.preventDefault();
            var wsStyle = window.getComputedStyle(workspace);
            var paddingX = parseFloat(wsStyle.paddingLeft) + parseFloat(wsStyle.paddingRight);
            var contentW = workspace.getBoundingClientRect().width - paddingX;
            var avail = contentW - 14; // 14px = 分隔条列宽
            var leftPanel = workspace.querySelector('.panel');
            var startLeft = leftPanel.getBoundingClientRect().width;
            var startX = event.clientX;

            // 记录编辑区状态：滚动位置 + 选区，松手后原样恢复
            var savedScroll = previewScroll ? previewScroll.scrollTop : preview.scrollTop;
            var sel = window.getSelection();
            var savedRange = null;
            if (sel && sel.rangeCount > 0 && preview.contains(sel.anchorNode)) {
                savedRange = sel.getRangeAt(0).cloneRange();
            }

            document.body.style.userSelect = 'none';
            splitter.classList.add('dragging');

            function onMove(e) {
                var next = Math.max(260, Math.min(avail - 320, startLeft + (e.clientX - startX)));
                var pct = Math.max(20, Math.min(75, (next / contentW) * 100));
                workspace.style.gridTemplateColumns = 'minmax(260px, ' + pct.toFixed(2) + '%) 14px minmax(0, 1fr)';
            }
            function onUp() {
                document.removeEventListener('mousemove', onMove);
                document.removeEventListener('mouseup', onUp);
                document.body.style.userSelect = '';
                splitter.classList.remove('dragging');
                (previewScroll || preview).scrollTop = savedScroll;
                if (savedRange) {
                    var s = window.getSelection();
                    s.removeAllRanges();
                    s.addRange(savedRange);
                }
            }
            document.addEventListener('mousemove', onMove);
            document.addEventListener('mouseup', onUp);
        });
    }

    // 捕获手动插入的图片及其顶层位置索引（同一份纯文本换模板后顶层结构一致）
    function captureManualFigures() {
        var list = [];
        var figs = preview.querySelectorAll('[data-ft-manual]');
        for (var i = 0; i < figs.length; i++) {
            var fig = figs[i];
            // 找到图片所在的 preview 顶层祖先，记录其索引
            var top = fig;
            while (top.parentNode && top.parentNode !== preview) top = top.parentNode;
            var index = Array.prototype.indexOf.call(preview.children, top);
            var clean = cleanClone(fig);
            clean.removeAttribute('data-ft-manual');
            list.push({ index: index, html: clean.outerHTML });
        }
        return list;
    }

    function restoreManualFigures(list) {
        for (var i = 0; i < list.length; i++) {
            var box = document.createElement('div');
            box.innerHTML = list[i].html;
            var el = box.firstChild;
            if (!el) continue;
            el.setAttribute('data-ft-manual', '1');
            var children = preview.children;
            var idx = Math.min(list[i].index, children.length);
            if (idx >= children.length) preview.appendChild(el);
            else preview.insertBefore(el, children[idx]);
        }
    }

    function render(keepFigures) {
        var saved = keepFigures ? captureManualFigures() : null;
        var data = new FormData();
        data.append('action', 'render');
        data.append('text', source.value);
        data.append('template', select.value);
        fetch('EditorOnline.php', { method: 'POST', body: data })
            .then(function (response) { return response.json(); })
            .then(function (result) {
                if (result.ok) {
                    output.setAttribute('readonly', '');
                    preview.innerHTML = result.html;
                    if (saved && saved.length) restoreManualFigures(saved);
                    decorateImages();
                    output.value = getCleanHtml();
                } else {
                    showToast('渲染失败：' + result.error);
                }
            })
            .catch(function (error) { showToast('请求失败：' + error.message); });
    }

    // 粘贴覆盖检测：若粘贴时 textarea 处于全选状态，视为「整篇替换」，编辑区需重置
    var pasteWillReplaceAll = false;
    source.addEventListener('paste', function () {
        var start = source.selectionStart;
        var end = source.selectionEnd;
        pasteWillReplaceAll = (start === 0 && end >= source.value.length && source.value.length > 0);
    });

    source.addEventListener('input', function () {
        // 纯文本清空 → 编辑区、输出框同步清空
        if (source.value.length === 0) {
            clearTimeout(timer);
            preview.innerHTML = '';
            output.value = '';
            clearInsertMarker();
            lastCaretRange = null;
            pasteWillReplaceAll = false;
            return;
        }
        // 全选粘贴覆盖 → 重置编辑区（不保留手动图片）；普通输入 → 保留手动图片
        var replaceAll = pasteWillReplaceAll;
        pasteWillReplaceAll = false;
        clearTimeout(timer);
        timer = setTimeout(function () { render(!replaceAll); }, 260);
    });
    select.addEventListener('change', function () { render(true); });
    preview.addEventListener('input', function () { output.value = getCleanHtml(); });

    // 图片弹窗：输入链接即时显示缩略图
    function updateThumb() {
        var url = urlInput.value.trim();
        if (!url) {
            thumb.innerHTML = '<span>输入链接后显示预览</span>';
            return;
        }
        thumb.innerHTML = '<img src="' + escapeAttr(url) + '" alt="图片预览">';
    }

    var imageSavedRange = null;
    var lastCaretRange = null;
    var insertMarker = null;

    // 持续记录预览区最后光标位置，避免点击工具栏按钮后选区丢失
    function rememberCaret() {
        var sel = window.getSelection();
        if (sel && sel.rangeCount > 0 && preview.contains(sel.anchorNode)) {
            lastCaretRange = sel.getRangeAt(0).cloneRange();
        }
    }
    preview.addEventListener('mouseup', rememberCaret);
    preview.addEventListener('keyup', rememberCaret);
    preview.addEventListener('input', rememberCaret);

    function clearInsertMarker() {
        if (insertMarker && insertMarker.parentNode) {
            insertMarker.parentNode.removeChild(insertMarker);
        }
        insertMarker = null;
    }

    // 关键：mousedown 阶段抢在浏览器把焦点从编辑区移走之前抓取选区。
    // 之前用 click，点击按钮会让 contenteditable 失焦、选区落到按钮上，
    // 导致 range 为 null、锚点被 appendChild 到末尾，图片总插在文章最后。
    document.getElementById('btn-image').addEventListener('mousedown', function (event) {
        // 阻止按钮抢走焦点，否则 contenteditable 选区会在事件后被清空
        event.preventDefault();
        var range = null;
        var sel = window.getSelection();
        // 当前选区：要求 anchor 与 focus 都在预览区内，避免只抓到按钮/输入框的选区
        if (sel && sel.rangeCount > 0 && preview.contains(sel.anchorNode) && preview.contains(sel.focusNode)) {
            range = sel.getRangeAt(0).cloneRange();
        } else if (lastCaretRange && preview.contains(lastCaretRange.startContainer)) {
            // 退而求其次：用持续记录的最后光标位置
            range = lastCaretRange.cloneRange();
        }
        imageSavedRange = range;

        // 在目标位置放一个不可见锚点，插入时据此定位，不再依赖易失的选区
        clearInsertMarker();
        insertMarker = document.createElement('span');
        insertMarker.setAttribute('data-ft-marker', '1');
        insertMarker.style.cssText = 'display:none;';
        if (range) {
            try {
                range.collapse(false);
                range.insertNode(insertMarker);
            } catch (e) {
                // 选区失效（例如渲染后被替换）时，宁可插到开头也不要默认落到末尾
                var first = preview.firstChild;
                if (first) preview.insertBefore(insertMarker, first);
                else preview.appendChild(insertMarker);
            }
        } else {
            // 没有可用光标时插到正文开头，而不是文章末尾
            var firstChild = preview.firstChild;
            if (firstChild) preview.insertBefore(insertMarker, firstChild);
            else preview.appendChild(insertMarker);
        }
        urlInput.value = '';
        nameInput.value = '';
        updateThumb();
        modal.hidden = false;
        // 延后聚焦，避免聚焦输入框时把刚抓取的选区/锚点清掉
        setTimeout(function () { urlInput.focus(); }, 0);
    });

    urlInput.addEventListener('input', updateThumb);

    function closeModal() { modal.hidden = true; clearInsertMarker(); }
    document.getElementById('image-cancel').onclick = closeModal;
    modal.addEventListener('click', function (event) { if (event.target === modal) closeModal(); });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape') closeModal(); });

    document.getElementById('image-ok').onclick = function () {
        var url = urlInput.value.trim();
        var name = nameInput.value.trim();
        if (!url) { showToast('请先填图床链接'); return; }

        var styles = currentTemplate().styles || {};
        var figure = document.createElement('div');
        figure.setAttribute('data-ft-manual', '1');
        figure.setAttribute('style', styles.figure || '');
        var img = document.createElement('img');
        img.setAttribute('src', url);
        img.setAttribute('alt', name);
        img.setAttribute('style', styles.figureImg || '');
        figure.appendChild(img);
        if (name) {
            var cap = document.createElement('div');
            cap.setAttribute('style', styles.figureCaption || '');
            cap.textContent = name;
            figure.appendChild(cap);
        }

        // 在锚点处插入；若锚点在段落内部则提到该段落之后，始终作为顶层块
        var target = (insertMarker && insertMarker.parentNode && preview.contains(insertMarker)) ? insertMarker : null;
        if (target) {
            var top = target;
            while (top.parentNode && top.parentNode !== preview) top = top.parentNode;
            if (top === target) {
                target.parentNode.insertBefore(figure, target);
            } else if (top.nextSibling) {
                preview.insertBefore(figure, top.nextSibling);
            } else {
                preview.appendChild(figure);
            }
        } else {
            // 锚点意外丢失时也不再默认落到文章末尾
            var firstBlock = preview.firstChild;
            if (firstBlock) preview.insertBefore(figure, firstBlock);
            else preview.appendChild(figure);
        }
        clearInsertMarker();

        // 光标准确落在图片之后，便于连续插图
        var sel = window.getSelection();
        var after = document.createRange();
        after.setStartAfter(figure);
        after.collapse(true);
        if (sel) { sel.removeAllRanges(); sel.addRange(after); }
        lastCaretRange = after.cloneRange();

        decorateImages();
        output.value = getCleanHtml();
        closeModal();
        showToast('图片已插入光标处，拖动右下角圆点可缩放');
    };

    // 排版编辑区工具条
    var toolbar = document.getElementById('editor-toolbar');
    var fontFamilySelect = document.getElementById('tool-fontfamily');
    var fontSelect = document.getElementById('tool-fontsize');
    var forecolor = document.getElementById('tool-forecolor');
    var hilitecolor = document.getElementById('tool-hilitecolor');
    var emoticonPanel = document.getElementById('emoticon-panel');
    var savedRange = null;

    document.execCommand('styleWithCSS', false, true);

    if (emoticonPanel) {
        var emojiList = emoticonPanel.textContent.trim().split(/\s+/);
        emoticonPanel.innerHTML = '';
        emojiList.forEach(function (emoji) {
            var item = document.createElement('span');
            item.setAttribute('data-emoji', emoji);
            item.textContent = emoji;
            emoticonPanel.appendChild(item);
        });
    }

    function restoreRange() {
        var sel = window.getSelection();
        if (savedRange && sel) {
            sel.removeAllRanges();
            sel.addRange(savedRange);
        }
    }

    function wrapStyle(style) {
        var sel = window.getSelection();
        if (!sel || sel.rangeCount === 0 || sel.isCollapsed || !sel.toString().trim()) {
            showToast('请先选中文字');
            return;
        }
        var range = sel.getRangeAt(0);
        var span = document.createElement('span');
        span.setAttribute('style', style);
        span.textContent = sel.toString();
        range.deleteContents();
        range.insertNode(span);
    }

    function insertTable() {
        var r = window.prompt('表格行数（1-20，默认 3）', '3');
        if (!r) return;
        var c = window.prompt('表格列数（1-10，默认 2）', '2');
        if (!c) return;
        var rows = Math.max(1, Math.min(20, parseInt(r, 10) || 3));
        var cols = Math.max(1, Math.min(10, parseInt(c, 10) || 2));
        var html = '<table style="width:100%;border-collapse:collapse;margin:1em 0;">';
        for (var i = 0; i < rows; i++) {
            html += '<tr>';
            for (var j = 0; j < cols; j++) {
                html += '<td style="border:1px solid #ddd;padding:8px;">&nbsp;</td>';
            }
            html += '</tr>';
        }
        html += '</table><p><br></p>';
        insertHtml(html);
    }

    if (toolbar) {
        toolbar.addEventListener('mousedown', function () {
            var sel = window.getSelection();
            if (sel && sel.rangeCount > 0) savedRange = sel.getRangeAt(0).cloneRange();
        });
        toolbar.addEventListener('click', function (event) {
            var emoji = event.target.closest('[data-emoji]');
            if (emoji) {
                restoreRange();
                insertHtml(emoji.getAttribute('data-emoji'));
                emoticonPanel.hidden = true;
                output.value = getCleanHtml();
                return;
            }
            var button = event.target.closest('button');
            if (!button) return;
            restoreRange();
            preview.focus();
            var cmd = button.getAttribute('data-cmd');
            var act = button.getAttribute('data-act');
            if (cmd) {
                document.execCommand(cmd, false, null);
            } else if (act === 'gold' || act === 'core') {
                wrapSelection(act);
            } else if (act === 'quote') {
                wrapBlockquote();
            } else if (act === 'hr') {
                insertHtml('<hr style="' + (currentTemplate().styles.hr || '') + '">');
            } else if (act === 'table') {
                insertTable();
            } else if (act === 'emoticon') {
                emoticonPanel.hidden = !emoticonPanel.hidden;
            }
            output.value = getCleanHtml();
        });
    }

    if (fontFamilySelect) {
        fontFamilySelect.addEventListener('mousedown', function () {
            var sel = window.getSelection();
            if (sel && sel.rangeCount > 0) savedRange = sel.getRangeAt(0).cloneRange();
        });
        fontFamilySelect.addEventListener('change', function () {
            if (!this.value) return;
            restoreRange();
            wrapStyle('font-family:' + this.value + ';');
            output.value = getCleanHtml();
        });
    }
    if (fontSelect) {
        fontSelect.addEventListener('mousedown', function () {
            var sel = window.getSelection();
            if (sel && sel.rangeCount > 0) savedRange = sel.getRangeAt(0).cloneRange();
        });
        fontSelect.addEventListener('change', function () {
            if (!this.value) return;
            restoreRange();
            wrapStyle('font-size:' + this.value + ';');
            output.value = getCleanHtml();
        });
    }
    if (forecolor) {
        forecolor.addEventListener('change', function () {
            restoreRange();
            document.execCommand('forecolor', false, this.value);
            output.value = getCleanHtml();
        });
    }
    if (hilitecolor) {
        hilitecolor.addEventListener('change', function () {
            restoreRange();
            document.execCommand('hiliteColor', false, this.value);
            output.value = getCleanHtml();
        });
    }

    function insertHtml(html) {
        if (document.queryCommandSupported && document.queryCommandSupported('insertHTML')) {
            document.execCommand('insertHTML', false, html);
        } else {
            preview.innerHTML += html;
        }
    }

    function wrapSelection(kind) {
        var sel = window.getSelection();
        if (!sel || sel.rangeCount === 0 || sel.isCollapsed || !sel.toString().trim()) {
            showToast('请先选中要强调的文字');
            return;
        }
        var styles = currentTemplate().styles || {};
        var style = kind === 'gold'
            ? (styles.gold || 'color:#D92142;font-weight:bold;')
            : (styles.core || 'background-color:#D92142;color:#fff;padding:2px 6px;border-radius:3px;');
        var range = sel.getRangeAt(0);
        var text = sel.toString();
        range.deleteContents();
        var span = document.createElement('span');
        span.setAttribute('style', style);
        span.textContent = text;
        range.insertNode(span);
        sel.removeAllRanges();
        var next = document.createRange();
        next.selectNodeContents(span);
        sel.addRange(next);
    }

    function wrapBlockquote() {
        var sel = window.getSelection();
        if (!sel || sel.rangeCount === 0) return;
        var node = sel.anchorNode;
        while (node && node !== preview && node.nodeName !== 'P' && node.nodeName !== 'DIV' && node.nodeName !== 'BLOCKQUOTE') {
            node = node.parentNode;
        }
        if (!node || node === preview) {
            showToast('请把光标放在段落里');
            return;
        }
        var styles = currentTemplate().styles || {};
        if (node.nodeName === 'BLOCKQUOTE') {
            var p = document.createElement('p');
            p.innerHTML = node.innerHTML;
            node.parentNode.replaceChild(p, node);
            return;
        }
        var quote = document.createElement('blockquote');
        quote.setAttribute('style', styles.blockquote || '');
        quote.innerHTML = node.innerHTML;
        node.parentNode.replaceChild(quote, node);
    }

    // 生成博客内容：写入 localStorage 通知后台 KindEditor 自动注入，靠后台回执确认成功
    var INJECT_KEY = 'EditorOnline_html_inject';
    var ACK_KEY = 'EditorOnline_html_inject_ack';
    var lastInjectedHtml = '';   // 最近一次"确认注入成功"的 HTML，用于重复拦截
    var pendingTs = 0;           // 当前待回执的请求时间戳
    var pendingHtml = '';        // 当前待回执的 HTML
    var pendingTimer = null;
    var btnCopy = document.getElementById('btn-copy');

    // 在按钮下方弹出结果提示（样式全部内联，不依赖 app.css，避免漏传 CSS 时退化成左下角裸文本）
    function showInjectPopup(message, type) {
        var pop = document.getElementById('inject-popup');
        if (!pop) {
            pop = document.createElement('div');
            pop.id = 'inject-popup';
            document.body.appendChild(pop);
        }
        var icon = type === 'ok' ? '✓' : (type === 'warn' ? '⚠' : (type === 'error' ? '✗' : '…'));
        var bg = type === 'warn' ? '#c98a00' : (type === 'error' ? '#c0392b' : (type === 'info' ? '#467b96' : '#2f9e67'));
        // 关键样式写死在 style 属性里（内联优先级最高），确保 CSS 未更新也能正确显示
        pop.style.cssText = 'position:fixed;z-index:99999;display:flex;align-items:center;gap:8px;'
            + 'padding:10px 14px;border-radius:8px;box-shadow:0 6px 22px rgba(0,0,0,.28);'
            + 'font-size:13px;font-weight:500;line-height:1.4;color:#fff;white-space:nowrap;'
            + 'background:' + bg + ';transition:opacity .18s;';
        pop.innerHTML = '<span style="font-size:15px;font-weight:700">' + icon + '</span><span>' + escapeHtml(message) + '</span>'
            + '<span id="inject-popup-arrow" style="position:absolute;top:-6px;width:12px;height:12px;background:' + bg + ';transform:rotate(45deg);border-radius:2px"></span>';
        var rect = btnCopy.getBoundingClientRect();
        var pw = pop.offsetWidth;
        var left = Math.max(8, Math.min(rect.left + rect.width / 2 - pw / 2, window.innerWidth - pw - 8));
        var top = rect.bottom + 10;
        if (top < 8) top = 8;   // 按钮滚出视口上方时兜底，避免弹窗飞出屏幕
        pop.style.left = left + 'px';
        pop.style.top = top + 'px';
        var arrow = document.getElementById('inject-popup-arrow');
        if (arrow) {
            arrow.style.left = (rect.left + rect.width / 2 - left - 6) + 'px';
            if (top <= 8) arrow.style.display = 'none';   // 兜底置顶时隐藏箭头
        }
        clearTimeout(showInjectPopup._timer);
        showInjectPopup._timer = setTimeout(function () { pop.style.display = 'none'; }, type === 'ok' ? 2800 : 4000);
    }

    // 监听后台注入回执（storage 事件只在"其他"标签页触发：后台写 ack → 工具页收到）
    window.addEventListener('storage', function (e) {
        if (e.key !== ACK_KEY || !e.newValue || !pendingTs) return;
        var ack;
        try { ack = JSON.parse(e.newValue); } catch (err) { return; }
        if (!ack || ack.ts !== pendingTs) return;   // 不是这次请求的回执，忽略
        clearTimeout(pendingTimer);
        pendingTs = 0;
        if (ack.ok) {
            lastInjectedHtml = pendingHtml;          // 记录成功内容，供重复拦截
            showInjectPopup('插入成功，已在后台编辑器打开源码模式', 'ok');
        } else {
            showInjectPopup('后台注入失败：' + (ack.error || '未知错误'), 'error');
        }
        pendingHtml = '';
    });

    btnCopy.onclick = function () {
        var html = getCleanHtml();
        if (!html.trim()) { showToast('还没有可生成的内容'); return; }
        output.value = html;

        // 重复拦截：内容与此前成功注入的完全相同 → 提示，不再注入
        if (lastInjectedHtml && html === lastInjectedHtml) {
            showInjectPopup('已成功插入，请勿重复操作', 'warn');
            return;
        }
        if (pendingTs) {   // 上一次还在等回执，避免并发多次注入
            showInjectPopup('正在插入，请稍候…', 'warn');
            return;
        }

        var ts = Date.now();
        var sent = false;
        try {
            localStorage.setItem(INJECT_KEY, JSON.stringify({ html: html, ts: ts }));
            sent = true;
        } catch (e) {}

        // 兜底：复制剪贴板（后台未打开时可手动粘贴）
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(html).catch(function () { fallbackCopy(); });
        } else {
            fallbackCopy();
        }
        if (!sent) { showInjectPopup('浏览器存储不可用，已复制到剪贴板', 'error'); return; }

        // 等待后台回执；8 秒无响应视为后台未打开
        pendingTs = ts;
        pendingHtml = html;
        pendingTimer = setTimeout(function () {
            if (pendingTs === ts) {
                pendingTs = 0; pendingHtml = '';
                showInjectPopup('后台未响应，内容已复制，请到后台手动粘贴', 'error');
            }
        }, 8000);
        showInjectPopup('正在送入后台编辑器…', 'info');
    };

    function fallbackCopy() {
        output.focus();
        output.select();
        try { document.execCommand('copy'); } catch (error) {}
    }

    document.getElementById('btn-clear').onclick = function () {
        if (source.value && !window.confirm('清空输入和预览？')) return;
        source.value = '';
        preview.innerHTML = '';
        output.value = '';
    };

    render();
})();
