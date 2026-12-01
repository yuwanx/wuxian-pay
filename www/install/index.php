<?php
error_reporting(0);
define('SKIP_AUTH_CHECK', true);
ob_start();
date_default_timezone_set("PRC");
header('Content-Type: text/html; charset=UTF-8');

if(file_exists(__DIR__ . '/install.lock')){
    exit('<div style="text-align:center;padding:50px;font-family:Arial,sans-serif;"><h2 style="color:#3b82f6;">无限支付</h2><p style="color:#94a3b8;">系统已安装完成</p><p style="color:#94a3b8;font-size:14px;">如需重新安装，请删除 install/install.lock 文件</p><p style="margin-top:20px;"><a href="../" style="color:#3b82f6;text-decoration:none;font-size:15px;">→ 进入系统首页</a></p></div>');
}

// 即使 install.lock 不存在，但 config.php 已有有效数据库配置，也视为已安装
// 注意：仅在非 AJAX 请求时执行此检查，避免干扰 action=install 等异步请求
$parentConfigFile = __DIR__ . '/../config.php';
if (empty($_GET['action']) && file_exists($parentConfigFile)) {
    $cfgContent = file_get_contents($parentConfigFile);
    if (preg_match("/'user'\s*=>\s*'[^']+'/", $cfgContent) && 
        preg_match("/'dbname'\s*=>\s*'[^']+'/", $cfgContent)) {
        // 已安装但锁文件缺失，尝试重建锁文件
        @file_put_contents(__DIR__ . '/install.lock', 'installed');
        header('Location: ../');
        exit;
    }
}

function random($length, $numeric = 0) {
    $seed = base_convert(md5(microtime().$_SERVER['DOCUMENT_ROOT']), 16, $numeric ? 10 : 35);
    $seed = $numeric ? (str_replace('0', '', $seed).'012340567890') : ($seed.'zZ'.strtoupper($seed));
    $hash = '';
    $max = strlen($seed) - 1;
    for($i = 0; $i < $length; $i++) {
        $hash .= $seed[mt_rand(0, $max)];
    }
    return $hash;
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

if($action == 'check'){
    ob_clean();
    header('Content-Type: application/json');
    $result = ['status' => 'ok', 'checks' => []];
    
    if(version_compare(PHP_VERSION,'7.4.0','>=')){
        $result['checks'][] = ['name' => 'PHP版本 >= 7.4', 'status' => true, 'value' => PHP_VERSION];
    }else{
        $result['checks'][] = ['name' => 'PHP版本 >= 7.4', 'status' => false, 'value' => PHP_VERSION];
        $result['status'] = 'error';
    }
    
    if(class_exists("PDO")){
        $result['checks'][] = ['name' => 'PDO_MYSQL扩展', 'status' => true];
    }else{
        $result['checks'][] = ['name' => 'PDO_MYSQL扩展', 'status' => false];
        $result['status'] = 'error';
    }
    
    if(function_exists('curl_init') && function_exists('curl_exec')){
        $result['checks'][] = ['name' => 'CURL扩展', 'status' => true];
    }else{
        $curl_note = '请检查php.ini是否启用了curl扩展';
        if(!extension_loaded('curl')){
            $curl_note = 'PHP未加载curl扩展，请在php.ini中启用extension=curl';
        }
        $result['checks'][] = ['name' => 'CURL扩展', 'status' => false, 'note' => $curl_note];
        $result['status'] = 'error';
    }
    
    if(is_writable('../config.php')){
        $result['checks'][] = ['name' => '配置文件写入权限', 'status' => true];
    }else{
        $result['checks'][] = ['name' => '配置文件写入权限', 'status' => false];
        $result['status'] = 'error';
    }
    
    $authcodeFile = '../includes/authcode.php';
    if(file_exists($authcodeFile) && is_writable($authcodeFile)){
        $result['checks'][] = ['name' => '授权文件写入权限', 'status' => true];
    }elseif(!file_exists($authcodeFile) && is_writable('../includes')){
        $result['checks'][] = ['name' => '授权文件写入权限', 'status' => true];
    }elseif(!file_exists($authcodeFile) && is_writable('..')){
        $result['checks'][] = ['name' => '授权文件写入权限', 'status' => true];
    }else{
        $result['checks'][] = ['name' => '授权文件写入权限', 'status' => false, 'note' => '请确保includes目录可写'];
    }
    
    echo json_encode($result);
    exit;
}

if($action == 'connect'){
    ob_clean();
    header('Content-Type: application/json');
    $host = $_POST['host'] ?? 'localhost';
    $port = $_POST['port'] ?? '3306';
    $user = $_POST['user'] ?? '';
    $pwd = $_POST['pwd'] ?? '';
    $dbname = $_POST['dbname'] ?? '';
    $dbqz = $_POST['dbqz'] ?? 'pay';
    $authcode = $_POST['authcode'] ?? '';
    
    try{
        $DB = new PDO("mysql:host={$host};port={$port}", $user, $pwd);
        $DB->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $DB->query("SHOW DATABASES LIKE '{$dbname}'");
        if($stmt->rowCount() == 0){
            $DB->exec("CREATE DATABASE `{$dbname}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        }
        
        $config = "<?php
\$dbconfig=array(
    'host' => '{$host}',
    'port' => {$port},
    'user' => '{$user}',
    'pwd' => '{$pwd}',
    'dbname' => '{$dbname}',
    'dbqz' => '{$dbqz}'
);
";
        if(file_put_contents('../config.php', $config)){
            if(!empty($authcode)){
                $includesDir = dirname(__FILE__) . '/../includes';
                if(!is_dir($includesDir)){
                    mkdir($includesDir, 0755, true);
                }
                // 支持多授权码：如果包含 | 分隔符，保存多个
                $authcode = addslashes($authcode);
                $funcContent = file_get_contents($includesDir . '/authcode_functions.php');
                $authcodeFile = "<?php
/**
 * 授权码配置文件
 * 支持多个授权码，用 | 分隔
 * 例如: \$authcode='code1|code2|code3';
 */
\$authcode='{$authcode}';
// 加载授权码辅助函数
include_once __DIR__ . '/authcode_functions.php';
";
                file_put_contents($includesDir . '/authcode.php', $authcodeFile);
            }
            echo json_encode(['status' => 'ok', 'message' => '数据库连接成功']);
        }else{
            echo json_encode(['status' => 'error', 'message' => '配置文件写入失败']);
        }
    }catch(Exception $e){
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

if($action == 'install'){
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    
    set_time_limit(0);
    ignore_user_abort(true);
    
    $configFile = '../config.php';
    if(!file_exists($configFile)){
        echo json_encode(['status' => 'error', 'message' => '配置文件不存在']);
        exit;
    }
    
    include $configFile;
    
    try{
        $DB = new PDO("mysql:host={$dbconfig['host']};dbname={$dbconfig['dbname']};port={$dbconfig['port']}", $dbconfig['user'], $dbconfig['pwd']);
        $DB->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $DB->exec("set names utf8");
        
        $dbqz = $dbconfig['dbqz'];
        
        $tables = $DB->query("SHOW TABLES LIKE '{$dbqz}_%'")->fetchAll(PDO::FETCH_COLUMN);
        foreach($tables as $table){
            $DB->exec("DROP TABLE `{$table}`");
        }
        
        $sqlFile = 'install.sql';
        if(!file_exists($sqlFile)){
            echo json_encode(['status' => 'error', 'message' => 'SQL文件不存在']);
            exit;
        }
        
        $sqlContent = file_get_contents($sqlFile);
        $sqlContent = str_replace('pre_', $dbqz.'_', $sqlContent);
        $sqlContent = preg_replace('/`pay_/i', '`'.$dbqz.'_', $sqlContent);
        
        $mysqli = @new mysqli($dbconfig['host'], $dbconfig['user'], $dbconfig['pwd'], $dbconfig['dbname'], $dbconfig['port']);
        if($mysqli->connect_error){
            throw new Exception('数据库连接失败: ' . $mysqli->connect_error);
        }
        $mysqli->set_charset('utf8');
        
        if($mysqli->multi_query($sqlContent)){
            do{
                if($result = $mysqli->store_result()){
                    $result->free();
                }
            }while($mysqli->more_results() && $mysqli->next_result());
        }
        
        if($mysqli->error){
            throw new Exception('SQL执行错误: ' . $mysqli->error);
        }
        $mysqli->close();
        
        $DB->exec("REPLACE INTO `{$dbqz}_config` VALUES ('syskey', '".random(32)."')");
        $DB->exec("REPLACE INTO `{$dbqz}_config` VALUES ('build', '".date("Y-m-d")."')");
        $DB->exec("REPLACE INTO `{$dbqz}_config` VALUES ('cronkey', '".rand(111111,999999)."')");
        
        $lockOk = file_put_contents(__DIR__ . '/install.lock', 'installed');
        
        $message = '安装完成！';
        if ($lockOk === false) {
            $message = '安装完成！注意：无法创建 install.lock 锁文件，请检查 install 目录写入权限。';
        }
        
        echo json_encode([
            'status' => 'complete',
            'progress' => 100,
            'message' => $message
        ], JSON_UNESCAPED_UNICODE);
        
    }catch(Exception $e){
        echo json_encode([
            'status' => 'error',
            'message' => '安装过程中发生错误: ' . $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

$nginxConfig = file_get_contents('nginx.txt');
$iisConfig = file_get_contents('IIS.txt');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>无限支付 - 安装向导</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .install-container {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(59, 130, 246, 0.1);
            width: 100%;
            max-width: 640px;
            overflow: hidden;
        }
        
        .install-header {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: #fff;
            padding: 32px;
            text-align: center;
        }
        
        .install-header h1 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .install-header p {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .install-body {
            padding: 32px;
        }
        
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 32px;
        }
        
        .step-item {
            display: flex;
            align-items: center;
        }
        
        .step-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #f1f5f9;
            color: #94a3b8;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .step-circle.active {
            background: #3b82f6;
            color: #fff;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2);
        }
        
        .step-circle.done {
            background: #22c55e;
            color: #fff;
        }
        
        .step-line {
            width: 60px;
            height: 3px;
            background: #e2e8f0;
            margin: 0 12px;
            border-radius: 2px;
        }
        
        .step-line.active {
            background: #3b82f6;
        }
        
        .step-text {
            font-size: 12px;
            color: #94a3b8;
            text-align: center;
            margin-top: 8px;
        }
        
        .step-text.active {
            color: #3b82f6;
            font-weight: 500;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            font-size: 14px;
            color: #475569;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .form-input {
            width: 100%;
            height: 44px;
            padding: 0 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            color: #334155;
            transition: all 0.2s;
            background: #fff;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .form-row {
            display: flex;
            gap: 16px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        .btn {
            width: 100%;
            height: 46px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: #fff;
        }
        
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        .btn-primary:disabled {
            background: #cbd5e1;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .check-list {
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
        }
        
        .check-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 18px;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .check-item:last-child {
            border-bottom: none;
        }
        
        .check-name {
            font-size: 14px;
            color: #475569;
        }
        
        .check-status {
            font-size: 12px;
            padding: 5px 12px;
            border-radius: 6px;
            font-weight: 500;
        }
        
        .check-status.success {
            background: #dcfce7;
            color: #16a34a;
        }
        
        .check-status.error {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .progress-container {
            text-align: center;
            padding: 40px 0;
        }
        
        .progress-circle {
            width: 160px;
            height: 160px;
            margin: 0 auto 24px;
            position: relative;
        }
        
        .progress-circle svg {
            transform: rotate(-90deg);
        }
        
        .progress-circle .bg {
            fill: none;
            stroke: #e2e8f0;
            stroke-width: 10;
        }
        
        .progress-circle .progress {
            fill: none;
            stroke: url(#progressGradient);
            stroke-width: 10;
            stroke-linecap: round;
            stroke-dasharray: 440;
            stroke-dashoffset: 440;
            transition: stroke-dashoffset 0.3s;
        }
        
        .progress-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 32px;
            font-weight: 600;
            color: #3b82f6;
        }
        
        .progress-message {
            font-size: 14px;
            color: #64748b;
            margin-top: 12px;
        }
        
        .success-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #22c55e 0%, #4ade80 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            box-shadow: 0 4px 16px rgba(34, 197, 94, 0.3);
        }
        
        .success-icon svg {
            width: 40px;
            height: 40px;
            fill: #fff;
        }
        
        .success-title {
            font-size: 22px;
            color: #1e293b;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .success-desc {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 24px;
        }
        
        .info-list {
            text-align: left;
            background: #f8fafc;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 24px;
            border: 1px solid #e2e8f0;
        }
        
        .info-item {
            font-size: 14px;
            color: #475569;
            padding: 10px 0;
            border-bottom: 1px dashed #e2e8f0;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-item strong {
            color: #1e293b;
        }
        
        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        .hidden {
            display: none;
        }
        
        .install-footer {
            text-align: center;
            padding: 20px;
            border-top: 1px solid #f1f5f9;
            color: #94a3b8;
            font-size: 13px;
        }
        
        .loading-spinner {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 2px solid #fff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 0.8s linear infinite;
            margin-right: 8px;
            vertical-align: middle;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .rewrite-section {
            margin-bottom: 24px;
        }
        
        .rewrite-title {
            font-size: 15px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .rewrite-title .badge {
            background: #dbeafe;
            color: #3b82f6;
            padding: 3px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .rewrite-code {
            background: #1e293b;
            color: #e2e8f0;
            padding: 16px;
            border-radius: 10px;
            font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
            font-size: 13px;
            line-height: 1.6;
            overflow-x: auto;
            white-space: pre;
        }
        
        .rewrite-tip {
            background: #fef3c7;
            border: 1px solid #fcd34d;
            border-radius: 10px;
            padding: 14px 18px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #92400e;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        
        .rewrite-tip svg {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
            margin-top: 1px;
        }
        
        .copy-btn {
            background: #3b82f6;
            color: #fff;
            border: none;
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .copy-btn:hover {
            background: #2563eb;
        }
        
        .copy-btn.copied {
            background: #22c55e;
        }
        
        .rewrite-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
    </style>
</head>
<body>
    <div class="install-container">
        <div class="install-header">
            <h1>无限支付</h1>
            <p>专业免签约支付解决方案</p>
        </div>
        
        <div class="install-body">
            <div class="step-indicator">
                <div class="step-item">
                    <div style="text-align:center;">
                        <div class="step-circle active" id="step1-circle">1</div>
                        <div class="step-text active" id="step1-text">环境检测</div>
                    </div>
                </div>
                <div class="step-line" id="line1"></div>
                <div class="step-item">
                    <div style="text-align:center;">
                        <div class="step-circle" id="step2-circle">2</div>
                        <div class="step-text" id="step2-text">数据库配置</div>
                    </div>
                </div>
                <div class="step-line" id="line2"></div>
                <div class="step-item">
                    <div style="text-align:center;">
                        <div class="step-circle" id="step3-circle">3</div>
                        <div class="step-text" id="step3-text">安装数据</div>
                    </div>
                </div>
                <div class="step-line" id="line3"></div>
                <div class="step-item">
                    <div style="text-align:center;">
                        <div class="step-circle" id="step4-circle">4</div>
                        <div class="step-text" id="step4-text">伪静态配置</div>
                    </div>
                </div>
                <div class="step-line" id="line4"></div>
                <div class="step-item">
                    <div style="text-align:center;">
                        <div class="step-circle" id="step5-circle">5</div>
                        <div class="step-text" id="step5-text">安装完成</div>
                    </div>
                </div>
            </div>
            
            <div id="step1" class="step-content">
                <div class="check-list" id="checkList">
                    <div class="check-item">
                        <span class="check-name">正在检测环境...</span>
                        <span class="check-status">检测中</span>
                    </div>
                </div>
                <div style="margin-top:24px;">
                    <button class="btn btn-primary" id="btnNext1" disabled onclick="goStep2()">下一步</button>
                </div>
            </div>
            
            <div id="step2" class="step-content hidden">
                <div id="dbError" class="alert alert-error hidden"></div>
                <form id="dbForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">数据库地址</label>
                            <input type="text" class="form-input" name="host" value="localhost" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">端口</label>
                            <input type="text" class="form-input" name="port" value="3306" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">数据库用户名</label>
                        <input type="text" class="form-input" name="user" placeholder="请输入数据库用户名" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">数据库密码</label>
                        <input type="text" class="form-input" name="pwd" placeholder="请输入数据库密码" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">数据库名称</label>
                        <input type="text" class="form-input" name="dbname" placeholder="请输入数据库名称" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">数据表前缀</label>
                        <input type="text" class="form-input" name="dbqz" value="pay" readonly style="background:#f8fafc;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">系统授权码 <span style="color:#ef4444;">*</span></label>
                        <input type="text" class="form-input" name="authcode" id="authcodeInput" placeholder="请输入系统授权码（多个用 | 分隔）" required>
                        <div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap;" id="authcodeTags"></div>
                        <p style="color:#94a3b8;font-size:12px;margin-top:6px;">支持多个授权码，用英文竖线 | 分隔，或点击下方添加按钮逐个添加</p>
                        <div style="margin-top:8px;display:flex;gap:8px;">
                            <input type="text" id="multiAuthcodeInput" placeholder="输入单个授权码" style="flex:1;height:36px;padding:0 12px;border:2px solid #e2e8f0;border-radius:8px;font-size:13px;">
                            <button type="button" onclick="addAuthcodeTag()" style="height:36px;padding:0 16px;background:#3b82f6;color:#fff;border:none;border-radius:8px;cursor:pointer;font-size:13px;white-space:nowrap;">添加</button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" id="btnNext2">测试连接并保存</button>
                </form>
            </div>
            
            <div id="step3" class="step-content hidden">
                <div class="progress-container">
                    <div class="progress-circle">
                        <svg width="160" height="160">
                            <defs>
                                <linearGradient id="progressGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" style="stop-color:#3b82f6"/>
                                    <stop offset="100%" style="stop-color:#60a5fa"/>
                                </linearGradient>
                            </defs>
                            <circle class="bg" cx="80" cy="80" r="70"></circle>
                            <circle class="progress" id="progressCircle" cx="80" cy="80" r="70"></circle>
                        </svg>
                        <div class="progress-text" id="progressText">0%</div>
                    </div>
                    <div class="progress-message" id="progressMessage">准备安装...</div>
                </div>
            </div>
            
            <div id="step4" class="step-content hidden">
                <div class="rewrite-tip">
                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
                    <div>
                        <strong>重要提示：</strong>请根据您的服务器环境选择对应的伪静态规则进行配置，否则系统将无法正常运行。配置完成后点击下一步继续。
                    </div>
                </div>
                
                <div class="rewrite-section">
                    <div class="rewrite-header">
                        <div class="rewrite-title">
                            Nginx 伪静态规则
                            <span class="badge">推荐</span>
                        </div>
                        <button class="copy-btn" onclick="copyCode('nginx')">复制代码</button>
                    </div>
                    <div class="rewrite-code" id="nginxCode"><?php echo htmlspecialchars($nginxConfig); ?></div>
                </div>
                
                <div class="rewrite-section">
                    <div class="rewrite-header">
                        <div class="rewrite-title">
                            IIS 伪静态规则
                        </div>
                        <button class="copy-btn" onclick="copyCode('iis')">复制代码</button>
                    </div>
                    <div class="rewrite-code" id="iisCode"><?php echo htmlspecialchars($iisConfig); ?></div>
                </div>
                
                <button class="btn btn-primary" onclick="goStep5()">我已配置完成，下一步</button>
            </div>
            
            <div id="step5" class="step-content hidden">
                <div style="text-align:center;">
                    <div class="success-icon">
                        <svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                    </div>
                    <h2 class="success-title">安装成功</h2>
                    <p class="success-desc">无限支付系统已成功安装</p>
                    <div class="info-list">
                        <div class="info-item"><strong>后台地址：</strong><a href="../admin/" target="_blank" style="color:#3b82f6;">/admin/</a></div>
                        <div class="info-item"><strong>管理员账号：</strong>admin</div>
                        <div class="info-item"><strong>管理员密码：</strong>123456</div>
                        <div class="info-item" style="color:#f59e0b;"><strong>重要提示：</strong>请及时修改管理员密码！</div>
                    </div>
                    <a href="../" class="btn btn-primary" style="display:inline-block;width:auto;padding:0 40px;text-decoration:none;line-height:46px;">进入系统首页</a>
                </div>
            </div>
        </div>
        
        <div class="install-footer">
            Powered by 无限支付
        </div>
    </div>
    
    <script>
        function setStep(step) {
            for(let i = 1; i <= 5; i++) {
                document.getElementById('step' + i).classList.add('hidden');
                document.getElementById('step' + i + '-circle').classList.remove('active', 'done');
                document.getElementById('step' + i + '-text').classList.remove('active');
            }
            for(let i = 1; i < step; i++) {
                document.getElementById('step' + i + '-circle').classList.add('done');
                document.getElementById('step' + i + '-circle').innerHTML = '&#10003;';
                if(i < 5) document.getElementById('line' + i).classList.add('active');
            }
            document.getElementById('step' + step).classList.remove('hidden');
            document.getElementById('step' + step + '-circle').classList.add('active');
            document.getElementById('step' + step + '-text').classList.add('active');
        }
        
        function checkEnv() {
            fetch('?action=check')
                .then(r => r.json())
                .then(data => {
                    let html = '';
                    let allPass = true;
                    data.checks.forEach(item => {
                        html += '<div class="check-item">';
                        html += '<span class="check-name">' + item.name + '</span>';
                        if(item.status) {
                            html += '<span class="check-status success">通过</span>';
                        } else {
                            html += '<span class="check-status error">未通过</span>';
                            allPass = false;
                        }
                        html += '</div>';
                    });
                    document.getElementById('checkList').innerHTML = html;
                    if(allPass) {
                        document.getElementById('btnNext1').disabled = false;
                    }
                });
        }
        
        function goStep2() {
            setStep(2);
        }
        
        function goStep5() {
            setStep(5);
        }
        
        document.getElementById('dbForm').addEventListener('submit', function(e) {
            e.preventDefault();
            let btn = document.getElementById('btnNext2');
            let errorDiv = document.getElementById('dbError');
            btn.disabled = true;
            btn.innerHTML = '<span class="loading-spinner"></span>连接中...';
            errorDiv.classList.add('hidden');
            
            let formData = new FormData(this);
            fetch('?action=connect', {method: 'POST', body: formData})
                .then(r => r.json())
                .then(data => {
                    if(data.status === 'ok') {
                        startInstall();
                    } else {
                        errorDiv.textContent = data.message;
                        errorDiv.classList.remove('hidden');
                        btn.disabled = false;
                        btn.textContent = '测试连接并保存';
                    }
                });
        });
        
        function startInstall() {
            setStep(3);
            
            let offset = 440 - (440 * 0.5);
            document.getElementById('progressCircle').style.strokeDashoffset = offset;
            document.getElementById('progressText').textContent = '50%';
            document.getElementById('progressMessage').textContent = '正在安装数据库...';
            
            fetch('?action=install', {method: 'POST'})
                .then(r => r.json())
                .then(data => {
                    if(data.status === 'complete') {
                        let offset = 440 - (440 * 1);
                        document.getElementById('progressCircle').style.strokeDashoffset = offset;
                        document.getElementById('progressText').textContent = '100%';
                        document.getElementById('progressMessage').textContent = '安装完成！';
                        setTimeout(() => setStep(4), 500);
                    } else if(data.status === 'error') {
                        document.getElementById('progressMessage').textContent = '安装失败: ' + data.message;
                        document.getElementById('progressMessage').style.color = '#dc2626';
                    }
                })
                .catch(err => {
                    console.error('Install error:', err);
                    document.getElementById('progressMessage').textContent = '请求失败: ' + err.message;
                    document.getElementById('progressMessage').style.color = '#dc2626';
                });
        }
        
        function addAuthcodeTag() {
            var input = document.getElementById('multiAuthcodeInput');
            var code = input.value.trim();
            if (!code) { alert('请输入授权码'); return; }
            
            var tagContainer = document.getElementById('authcodeTags');
            var existingInput = document.getElementById('authcodeInput');
            
            // 检查是否已存在
            var tags = tagContainer.querySelectorAll('.authcode-tag');
            for (var i = 0; i < tags.length; i++) {
                if (tags[i].getAttribute('data-code') === code) {
                    alert('该授权码已添加');
                    input.value = '';
                    return;
                }
            }
            
            var tag = document.createElement('span');
            tag.className = 'authcode-tag';
            tag.setAttribute('data-code', code);
            tag.style.cssText = 'display:inline-flex;align-items:center;gap:6px;padding:4px 12px;background:#dbeafe;color:#3b82f6;border-radius:6px;font-size:12px;';
            tag.innerHTML = code + '<span onclick="removeAuthcodeTag(this)" style="cursor:pointer;font-weight:bold;margin-left:4px;">&times;</span>';
            tagContainer.appendChild(tag);
            
            // 更新隐藏的input值
            updateAuthcodeInput();
            
            input.value = '';
            input.focus();
        }
        
        function removeAuthcodeTag(el) {
            el.parentElement.remove();
            updateAuthcodeInput();
        }
        
        function updateAuthcodeInput() {
            var tagContainer = document.getElementById('authcodeTags');
            var existingInput = document.getElementById('authcodeInput');
            var tags = tagContainer.querySelectorAll('.authcode-tag');
            var codes = [];
            for (var i = 0; i < tags.length; i++) {
                codes.push(tags[i].getAttribute('data-code'));
            }
            existingInput.value = codes.join('|');
        }
        
        function copyCode(type) {
            let code = type === 'nginx' 
                ? document.getElementById('nginxCode').textContent 
                : document.getElementById('iisCode').textContent;
            
            navigator.clipboard.writeText(code).then(() => {
                let btn = event.target;
                let originalText = btn.textContent;
                btn.textContent = '已复制';
                btn.classList.add('copied');
                setTimeout(() => {
                    btn.textContent = originalText;
                    btn.classList.remove('copied');
                }, 2000);
            });
        }
        
        checkEnv();
    </script>
</body>
</html>
