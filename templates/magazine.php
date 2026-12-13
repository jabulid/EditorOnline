<?php
/**
 * 杂志图文版：图片圆角阴影、图注编号、留白整齐，适合配图文章。
 * 主色沿用 Netsuko 主题森林绿 #2F9E67。
 */
return array(
    'key' => 'magazine',
    'name' => '杂志图文版',
    'description' => '图片圆角阴影、图注编号、留白整齐，适合配图文章',
    'caption_prefix' => '图 {n} · ',
    'styles' => array(
        'p' => 'margin:0 0 1.7em;font-size:16px;line-height:1.85;color:#2f3431;text-align:justify;letter-spacing:.015em;',
        'blockquote' => 'margin:2em 0;padding:18px 22px;background:#f2f8f5;border-radius:6px;color:#3f5a4d;line-height:1.8;font-size:15.5px;border-left:4px solid #2F9E67;',
        'ul' => 'margin:1.4em 0 1.8em;padding-left:1.9em;color:#2f3431;font-size:16px;line-height:1.9;',
        'ol' => 'margin:1.4em 0 1.8em;padding-left:1.9em;color:#2f3431;font-size:16px;line-height:1.9;',
        'li' => 'margin:0 0 .5em;',
        'figure' => 'margin:2.2em auto;text-align:center;max-width:100%;',
        'figureImg' => 'max-width:100%;height:auto;display:inline-block;border-radius:6px;box-shadow:0 4px 18px rgba(24,60,45,.14);',
        'figureCaption' => 'margin-top:12px;font-size:13px;line-height:1.6;color:#7d8a84;letter-spacing:.04em;',
        'hr' => 'border:none;border-top:1px solid #dfe8e3;margin:2.8em auto;width:36%;',
    ),
);
