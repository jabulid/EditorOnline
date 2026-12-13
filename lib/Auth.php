<?php
/**
 * 增强在线编辑器 - 访问控制核心
 *
 * 设计要点：
 * 1. 登录成功后写入一个 7 天有效的签名 cookie：值格式为 <过期时间戳>.<HMAC-SHA256 十六进制>
 * 2. PHP 层与 Nginx/OpenResty 层使用同一个 secret 校验同一个 cookie，
 *    因此任意一层登录成功后，另一层自动放行（双保险共享免登录态）。
 * 3. 所有登录成功 / 失败 / IP 锁定 / 访问拒绝事件写入日志，便于判断是否被爆破或偷用。
 * 4. 同一 IP 在锁定窗口内失败次数超限后临时封禁，防止暴力破解。
 */
final class Auth
{
    /**
     * 兼容两种传参：完整 config（含 auth 子数组）或直接传 auth 子数组。
     * 这样 EditorOnline.php / login.php 传 $config，测试脚本传 $config['auth'] 都能工作。
     */
    private static function authConfig($config)
    {
        if (isset($config['auth']) && is_array($config['auth'])) {
            return $config['auth'];
        }
        return is_array($config) ? $config : array();
    }

    /** 取真实客户端 IP（兼容反代） */
    public static function clientIp()
    {
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($parts[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
        if (!empty($_SERVER['HTTP_X_REAL_IP']) && filter_var($_SERVER['HTTP_X_REAL_IP'], FILTER_VALIDATE_IP)) {
            return $_SERVER['HTTP_X_REAL_IP'];
        }
        $remote = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
        return $remote;
    }

    /** 写一行访问日志 */
    public static function log($config, $event, $detail = '')
    {
        $config = self::authConfig($config);
        $file = isset($config['log_file']) ? $config['log_file'] : __DIR__ . '/../logs/access.log';
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $ua = '-';
        if (!empty($_SERVER['HTTP_USER_AGENT'])) {
            $ua = preg_replace('/\s+/', ' ', trim($_SERVER['HTTP_USER_AGENT']));
            $ua = substr($ua, 0, 160);
        }
        $line = sprintf(
            "[%s] %-15s %-12s %-40s UA=\"%s\"\n",
            date('Y-m-d H:i:s'),
            self::clientIp(),
            $event,
            $detail === '' ? '-' : $detail,
            $ua
        );
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    /** 读完整日志（供简单的日志查看页使用） */
    public static function readLog($config, $maxLines = 500)
    {
        $config = self::authConfig($config);
        $file = isset($config['log_file']) ? $config['log_file'] : __DIR__ . '/../logs/access.log';
        if (!is_file($file)) {
            return array();
        }
        $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return array();
        }
        $lines = array_reverse($lines);
        return array_slice($lines, 0, max(1, (int)$maxLines));
    }

    /* -------------------- 签名 cookie -------------------- */

    /**
     * 生成免登录 token：<exp>.<md5(密钥 . exp)>
     * 用 md5(密钥+内容) 这种简化签名，而不是 hash_hmac：
     * 因为线上 OpenResty 不带 ngx.hmac_sha256，改用两层都能算的 md5，
     * Nginx 侧用 ngx.md5(SECRET .. exp)，PHP 侧用 md5($secret . $exp)，结果一致。
     */
    public static function signToken($secret, $exp)
    {
        return md5((string)$secret . (string)$exp);
    }

    public static function makeToken($secret, $days)
    {
        $exp = time() + max(1, (int)$days) * 86400;
        return $exp . '.' . self::signToken($secret, (string)$exp);
    }

    /** 校验 token 是否有效且未过期 */
    public static function verifyToken($token, $secret)
    {
        if (!is_string($token) || !preg_match('/^(\d+)\.([0-9a-f]{32})$/', $token, $m)) {
            return false;
        }
        $expected = self::signToken($secret, $m[1]);
        if (!hash_equals($expected, $m[2])) {
            return false;
        }
        return (int)$m[1] > time();
    }

    /** cookie 写入路径：工具所在目录，避免影响博客其它路径 */
    private static function cookiePath()
    {
        $script = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/';
        $dir = str_replace('\\', '/', dirname($script));
        $dir = rtrim($dir, '/');
        return $dir === '' ? '/' : $dir . '/';
    }

    /** 登录成功后下发 7 天 cookie */
    public static function issueCookie($config)
    {
        $config = self::authConfig($config);
        $name = $config['cookie_name'];
        $token = self::makeToken($config['secret'], $config['cookie_days']);
        $exp = time() + max(1, (int)$config['cookie_days']) * 86400;
        $params = array(
            'expires'  => $exp,
            'path'     => self::cookiePath(),
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        );
        @setcookie($name, $token, $params);
        $_COOKIE[$name] = $token;
        return $token;
    }

    /** 退出登录：清除 cookie */
    public static function clearCookie($config)
    {
        $config = self::authConfig($config);
        $name = $config['cookie_name'];
        $params = array(
            'expires'  => time() - 3600,
            'path'     => self::cookiePath(),
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        );
        @setcookie($name, '', $params);
        unset($_COOKIE[$name]);
    }

    /** 当前请求是否已通过认证 */
    public static function isAuthenticated($config)
    {
        $config = self::authConfig($config);
        $name = $config['cookie_name'];
        if (empty($_COOKIE[$name])) {
            return false;
        }
        return self::verifyToken($_COOKIE[$name], $config['secret']);
    }

    /** 未登录则跳转登录页；已登录可按需记一条访问日志 */
    public static function requireAuth($config, $loginUrl = 'login.php', $logAccess = true)
    {
        $config = self::authConfig($config);
        if (self::isAuthenticated($config)) {
            if ($logAccess) {
                self::log($config, 'ACCESS_OK');
            }
            return;
        }
        self::log($config, 'ACCESS_DENIED');
        $self = basename(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
        if ($self === $loginUrl) {
            return;
        }
        header('Location: ' . $loginUrl);
        exit;
    }

    /* -------------------- 失败次数与 IP 锁定 -------------------- */

    private static function failureFile($config)
    {
        $config = self::authConfig($config);
        if (!empty($config['failure_file'])) {
            return $config['failure_file'];
        }
        $log = isset($config['log_file']) ? $config['log_file'] : __DIR__ . '/../logs/access.log';
        return dirname($log) . '/failures.json';
    }

    private static function readState($config)
    {
        $file = self::failureFile($config);
        if (!is_file($file)) {
            return array();
        }
        $fp = @fopen($file, 'r');
        if (!$fp) {
            return array();
        }
        flock($fp, LOCK_SH);
        $raw = stream_get_contents($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
        $data = json_decode($raw, true);
        return is_array($data) ? $data : array();
    }

    private static function writeState($config, $state)
    {
        $file = self::failureFile($config);
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $fp = @fopen($file, 'c+');
        if (!$fp) {
            return;
        }
        flock($fp, LOCK_EX);
        rewind($fp);
        fwrite($fp, json_encode($state, JSON_UNESCAPED_UNICODE));
        ftruncate($fp, ftell($fp));
        flock($fp, LOCK_UN);
        fclose($fp);
    }

    /** 当前 IP 是否处于封禁期 */
    public static function isIpLocked($config)
    {
        $config = self::authConfig($config);
        $state = self::readState($config);
        $ip = self::clientIp();
        if (!isset($state[$ip])) {
            return false;
        }
        $until = isset($state[$ip]['locked_until']) ? (int)$state[$ip]['locked_until'] : 0;
        if ($until > time()) {
            return true;
        }
        if ($until > 0) {
            unset($state[$ip]);
            self::writeState($config, $state);
        }
        return false;
    }

    /** 记录一次密码错误；达到阈值时写入封禁状态 */
    public static function recordFailure($config)
    {
        $config = self::authConfig($config);
        $state = self::readState($config);
        $ip = self::clientIp();
        $now = time();
        $window = max(1, (int)$config['lock_minutes']) * 60;
        $max = max(1, (int)$config['max_failures']);

        $s = isset($state[$ip]) && is_array($state[$ip]) ? $state[$ip] : array();
        $start = isset($s['window_start']) ? (int)$s['window_start'] : $now;
        if ($now - $start > $window) {
            $s = array('window_start' => $now, 'count' => 0);
            $start = $now;
        }
        $s['window_start'] = $start;
        $s['count'] = (isset($s['count']) ? (int)$s['count'] : 0) + 1;

        if ($s['count'] >= $max) {
            $s['locked_until'] = $now + $window;
            $s['count'] = 0;
            self::log($config, 'IP_LOCKED', $window . 's / ' . $max . '次失败');
        }
        $state[$ip] = $s;
        self::writeState($config, $state);
    }

    /** 剩余可尝试次数；已封禁返回 null */
    public static function remainingAttempts($config)
    {
        $config = self::authConfig($config);
        $state = self::readState($config);
        $ip = self::clientIp();
        if (!isset($state[$ip])) {
            return max(1, (int)$config['max_failures']);
        }
        $s = $state[$ip];
        if (isset($s['locked_until']) && (int)$s['locked_until'] > time()) {
            return null;
        }
        $window = max(1, (int)$config['lock_minutes']) * 60;
        $start = isset($s['window_start']) ? (int)$s['window_start'] : time();
        if (time() - $start > $window) {
            return max(1, (int)$config['max_failures']);
        }
        return max(0, max(1, (int)$config['max_failures']) - (int)($s['count'] ?? 0));
    }

    /** 登录成功或封禁到期后清除该 IP 的失败记录 */
    public static function clearFailures($config)
    {
        $config = self::authConfig($config);
        $state = self::readState($config);
        $ip = self::clientIp();
        if (isset($state[$ip])) {
            unset($state[$ip]);
            self::writeState($config, $state);
        }
    }

    /* -------------------- 统一登录入口 -------------------- */

    /** 校验密码并发放 cookie；返回 array('ok'=>bool, 'message'=>string, 'locked'=>bool) */
    public static function attemptLogin($config, $password)
    {
        $config = self::authConfig($config);
        if (self::isIpLocked($config)) {
            self::log($config, 'LOGIN_BLOCKED', 'IP 处于封禁期');
            return array('ok' => false, 'locked' => true, 'message' => '尝试次数过多，请稍后再试。');
        }

        $expected = isset($config['password']) ? (string)$config['password'] : '';
        if ($expected === '' || $expected === 'CHANGE_ME') {
            return array('ok' => false, 'message' => '管理员尚未设置密码，请先在 config.php 中配置 auth.password。');
        }

        if (!hash_equals($expected, (string)$password)) {
            self::recordFailure($config);
            self::log($config, 'LOGIN_FAIL', '密码不匹配');
            $left = self::remainingAttempts($config);
            $msg = '密码错误。';
            if ($left === null) {
                $msg = '密码错误次数过多，已临时封禁。';
            } elseif ($left > 0) {
                $msg .= '还可尝试 ' . $left . ' 次。';
            }
            return array('ok' => false, 'locked' => ($left === null), 'message' => $msg);
        }

        self::clearFailures($config);
        self::issueCookie($config);
        self::log($config, 'LOGIN_OK');
        return array('ok' => true, 'message' => '登录成功。');
    }
}
