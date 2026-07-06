<?php
/**
 * 微信公众号 PHP 版推送信息（整合多人版）
 * 
 * GET  请求 → 读取 config.php 批量推送给所有 user（用于 cron 定时任务）
 * POST 请求 → 接收前端 JSON，敏感凭证直接用 config.php，前端不再传
 */
require './config.php';
require './api.php';

// 禁止缓存
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// ==================== 判断请求模式 ====================
$isPost = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_REQUEST["json"]));
$constSeed = '';

if ($isPost) {
	// ====== POST 模式：前端推送 ======
	// 敏感凭证直接用 config.php，前端不再传
	$appId     = $WXconfig['app_id'];
	$appSecret = $WXconfig['app_secret'];
	$tplId     = $WXconfig['template_id'];

	$INFO = json_decode(trim($_REQUEST["json"]), true); // 用户信息

	$userRegion  = $INFO[0]['region'] ?? $INFOconfig['region'];
	$userBirth   = $INFO[0]['birthday'] ?? $INFOconfig['birthday1']['birthday'];
	$userName    = $INFO[0]['name'] ?? $INFOconfig['birthday1']['name'];
	$userLover   = $INFO[0]['lover'] ?? '';
	$userLove    = $INFO[1] ?? $INFOconfig['love_date'];
	$userOpenId  = $INFO[4] ?? '';
	$userTplId   = !empty($INFO[5]) ? $INFO[5] : $tplId;

	// 星座运势
	$astro = constellation($userBirth);
	$constSeed = (string)mt_rand(1, 2147483647);
	$constJson = api_constellation($astro, $constSeed) ?: [];

	// 天气（7天）
	$dayJson = api_weather($userRegion, 7) ?: [];
} else {
	// ====== GET 模式：cron 定时批量推送 ======
	$appId     = $WXconfig['app_id'];
	$appSecret = $WXconfig['app_secret'];
	$tplId     = $WXconfig['template_id'];
}

// ==================== 获取 access_token ====================
$url = "https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid=".$appId."&secret=".$appSecret;
$returnJson = json_decode(file_get_contents($url), true);
$token = $returnJson["access_token"] ?? '';

if (!$token) {
	$return = array(
		"code" => $returnJson['errcode'] ?? -1,
		"msg"  => "获取access_token失败，请检查app_id和app_secret是否正确",
	);
	exit(Json($return));
}

// ==================== 农历/节气 ====================
$lunar = new Lunar();
$todayLunar = $lunar->convertSolarToLunar(date('Y'), date('m'), date('d'));
$monthJieQi = $lunar->getJieQi(date('Y'), date('m'), date('d'));

// ==================== 推送消息发送 URL ====================
$sendUrl = "https://api.weixin.qq.com/cgi-bin/message/template/send?access_token=".$token;

// ==================== 构建推送数据 ====================
if ($isPost) {
	// ----- POST 模式：组装一条消息 -----
	$weatherValue   = $dayJson["newslist"][0]["weather"] ?? '';
	$tempValue      = ($dayJson["newslist"][0]["lowest"] ?? '')."~".($dayJson["newslist"][0]["highest"] ?? '');
	$windValue      = $dayJson["newslist"][0]["wind"] ?? '';
	$realValue      = ($dayJson["newslist"][0]["real"] ?? '')."°";
	$todayValue     = ($dayJson["newslist"][0]["week"] ?? '')."-".($dayJson["newslist"][0]["weather"] ?? '');
	$speedValue     = ($dayJson["newslist"][1]["windspeed"] ?? '')."°";
	$speed1Value    = ($dayJson["newslist"][2]["windspeed"] ?? '')."°";

	$constellaValue = constellation($userBirth);
	$loveFull       = $constJson["newslist"][1]["content"] ?? '';
	$loveValue      = mb_strimwidth($loveFull, 0, 100, '', 'UTF-8');
	$love2Value     = mb_substr($loveFull, mb_strlen($loveValue), 60, 'UTF-8');
	$luckyColor     = $constJson["newslist"][5]["content"] ?? '';
	$numbersValue   = $constJson["newslist"][6]["content"] ?? '';
	$consValue      = $constJson["newslist"][7]["content"] ?? '';
	$chpValue       = $constJson["newslist"][8]["content"] ?? '';

	$loveDayValue   = PassTime($userLove);
	$birthdayValue  = XDINGsr($userBirth, $userName);

	$data = array(
		"date"        => array("value" => "今天是".date("Y年m月d日")." 农历".$todayLunar[1].$todayLunar[2]." ".$monthJieQi["name2"]."哦~", "color" => random_color()),
		"region"      => array("value" => $userRegion, "color" => random_color()),
		"today"       => array("value" => $todayValue, "color" => random_color()),
		"real"        => array("value" => $realValue, "color" => random_color()),
		"temp"        => array("value" => $tempValue."℃", "color" => random_color()),
		"wind_dir"    => array("value" => $windValue, "color" => random_color()),
		"speed"       => array("value" => $speedValue, "color" => random_color()),
		"speed1"      => array("value" => $speed1Value, "color" => random_color()),
		"birthday1"   => array("value" => $birthdayValue, "color" => random_color()),
		"loveDay"     => array("value" => $loveDayValue, "color" => random_color()),
		"constella"   => array("value" => $constellaValue, "color" => random_color()),
		"love"        => array("value" => $loveValue, "color" => random_color()),
		"love2"       => array("value" => $love2Value, "color" => random_color()),
		"LuckyColor"  => array("value" => $luckyColor, "color" => random_color()),
		"Numbers"     => array("value" => $numbersValue, "color" => random_color()),
		"constellation" => array("value" => $consValue, "color" => random_color()),
		"chp"         => array("value" => $chpValue, "color" => random_color()),
	);

	// 详情页 URL
	$detailBase = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/detail.php';
	$detailParams = http_build_query(array(
		'r' => $userRegion,
		'c' => $constellaValue,
		'l' => $userLove,
		'b' => $userBirth,
		'n' => $userName,
		'p' => $userLover,
		's' => $constSeed,
	));
	$detailUrl = $detailBase . '?' . $detailParams;

	$posts = array(
		"template_id" => $userTplId,
		"url"         => $detailUrl,
		"topcolor"    => "#FF0000",
		"touser"      => $userOpenId,
		"data"        => $data,
	);
	$postJson = json_encode($posts, JSON_NUMERIC_CHECK | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	$result = json_decode(request($sendUrl, true, 'post', $postJson), true);

	if ($result['errcode'] == '0') {
		$return = array("code" => 0, "msg" => "消息推送成功");
	} else {
		$return = array("code" => $result['errcode'], "msg" => "消息推送失败：".($result['errmsg'] ?? '未知错误'));
	}

} else {
	// ----- GET 模式：读取 config.php 批量推送 -----
	// 天气 API
	$weather = api_weather($INFOconfig['region'], 1) ?: [];

	if (!empty($weather["code"]) && $weather["code"] != "0") {
		$return = array("code" => $weather['code'], "msg" => "[".($weather["msg"]??'未知错误')."]推送消息失败，请检查地区名是否有误！");
		exit(Json($return));
	}

	// 金句
	$love = api_love();
	$sjsj = api_love();
	$chp  = api_chp();

	$data = array(
		"date"      => array("value" => "今天是".date("Y年m月d日")." 农历".$todayLunar[1].$todayLunar[2]." ".$monthJieQi["name2"]."哦~", "color" => random_color()),
		"region"    => array("value" => $INFOconfig['region'], "color" => random_color()),
		"weather"   => array("value" => $weather["data"]["list"][0]["weather"], "color" => random_color()),
		"temp"      => array("value" => $weather["data"]["list"][0]["temp"]."~".$weather["data"]["list"][0]["high"]."℃", "color" => random_color()),
		"wind_dir"  => array("value" => $weather["data"]["list"][0]["wind"], "color" => random_color()),
		"birthday1" => array("value" => XDINGsr($INFOconfig['birthday1']['birthday'], $INFOconfig['birthday1']['name']), "color" => random_color()),
		"birthday2" => array("value" => XDINGsr($INFOconfig['birthday2']['birthday'], $INFOconfig['birthday2']['name']), "color" => random_color()),
		"love_day"  => array("value" => PassTime($INFOconfig['love_date']), "color" => random_color()),
		"chp"       => array("value" => $chp, "color" => random_color()),
		"note_en"   => array("value" => $sjsj, "color" => random_color()),
		"note_ch"   => array("value" => $love, "color" => random_color()),
	);

	$posts = array(
		"template_id" => $tplId,
		"url"         => "https://your-domain.com",
		"topcolor"    => "#FF0000",
		"data"        => $data,
	);

	$userCount = count($WXconfig['user']);
	$successCount = 0;
	for ($i = 0; $i < $userCount; $i++) {
		$posts["touser"] = $WXconfig['user'][$i];
		$postJson = json_encode($posts, JSON_NUMERIC_CHECK | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		$result = json_decode(request($sendUrl, true, 'post', $postJson), true);

		if ($result['errcode'] == '0') {
			$successCount++;
		} else {
			$return = array("code" => $result['errcode'], "msg" => "第".($i+1)."条消息推送失败：".($result['errmsg'] ?? '未知错误'));
			exit(Json($return));
		}
	}
	$return = array("code" => 0, "msg" => "消息推送成功 共".$successCount."/".$userCount."条");
}

// ==================== curl 封装 ====================
function request($url, $https, $method, $data) {
	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	if ($https === true) {
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
	}
	if ($method === 'post') {
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
	}
	$content = curl_exec($ch);
	curl_close($ch);
	return $content;
}

exit(Json($return));
