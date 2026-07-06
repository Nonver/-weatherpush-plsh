<?php
/**
 * 微信公众号 PHP 版推送信息（整合多人版）
 * @page      配置页
 */

/** 开启 Session 配置 */
session_start();
require 'function.php';

/** 微信模板配置 */
$templates = array(
	'tpl_default' => array(
		'id'      => 'I9KG3uF3t1W7wVQbIR-I0szDhdVn3KNMsTc2VJVdMDE',
		'name'    => '早安推送完整版',
		'content' => "{{date.DATA}}
📌城市：{{region.DATA}}
🌤今日天气：{{today.DATA}}
🌡实时温度：{{real.DATA}}
🌡温度范围：{{temp.DATA}}
🌬风向：{{wind_dir.DATA}}
💨风速：{{speed.DATA}}

✨{{constella.DATA}}今日运势
💕爱情运势：{{love.DATA}}
{{love2.DATA}}
🎨幸运色：{{LuckyColor.DATA}}
🔢幸运数字：{{Numbers.DATA}}
🌟贵人星座：{{constellation.DATA}}

💑我们已经恋爱{{loveDay.DATA}}天啦
🎂{{birthday1.DATA}}
"
	),
	'tpl_clean' => array(
		'id'      => '_ureDiJsCnxbr7OdwBJW4V0LPLr3zHeIzgPCuIGLANw',
		'name'    => '精简无图标版',
		'content' => "{{date.DATA}}

城市 {{region.DATA}}
天气 {{today.DATA}}  {{real.DATA}}
{{temp.DATA}}  风 {{wind_dir.DATA}}

运势 {{constella.DATA}}
爱情 {{love.DATA}}
{{love2.DATA}}
幸运色 {{LuckyColor.DATA}}
数字 {{Numbers.DATA}}  贵人星座 {{constellation.DATA}}

在一起 {{loveDay.DATA}} 天
{{birthday1.DATA}}

{{chp.DATA}}"
	)
);

/** 微信公众号信息配置 */
$WXconfig=array(
	'app_id' => 'your_app_id', //公众号appId
	'app_secret' => 'your_app_secret', //公众号appSecret
	'template_id' => 'your_template_id', //模板消息id
	'user' => array('your_openid') //接收公众号消息的微信号，如果有多个，需要在()里用英文逗号间隔，例如('小明','小丁')
);
/** 推送信息配置 */
$INFOconfig=array(
	'region' => 'your_city', //所在地区，可为城市，区，县，同时支持国外城市，例如伦敦
	'birthday1' => array('name'=>'你的名字','birthday'=>'01-01'), // birthday = 出生年月
	'love_date'=>'2020-01-01', //恋爱开始日期
	"note_ch"=>'', // 金句中文，留空自动获取
	"note_en"=>'' //金句英文，留空自动获取
);
