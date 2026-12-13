<?php
/**
 * 渲染器：把结构化区块套用模板渲染成纯 HTML 片段。
 * 输出的 HTML 可直接粘贴进 KindEditor（pasteType=2 保留 HTML，newlineTag=p）。
 */
class Renderer
{
    private $tpl;
    private $imgIndex = 0;

    public function __construct(array $tpl)
    {
        $this->tpl = $tpl;
    }

    /** 自动扫描模板目录，返回 key => 模板定义 */
    public static function loadTemplates($dir)
    {
        $templates = array();
        $dir = rtrim($dir, '/\\');
        foreach (glob($dir . '/*.php') as $file) {
            $tpl = require $file;
            if (is_array($tpl) && !empty($tpl['key'])) {
                $templates[$tpl['key']] = $tpl;
            }
        }
        return $templates;
    }

    public function render(array $blocks)
    {
        $html = '';
        foreach ($blocks as $block) {
            $html .= $this->renderBlock($block);
        }
        return $html;
    }

    private function e($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    /** 处理行内标记：**金句** 与 [[核心引用]] */
    private function inline($text)
    {
        $html = $this->e($text);
        $gold = $this->style('gold') ?: 'color:#D92142;font-weight:bold;';
        $core = $this->style('core') ?: 'background-color:#D92142;color:#fff;padding:2px 6px;border-radius:3px;';
        $html = preg_replace('/\*\*(.+?)\*\*/s', '<span style="' . $gold . '">$1</span>', $html);
        $html = preg_replace('/\[\[(.+?)\]\]/s', '<span style="' . $core . '">$1</span>', $html);
        return nl2br($html);
    }

    private function style($key)
    {
        $value = isset($this->tpl['styles'][$key]) ? $this->tpl['styles'][$key] : '';
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    private function renderBlock(array $b)
    {
        switch ($b['type']) {
            case 'p':
                return '<p style="' . $this->style('p') . '">' . $this->inline($b['content']) . '</p>';

            case 'blockquote':
                return '<blockquote style="' . $this->style('blockquote') . '">' . $this->inline($b['content']) . '</blockquote>';

            case 'ul':
            case 'ol':
                $tag = $b['type'];
                $items = '';
                foreach ($b['items'] as $item) {
                    $items .= '<li style="' . $this->style('li') . '">' . $this->inline($item) . '</li>';
                }
                return '<' . $tag . ' style="' . $this->style($tag) . '">' . $items . '</' . $tag . '>';

            case 'figure':
                $this->imgIndex++;
                $caption = $this->e($b['caption']);
                if (!empty($this->tpl['caption_prefix'])) {
                    $prefix = str_replace('{n}', (string)$this->imgIndex, $this->tpl['caption_prefix']);
                    $caption = $prefix . $caption;
                }
                return '<div style="' . $this->style('figure') . '">'
                    . '<img src="' . $this->e($b['url']) . '" alt="' . $this->e($b['caption']) . '" style="' . $this->style('figureImg') . '">'
                    . '<div style="' . $this->style('figureCaption') . '">' . $caption . '</div>'
                    . '</div>';

            case 'hr':
                return '<hr style="' . $this->style('hr') . '">';
        }
        return '';
    }
}
