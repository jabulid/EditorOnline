<?php
/**
 * 增强在线编辑器 - 全局配置
 * 模板从 templates/ 目录自动扫描注册：目录下每个 PHP 文件返回一个模板定义数组。
 */
return array(
    'templates_dir' => __DIR__ . '/templates',
    'default_template' => 'clean-reading',

    // ===== 访问控制 =====
    'auth' => array(
        // 部署前请务必修改 password 与 secret！
        // 若叠加了 Web 服务器层 Basic Auth，两层必须使用相同的密码与 secret。
        'password'      => 'CHANGE_ME',                    // 登录密码（请换成强密码）
        'secret'        => 'CHANGE_ME_RANDOM_64_HEX',      // cookie 签名密钥（随机 64 位十六进制字符串）
        'cookie_name'   => 'ft_auth',                      // 免登录 cookie 名（与 Nginx 配置保持一致）
        'cookie_days'   => 7,                              // 免登录天数
        'max_failures'  => 5,                              // 同一 IP 在锁定窗口内允许的失败次数
        'lock_minutes'  => 15,                             // 触发锁定后的封禁分钟数
        'log_file'      => __DIR__ . '/logs/access.log',    // 访问日志
        'failure_file'  => __DIR__ . '/logs/failures.json', // 各 IP 失败次数状态
    ),
);
