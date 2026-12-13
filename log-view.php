<?php
/**
 * 增强在线编辑器 - 访问日志查看
 * 仅登录后可访问；用于观察是否有爆破、异常 IP 或他人偷用。
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Auth.php';

$config = require __DIR__ . '/config.php';
Auth::requireAuth($config, 'login.php', true);

$lines = Auth::readLog($config, 300);
$events = array();
foreach ($lines as $line) {
    if (preg_match('/^\[([^\]]+)\]\s+(\S+)\s+(\S+)\s+(.*?)UA="(.*)"$/', $line, $m)) {
        $events[] = array(
            'time'  => $m[1],
            'ip'    => $m[2],
            'event' => $m[3],
            'detail' => trim($m[4]) === '-' ? '' : trim($m[4]),
            'ua'    => $m[5],
        );
    } else {
        $events[] = array('time' => '', 'ip' => '', 'event' => 'RAW', 'detail' => $line, 'ua' => '');
    }
}

function eventClass($event)
{
    if ($event === 'LOGIN_OK' || $event === 'ACCESS_OK' || $event === 'LOGOUT') return 'ok';
    if ($event === 'LOGIN_FAIL' || $event === 'ACCESS_DENIED') return 'warn';
    if ($event === 'IP_LOCKED' || $event === 'LOGIN_BLOCKED') return 'danger';
    return 'info';
}
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>访问日志 - 增强在线编辑器</title>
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
:root { --bg:#f4f6f5; --card:#fff; --text:#2f3431; --muted:#7d8a84; --border:#e2e8e5; --accent:#2f9e67; }
html.dark { --bg:#0d1117; --card:#1a252d; --text:#e8f4f3; --muted:#7a9e9b; --border:#2a3a42; --accent:#3cb37a; }
* { box-sizing:border-box; }
body { margin:0; background:var(--bg); color:var(--text); font-family:"Microsoft YaHei","PingFang SC",system-ui,sans-serif; padding:24px; }
.wrap { max-width:1100px; margin:0 auto; }
.head { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:18px; flex-wrap:wrap; }
h1 { font-size:20px; margin:0; }
.sub { font-size:12px; color:var(--muted); margin-top:6px; }
.links a { color:var(--accent); text-decoration:none; font-size:13px; margin-left:14px; }
table { width:100%; border-collapse:collapse; background:var(--card); border:1px solid var(--border); border-radius:12px; overflow:hidden; font-size:12px; }
th, td { padding:9px 12px; text-align:left; border-bottom:1px solid var(--border); white-space:nowrap; }
th { background:rgba(127,127,127,.08); font-weight:700; }
tr:last-child td { border-bottom:0; }
td.detail, td.ua { white-space:normal; word-break:break-all; max-width:320px; }
.tag { display:inline-block; padding:2px 8px; border-radius:20px; font-weight:700; font-size:11px; }
.ok { background:#e9f4ee; color:#247d51; }
.warn { background:#fff4d6; color:#9a6700; }
.danger { background:#fde8eb; color:#c22b45; }
.info { background:#eef1f5; color:#5a6773; }
html.dark .ok { background:#1c3529; color:#7ddcae; }
html.dark .warn { background:#3b3218; color:#ffce6a; }
html.dark .danger { background:#3b2029; color:#ff8fa3; }
html.dark .info { background:#26313a; color:#a9bdc9; }
.empty { padding:40px; text-align:center; color:var(--muted); }
</style>
</head>
<body>
<div class="wrap">
    <div class="head">
        <div>
            <h1>访问日志</h1>
            <div class="sub">最近 <?php echo count($events); ?> 条 · 关注 LOGIN_FAIL / IP_LOCKED / ACCESS_DENIED 是否异常</div>
        </div>
        <div class="links">
            <a href="EditorOnline.php">返回工具</a>
            <a href="logout.php">退出登录</a>
        </div>
    </div>
    <?php if (!$events): ?>
        <div class="card empty">暂无日志记录。</div>
    <?php else: ?>
    <table>
        <thead><tr><th>时间</th><th>IP</th><th>事件</th><th>详情</th><th>UA</th></tr></thead>
        <tbody>
        <?php foreach ($events as $e): ?>
            <tr>
                <td><?php echo htmlspecialchars($e['time'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($e['ip'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><span class="tag <?php echo eventClass($e['event']); ?>"><?php echo htmlspecialchars($e['event'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                <td class="detail"><?php echo htmlspecialchars($e['detail'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td class="ua"><?php echo htmlspecialchars($e['ua'], ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
</body>
</html>
