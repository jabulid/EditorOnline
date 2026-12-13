<?php
/**
 * 增强在线编辑器 - 单页入口
 * 纯 PHP 实现：左侧粘贴纯文本，右侧实时预览并可编辑，输出 HTML 片段贴进 KindEditor。
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Parser.php';
require_once __DIR__ . '/lib/Renderer.php';
require_once __DIR__ . '/lib/Auth.php';

$config = require __DIR__ . '/config.php';
$templates = Renderer::loadTemplates($config['templates_dir']);
$authenticated = Auth::isAuthenticated($config);

// 渲染接口：前端防抖调用（同样受认证保护，未登录返回 401 JSON，避免 302 导致前端解析失败）
if (isset($_POST['action']) && $_POST['action'] === 'render') {
    header('Content-Type: application/json; charset=utf-8');
    if (!$authenticated) {
        http_response_code(401);
        echo json_encode(array('ok' => false, 'error' => '登录已过期，请重新登录'), JSON_UNESCAPED_UNICODE);
        exit;
    }
    $text = isset($_POST['text']) ? $_POST['text'] : '';
    $key = isset($_POST['template']) ? $_POST['template'] : $config['default_template'];
    if (!isset($templates[$key])) {
        $key = $config['default_template'];
    }
    try {
        $renderer = new Renderer($templates[$key]);
        $html = $renderer->render(Parser::parse($text));
        echo json_encode(array('ok' => true, 'html' => $html), JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        echo json_encode(array('ok' => false, 'error' => $e->getMessage()), JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// 页面访问：未登录跳转登录页（Nginx 层放行后，PHP 层仍会再次校验）
Auth::requireAuth($config, 'login.php', true);

$defaultKey = $config['default_template'];
$jsConfig = json_encode(array('default' => $defaultKey, 'templates' => $templates), JSON_UNESCAPED_UNICODE);
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>增强在线编辑器</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg">
<link rel="icon" type="image/x-icon" href="favicon.ico">
<link rel="apple-touch-icon" href="favicon-180.png">
<script>
/* 尽早应用界面主题，避免页面加载时先闪一下浅色 */
(function () {
    try {
        var t = localStorage.getItem('EditorOnline-theme') || 'system';
        if (t !== 'light' && t !== 'dark' && t !== 'system') t = 'system';
        var dark = t === 'dark' || (t === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        if (dark) document.documentElement.classList.add('dark');
        document.documentElement.setAttribute('data-theme', t);
    } catch (e) {}
})();
</script>
<link rel="stylesheet" href="assets/app.css">
</head>
<body>
<header class="topbar">
    <div class="brand">
        <span class="brand-mark"><img src="favicon.svg" alt="增强在线编辑器"></span>
        <div>
            <h1>增强在线编辑器</h1>
            <p>所见即所得纯文本辅助编辑工具</p>
        </div>
    </div>
    <div class="toolbar">
        <button type="button" id="btn-mode-adaptive" class="btn btn-mode" title="主题自适应：不写死正文颜色，浅色主题显示黑字，夜间主题自动变白字">主题自适应</button>
        <button type="button" id="btn-mode-default" class="btn btn-mode active" title="默认模式：保留模板预设的文字颜色">默认模式</button>
        <label class="field">模板
            <select id="template-select">
                <?php foreach ($templates as $key => $tpl): ?>
                    <option value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $key === $defaultKey ? ' selected' : ''; ?>>
                        <?php echo htmlspecialchars($tpl['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="button" id="btn-image" class="btn btn-primary">＋ 插入图片</button>
        <button type="button" id="btn-copy" class="btn btn-primary">生成博客内容</button>
        <button type="button" id="btn-clear" class="btn btn-ghost">清空</button>
        <div class="theme-switch" role="group" aria-label="界面主题">
            <button type="button" class="theme-btn" data-theme="light" title="浅色主题（仅影响工具界面，不影响导出的文章）" aria-label="浅色主题">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
            </button>
            <button type="button" class="theme-btn" data-theme="dark" title="夜间主题（仅影响工具界面，不影响导出的文章）" aria-label="夜间主题">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            </button>
            <button type="button" class="theme-btn active" data-theme="system" title="跟随系统（仅影响工具界面，不影响导出的文章）" aria-label="跟随系统主题">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
            </button>
        </div>
        <a href="log-view.php" class="btn btn-ghost" title="查看 IP 访问日志与爆破记录">日志</a>
        <a href="logout.php" class="btn btn-ghost" title="退出登录（清除 7 天免登录）">退出</a>
    </div>
</header>

<main class="workspace">
    <section class="panel">
        <div class="panel-head">
            <span>纯文本输入</span>
            <span class="hint">空行分段 · 支持 - 列表 / &gt; 引用 / ![图注](链接)</span>
        </div>
        <textarea id="source" spellcheck="false" placeholder="在这里粘贴 OneNote 里写好的纯文本……"></textarea>
    </section>
    <div id="splitter" class="splitter" title="拖动调整左右页面占比"></div>
    <section class="panel">
        <div class="panel-head">
            <span>排版编辑区</span>
            <span class="hint">选中文字套样式 · 左侧重新导入会覆盖手动修改</span>
        </div>
        <div class="editor-toolbar" id="editor-toolbar">
            <select id="tool-fontfamily" class="tool-select" title="字体">
                <option value="">字体</option>
                <option value="'Microsoft YaHei','微软雅黑',sans-serif">微软雅黑</option>
                <option value="SimSun,'宋体',serif">宋体</option>
                <option value="SimHei,'黑体',sans-serif">黑体</option>
                <option value="KaiTi,'楷体',serif">楷体</option>
                <option value="FangSong,'仿宋',serif">仿宋</option>
                <option value="LiSu,'隶书',serif">隶书</option>
                <option value="YouYuan,'幼圆',sans-serif">幼圆</option>
                <option value="'Source Han Sans SC','思源黑体',sans-serif">思源黑体</option>
                <option value="'Source Han Serif SC','思源宋体',serif">思源宋体</option>
                <option value="Consolas,'Courier New',monospace">等宽</option>
            </select>
            <span class="tool-divider"></span>
            <button type="button" data-cmd="undo" title="撤销">↶</button>
            <button type="button" data-cmd="redo" title="重做">↷</button>
            <span class="tool-divider"></span>
            <select id="tool-fontsize" class="tool-select" title="字号">
                <option value="">字号</option>
                <option value="12px">12px</option>
                <option value="14px">14px</option>
                <option value="16px">16px</option>
                <option value="17px" selected>17px</option>
                <option value="18px">18px</option>
                <option value="20px">20px</option>
                <option value="24px">24px</option>
                <option value="28px">28px</option>
            </select>
            <span class="tool-divider"></span>
            <button type="button" data-cmd="bold" title="加粗"><b>B</b></button>
            <button type="button" data-cmd="italic" title="斜体"><i>I</i></button>
            <button type="button" data-cmd="underline" title="下划线"><u>U</u></button>
            <button type="button" data-cmd="strikeThrough" title="删除线"><s>S</s></button>
            <label class="tool-color" title="文字颜色">A<input type="color" id="tool-forecolor" value="#D92142"></label>
            <label class="tool-color tool-hilite" title="背景色">ab<input type="color" id="tool-hilitecolor" value="#FFF2A8"></label>
            <span class="tool-divider"></span>
            <button type="button" data-cmd="justifyLeft" title="左对齐">左</button>
            <button type="button" data-cmd="justifyCenter" title="居中">中</button>
            <button type="button" data-cmd="justifyRight" title="右对齐">右</button>
            <button type="button" data-cmd="justifyFull" title="两端对齐">两端</button>
            <span class="tool-divider"></span>
            <button type="button" data-cmd="insertOrderedList" title="有序列表">1.</button>
            <button type="button" data-cmd="insertUnorderedList" title="无序列表">•</button>
            <button type="button" data-cmd="outdent" title="减少缩进">⇤</button>
            <button type="button" data-cmd="indent" title="增加缩进">⇥</button>
            <span class="tool-divider"></span>
            <button type="button" data-act="table" title="插入表格">▦</button>
            <button type="button" data-act="quote" title="引用块">❝</button>
            <button type="button" data-act="gold" class="tool-gold" title="红色金句">金句</button>
            <button type="button" data-act="core" class="tool-core" title="红底核心引用">核心引用</button>
            <span class="tool-divider"></span>
            <button type="button" data-act="hr" title="分割线">—</button>
            <button type="button" data-act="emoticon" title="表情">☺</button>
            <div id="emoticon-panel" class="emoticon-panel" hidden>😀 😄 😊 😍 😂 🤔 😭 😡 👍 👎 🙏 💪 ❤️ ✨ 🌟 🔥 🎉 ✅ ❌ ⚠️ 💡 📌 📖 🚀 😴 🤩 🥳 😎 🤝 👏 👌 🫡 🧐 🤗</div>
        </div>
        <div id="preview-scroll" class="preview-scroll">
            <div id="preview" class="preview" contenteditable="true" spellcheck="false"></div>
        </div>
    </section>
</main>

<section class="output-bar">
    <div class="panel-head"><span>博客内容（HTML）</span><span class="hint">点击「生成博客内容」后复制，贴进 KindEditor 排版直接保留</span></div>
    <textarea id="output" readonly spellcheck="false" placeholder="生成的 HTML 片段会显示在这里……"></textarea>
</section>

<div id="image-modal" class="modal" hidden>
    <div class="modal-box">
        <h3>插入图片</h3>
        <label class="field">图床链接
            <input type="text" id="image-url" placeholder="https://imgbed.example.com/xxx.jpg">
        </label>
        <div id="image-thumb" class="image-thumb"><span>输入链接后显示预览</span></div>
        <label class="field">图片名字 / 图注
            <input type="text" id="image-name" placeholder="留空则只显示图片">
        </label>
        <p class="modal-note">图片会从你填的图床链接直接拉取，右侧实时显示效果。</p>
        <div class="modal-actions">
            <button type="button" id="image-cancel" class="btn btn-ghost">取消</button>
            <button type="button" id="image-ok" class="btn btn-primary">插入图片</button>
        </div>
    </div>
</div>

<div id="toast" class="toast" hidden></div>

<script>window.FORMATTER_CONFIG = <?php echo $jsConfig; ?>;</script>
<script src="assets/app.js"></script>
</body>
</html>
