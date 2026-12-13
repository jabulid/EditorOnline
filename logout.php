<?php
/**
 * 增强在线编辑器 - 退出登录
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Auth.php';

$config = require __DIR__ . '/config.php';
Auth::clearCookie($config);
Auth::log($config, 'LOGOUT');
header('Location: login.php');
exit;
