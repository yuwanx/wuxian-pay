<?php
global $cdnpublic, $conf, $sitename, $ordername, $siteurl, $channel;

// 订单信息
$trade_no = $order['trade_no'];
$money = $order['realmoney'];
$type = $order['type'];

// 支付类型名称和颜色
$typeNames = [
    1 => ['name' => '支付宝', 'color' => '#1677ff', 'bg' => '#e6f4ff'],
    2 => ['name' => '微信支付', 'color' => '#07c160', 'bg' => '#e8f5e9'],
    3 => ['name' => 'QQ支付', 'color' => '#12b7f5', 'bg' => '#e8f4fc'],
];
$typeInfo = $typeNames[$type] ?? ['name' => '微信支付', 'color' => '#07c160', 'bg' => '#e8f5e9'];

// 过期时间计算
$expire_minutes = 15;
$expire_time = strtotime($order['addtime']) + $expire_minutes * 60;
$remain_seconds = max(0, $expire_time - time());
$return_url = $order['return_url'] ?? '/';
$code_url = $channel['appurl'];

// 资源路径
$assets_path = $siteurl . 'assets/pay/mepay/';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= $typeInfo['name'] ?>支付 - <?= htmlspecialchars($sitename) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 400px;
            margin: 0 auto;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: <?= $typeInfo['color'] ?>;
            color: #fff;
            padding: 30px 20px;
            text-align: center;
        }
        .header h1 {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .header p {
            font-size: 14px;
            opacity: 0.9;
        }
        .content {
            padding: 30px 20px;
        }
        .amount-box {
            text-align: center;
            margin-bottom: 30px;
        }
        .amount-label {
            font-size: 14px;
            color: #666;
            margin-bottom: 8px;
        }
        .amount {
            font-size: 42px;
            font-weight: 700;
            color: #333;
        }
        .amount::before {
            content: '¥';
            font-size: 24px;
            margin-right: 4px;
        }
        .qrcode-box {
            text-align: center;
            margin-bottom: 25px;
        }
        .qrcode-box img {
            width: 200px;
            height: 200px;
            border: 2px solid #eee;
            border-radius: 8px;
        }
        .order-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .order-info p {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #666;
            margin-bottom: 8px;
        }
        .order-info p:last-child {
            margin-bottom: 0;
        }
        .order-info span {
            color: #333;
            font-weight: 500;
        }
        .countdown {
            text-align: center;
            padding: 15px;
            background: <?= $typeInfo['bg'] ?>;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .countdown-text {
            font-size: 14px;
            color: <?= $typeInfo['color'] ?>;
        }
        .countdown-time {
            font-size: 24px;
            font-weight: 700;
            color: <?= $typeInfo['color'] ?>;
            margin-top: 5px;
        }
        .tips {
            font-size: 12px;
            color: #999;
            text-align: center;
            line-height: 1.8;
        }
        .copy-btn {
            display: block;
            width: 100%;
            padding: 12px;
            background: <?= $typeInfo['color'] ?>;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            margin-top: 15px;
        }
        .copy-btn:active {
            opacity: 0.8;
        }
        .direct-pay-btn {
            display: block;
            width: 100%;
            padding: 14px;
            background: #07c160;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            margin-bottom: 12px;
            text-align: center;
            text-decoration: none;
            box-shadow: 0 2px 8px rgba(7,193,96,0.3);
        }
        .direct-pay-btn:active {
            opacity: 0.8;
        }
        .direct-pay-btn .icon-wx {
            display: inline-block;
            width: 20px;
            height: 20px;
            background: #fff;
            border-radius: 4px;
            color: #07c160;
            font-size: 14px;
            font-weight: 700;
            text-align: center;
            line-height: 20px;
            margin-right: 6px;
            vertical-align: middle;
        }
        .direct-pay-hint {
            display: block;
            text-align: center;
            font-size: 12px;
            color: #999;
            margin-bottom: 15px;
        }
        .or-divider {
            display: block;
            text-align: center;
            font-size: 12px;
            color: #bbb;
            margin: 10px 0;
            position: relative;
        }
        .or-divider::before,
        .or-divider::after {
            content: '';
            display: inline-block;
            width: 60px;
            height: 1px;
            background: #e0e0e0;
            vertical-align: middle;
            margin: 0 10px;
        }
        .status-checking {
            display: block;
            text-align: center;
            padding: 10px;
            background: #fff3cd;
            border-radius: 8px;
            margin-bottom: 15px;
            color: #856404;
            font-size: 13px;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .checking-dot {
            animation: pulse 1s infinite;
            display: inline-block;
        }

        /* 支付成功弹窗 */
        .success-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        .success-overlay.show {
            display: flex;
        }
        .success-modal {
            background: #fff;
            border-radius: 16px;
            padding: 40px 50px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: zoomIn 0.3s ease;
        }
        .success-modal .icon {
            width: 64px;
            height: 64px;
            background: #4ecca3;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            font-size: 32px;
            color: #fff;
        }
        .success-modal .title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        .success-modal .subtitle {
            font-size: 14px;
            color: #999;
        }
        @keyframes zoomIn {
            from { transform: scale(0.8); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><?= $typeInfo['name'] ?>支付</h1>
            <p>请使用<?= $typeInfo['name'] ?>扫码支付</p>
        </div>

        <div class="content">
            <div class="amount-box">
                <div class="amount-label">支付金额</div>
                <div class="amount"><?= number_format($money, 2) ?></div>
            </div>

            <div class="countdown">
                <div class="countdown-text">支付剩余时间</div>
                <div class="countdown-time" id="countdown">--:--</div>
            </div>

            <div class="status-checking" id="statusChecking">
                <span class="checking-dot">●</span> 正在检测支付状态...
            </div>

            <!-- 移动端直接支付按钮 -->
            <a class="direct-pay-btn" id="directPayBtn" href="javascript:;">
                <span class="icon-wx">微</span>
                前往微信支付
            </a>
            <p class="direct-pay-hint" id="directPayHint">未安装微信请使用扫码支付</p>

            <!-- 扫码/直接支付分割线 -->
            <div class="or-divider" id="orDivider">或</div>

            <div class="qrcode-box" id="qrcodeBox">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=<?= urlencode($code_url) ?>" alt="支付二维码">
            </div>

            <div class="order-info">
                <p>订单编号 <span id="tradeNo"><?= $trade_no ?></span></p>
                <p>商品名称 <span><?= htmlspecialchars($ordername) ?></span></p>
                <p>创建时间 <span><?= $order['addtime'] ?></span></p>
            </div>

            <button class="copy-btn" onclick="copyOrderNo()">复制订单号</button>

            <div class="tips">
                <p>1. 请使用<?= $typeInfo['name'] ?>扫描上方二维码完成支付</p>
                <p>2. 支付成功后页面将自动跳转</p>
                <p>3. 请在倒计时结束前完成支付</p>
            </div>
        </div>
    </div>

    <!-- 支付成功弹窗 -->
    <div class="success-overlay" id="successOverlay">
        <div class="success-modal">
            <div class="icon">✓</div>
            <div class="title">支付成功</div>
            <div class="subtitle">正在跳转...</div>
        </div>
    </div>

    <script>
        var remainSeconds = <?= $remain_seconds ?>;
        var tradeNo = '<?= $trade_no ?>';
        var returnUrl = '<?= $return_url ?>';
        var codeUrl = '<?= addslashes($code_url) ?>';

        // 移动端检测
        function isMobile() {
            return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        }

        // 检测是否在微信/企业微信内
        function isWeChat() {
            return /MicroMessenger|WeChat|wxwork/i.test(navigator.userAgent);
        }

        // 直接支付（唤醒微信打开对外收款小程序）
        function directPay() {
            if (isWeChat()) {
                // 已在微信内，直接打开链接（微信会自动跳转到对外收款小程序）
                window.location.href = codeUrl;
                return;
            }

            // 不在微信内：通过 scheme 唤醒微信，让微信打开链接进入小程序
            var wxScheme = 'weixin://';
            
            // 尝试唤醒微信
            var iframe = document.createElement('iframe');
            iframe.style.display = 'none';
            iframe.src = wxScheme;
            document.body.appendChild(iframe);

            // 800ms后直接跳转支付链接（部分浏览器会自动唤起微信）
            setTimeout(function() {
                window.location.href = codeUrl;
            }, 800);
        }

        // 直接支付按钮点击处理
        document.getElementById('directPayBtn').addEventListener('click', directPay);

        // 倒计时
        function updateCountdown() {
            if (remainSeconds <= 0) {
                document.getElementById('countdown').textContent = '已超时';
                document.getElementById('qrcodeBox').innerHTML = '<div style="padding:40px;text-align:center;color:#999;"><p>订单已超时</p><p style="margin-top:10px;font-size:12px;">请重新下单</p></div>';
                return;
            }

            var minutes = Math.floor(remainSeconds / 60);
            var seconds = remainSeconds % 60;
            document.getElementById('countdown').textContent =
                String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
            remainSeconds--;
            setTimeout(updateCountdown, 1000);
        }

        // 复制订单号
        function copyOrderNo() {
            var text = document.getElementById('tradeNo').textContent;
            var textarea = document.createElement('textarea');
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            alert('订单号已复制: ' + text);
        }

        // 检测支付状态
        function checkPayStatus() {
            fetch('<?= $siteurl ?>pay/query/' + tradeNo + '/')
                .then(response => response.json())
                .then(data => {
                    if (data.status == 1) {
                        // 支付成功，显示弹窗
                        document.getElementById('successOverlay').classList.add('show');
                        // 延迟1.5秒后跳转
                        setTimeout(function() {
                            window.location.href = returnUrl || '<?= $siteurl ?>pay/ok/' + tradeNo + '/';
                        }, 1500);
                    }
                })
                .catch(error => {
                    console.log('检测状态失败:', error);
                });
        }

        // 初始化
        updateCountdown();

        // 每3秒检测一次支付状态
        setInterval(checkPayStatus, 3000);
        // 首次检测
        setTimeout(checkPayStatus, 1000);
    </script>
</body>
</html>
