<?php
/**
 * 星座运势 API
 * 部署到 https://your-domain.com/api/constellation-api.php?astro=白羊座
 * 
 * 每天自动生成不同运势，12星座全部覆盖
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$astro = trim($_GET['astro'] ?? '');

// 星座列表
$signs = array(
	'水瓶座','双鱼座','白羊座','金牛座','双子座',
	'巨蟹座','狮子座','处女座','天秤座','天蝎座',
	'射手座','摩羯座',
);

if (!in_array($astro, $signs)) {
	$astro = $signs[date('n') % 12]; // 无效时按月份兜底
}

// ========== 每日缓存：当天首次随机生成，后续复用 ==========
$cacheDir = __DIR__ . '/cache';
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0755, true);
}
$cacheFile = $cacheDir . '/' . date('Ymd') . '_' . $astro . '.json';

// 有外部 seed 时不走缓存（按传入 seed 重新生成）
if (empty($_GET['seed']) && file_exists($cacheFile)) {
    $cached = file_get_contents($cacheFile);
    if ($cached !== false) {
        echo $cached;
        exit;
    }
}

// 优先使用外部传入的 seed，否则随机生成
$seed = isset($_GET['seed']) ? intval($_GET['seed']) : mt_rand(1, 2147483647);
if ($seed <= 0) {
    $seed = mt_rand(1, 2147483647);
}

// ========== 星座基础数据 ==========
$data = array(
	'水瓶座' => array('colors'=>array('天蓝','银白','薄荷绿','靛蓝','灰绿','冰蓝','浅紫'), 'nums'=>range(1,8), 'match'=>array('双子座','天秤座'), 'element'=>'风象'),
	'双鱼座' => array('colors'=>array('海蓝','粉色','紫色','湖绿','银灰','橘粉','象牙白'), 'nums'=>range(2,9), 'match'=>array('巨蟹座','天蝎座'), 'element'=>'水象'),
	'白羊座' => array('colors'=>array('大红','橙色','金色','玫红','珊瑚色','亮黄','正红'), 'nums'=>range(1,10), 'match'=>array('狮子座','射手座'), 'element'=>'火象'),
	'金牛座' => array('colors'=>array('粉色','浅绿','咖啡色','米色','草绿','杏色','抹茶绿'), 'nums'=>range(3,12), 'match'=>array('处女座','摩羯座'), 'element'=>'土象'),
	'双子座' => array('colors'=>array('明黄','天蓝','浅绿','橙色','银白','薰衣草紫','湖蓝'), 'nums'=>range(1,11), 'match'=>array('天秤座','水瓶座'), 'element'=>'风象'),
	'巨蟹座' => array('colors'=>array('白色','银灰','浅蓝','海蓝','珍珠白','淡粉','浅灰'), 'nums'=>range(1,9), 'match'=>array('天蝎座','双鱼座'), 'element'=>'水象'),
	'狮子座' => array('colors'=>array('金色','橙色','大红','深紫','琥珀色','金黄','亮橙'), 'nums'=>range(3,13), 'match'=>array('白羊座','射手座'), 'element'=>'火象'),
	'处女座' => array('colors'=>array('灰色','米白','浅绿','卡其','灰蓝','薄荷绿','杏色'), 'nums'=>range(2,11), 'match'=>array('金牛座','摩羯座'), 'element'=>'土象'),
	'天秤座' => array('colors'=>array('粉色','浅蓝','淡紫','藕荷','象牙','薰衣草','玫瑰金'), 'nums'=>range(2,10), 'match'=>array('双子座','水瓶座'), 'element'=>'风象'),
	'天蝎座' => array('colors'=>array('深红','暗紫','黑色','酒红','藏蓝','墨绿','深紫'), 'nums'=>range(1,10), 'match'=>array('巨蟹座','双鱼座'), 'element'=>'水象'),
	'射手座' => array('colors'=>array('紫色','橙色','深蓝','宝蓝','紫罗兰','亮橙','暗红'), 'nums'=>range(3,14), 'match'=>array('白羊座','狮子座'), 'element'=>'火象'),
	'摩羯座' => array('colors'=>array('咖啡色','深灰','黑色','墨绿','驼色','藏青','炭灰'), 'nums'=>range(2,13), 'match'=>array('金牛座','处女座'), 'element'=>'土象'),
);

$info = $data[$astro];

// 爱情指数（1-5星）
$loveStars = ($seed % 5) + 1;
$loveScore = ($seed % 41) + 60;

// 综合运势文本
$fortunes = array(
	'今天整体运势不错，适合展开新计划，保持积极心态会带来好运。',
	'运势平稳的一天，适合整理思绪、规划未来，不急不躁方能成事。',
	'精力充沛的好日子，适合社交和表达自我，贵人运势上扬。',
	'可能会遇到一些小波折，但保持耐心就能迎刃而解，下午运势好转。',
	'今天是展现才华的好时机，勇敢表达自己的想法，会得到认可。',
	'适合独处和思考的一天，内心的平静能帮你做出合理判断。',
	'财运不错，但要注意理性消费，投资方面可关注长期项目。',
	'感情运势上升，已有伴侣的会更加甜蜜，单身的可能遇到心动对象。',
	'事业上有新的机会出现，主动出击比等待更有效果。',
	'健康方面需要多加注意，适当运动和充足睡眠是关键。',
	'创意爆棚的一天，无论是工作还是生活都容易有灵感闪现。',
	'人际关系和谐，与朋友同事之间沟通顺畅，适合团队协作。',
	'今天可以尝试一些新鲜事物，走出舒适圈会带来惊喜。',
	'运势较好，过去困扰你的问题今天可能会有新的解决思路。',
	'适合学习和进修的一天，头脑清晰，吸收新知识效率很高。',
);

// 爱情运势文本
$loveTexts = array(
	'爱情运势走高，今天适合和伴侣共度温馨时光，彼此的心会更近。单身的你可能会在社交场合遇到有趣的人。',
	'感情方面需要多一些耐心和包容，不要因为小事产生误会，主动沟通是最好的润滑剂。',
	'今天桃花运不错，已有伴侣的会更加甜蜜默契，单身的要留意身边的人哦。',
	'感情上比较平稳，适合和另一半聊聊未来的规划，加深彼此的了解和信任。',
	'可能会收到来自喜欢的人的消息，保持自然大方的态度就好，不用刻意。',
	'恋人之间的小确幸就在日常细节中，今天不妨给对方一个惊喜。',
	'单身的朋友今天魅力值很高，参加聚会或活动容易成为焦点。',
);

// 事业运势
$careerTexts = array(
	'工作效率较高，适合处理积压的任务，有条不紊地推进项目。',
	'职场人际关系良好，与同事配合默契，团队合作能取得好成果。',
	'可能有新的合作机会出现，保持敏锐的洞察力，不要错过好机会。',
	'今天适合提出自己的想法和建议，领导会认真考虑你的观点。',
	'工作上可能会遇到小挑战，但以你的能力完全可以应对，保持自信。',
);

// 健康运势
$healthTexts = array(
	'身体状况良好，保持规律作息和适度运动，精力充沛一整天。',
	'注意用眼卫生，长时间面对屏幕后适当休息，做做眼保健操。',
	'饮食方面建议清淡一些，多吃蔬果，肠胃会比较舒服。',
	'情绪状态不错，保持积极心态对身心健康都很有益处。',
);

// 财运
$moneyTexts = array(
	'财运平稳，投资理财方面建议保守操作，不宜做大的资金调动。',
	'可能有意外的小收入，但也容易有冲动消费的念头，理性为上。',
	'理财眼光不错，适合做长期投资规划，不宜追求短期暴利。',
	'消费欲望较强的一天，建议先列出需要购买的清单，避免浪费。',
);

// 选取数据
$idx = function($arr) use (&$seed){ $seed+=7; return $arr[abs($seed)%count($arr)]; };

$luckyColor = $info['colors'][abs($seed++) % count($info['colors'])];
$luckyNum   = $info['nums'][abs($seed++) % count($info['nums'])];
$matchSign  = $info['match'][abs($seed++) % count($info['match'])];

// 彩虹屁
$chpList = array(
	'今天也是被' . $astro . '的你颜值撑起的一天呢！💫',
	'你今天的魅力值已经拉满，小心电力过载喔～⚡',
	'今天的你，连头发丝都在发光，这就是' . $astro . '的实力吗！✨',
	'你一笑，全世界都亮了，别问为什么，因为你是' . $astro . '！🌟',
	'今天的你简直绝了，好看到犯规，帅到没朋友！💎',
);

// ========== 组装响应 ==========
$newslist = array(
	array('content' => $idx($fortunes)),          // 0: 综合运势
	array('content' => $loveScore.'分 '.str_repeat('★',$loveStars).str_repeat('☆',5-$loveStars).' '.$idx($loveTexts)), // 1: 爱情
	array('content' => $idx($careerTexts)),        // 2: 事业
	array('content' => $idx($healthTexts)),        // 3: 健康
	array('content' => $idx($moneyTexts)),         // 4: 财运
	array('content' => $luckyColor),               // 5: 幸运色
	array('content' => (string)$luckyNum),         // 6: 幸运数字
	array('content' => $matchSign),                // 7: 贵人星座
	array('content' => $idx($chpList)),            // 8: 彩虹屁
);

$response = json_encode(array('newslist' => $newslist), JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK);

// 无外部 seed 时，缓存今天的结果（当天复用）
if (empty($_GET['seed'])) {
    file_put_contents($cacheFile, $response);
}

echo $response;
