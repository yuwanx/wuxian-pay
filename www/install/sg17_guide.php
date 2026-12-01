<?php
error_reporting(0);
date_default_timezone_set("PRC");
header('Content-Type: text/html; charset=UTF-8');

$sg17_installed = function_exists('sg_load');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SG17 PHP 解密扩展 - 安装引导</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'PingFang SC', 'Hiragino Sans GB', 'Microsoft YaHei', 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            color: #303133;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            min-height: 100vh;
        }
        .sg-container {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.1);
            width: 100%;
            max-width: 680px;
            overflow: hidden;
        }
        .sg-header {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: #fff;
            padding: 32px;
            text-align: center;
        }
        .sg-header h1 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 6px;
        }
        .sg-header p {
            font-size: 14px;
            opacity: 0.9;
        }
        .sg-body {
            padding: 32px;
        }
        .sg-status-bar {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px 20px;
            border-radius: 10px;
            margin-bottom: 28px;
            font-size: 14px;
        }
        .sg-status-bar.warning {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
        }
        .sg-status-bar.warning .status-icon {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #dc2626;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 700;
            flex-shrink: 0;
        }
        .sg-status-bar.success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #16a34a;
        }
        .sg-status-bar.success .status-icon {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #16a34a;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 700;
            flex-shrink: 0;
        }
        .sg-status-bar .status-text { flex: 1; }
        .sg-status-bar .status-text .title {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 2px;
        }
        .sg-status-bar .status-text .desc { font-size: 13px; opacity: 0.85; }
        .sg-section-title {
            font-size: 17px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #3b82f6;
            display: inline-block;
        }
        .sg-step {
            display: flex;
            gap: 16px;
            padding: 18px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .sg-step:last-child { border-bottom: none; }
        .sg-step-number {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #eff6ff;
            color: #3b82f6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            font-weight: 600;
            flex-shrink: 0;
            border: 2px solid #bfdbfe;
        }
        .sg-step-content { flex: 1; padding-top: 4px; }
        .sg-step-content h3 {
            font-size: 15px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 6px;
        }
        .sg-step-content p {
            font-size: 14px;
            color: #64748b;
            line-height: 1.7;
        }
        .sg-step-content .sg-tag {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 4px;
            font-size: 12px;
            background: #eff6ff;
            color: #3b82f6;
            border: 1px solid #bfdbfe;
            font-weight: 500;
        }
        .sg-actions {
            display: flex;
            gap: 14px;
            justify-content: center;
            margin-top: 28px;
        }
        .sg-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 32px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.25s;
            text-decoration: none;
            border: none;
            line-height: 1;
        }
        .sg-btn:active { transform: scale(0.97); }
        .sg-btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: #fff;
        }
        .sg-btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(59, 130, 246, 0.35);
        }
        .sg-btn-success {
            background: linear-gradient(135deg, #22c55e 0%, #4ade80 100%);
            color: #fff;
        }
        .sg-btn-success:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(34, 197, 94, 0.35);
        }
        .sg-btn-lg { padding: 14px 48px; font-size: 16px; }
        .sg-success-container { text-align: center; padding: 20px 0; }
        .sg-success-icon {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: linear-gradient(135deg, #22c55e 0%, #4ade80 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 4px 16px rgba(34, 197, 94, 0.3);
        }
        .sg-success-icon svg { width: 36px; height: 36px; fill: #fff; }
        .sg-success-container h2 {
            font-size: 22px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 10px;
        }
        .sg-success-container p {
            font-size: 14px;
            color: #94a3b8;
            margin-bottom: 28px;
            max-width: 420px;
            margin-left: auto;
            margin-right: auto;
        }
        .sg-footer {
            text-align: center;
            padding: 20px;
            border-top: 1px solid #f1f5f9;
            color: #94a3b8;
            font-size: 13px;
        }
        .sg-loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #bfdbfe;
            border-top-color: #3b82f6;
            border-radius: 50%;
            animation: sg-spin 0.7s linear infinite;
        }
        @keyframes sg-spin { to { transform: rotate(360deg); } }
        .sg-checking-bar {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 20px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            color: #3b82f6;
            font-size: 14px;
            margin-bottom: 20px;
        }
        #checkResultCard { margin-top: 24px; }
        @media (max-width: 520px) {
            body { padding: 12px; align-items: flex-start; }
            .sg-body { padding: 20px; }
            .sg-header { padding: 24px; }
            .sg-header h1 { font-size: 20px; }
            .sg-actions { flex-direction: column; align-items: stretch; }
            .sg-btn { justify-content: center; }
        }
    </style>
</head>
<body>

<div class="sg-container">
    <div class="sg-header">
        <h1>SG17 PHP 解密扩展</h1>
        <p>安装 SourceGuardian 17 PHP 解密扩展</p>
    </div>

    <div class="sg-body">
        <?php if ($sg17_installed): ?>
        <div class="sg-success-container">
            <div class="sg-success-icon">
                <svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
            </div>
            <h2>SG17 解密扩展已安装</h2>
            <p>系统已检测到 SourceGuardian 17 解密扩展安装成功，您可以继续系统安装流程。</p>
            <div class="sg-actions">
                <a href="../index.php?skip_sg17=1" class="sg-btn sg-btn-success sg-btn-lg">进入系统安装 &rarr;</a>
            </div>
        </div>
        <?php else: ?>

        <div class="sg-status-bar warning">
            <div class="status-icon">!</div>
            <div class="status-text">
                <div class="title">检测到 SG17 解密扩展未安装</div>
                <div class="desc">系统检测到您的 PHP 环境尚未安装 SourceGuardian 17 (SG17) 解密扩展。该扩展用于加载和解密 SourceGuardian 17 加密的 PHP 文件，需将其安装为 PHP 扩展。</div>
            </div>
        </div>

        <div class="sg-section-title">安装步骤</div>
        <div class="sg-steps">
            <div class="sg-step">
                <div class="sg-step-number">1</div>
                <div class="sg-step-content">
                    <h3>下载扩展文件</h3>
                    <p>访问 SourceGuardian 官网，根据您的 PHP 版本（<?php echo PHP_VERSION; ?>）下载对应的 <span class="sg-tag">ixed</span> 加载器文件。</p>
                    <p style="margin-top:6px;">
                        <a href="https://ge-bai.cn/ixed.8.1.lin" target="_blank" style="color:#3b82f6;text-decoration:none;font-size:13px;">https://ge-bai.cn/ixed.8.1.lin &rarr;</a>
                    </p>
                </div>
            </div>
            <div class="sg-step">
                <div class="sg-step-number">2</div>
                <div class="sg-step-content">
                    <h3>复制到 PHP 扩展目录</h3>
                    <p>将下载的 <span class="sg-tag">ixed.<?php echo PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION; ?>.lin</span>（Linux）或 <span class="sg-tag">ixed.<?php echo PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION; ?>.nts.win</span>（Windows）文件复制到 PHP 的扩展目录 <span class="sg-tag">ext/</span> 中。</p>
                </div>
            </div>
            <div class="sg-step">
                <div class="sg-step-number">3</div>
                <div class="sg-step-content">
                    <h3>配置 php.ini</h3>
                    <p>在 PHP 配置文件 <span class="sg-tag">php.ini</span> 中添加以下配置：</p>
                    <p style="margin-top:6px;">
                        <code style="display:inline-block;background:#1e293b;color:#e2e8f0;padding:10px 16px;border-radius:6px;font-size:13px;font-family:monospace;">
<?php
$ixedName = 'ixed.' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
    echo 'extension=' . $ixedName . '.nts.win';
} else {
    echo 'extension=' . $ixedName . '.lin';
}
?>
                        </code>
                    </p>
                </div>
            </div>
            <div class="sg-step">
                <div class="sg-step-number">4</div>
                <div class="sg-step-content">
                    <h3>重启 Web 服务器</h3>
                    <p>重启 Web 服务器或 PHP 服务（如 Nginx / Apache / PHP-FPM），使扩展配置生效。完成后点击下方按钮检测。</p>
                </div>
            </div>
        </div>

        <div class="sg-actions">
            <a href="javascript:;" class="sg-btn sg-btn-primary sg-btn-lg" onclick="checkSG17()">刷新检测</a>
        </div>
        <div style="text-align:center;margin-top:10px;font-size:13px;color:#94a3b8;">
            安装完成后点击按钮检测扩展状态，检测成功即可进入安装向导
        </div>

        <div id="checkResultCard" style="display:none;">
            <div class="sg-checking-bar" id="checkingBar">
                <span class="sg-loading"></span>
                <span>正在检测扩展状态...</span>
            </div>
            <div id="checkResultContent"></div>
        </div>
        <?php endif; ?>
    </div>

    <div class="sg-footer">无限支付 - SourceGuardian 17 PHP 扩展安装引导</div>
</div>

<script>
function checkSG17() {
    var card = document.getElementById('checkResultCard');
    var bar = document.getElementById('checkingBar');
    var content = document.getElementById('checkResultContent');
    card.style.display = 'block';
    bar.style.display = 'flex';

    var xhr = new XMLHttpRequest();
    xhr.open('GET', 'sg17_check.php?t=' + Date.now(), true);
    xhr.timeout = 10000;
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            bar.style.display = 'none';
            if (xhr.status === 200) {
                try {
                    var res = JSON.parse(xhr.responseText);
                    if (res.installed) {
                        content.innerHTML = '<div class="sg-status-bar success">' +
                            '<div class="status-icon">&#10003;</div>' +
                            '<div class="status-text">' +
                            '<div class="title">SG17 解密扩展已安装</div>' +
                            '<div class="desc">系统已检测到 SourceGuardian 17 解密扩展安装成功，您可以继续系统安装流程。</div>' +
                            '</div></div>' +
                            '<div class="sg-actions">' +
                            '<a href="../index.php?skip_sg17=1" class="sg-btn sg-btn-success sg-btn-lg">进入系统安装 &rarr;</a>' +
                            '</div>';
                    } else {
                        content.innerHTML = '<div class="sg-status-bar warning">' +
                            '<div class="status-icon">!</div>' +
                            '<div class="status-text">' +
                            '<div class="title">未检测到 SG17 解密扩展</div>' +
                            '<div class="desc">请确认是否正确安装并启用了 SourceGuardian 17 PHP 扩展，然后重新检测。</div>' +
                            '</div></div>' +
                            '<div class="sg-actions">' +
                            '<a href="javascript:;" class="sg-btn sg-btn-primary" onclick="checkSG17()">重新检测</a>' +
                            '</div>';
                    }
                } catch(e) {
                    content.innerHTML = '<div class="sg-status-bar warning"><div class="status-icon">!</div><div class="status-text"><div class="title">检测失败</div><div class="desc">请求解析异常，请重试。</div></div></div>';
                }
            } else {
                content.innerHTML = '<div class="sg-status-bar warning"><div class="status-icon">!</div><div class="status-text"><div class="title">检测失败</div><div class="desc">网络请求异常，请检查服务器状态后重试。</div></div></div>';
            }
        }
    };
    xhr.ontimeout = function() {
        bar.style.display = 'none';
        content.innerHTML = '<div class="sg-status-bar warning"><div class="status-icon">!</div><div class="status-text"><div class="title">检测超时</div><div class="desc">请求超时，请检查服务器状态后重试。</div></div></div>';
    };
    xhr.onerror = function() {
        bar.style.display = 'none';
        content.innerHTML = '<div class="sg-status-bar warning"><div class="status-icon">!</div><div class="status-text"><div class="title">检测失败</div><div class="desc">网络请求失败，请检查服务器状态后重试。</div></div></div>';
    };
    xhr.send();
}
</script>
</body>
</html>
