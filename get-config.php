<?php
/**
 * 向前端暴露 config.php 中的配置（不含密钥则前端无法使用）
 */
require './config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$users = [];
if (!empty($INFOconfig['birthday1'])) {
    $users[] = [
        'name'        => $INFOconfig['birthday1']['name'] ?? '',
        'birthday'    => $INFOconfig['birthday1']['birthday'] ?? '',
        'region'      => $INFOconfig['region'] ?? '',
        'love_date'   => $INFOconfig['love_date'] ?? '',
        'userId'      => $WXconfig['user'][0] ?? '',
        'template_id' => '',
    ];
}
if (!empty($INFOconfig['birthday2'])) {
    $users[] = [
        'name'        => $INFOconfig['birthday2']['name'] ?? '',
        'birthday'    => $INFOconfig['birthday2']['birthday'] ?? '',
        'region'      => $INFOconfig['region'] ?? '',
        'love_date'   => $INFOconfig['love_date'] ?? '',
        'userId'      => $WXconfig['user'][1] ?? ($WXconfig['user'][0] ?? ''),
        'template_id' => '',
    ];
}

echo json_encode([
    'wx' => [
        'app_id'      => $WXconfig['app_id'] ?? '',
        'app_secret'  => $WXconfig['app_secret'] ?? '',
        'template_id' => $WXconfig['template_id'] ?? '',
        'api_base'    => 'http://your-server-ip',
    ],
    'users' => $users,
    'templates' => $templates ?? [],
], JSON_UNESCAPED_UNICODE);
