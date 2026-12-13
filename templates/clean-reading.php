<?php
/**
 * 清雅阅读版：大字号宽行距、段落留白、细线分隔，适合长文阅读。
 * 主色沿用 Netsuko 主题森林绿 #2F9E67。
 */
return array(
    'key' => 'clean-reading',
    'name' => '清雅阅读版',
    'description' => '大字号宽行距，段落留白，适合长文阅读',
    'styles' => array(
        'p' => 'margin:0 0 1.6em;font-size:16px;line-height:1.9;color:#333;text-align:justify;letter-spacing:.02em;',
        'blockquote' => 'margin:1.8em 0;padding:14px 18px;border-left:3px solid #2F9E67;background:#f8faf9;color:#555;line-height:1.85;font-size:15.5px;',
        'ul' => 'margin:1.2em 0 1.6em;padding-left:1.8em;color:#333;font-size:16px;line-height:1.9;',
        'ol' => 'margin:1.2em 0 1.6em;padding-left:1.8em;color:#333;font-size:16px;line-height:1.9;',
        'li' => 'margin:0 0 .4em;',
        'figure' => 'margin:2em auto;text-align:center;max-width:100%;',
        'figureImg' => 'max-width:100%;height:auto;display:inline-block;border-radius:4px;box-shadow:0 2px 12px rgba(0,0,0,.08);',
        'figureCaption' => 'margin-top:10px;font-size:13px;line-height:1.6;color:#8a8a8a;letter-spacing:.03em;',
        'hr' => 'border:none;border-top:1px solid #e5e9e7;margin:2.6em auto;width:60%;',
    ),
);
