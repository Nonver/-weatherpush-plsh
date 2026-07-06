<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>每日详情 - WeatherPush</title>
    <style>
        :root {
            --primary: #75c473;
            --primary-dark: #5da95b;
            --bg: #f0f5f0;
            --card: #fff;
            --text: #2d3748;
            --text-muted: #718096;
            --border: #e2e8f0;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'PingFang SC', 'Microsoft YaHei', sans-serif;
            background: var(--bg); color: var(--text); min-height: 100vh;
        }
        .header {
            background: linear-gradient(135deg, #75c473, #5da95b, #48a146);
            color: #fff; padding: 32px 24px 28px; text-align: center;
        }
        .header h1 { font-size: 1.5em; }
        .header .sub { font-size: 0.95em; opacity: 0.85; margin-top: 4px; }
        .container { max-width: 680px; margin: -16px auto 40px; padding: 0 16px; }
        .card {
            background: var(--card); border-radius: 16px; padding: 20px;
            margin-bottom: 14px; box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        }
        .card-title {
            font-size: 1.05em; font-weight: 700; margin-bottom: 14px;
            padding-bottom: 10px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 8px;
        }
        .weather-main {
            display: flex; align-items: center; gap: 16px; margin-bottom: 16px;
        }
        .weather-main .temp-big {
            font-size: 3em; font-weight: 800; color: var(--primary); line-height: 1;
        }
        .weather-main .info { font-size: 0.95em; color: var(--text-muted); }
        .weather-days { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 10px; }
        .weather-day {
            background: var(--bg); border-radius: 10px; padding: 12px; text-align: center;
            border: 1px solid var(--border);
        }
        .weather-day .wd { font-size: 0.85em; font-weight: 600; margin-bottom: 4px; }
        .weather-day .ww { font-size: 0.9em; color: var(--text); }
        .weather-day .wt { font-size: 0.8em; color: var(--text-muted); margin-top: 2px; }
        .detail-row {
            display: flex; justify-content: space-between; align-items: center;
            padding: 10px 0; border-bottom: 1px solid var(--border);
        }
        .detail-row:last-child { border-bottom: none; }
        .detail-row .label { font-size: 0.9em; color: var(--text-muted); }
        .detail-row .value { font-size: 0.95em; font-weight: 600; text-align: right; }
        .love-full {
            line-height: 1.8; color: var(--text); font-size: 0.95em;
            padding: 12px; background: #fff0f3; border-radius: 10px; margin-top: 8px;
        }
        .countdown {
            display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 12px;
        }
        .countdown-item {
            background: var(--bg); border-radius: 12px; padding: 16px; text-align: center;
            border: 1px solid var(--border);
        }
        .countdown-item .num { font-size: 2.2em; font-weight: 800; color: var(--primary); }
        .countdown-item .label { font-size: 0.85em; color: var(--text-muted); margin-top: 4px; }
        .countdown-item .date { font-size: 0.78em; color: var(--text-muted); margin-top: 2px; }
        .chp { padding: 14px; background: #f0f7ff; border-radius: 10px; line-height: 1.7; font-size: 0.95em; }

        /* 运势卡片优化 */
        .fortune-summary {
            background: linear-gradient(135deg, #fff0f5 0%, #fff5f7 100%);
            border: 1px solid #ffd6e0;
            border-radius: 14px;
            padding: 18px;
            text-align: center;
            font-size: 1.05em;
            font-weight: 600;
            color: #5a4a4a;
            line-height: 1.7;
            margin-bottom: 14px;
        }
        .fortune-summary::before {
            content: '✨';
            display: block;
            font-size: 1.5em;
            margin-bottom: 8px;
        }
        .love-fortune {
            background: #fff;
            border: 1px solid #ffe4ec;
            border-radius: 14px;
            padding: 16px;
            margin-bottom: 14px;
            box-shadow: 0 2px 8px rgba(255, 182, 193, 0.15);
        }
        .love-header {
            display: flex;
            align-items: baseline;
            gap: 12px;
            margin-bottom: 8px;
        }
        .love-score {
            font-size: 1.5em;
            font-weight: 800;
            color: #e91e63;
        }
        .love-stars {
            color: #ffb300;
            font-size: 1.1em;
            letter-spacing: 2px;
        }
        .love-text {
            color: var(--text);
            font-size: 0.95em;
            line-height: 1.7;
            padding-top: 10px;
            border-top: 1px dashed #ffd6e0;
        }
        .lucky-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 14px;
        }
        .lucky-item {
            background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 8px;
            text-align: center;
        }
        .lucky-icon {
            font-size: 1.4em;
            margin-bottom: 6px;
        }
        .lucky-label {
            display: block;
            font-size: 0.75em;
            color: var(--text-muted);
            margin-bottom: 4px;
        }
        .lucky-value {
            display: block;
            font-size: 1em;
            font-weight: 700;
            color: var(--text);
        }
        .chp-box {
            background: linear-gradient(135deg, #f0f7ff 0%, #e6f0ff 100%);
            border: 1px solid #bfdbfe;
            border-radius: 14px;
            padding: 16px 16px 16px 20px;
            font-size: 0.95em;
            line-height: 1.7;
            color: #334155;
            position: relative;
        }
        .chp-box::before {
            content: '“';
            position: absolute;
            top: 10px;
            left: 14px;
            font-size: 2.2em;
            color: #93c5fd;
            font-family: Georgia, serif;
            line-height: 1;
        }
        .chp-text {
            padding-left: 20px;
            position: relative;
            z-index: 1;
        }

        /* 计时看板优化 */
        .couple-header {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 16px;
            margin-bottom: 20px;
        }
        .couple {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
        }
        .couple-header .avatar {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: linear-gradient(135deg, #75c473, #5da95b);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4em;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(117, 196, 115, 0.25);
        }
        .avatar-name {
            font-size: 0.85em;
            font-weight: 600;
            color: var(--text-muted);
        }
        .couple-header .heart {
            font-size: 1.6em;
            animation: heartbeat 1.2s infinite;
            margin-top: -16px;
        }
        @keyframes heartbeat {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.15); }
        }
        .countdown-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .countdown-item-new {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px;
            border-radius: 14px;
            background: #fff;
            border: 1px solid var(--border);
        }
        .countdown-item-new.love {
            background: linear-gradient(135deg, #fff0f3 0%, #fff5f7 100%);
            border-color: #ffd6e0;
        }
        .countdown-item-new.birthday {
            background: linear-gradient(135deg, #fff8e1 0%, #fffdf5 100%);
            border-color: #fde68a;
        }
        .countdown-icon {
            font-size: 2em;
            flex-shrink: 0;
            width: 40px;
            text-align: center;
        }
        .countdown-main {
            flex: 1;
        }
        .countdown-num {
            font-size: 2.2em;
            font-weight: 800;
            color: var(--primary);
            line-height: 1;
        }
        .countdown-label {
            font-size: 0.9em;
            color: var(--text-muted);
            margin-top: 4px;
        }
        .countdown-date {
            font-size: 0.78em;
            color: var(--text-muted);
            margin-top: 2px;
        }

        @media (max-width: 640px) {
            .couple-header .avatar {
                width: 48px;
                height: 48px;
                font-size: 1.2em;
            }
            .countdown-item-new {
                padding: 14px;
            }
            .countdown-num {
                font-size: 1.9em;
            }
        }

        .footer { text-align: center; padding: 20px; color: var(--text-muted); font-size: 0.85em; }
    </style>
</head>
<body>

<div class="header">
    <h1>今日详情</h1>
    <div class="sub" id="header-date">加载中...</div>
</div>

<div class="container">

    <div id="content">
        <div style="text-align:center;color:var(--text-muted);padding:40px;">⏳ 正在加载数据...</div>
    </div>
</div>

<div class="footer">WeatherPush · 微信每日推送</div>

<script>
(async function() {
    const params = new URLSearchParams(location.search);
    const region = params.get('r') || '南宁';
    const constella = params.get('c') || '';
    const loveDate = params.get('l') || '';
    const birthday = params.get('b') || '';
    const name = params.get('n') || '';
    const lover = params.get('p') || '';
    const seed = params.get('s') || '';

    document.getElementById('header-date').textContent =
        new Date().toLocaleDateString('zh-CN', { year:'numeric', month:'long', day:'numeric', weekday:'long' });

    const t = Date.now();
    const [weather, star, loveTxt, chpTxt] = await Promise.allSettled([
        fetch('api/weather-api.php?city=' + encodeURIComponent(region) + '&type=7&_t=' + t).then(r => r.json()),
        fetch('api/constellation-api.php?astro=' + encodeURIComponent(constella) + (seed ? '&seed=' + encodeURIComponent(seed) : '') + '&_t=' + t).then(r => r.json()),
        fetch('api/love-api.php?_t=' + t).then(r => r.text()),
        fetch('api/chp-api.php?_t=' + t).then(r => r.text()),
    ]);

    const wData = weather.status === 'fulfilled' ? weather.value : null;
    const sData = star.status === 'fulfilled' ? star.value : null;
    const loveQuote = loveTxt.status === 'fulfilled' ? loveTxt.value : '';
    const chpQuote = chpTxt.status === 'fulfilled' ? chpTxt.value : '';

    let html = '';

    // ===== 天气卡片 =====
    if (wData && wData.newslist && wData.newslist.length > 0) {
        const days = wData.newslist;
        const t = days[0];
        const actualRegion = wData.region || region;
        html += `
        <div class="card">
            <div class="card-title">${actualRegion}</div>
            <div class="weather-main">
                <div class="temp-big">${t.real || '--'}°</div>
                <div class="info">
                    <div><strong>${t.weather || '--'}</strong></div>
                    <div>${t.lowest || '?'}° ~ ${t.highest || '?'}°</div>
                    <div>风 ${t.wind || '--'}</div>
                </div>
            </div>
            <div class="weather-days">
                ${days.slice(1,6).map(d => `
                <div class="weather-day">
                    <div class="wd">${d.week || '--'}</div>
                    <div class="ww">${d.weather || '--'}</div>
                    <div class="wt">${d.lowest||'?'}~${d.highest||'?'}°</div>
                </div>`).join('')}
            </div>
        </div>`;
    }

    // ===== 运势卡片（完整展示） =====
    if (sData && sData.newslist && sData.newslist.length >= 9) {
        const s = sData.newslist;
        const loveText = s[1].content || '';
        let loveScore = '', loveStars = '', loveDesc = '';
        const loveMatch = loveText.match(/^(\d+)分\s+([★☆]+)\s+(.*)$/);
        if (loveMatch) {
            loveScore = loveMatch[1] || '';
            loveStars = loveMatch[2] || '';
            loveDesc = loveMatch[3] || '';
        } else {
            loveDesc = loveText;
        }
        html += `
        <div class="card">
            <div class="card-title">${constella} 今日运势</div>
            <div class="fortune-summary">${s[0].content || ''}</div>
            <div class="love-fortune">
                <div class="love-header">
                    <span class="love-score">${loveScore ? loveScore + '分' : '爱情'}</span>
                    <span class="love-stars">${loveStars}</span>
                </div>
                <div class="love-text">${loveDesc || '暂无爱情运势'}</div>
            </div>
            <div class="lucky-grid">
                <div class="lucky-item">
                    <div class="lucky-icon">🎨</div>
                    <span class="lucky-label">幸运色</span>
                    <span class="lucky-value">${s[5].content || '--'}</span>
                </div>
                <div class="lucky-item">
                    <div class="lucky-icon">🔢</div>
                    <span class="lucky-label">幸运数字</span>
                    <span class="lucky-value">${s[6].content || '--'}</span>
                </div>
                <div class="lucky-item">
                    <div class="lucky-icon">♈</div>
                    <span class="lucky-label">贵人星座</span>
                    <span class="lucky-value">${s[7].content || '--'}</span>
                </div>
            </div>
            <div class="chp-box">
                <div class="chp-text">${s[8].content || ''}</div>
            </div>
        </div>`;
    }

    // ===== 计时看板 =====
    let loveDays = '--', bdayDays = '--';
    if (loveDate) {
        loveDays = Math.floor((Date.now() - new Date(loveDate).getTime()) / 86400000);
    }
    if (birthday) {
        const parts = birthday.split('-');
        const now = new Date();
        const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        let next = new Date(now.getFullYear(), parseInt(parts[1])-1, parseInt(parts[2]));
        if (next < today) next.setFullYear(next.getFullYear()+1);
        bdayDays = Math.ceil((next - today) / 86400000);
    }

    const loverName = lover || 'Ta';
    const myAvatar = (name || '我').charAt(0);
    const loverAvatar = loverName.charAt(0);

    html += `
    <div class="card">
        <div class="card-title">⏱️ 计时看板</div>
        <div class="couple-header">
            <div class="couple">
                <div class="avatar">${myAvatar}</div>
                <div class="avatar-name">${name || '我'}</div>
            </div>
            <div class="heart">❤️</div>
            <div class="couple">
                <div class="avatar">${loverAvatar}</div>
                <div class="avatar-name">${loverName}</div>
            </div>
        </div>
        <div class="countdown-list">
            <div class="countdown-item-new love">
                <div class="countdown-icon">❤️</div>
                <div class="countdown-main">
                    <div class="countdown-num">${loveDays}</div>
                    <div class="countdown-label">和 ${loverName} 已经恋爱（天）</div>
                    ${loveDate ? `<div class="countdown-date">${loveDate}</div>` : ''}
                </div>
            </div>
            <div class="countdown-item-new birthday">
                <div class="countdown-icon">🎂</div>
                <div class="countdown-main">
                    <div class="countdown-num">${bdayDays}</div>
                    <div class="countdown-label">距离 ${name || '我'} 生日还有（天）</div>
                    ${birthday ? `<div class="countdown-date">${birthday}</div>` : ''}
                </div>
            </div>
        </div>
    </div>`;

    // ===== 金句 =====
    html += `
    <div class="card">
        <div class="card-title">每日金句 & 彩虹屁</div>
        <div class="chp">${chpQuote || '（未获取到）'}</div>
        ${loveQuote ? `<div class="love-full" style="margin-top:10px;">${loveQuote}</div>` : ''}
    </div>`;

    document.getElementById('content').innerHTML = html;
})();
</script>

</body>
</html>
