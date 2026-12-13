# 增强在线编辑器

> 把 OneNote 纯文本一键转换成可直接发布到博客编辑器的图文排版 HTML —— 无需数据库、无需 Composer，一个 PHP 目录即可运行。

一个为内容创作者打造的**所见即所得排版工具**。左栏粘贴纯文本，右栏实时渲染排版结果，底部生成带内联样式的干净 HTML 片段，直接粘贴到 Typecho / KindEditor、WordPress 或其他支持 HTML 粘贴的编辑器中。

---

## 📸 界面预览

### 登录页

工具默认带密码保护，未登录时跳转到登录页。登录成功后 7 天内免登录。

![登录页](docs/screenshots/login.png)

### 主界面 · 浅色模式

左栏为纯文本输入区，右栏为排版编辑区（可直接编辑），底部为生成的 HTML 输出。顶部工具栏完整复刻了 KindEditor 的常用格式按钮。

![浅色主题主界面](docs/screenshots/editor-light.png)

### 主界面 · 深色模式

工具自身界面支持「浅色 / 夜间 / 跟随系统」三种主题，只改变工具界面配色，**不影响导出的文章内容**。

![深色主题主界面](docs/screenshots/editor-dark.png)

---

## ✨ 核心特性

- **空行分段**：OneNote 纯文本按空行自动分段，段内换行转为 `<br />`
- **富文本标记**：无序/有序列表、引用、分割线、金句（红色加粗）、核心引用（红底白字）
- **图片排版**：图床链接 + 图注，锚点精准插入光标位置；三个拉伸手柄独立调整宽高（右调宽、下调高、右下自由拉伸）
- **三种模板**：清雅阅读版 / 杂志图文版 / 经典红评版，自动扫描 `templates/` 目录扩展
- **双颜色模式**：「默认模式」保留模板配色；「主题自适应」把正文灰黑转为继承色，适配博客的浅色/夜间主题
- **分栏可拖动**：左右分栏中间的分隔条可实时调整占比，只改 CSS 列宽，不破坏编辑内容
- **输出干净**：仅输出内联样式的 HTML 片段，不含 `<style>` / `<script>` 与编辑区专用手柄节点，正文净宽 740px 对齐博客发布页
- **访问控制双保险**：PHP 密码登录 + Web 服务器层 Basic Auth，共享同一个 7 天签名 cookie
- **爆破防护**：同一 IP 失败次数超限（默认 5 次 / 15 分钟）临时封禁，登录/失败/封禁均写访问日志

---

## 🚀 快速开始

### 环境要求

- PHP ≥ 7.4（推荐 8.x）
- 无需数据库、无需 Composer、无需构建步骤

### 本地试用

```bash
cd EditorOnline
php -S 127.0.0.1:8765
```

然后访问 **`http://127.0.0.1:8765/EditorOnline.php`**（注意：本工具没有 `index.php`，不能直接访问根路径）。

首次使用前，请先在 `config.php` 的 `auth` 段设置 `password` 和 `secret`，再用该密码登录。本地 CLI 模式下 Web 服务器层的 Basic Auth 不生效，只有 PHP 层的密码校验。

### 部署到服务器

1. 将整个 `EditorOnline/` 目录上传到站点根目录下，使 URL 路径为 `/EditorOnline/`（例如 `/var/www/html/EditorOnline/`）。
2. 修改 `config.php` 的 `auth` 段：
   - `password`：设置一个强密码；
   - `secret`：生成一个随机 64 位十六进制字符串（例如 `openssl rand -hex 32`）；
   - `cookie_name`：默认 `ft_auth`，如需修改请同步修改 Web 服务器配置。
3. 在 Web 服务器（Nginx / OpenResty）配置中增加访问控制与日志目录保护，见下文。
4. 将 `robots.txt` 的内容合并进站点根目录的 `robots.txt`，避免搜索引擎收录工具页。
5. 访问 `https://your-domain.com/EditorOnline/EditorOnline.php` 并登录。

---

## 🔒 访问控制与 Web 服务器配置

### 双保险原理

PHP 层与 Web 服务器层使用**同一个 secret 校验同一个签名 cookie**，因此任意一层登录成功后另一层自动放行：

- 登录一次，7 天内打开工具无需重复输入密码；
- PHP 层登录写入的 cookie 格式为 `<过期时间戳>.<md5(secret + 过期时间戳)>`；
- Web 服务器层用 `md5(SECRET .. exp)` 校验（**注意：不要用 `ngx.hmac_sha256`，部分 OpenResty 版本没有该接口**）。

### Nginx / OpenResty 配置要点

以下为简化示例，请按实际环境调整（PHP-FPM 地址、证书、站点根目录等）：

```nginx
# 1) 禁止公网访问日志目录
location ^~ /EditorOnline/logs/ {
    deny all;
    return 404;
}

# 2) PHP 请求正常转发到 PHP-FPM
location ~ \.php$ {
    fastcgi_pass   127.0.0.1:9000;
    fastcgi_index  index.php;
    include        fastcgi_params;
    fastcgi_param  SCRIPT_FILENAME $document_root$fastcgi_script_name;
}

# 3) server 级签名 cookie 校验（只匹配 /EditorOnline/ 路径）
access_by_lua_block {
    local uri = ngx.var.uri
    -- Lua pattern 不支持 |，用 find 而不是 match
    if uri:find("^/EditorOnline/") then
        local SECRET      = "CHANGE_ME_RANDOM_64_HEX"   -- 与 config.php 的 auth.secret 一致
        local COOKIE_NAME = "ft_auth"                   -- 与 config.php 的 auth.cookie_name 一致
        local cookie      = ngx.var["cookie_" .. COOKIE_NAME]
        local ok          = false
        if cookie then
            local exp, sig = cookie:match("^(%d+)%.([0-9a-f]+)$")
            if exp and sig and tonumber(exp) > ngx.time() then
                ok = (ngx.md5(SECRET .. exp) == sig)
            end
        end
        if not ok then
            ngx.status = 401
            ngx.say("Unauthorized")
            ngx.exit(401)
        end
    end
}
```

### 关键配置对照

| 项 | PHP `config.php` | Web 服务器配置 |
| --- | --- | --- |
| 登录密码 | `auth.password` | Basic Auth 密码（如启用） |
| 签名密钥 | `auth.secret` | `SECRET` |
| cookie 名 | `auth.cookie_name` | `COOKIE_NAME` |
| cookie 路径 | 自动按工具目录推导 | 需指向 `/EditorOnline/` |

> 修改 `secret` 后两层必须同步修改，否则已有 cookie 立即失效。
> `logs/` 必须在 Web 服务器层禁止公网读取，否则访问日志会泄露 IP 与访问记录。

### 日志里关注什么

- `LOGIN_FAIL`：密码错误，观察 IP 是否集中、UA 是否像脚本；
- `IP_LOCKED` / `LOGIN_BLOCKED`：触发爆破封禁，说明有人尝试撞库；
- `ACCESS_DENIED`：未带有效 cookie 的访问，偶尔出现正常，频繁出现需留意。

右上角「日志」按钮可查看最近 300 条记录（需登录）。

---

## 📝 使用说明

### 1. 导入

在左栏粘贴 OneNote 纯文本（空行分段），或直接在右栏「排版编辑区」从零开始写。

- 左栏文字**全部清空**时，右侧编辑区与输出框同步清空；
- 左栏文字**全选后粘贴覆盖**为新内容时，编辑区会重置为新排版（此前手动插入的图片会一并清除，避免残留到新文章）。

### 2. 排版

工具条完整复刻 KindEditor：

- 字体下拉（微软雅黑 / 宋体 / 黑体 / 楷体 / 仿宋 / 隶书 / 幼圆 / 思源黑体 / 思源宋体 / 等宽）
- 撤销 / 重做、字号、加粗 / 斜体 / 下划线 / 删除线
- 文字颜色 / 背景色、左 / 中 / 右 / 两端对齐
- 有序 / 无序列表、缩进 / 反缩进、表格、引用、分割线、表情
- 「金句」（红色加粗）与「核心引用」（红底白字）两个定制按钮

插图点「＋ 插入图片」，填图床链接 + 图注，弹窗内即时预览；图片用锚点标记精准插入到光标处，不会跳到顶部。

### 3. 选模板

清雅阅读版 / 杂志图文版 / 经典红评版。切换模板或左栏重新导入时会**保留已手动插入的图片及其位置**，并套用新模板样式。

### 4. 颜色模式

- **默认模式**：保留模板预设文字色；
- **主题自适应**：把模板默认正文黑/灰色改为 `color:inherit`、引用浅背景改为透明；金句红、核心白字、手动设置的强调色都会保留。

### 5. 界面主题

顶部工具栏最右侧的三图标开关切换「浅色 / 夜间 / 跟随系统」，只改变工具自身界面配色，**不影响导出的文章**；选择保存在浏览器本地。

### 6. 发布

点「生成博客内容」，复制输出框里的 HTML，贴进博客编辑器即可。输出为纯 HTML 片段，样式以内联 `style` 写在标签上，符合 KindEditor 的 `pasteType = 2` 与 `newlineTag = p` 特性。

### 纯文本标记速查

| 写法 | 效果 |
| --- | --- |
| 空行 | 分段 |
| 段内换行 | `<br />` |
| `- 项目` / `* 项目` / `· 项目` | 无序列表 |
| `1. 项目` / `1、项目` | 有序列表 |
| `> 引用` | 引用块 |
| `![图注](图床链接)` | 图片 + 图注 |
| `---` / `***` | 分割线 |
| `**金句**` | 红色加粗强调 |
| `[[核心引用]]` | 红底白字核心引用 |

> 按需求**不做标题识别**，只处理正文。

---

## 🧩 扩展模板

在 `templates/` 下新增一个 PHP 文件，返回如下数组即可，刷新页面后自动出现在下拉框：

```php
<?php
return array(
    'key' => 'my-template',
    'name' => '我的模板',
    'description' => '模板说明',
    'caption_prefix' => '图 {n} · ', // 可选：图注自动编号
    'styles' => array(
        'p' => 'margin:0 0 1.6em;font-size:16px;line-height:1.9;color:#333;',
        'blockquote' => '...',
        'ul' => '...',
        'ol' => '...',
        'li' => '...',
        'figure' => '...',
        'figureImg' => '...',
        'figureCaption' => '...',
        'hr' => '...',
    ),
);
```

无需修改其他代码。

---

## 📁 目录结构

```
EditorOnline/
├── EditorOnline.php          # 单页入口（主界面）
├── config.php                # 全局配置（模板目录、默认模板、访问控制）
├── login.php / logout.php    # 登录 / 退出
├── log-view.php              # 访问日志查看
├── robots.txt                # 片段文件，需合并进站点根 robots.txt
├── assets/
│   ├── app.css               # 界面样式（含浅/深主题）
│   └── app.js                # 编辑器交互逻辑
├── lib/
│   ├── Auth.php              # 签名 cookie、爆破锁定、访问日志
│   ├── Parser.php            # 纯文本 → 结构化节点
│   └── Renderer.php          # 结构化节点 → 内联样式 HTML
├── templates/                # 模板定义（自动扫描）
│   ├── clean-reading.php
│   ├── magazine.php
│   └── classic-red.php
├── docs/
│   ├── donate-wechat.jpg     # 作者赞赏码
│   └── screenshots/          # 界面截图
└── logs/                     # 访问日志（务必禁止公网访问）
```

---

## ☕ 赞赏作者

如果这个工具帮你省下了排版时间，欢迎请作者喝杯咖啡。你的每一份支持，都是我继续维护与更新的动力。

<img src="docs/donate-wechat.jpg" alt="微信赞赏码" width="260">

> 微信扫码赞赏 · 感谢每一份支持 ❤️

---

## 📄 License

MIT License —— 可自由使用、修改与分发，烦请保留版权声明。
