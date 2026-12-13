<?php
/**
 * 经典红评版：复刻「星能文化」的排版调性。
 * 14px 微软雅黑、1.75 行距、首行缩进 2 字符、红色 #D92142 金句、红底白字核心引用。
 */
return array(
    'key' => 'classic-red',
    'name' => '经典红评版',
    'description' => '复刻星能文化：14px 雅黑、1.75 行距、首行缩进、红色金句',
    'styles' => array(
        'p' => 'margin:0 0 .9em;font-size:14px;line-height:1.75;color:#333;text-align:justify;text-indent:2em;font-family:"Microsoft YaHei","微软雅黑",sans-serif;',
        'blockquote' => 'margin:1.5em 0;padding:10px 16px;background:#fdf2f4;border-left:3px solid #D92142;color:#555;line-height:1.75;font-size:14px;text-indent:0;font-family:"Microsoft YaHei","微软雅黑",sans-serif;',
        'ul' => 'margin:1em 0;padding-left:2em;font-size:14px;line-height:1.75;color:#333;',
        'ol' => 'margin:1em 0;padding-left:2em;font-size:14px;line-height:1.75;color:#333;',
        'li' => 'margin:0 0 .4em;',
        'figure' => 'margin:1.8em 0;text-align:center;',
        'figureImg' => 'max-width:100%;height:auto;display:inline-block;',
        'figureCaption' => 'margin-top:8px;font-size:12px;color:#888;',
        'hr' => 'border:none;border-top:1px solid #eee;margin:2em auto;width:70%;',
        'gold' => 'color:#D92142;font-weight:bold;',
        'core' => 'background-color:#D92142;color:#fff;padding:2px 6px;border-radius:3px;',
    ),
);
