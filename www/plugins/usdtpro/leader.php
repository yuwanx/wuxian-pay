<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>USDT-TRC20 支付</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #0a0e17;
            color: #e1e5eb;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .pay-container {
            width: 100%;
            max-width: 420px;
            padding: 16px;
        }
        .pay-card {
            background: linear-gradient(145deg, #141b2d, #1a2236);
            border: 1px solid rgba(83, 174, 148, 0.15);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5), 0 0 40px rgba(83,174,148,0.05);
        }
        /* 顶部网络标识 */
        .network-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 12px 0 0;
            font-size: 12px;
            color: #6b7a99;
            letter-spacing: 1px;
        }
        .network-dot {
            width: 6px; height: 6px;
            background: #53ae94;
            border-radius: 50%;
            box-shadow: 0 0 6px #53ae94;
            animation: pulse-dot 2s infinite;
        }
        @keyframes pulse-dot {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }
        /* 金额区域 */
        .amount-section {
            text-align: center;
            padding: 24px 24px 16px;
        }
        .usdt-icon {
            width: 56px; height: 56px;
            margin: 0 auto 16px;
            filter: drop-shadow(0 4px 12px rgba(83,174,148,0.3));
        }
        .amount-label {
            font-size: 13px;
            color: #6b7a99;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
        }
        .amount-value {
            font-size: 42px;
            font-weight: 700;
            color: #fff;
            font-family: 'SF Mono', 'Fira Code', monospace;
            line-height: 1.1;
        }
        .amount-value .unit {
            font-size: 18px;
            color: #53ae94;
            font-weight: 500;
            margin-left: 4px;
        }
        .amount-cny {
            font-size: 14px;
            color: #6b7a99;
            margin-top: 8px;
        }
        /* 倒计时 */
        .timer-section {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 24px 20px;
        }
        .timer-bar {
            flex: 1;
            height: 3px;
            background: rgba(83,174,148,0.15);
            border-radius: 2px;
            overflow: hidden;
        }
        .timer-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #53ae94, #6fcfaa);
            border-radius: 2px;
            transition: width 1s linear;
        }
        .timer-text {
            font-size: 13px;
            color: #6b7a99;
            white-space: nowrap;
            min-width: 80px;
            text-align: right;
        }
        .timer-text span {
            color: #53ae94;
            font-weight: 600;
            font-family: 'SF Mono', monospace;
        }
        /* 二维码区域 */
        .qr-section {
            margin: 0 24px 20px;
            padding: 24px;
            background: #fff;
            border-radius: 16px;
            text-align: center;
        }
        .qr-section img {
            width: 180px; height: 180px;
            border-radius: 8px;
        }
        /* 地址区域 */
        .address-section {
            margin: 0 24px 20px;
            padding: 14px 16px;
            background: rgba(83,174,148,0.06);
            border: 1px solid rgba(83,174,148,0.12);
            border-radius: 12px;
        }
        .address-label {
            font-size: 11px;
            color: #6b7a99;
            margin-bottom: 8px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .address-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .address-text {
            flex: 1;
            font-size: 13px;
            color: #c8d0dc;
            font-family: 'SF Mono', 'Fira Code', 'Consolas', monospace;
            word-break: break-all;
            line-height: 1.5;
        }
        .copy-btn {
            flex-shrink: 0;
            padding: 6px 14px;
            background: rgba(83,174,148,0.15);
            border: 1px solid rgba(83,174,148,0.25);
            border-radius: 8px;
            color: #53ae94;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .copy-btn:hover {
            background: rgba(83,174,148,0.25);
        }
        .copy-btn.copied {
            background: #53ae94;
            color: #fff;
            border-color: #53ae94;
        }
        /* 提示信息 */
        .tips-section {
            margin: 0 24px 20px;
            padding: 14px 16px;
            background: rgba(255,171,0,0.06);
            border: 1px solid rgba(255,171,0,0.12);
            border-radius: 12px;
        }
        .tips-title {
            font-size: 12px;
            color: #ffab00;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .tips-list {
            list-style: none;
            font-size: 12px;
            color: #8a94a6;
            line-height: 1.8;
        }
        .tips-list li::before {
            content: '';
            display: inline-block;
            width: 4px; height: 4px;
            background: #ffab00;
            border-radius: 50%;
            margin-right: 8px;
            vertical-align: middle;
        }
        /* 状态指示 */
        .status-section {
            padding: 16px 24px 20px;
            text-align: center;
        }
        .status-waiting {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 13px;
            color: #6b7a99;
        }
        .status-spinner {
            width: 16px; height: 16px;
            border: 2px solid rgba(83,174,148,0.2);
            border-top-color: #53ae94;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        /* 超时样式 */
        .expired .timer-bar-fill {
            background: linear-gradient(90deg, #e74c3c, #ff6b6b);
        }
        .expired .timer-text span {
            color: #e74c3c;
        }
        .expired .amount-value .unit {
            color: #e74c3c;
        }
        /* 移动端适配 */
        @media (max-width: 440px) {
            .pay-container { padding: 8px; }
            .amount-value { font-size: 36px; }
            .qr-section img { width: 160px; height: 160px; }
        }
    </style>
</head>
<body>
    <div class="pay-container">
        <div class="pay-card" id="payCard">
            <div class="network-badge">
                <span class="network-dot"></span>
                TRC-20 NETWORK
            </div>

            <div class="amount-section">
                <svg class="usdt-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2000 2000" width="2000" height="2000">
                    <path d="M1000,0c552.26,0,1000,447.74,1000,1000S1552.24,2000,1000,2000,0,1552.38,0,1000,447.68,0,1000,0" fill="#53ae94"/>
                    <path d="M1123.42,866.76V718H1463.6V491.34H537.28V718H877.5V866.64C601,879.34,393.1,934.1,393.1,999.7s208,120.36,484.4,133.14v476.5h246V1132.8c276-12.74,483.48-67.46,483.48-133s-207.48-120.26-483.48-133m0,225.64v-0.12c-6.94.44-42.6,2.58-122,2.58-63.48,0-108.14-1.8-123.88-2.62v0.2C633.34,1081.66,451,1039.12,451,988.22S633.36,894.84,877.62,884V1050.1c16,1.1,61.76,3.8,124.92,3.8,75.86,0,114-3.16,121-3.8V884c243.8,10.86,425.72,53.44,425.72,104.16s-182,93.32-425.72,104.18" fill="#fff"/>
                </svg>
                <div class="amount-label">支付金额</div>
                <div class="amount-value"><?php echo $usdt;?><span class="unit">USDT</span></div>
                <div class="amount-cny">≈ ¥<?php echo $order['realmoney'];?></div>
            </div>

            <div class="timer-section">
                <div class="timer-bar">
                    <div class="timer-bar-fill" id="timerBar" style="width:100%"></div>
                </div>
                <div class="timer-text">剩余 <span id="timer"><?php echo $rest_time;?></span>s</div>
            </div>

            <div class="qr-section">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=<?php echo urlencode($address);?>" alt="USDT地址二维码"
                     onerror="this.src='https://chart.googleapis.com/chart?cht=qr&chs=300x300&chl=<?php echo urlencode($address);?>'">
            </div>

            <div class="address-section">
                <div class="address-label">收款地址</div>
                <div class="address-row">
                    <div class="address-text" id="addrText"><?php echo $address;?></div>
                    <button class="copy-btn" id="copyBtn" onclick="copyAddress()">复制</button>
                </div>
            </div>

            <div class="tips-section">
                <div class="tips-title">支付须知</div>
                <ul class="tips-list">
                    <li>仅支持 TRC-20 网络转账，请勿向其他网络转账</li>
                    <li>请转入精确金额 <b style="color:#53ae94"><?php echo $usdt;?></b> USDT，否则无法自动到账</li>
                    <li>转账确认需要一定时间，请耐心等待</li>
                </ul>
            </div>

            <div class="status-section">
                <div class="status-waiting">
                    <div class="status-spinner"></div>
                    等待链上确认...
                </div>
            </div>
        </div>
    </div>

    <script src="<?php echo $cdnpublic?>jquery/1.12.4/jquery.min.js"></script>
    <script>
        var restTime = <?php echo $rest_time;?>;
        var totalTime = restTime;

        function copyAddress() {
            var addr = document.getElementById('addrText').innerText;
            var btn = document.getElementById('copyBtn');
            if (navigator.clipboard) {
                navigator.clipboard.writeText(addr).then(function() {
                    btn.textContent = '已复制';
                    btn.classList.add('copied');
                    setTimeout(function() { btn.textContent = '复制'; btn.classList.remove('copied'); }, 2000);
                });
            } else {
                var ta = document.createElement('textarea');
                ta.value = addr;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                btn.textContent = '已复制';
                btn.classList.add('copied');
                setTimeout(function() { btn.textContent = '复制'; btn.classList.remove('copied'); }, 2000);
            }
        }

        function check() {
            $.ajax({
                type: 'GET',
                dataType: 'json',
                url: '/getshop.php',
                data: {trade_no: '<?php echo $trade_no; ?>' },
                success: function (data) {
                    if (data.code == 1) {
                        window.location.href = data.backurl;
                    } else {
                        setTimeout(function () {
                            check();
                        }, 3000);
                    }
                },
                error: function() {
                    setTimeout(function () {
                        check();
                    }, 5000);
                }
            });
        }

        $(function () {
            check();
            setInterval(function () {
                restTime--;
                if (restTime <= 0) {
                    document.getElementById('payCard').classList.add('expired');
                    location.reload();
                    return;
                }
                document.getElementById('timer').textContent = restTime;
                var pct = (restTime / totalTime * 100);
                document.getElementById('timerBar').style.width = pct + '%';
            }, 1000);
        });
    </script>
</body>
</html>
