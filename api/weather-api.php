<?php
/**
 * Weather API — 天气预报接口
 * 
 *   /api/weather?city=武汉&type=7
 * 
 * 参数：
 *   city  - 城市名（中英文均可，如 武汉 / Beijing / 伦敦）
 *   type  - 1=当天（GET模式用）  7=未来7天（POST模式用）
 * 
 * 数据源：wttr.in（免费，无需注册）
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$city = trim($_GET['city'] ?? '');
$type = intval($_GET['type'] ?? 7);

if (empty($city)) {
	echo json_encode(['code' => -1, 'msg' => '缺少 city 参数'], JSON_UNESCAPED_UNICODE);
	exit;
}

// ==================== 获取 wttr.in 数据（带区域降级） ====================
$cityList = get_city_fallbacks($city);
$wttr = null;
$usedCity = $city;
$lastError = '';

foreach ($cityList as $tryCity) {
    $wttrUrl = 'https://wttr.in/' . urlencode($tryCity) . '?format=j1&lang=zh';
    $raw = curl_fetch($wttrUrl);

    if ($raw === false) {
        $lastError = '天气服务请求失败';
        continue;
    }

    $parsed = json_decode($raw, true);
    if ($parsed && !empty($parsed['current_condition'])) {
        $wttr = $parsed;
        $usedCity = $tryCity;
        break;
    }

    $lastError = '未找到该城市天气数据，请检查城市名是否正确';
}

if (!$wttr) {
    echo json_encode(['code' => -1, 'msg' => $lastError], JSON_UNESCAPED_UNICODE);
    exit;
}

// ==================== 解析数据 ====================
$current    = $wttr['current_condition'][0] ?? [];
$forecasts  = $wttr['weather'] ?? [];

if ($type == 1) {
	// ---------- GET 模式：当天天气 ----------
	$today = $forecasts[0] ?? [];
	$hour4 = $today['hourly'][4] ?? ($today['hourly'][0] ?? []);
	$result = array(
		'code' => '0',
		'region' => $usedCity,
		'data' => array(
			'list' => array(array(
				'weather' => map_weather($hour4['weatherDesc'][0]['value'] ?? ''),
				'temp'    => $today['mintempC'] ?? '',
				'high'    => $today['maxtempC'] ?? '',
				'wind'    => map_wind($hour4['winddir16Point'] ?? ''),
			))
		),
	);

} else {
	// ---------- POST 模式：未来7天 ----------
	$newslist = array();
	$dayCount = min(7, count($forecasts));

	for ($i = 0; $i < $dayCount; $i++) {
		$day   = $forecasts[$i];
		$hour4 = $day['hourly'][4] ?? ($day['hourly'][0] ?? []);
		$date  = $day['date'] ?? '';
		$week  = $date ? get_week_cn(date('N', strtotime($date))) : '';

		$newslist[] = array(
			'weather'   => map_weather($hour4['weatherDesc'][0]['value'] ?? ''),
			'lowest'    => $day['mintempC'] ?? '',
			'highest'   => $day['maxtempC'] ?? '',
			'wind'      => map_wind($hour4['winddir16Point'] ?? ''),
			'real'      => $current['temp_C'] ?? '',
			'week'      => $week,
			'windspeed' => $hour4['windspeedKmph'] ?? '',
		);
	}

	$result = array('newslist' => $newslist, 'region' => $usedCity);
}

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK);

// ==================== 工具函数 ====================

/**
 * curl GET 请求
 */
function curl_fetch($url) {
	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_TIMEOUT, 10);
	$res = curl_exec($ch);
	curl_close($ch);
	return $res;
}

/**
 * 天气状况 英文 → 中文
 */
function map_weather($en) {
	$en = strtolower(trim($en));
	$map = array(
		'sunny'          => '晴',
		'clear'          => '晴',
		'partly cloudy'  => '多云',
		'cloudy'         => '阴',
		'overcast'       => '阴',
		'mist'           => '薄雾',
		'fog'            => '雾',
		'freezing fog'   => '冻雾',
		'patchy rain nearby'     => '局部阵雨',
		'patchy rain possible'   => '可能有阵雨',
		'patchy light rain'      => '小阵雨',
		'light rain'     => '小雨',
		'moderate rain'  => '中雨',
		'heavy rain'     => '大雨',
		'torrential rain'=> '暴雨',
		'patchy snow nearby'     => '局部阵雪',
		'patchy snow possible'   => '可能有阵雪',
		'light snow'     => '小雪',
		'moderate snow'  => '中雪',
		'heavy snow'     => '大雪',
		'blizzard'       => '暴风雪',
		'blowing snow'   => '吹雪',
		'light drizzle'  => '毛毛雨',
		'patchy light drizzle'   => '局部毛毛雨',
		'light rain shower'      => '阵雨',
		'moderate or heavy rain shower' => '中到大阵雨',
		'torrential rain shower' => '暴雨',
		'light sleet'    => '雨夹雪',
		'moderate or heavy sleet' => '中到大雨夹雪',
		'light snow showers'     => '小阵雪',
		'moderate or heavy snow showers' => '中到大阵雪',
		'thundery outbreaks nearby' => '附近有雷暴',
		'patchy light rain with thunder' => '小雷阵雨',
		'moderate or heavy rain with thunder' => '大雷阵雨',
	);
	return $map[$en] ?? $en;
}

/**
 * 风向 英文方向 → 中文
 */
function map_wind($dir) {
	$map = array(
		'N' => '北风',   'NNE' => '东北偏北风', 'NE'  => '东北风',
		'ENE'=> '东北偏东风', 'E' => '东风',      'ESE' => '东南偏东风',
		'SE' => '东南风',   'SSE'=> '东南偏南风', 'S'   => '南风',
		'SSW'=> '西南偏南风', 'SW' => '西南风',   'WSW' => '西南偏西风',
		'W'  => '西风',   'WNW'=> '西北偏西风', 'NW'  => '西北风',
		'NNW'=> '西北偏北风',
	);
	return $map[strtoupper($dir)] ?? $dir;
}

/**
 * 数字星期 → 中文（1=周一 ... 7=周日）
 */
function get_week_cn($dayOfWeek) {
	$map = array(1 => '周一', 2 => '周二', 3 => '周三', 4 => '周四', 5 => '周五', 6 => '周六', 7 => '周日');
	return $map[$dayOfWeek] ?? '';
}

/**
 * 获取天气区域降级列表
 * 镇/乡/街道 → 区县 → 城市
 */
function get_city_fallbacks($city) {
	$city = trim($city);
	$fallbacks = array($city);

	// 去掉常见行政后缀（镇、乡、街道、区、县、市）
	$suffixes = array('镇', '乡', '街道', '社区', '村', '区', '县', '市');
	$stripped = $city;
	foreach ($suffixes as $suffix) {
		if (mb_substr($stripped, -mb_strlen($suffix)) === $suffix) {
			$stripped = mb_substr($stripped, 0, -mb_strlen($suffix));
			break;
		}
	}
	if ($stripped !== $city && !empty($stripped)) {
		$fallbacks[] = $stripped;
	}

	// 取前两个汉字（通常是城市/区县名）
	if (mb_strlen($city) > 2) {
		$fallbacks[] = mb_substr($city, 0, 2);
	}

	// 去掉末尾两个字再试一次（如 "东平镇" → "东平"）
	if (mb_strlen($city) > 2) {
		$fallbacks[] = mb_substr($city, 0, mb_strlen($city) - 2);
	}

	return array_values(array_unique($fallbacks));
}

