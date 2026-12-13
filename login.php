<?php
/**
 * 增强在线编辑器 - 登录页
 * 登录成功后下发 7 天签名 cookie，PHP 与 Nginx 两层共用，实现一次登录双层放行。
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Auth.php';

$config = require __DIR__ . '/config.php';

// 已登录直接回到工具
if (Auth::isAuthenticated($config)) {
    header('Location: EditorOnline.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    $result = Auth::attemptLogin($config, $_POST['password']);
    if (!empty($result['ok'])) {
        header('Location: EditorOnline.php');
        exit;
    }
    $error = $result['message'];
}
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>登录 - 增强在线编辑器</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg">
<link rel="icon" type="image/x-icon" href="favicon.ico">
<script>
(function () {
    try {
        var t = localStorage.getItem('EditorOnline-theme') || 'system';
        var dark = t === 'dark' || (t === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        if (dark) document.documentElement.classList.add('dark');
    } catch (e) {}
})();
</script>
<style>
:root {
    --bg: #f4f6f5; --card: #ffffff; --text: #2f3431; --muted: #7d8a84;
    --border: #e2e8e5; --accent: #2f9e67; --accent-dark: #247d51; --err-bg: #fdf0f1; --err-text: #c22b45;
}
html.dark {
    --bg: #0d1117; --card: #1a252d; --text: #e8f4f3; --muted: #7a9e9b;
    --border: #2a3a42; --accent: #3cb37a; --accent-dark: #2f9e67; --err-bg: #33202a; --err-text: #ff8fa3;
}
* { box-sizing: border-box; }
body {
    margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
    background: var(--bg); color: var(--text);
    font-family: "Microsoft YaHei", "PingFang SC", system-ui, sans-serif;
    padding: 20px;
}
.card {
    width: 100%; max-width: 400px; background: var(--card); border: 1px solid var(--border);
    border-radius: 16px; padding: 32px; box-shadow: 0 18px 50px rgba(0,0,0,.12);
}
.brand { display: flex; align-items: center; gap: 12px; margin-bottom: 24px; }
.brand img { width: 44px; height: 44px; }
.brand h1 { font-size: 19px; margin: 0; font-weight: 700; }
.brand p { font-size: 12px; margin: 4px 0 0; color: var(--muted); }
label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px; }
input[type=password] {
    width: 100%; padding: 12px 14px; font-size: 15px; border: 1px solid var(--border);
    border-radius: 10px; background: var(--bg); color: var(--text); outline: none;
}
input[type=password]:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(47,158,103,.15); }
button {
    width: 100%; margin-top: 18px; padding: 12px; border: 0; border-radius: 10px;
    background: var(--accent); color: #fff; font-size: 15px; font-weight: 700; cursor: pointer;
}
button:hover { background: var(--accent-dark); }
.error {
    margin-bottom: 16px; padding: 10px 12px; border-radius: 8px; font-size: 13px;
    background: var(--err-bg); color: var(--err-text);
}
.tip { margin-top: 20px; font-size: 12px; color: var(--muted); line-height: 1.7; }
</style>
</head>
<body>
<div class="card">
    <div class="brand">
        <img src="favicon.svg" alt="">
        <div><h1>增强在线编辑器</h1><p>请输入访问密码</p></div>
    </div>
    <?php if ($error !== ''): ?>
        <div class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <form method="post" autocomplete="off">
        <label for="password">访问密码</label>
        <input type="password" id="password" name="password" autofocus required>
        <button type="submit">登 录</button>
    </form>
    <p class="tip">登录成功后 7 天内免登录；连续输错会临时封禁该 IP，并写入访问日志。</p>
</div>
</body>
</html>
