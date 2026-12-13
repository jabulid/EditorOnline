<?php
/**
 * 纯文本解析器：把 OneNote 纯文本解析成结构化区块。
 *
 * 规则：
 *  - 空行分段（不做标题识别，用户只贴正文）
 *  - 图片：独占一段的 ![图注](图床链接)
 *  - 分割线：独占一段的 --- 或 ***
 *  - 列表：- / * / · 开头，或 1. / 1、开头
 *  - 引用：> 开头
 *  - 其余为普通段落，段内换行保留，由 Renderer 转成 <br>
 */
class Parser
{
    public static function parse($text)
    {
        $text = str_replace(array("\r\n", "\r"), "\n", (string)$text);
        $text = trim($text);
        if ($text === '') {
            return array();
        }

        $rawBlocks = preg_split('/\n[ \t]*\n+/', $text);
        $blocks = array();

        foreach ($rawBlocks as $raw) {
            $lines = array();
            foreach (explode("\n", $raw) as $line) {
                if (trim($line) !== '') {
                    $lines[] = rtrim($line);
                }
            }
            if (empty($lines)) {
                continue;
            }

            $first = $lines[0];

            // 图片块：整段匹配 ![图注](url)
            if (preg_match('/^!\[([^\]]*)\]\(([^)]+)\)\s*$/u', $raw, $m)) {
                $blocks[] = array(
                    'type' => 'figure',
                    'url' => trim($m[2]),
                    'caption' => trim($m[1]),
                );
                continue;
            }

            // 分割线
            if (preg_match('/^\s*(-{3,}|\*{3,})\s*$/u', $raw)) {
                $blocks[] = array('type' => 'hr');
                continue;
            }

            // 无序列表
            if (preg_match('/^\s*[-*·]\s+/u', $first)) {
                $items = array();
                foreach ($lines as $line) {
                    $items[] = preg_replace('/^\s*[-*·]\s+/u', '', $line);
                }
                $blocks[] = array('type' => 'ul', 'items' => $items);
                continue;
            }

            // 有序列表
            if (preg_match('/^\s*\d+[.、]\s+/u', $first)) {
                $items = array();
                foreach ($lines as $line) {
                    $items[] = preg_replace('/^\s*\d+[.、]\s+/u', '', $line);
                }
                $blocks[] = array('type' => 'ol', 'items' => $items);
                continue;
            }

            // 引用
            if (preg_match('/^\s*>\s?/u', $first)) {
                $content = array();
                foreach ($lines as $line) {
                    $content[] = preg_replace('/^\s*>\s?/u', '', $line);
                }
                $blocks[] = array('type' => 'blockquote', 'content' => implode("\n", $content));
                continue;
            }

            // 普通段落
            $blocks[] = array('type' => 'p', 'content' => implode("\n", $lines));
        }

        return $blocks;
    }
}
