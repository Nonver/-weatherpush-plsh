<?php
/**
 * WeatherPush - 统一 API 封装
 * 
 * 所有外部数据接口统一通过 https://your-domain.com 调用
 * 微信官方接口（api.weixin.qq.com）保持独立，不在此封装范围内
 * 
 * 如需修改各接口路径，调整下方对应函数中的 $endpoint 即可
 */

define('API_BASE', 'http://your-server-ip');

// ==================== HTTP 请求工具 ====================

/**
 * GET 请求
 * @param string $endpoint  接口路径（如 /api/weather?city=武汉）
 * @return string|false    响应内容
 */
function api_get($endpoint) {
	$url = API_BASE . $endpoint;
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_TIMEOUT, 15);
	$response = curl_exec($ch);
	curl_close($ch);
	return $response;
}

/**
 * POST 请求
 * @param string $endpoint  接口路径
 * @param mixed  $data      请求体
 * @param bool   $asJson    是否 JSON 格式发送
 * @return string|false    响应内容
 */
function api_post($endpoint, $data, $asJson = true) {
	$url = API_BASE . $endpoint;
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_TIMEOUT, 15);
	if ($asJson) {
		$body = is_array($data) ? json_encode($data, JSON_UNESCAPED_UNICODE) : $data;
		curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
	} else {
		$body = $data;
	}
	curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
	$response = curl_exec($ch);
	curl_close($ch);
	return $response;
}

// ==================== 业务接口 ====================

/**
 * 天气 API（带区域降级）
 * 
 * 应返回 JSON，结构参照：
 * POST 模式（type=7）→ { "newslist": [{ "weather":"晴", "lowest":"18", "highest":"28", "wind":"东风", "real":"22", "week":"周一", "windspeed":"3" }, ...] }
 * GET  模式（type=1）→ { "code":"0", "data": { "list": [{ "weather":"晴", "temp":"18", "high":"28", "wind":"东风" }] } }
 * 
 * @param string $city  城市名
 * @param int    $type  1=当天  7=未来7天
 * @return array|null
 */
function api_weather($city, $type = 7) {
	$fallbacks = get_city_fallbacks($city);
	foreach ($fallbacks as $tryCity) {
		$endpoint = '/api/weather-api.php?city=' . urlencode($tryCity) . '&type=' . $type;
		$raw = api_get($endpoint);
		if ($raw) {
			$decoded = json_decode($raw, true);
			if (api_weather_ok($decoded)) {
				return $decoded;
			}
		}
	}
	return null;
}

/**
 * 判断天气接口是否返回有效数据
 */
function api_weather_ok($result) {
	if (!$result) return false;
	if (isset($result['code']) && $result['code'] != '0' && $result['code'] != 0) return false;
	if (!empty($result['newslist']) && count($result['newslist']) > 0) return true;
	if (!empty($result['data']['list']) && count($result['data']['list']) > 0) return true;
	return false;
}

/**
 * 获取天气区域降级列表
 */
function get_city_fallbacks($city) {
	$city = trim($city);
	$fallbacks = array($city);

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

	if (mb_strlen($city) > 2) {
		$fallbacks[] = mb_substr($city, 0, 2);
	}

	if (mb_strlen($city) > 2) {
		$fallbacks[] = mb_substr($city, 0, mb_strlen($city) - 2);
	}

	return array_values(array_unique($fallbacks));
}

/**
 * 星座运势 API
 * 
 * 应返回 JSON，结构参照：
 * { "newslist": [{ "content":"..." }, { "content":"爱情指数" }, ... { "content":"幸运色" }, { "content":"幸运数字" }, { "content":"贵人星座" }, { "content":"彩虹屁" }] }
 * 
 * @param string $astro  星座名（如 白羊座）
 * @return array|null
 */
function api_constellation($astro, $seed = '') {
	$endpoint = '/api/constellation-api.php?astro=' . urlencode($astro);
	if ($seed !== '') {
		$endpoint .= '&seed=' . urlencode($seed);
	}
	$raw = api_get($endpoint);
	return $raw ? json_decode($raw, true) : null;
}

/**
 * 每日金句 / 情话
 * @return string
 */
function api_love() {
	$raw = api_get('/api/love-api.php');
	return $raw ? trim($raw) : '';
}

/**
 * 彩虹屁
 * @return string
 */
function api_chp() {
	$raw = api_get('/api/chp-api.php');
	return $raw ? trim($raw) : '';
}
