<?php
include("../includes/common.php");

if($conf['reg_open']==0)sysmsg('未开放商户申请');

$csrf_token = getCSRFToken();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8" />
    <title>找回密码 | <?php echo $conf['sitename']?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1" />
    <!-- Element Plus CSS -->
    <link rel="stylesheet" href="https://unpkg.com/element-plus/dist/index.css" />
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
    a, a:link, a:visited, a:hover, a:active {
    text-decoration: none;
    color: inherit;
    }
    </style>
    <style>
        /* 颜色体系变量 - 与登录页一致 */
        :root {
            --primary-blue: #1890FF;
            --primary-blue-dark: #0050B3;
            --primary-blue-light: #E6F7FF;
            --success-green: #52C41A;
            --warning-orange: #FA8C16;
            --error-red: #FF4D4F;
            --text-dark: #262626;
            --text-gray: #8C8C8C;
            --text-light: #BFBFBF;
            --border-gray: #D9D9D9;
            --border-light: #F0F0F0;
            --bg-white: #FFFFFF;
            --bg-gray: #F5F5F5;
            --bg-blue-light: #E6F7FF;
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.08);
            --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.12);
            --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.16);
            --radius-sm: 4px;
            --radius-md: 6px;
            --radius-lg: 8px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'PingFang SC', 'Hiragino Sans GB', 'Microsoft YaHei', sans-serif;
            background: linear-gradient(135deg, var(--bg-white) 0%, var(--bg-blue-light) 100%);
            min-height: 100vh;
            color: var(--text-dark);
        }
        
        /* 主容器 */
        .findpwd-wrapper {
            display: flex;
            min-height: 100vh;
            width: 100%;
            overflow-x: hidden;
        }
        
        /* 左侧品牌区 */
        .findpwd-left {
            width: 45%;
            background: var(--bg-white);
            display: flex;
            flex-direction: column;
            padding: 60px 80px;
            position: relative;
        }
        
        /* Logo区域 */
        .logo-container {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 80px;
        }
        
        .logo-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-blue-dark) 100%);
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
        }
        
        .logo-text {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        /* 左侧内容 */
        .findpwd-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .findpwd-title {
            font-size: 48px;
            font-weight: 700;
            line-height: 1.3;
            margin-bottom: 24px;
            color: var(--text-dark);
        }
        
        .findpwd-title span {
            color: var(--primary-blue);
        }
        
        .findpwd-subtitle {
            font-size: 18px;
            line-height: 1.6;
            color: var(--text-gray);
            margin-bottom: 48px;
            max-width: 400px;
        }
        
        .step-list {
            list-style: none;
            counter-reset: step-counter;
        }
        
        .step-list li {
            display: flex;
            align-items: flex-start;
            margin-bottom: 32px;
            font-size: 16px;
            color: var(--text-dark);
            position: relative;
            padding-left: 60px;
        }
        
        .step-list li::before {
            counter-increment: step-counter;
            content: counter(step-counter);
            position: absolute;
            left: 0;
            top: 0;
            width: 40px;
            height: 40px;
            background: var(--bg-blue-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: var(--primary-blue);
            font-size: 18px;
            border: 2px solid var(--primary-blue);
        }
        
        .step-text {
            padding-top: 8px;
        }
        
        .step-text h4 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text-dark);
        }
        
        .step-text p {
            font-size: 14px;
            color: var(--text-gray);
            line-height: 1.6;
        }
        
        /* 右侧表单区 */
        .findpwd-right {
            width: 55%;
            background: var(--bg-white);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px;
            position: relative;
            border-left: 1px solid var(--border-light);
        }
        
        .findpwd-form-container {
            width: 100%;
            max-width: 480px;
        }
        
        .findpwd-form-header {
            margin-bottom: 48px;
            text-align: center;
        }
        
        .findpwd-form-title {
            font-size: 32px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 8px;
        }
        
        .findpwd-form-subtitle {
            font-size: 16px;
            color: var(--text-gray);
        }
        
        /* 表单样式 */
        .form-group {
            margin-bottom: 24px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-dark);
        }
        
        /* 下拉选择框样式 */
        .el-select {
            width: 100%;
        }
        
        .el-input, .el-input__inner {
            width: 100%;
            height: 48px;
            border-radius: var(--radius-md);
            border: 1px solid var(--border-gray);
            font-size: 15px;
            padding: 0 16px;
            transition: all 0.3s ease;
        }
        
        .el-input__inner:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 2px rgba(24, 144, 255, 0.1);
        }
        
        /* 验证码输入组 */
        .code-input-group {
            display: flex;
            gap: 12px;
        }
        
        .code-input {
            flex: 1;
        }
        
        .code-btn {
            width: 140px;
            height: 48px;
            border-radius: var(--radius-md);
            background: var(--bg-white);
            border: 1px solid var(--primary-blue);
            color: var(--primary-blue);
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .code-btn:hover:not(:disabled) {
            background: var(--primary-blue);
            color: var(--bg-white);
        }
        
        .code-btn:disabled {
            border-color: var(--border-gray);
            color: var(--text-light);
            cursor: not-allowed;
            background: var(--bg-gray);
        }
        
        /* 按钮样式 */
        .el-button {
            width: 100%;
            height: 48px;
            border-radius: var(--radius-md);
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .el-button--primary {
            background: var(--primary-blue);
            color: var(--bg-white);
        }
        
        .el-button--primary:hover:not(:disabled) {
            background: var(--primary-blue-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .el-button--primary:disabled {
            background: var(--border-gray);
            color: var(--text-light);
            cursor: not-allowed;
        }
        
        .el-button--default {
            background: var(--bg-white);
            color: var(--text-dark);
            border: 1px solid var(--border-gray);
        }
        
        .el-button--default:hover {
            border-color: var(--primary-blue);
            color: var(--primary-blue);
        }
        
        /* 页脚信息 */
        .page-footer {
            margin-top: 48px;
            text-align: center;
            color: var(--text-gray);
            font-size: 14px;
        }
        
        .page-footer a {
            color: var(--text-dark);
            text-decoration: none;
        }
        
        .page-footer a:hover {
            color: var(--primary-blue);
        }
        
        /* 响应式设计 */
        @media (max-width: 1024px) {
            .findpwd-left {
                padding: 40px;
            }
            
            .findpwd-right {
                padding: 40px;
            }
            
            .findpwd-title {
                font-size: 40px;
            }
        }
        
        @media (max-width: 768px) {
            body {
                background: var(--bg-white);
            }
            
            .findpwd-wrapper {
                flex-direction: column;
                min-height: 100vh;
            }
            
            .findpwd-left {
                width: 100%;
                padding: 40px 30px;
                border-bottom: 1px solid var(--border-light);
            }
            
            .logo-container {
                margin-bottom: 40px;
            }
            
            .findpwd-content {
                align-items: center;
                text-align: center;
            }
            
            .findpwd-title {
                font-size: 36px;
            }
            
            .findpwd-subtitle {
                font-size: 16px;
            }
            
            .step-list li {
                padding-left: 0;
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            
            .step-list li::before {
                position: relative;
                margin-bottom: 16px;
                left: auto;
            }
            
            .findpwd-right {
                width: 100%;
                padding: 40px 30px;
                border-left: none;
            }
            
            .findpwd-form-container {
                max-width: 100%;
            }
        }
        
        @media (max-width: 480px) {
            .findpwd-left, .findpwd-right {
                padding: 30px 20px;
            }
            
            .findpwd-form-title {
                font-size: 28px;
            }
            
            .code-input-group {
                flex-direction: column;
            }
            
            .code-btn {
                width: 100%;
            }
        }
        
        /* 辅助类 */
        .text-center { text-align: center; }
        .mb-4 { margin-bottom: 1rem; }
        .mb-6 { margin-bottom: 1.5rem; }
        .mt-2 { margin-top: 0.5rem; }
        .mt-4 { margin-top: 1rem; }
        .mt-6 { margin-top: 1.5rem; }
        .mt-8 { margin-top: 2rem; }
        .hidden { display: none; }
    </style>
</head>
<body>
<div class="findpwd-wrapper">
    <!-- 左侧品牌展示区 -->
    <div class="findpwd-left">
        <div class="logo-container">
            <div class="logo-text"><?php echo $conf['sitename']?></div>
        </div>
        
        <div class="findpwd-content">
            <h1 class="findpwd-title">找回<span>密码</span></h1>
            <p class="findpwd-subtitle">请按照以下步骤重置您的商户密码，保障账户安全</p>
            
            <ol class="step-list">
                <li>
                    <div class="step-text">
                        <h4>选择验证方式</h4>
                        <p>选择通过邮箱或手机号验证您的身份</p>
                    </div>
                </li>
                <li>
                    <div class="step-text">
                        <h4>获取验证码</h4>
                        <p>系统将向您选择的验证方式发送验证码</p>
                    </div>
                </li>
                <li>
                    <div class="step-text">
                        <h4>设置新密码</h4>
                        <p>输入验证码并设置新的登录密码</p>
                    </div>
                </li>
                <li>
                    <div class="step-text">
                        <h4>完成重置</h4>
                        <p>使用新密码重新登录您的商户账户</p>
                    </div>
                </li>
            </ol>
        </div>
    </div>
    
    <!-- 右侧找回密码表单区 -->
    <div class="findpwd-right">
        <div class="findpwd-form-container">
            <div class="findpwd-form-header">
                <h2 class="findpwd-form-title">重置密码</h2>
                <p class="findpwd-form-subtitle">请按照指引完成密码重置</p>
            </div>
            
            <form name="form" class="form-validation">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token?>">
                
                <div class="form-group">
                    <label class="form-label">验证方式</label>
                    <select class="el-input" name="type">
                        <option value="email">使用邮箱找回</option>
                        <option value="phone">使用手机找回</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label" id="account-label">邮箱地址</label>
                    <input type="text" name="account" placeholder="请输入邮箱地址" class="el-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">验证码</label>
                    <div class="code-input-group">
                        <input type="text" name="code" placeholder="请输入验证码" class="el-input code-input" required>
                        <button type="button" class="code-btn" id="sendcode" data-lock="false">获取验证码</button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">新密码</label>
                    <input type="password" name="pwd" placeholder="请输入新密码" class="el-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">确认新密码</label>
                    <input type="password" name="pwd2" placeholder="请再次输入新密码" class="el-input" required>
                </div>
                
                <button type="button" id="submit" class="el-button el-button--primary mb-4">确认提交</button>
                <a href="login.php" class="el-button el-button--default">返回登录</a>
                
                <div class="page-footer mt-8">
                    <p>© 2016~<?php echo date("Y")?> <a href="/"><?php echo $conf['sitename']?></a></p>
                    <p class="mt-2">安全支付，值得信赖</p>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="<?php echo $cdnpublic?>jquery/3.4.1/jquery.min.js"></script>
<script src="<?php echo $cdnpublic?>layer/3.1.1/layer.js"></script>
<script src="<?php echo $cdnpublic?>jsencrypt/3.5.4/jsencrypt.min.js"></script>
<script src="https://static.geetest.com/static/tools/gt.js"></script>
<script>
window.appendChildOrg = Element.prototype.appendChild;
Element.prototype.appendChild = function() {
    if(arguments[0].tagName == 'SCRIPT'){
        arguments[0].setAttribute('referrerpolicy', 'no-referrer');
        if(arguments[0].src && arguments[0].src.indexOf('http://') === 0){
            arguments[0].src = arguments[0].src.replace('http://', 'https://');
        }
    }
    return window.appendChildOrg.apply(this, arguments);
};
</script>
<script src="https://static.geetest.com/v4/gt4.js"></script>
<script>
var captcha_open = <?php echo $conf['captcha_open_login']==1?'1':'0'; ?>;

// 更新输入框占位符和标签
function updateInputPlaceholder() {
    var type = $("select[name='type']").val();
    var input = $("input[name='account']");
    var label = $("#account-label");
    
    if(type == 'email') {
        input.attr('placeholder', '请输入邮箱地址');
        label.text('邮箱地址');
    } else {
        input.attr('placeholder', '请输入手机号码');
        label.text('手机号码');
    }
}

// 验证码倒计时
function invokeSettime(obj){
    var countdown = 60;
    var btn = $(obj);
    
    function settime() {
        if (countdown == 0) {
            btn.attr("data-lock", "false");
            btn.text("获取验证码");
            btn.prop("disabled", false);
            countdown = 60;
            return;
        } else {
            btn.attr("data-lock", "true");
            btn.prop("disabled", true);
            btn.text("(" + countdown + ")秒后重发");
            countdown--;
        }
        setTimeout(settime, 1000);
    }
    
    settime();
}

var handlerEmbed = function (captchaObj) {
    captchaObj.onReady(function () {
        $("#wait").hide();
    }).onSuccess(function () {
        var result = captchaObj.getValidate();
        if (!result) {
            return layer.msg('请完成验证', {icon: 2});
        }
        
        var type = $("select[name='type']").val();
        var sendto = $("input[name='account']").val();
        
        var ii = layer.load(2, {shade:[0.1,'#fff']});
        $.ajax({
            type: "POST",
            url: "ajax.php?act=sendcode2",
            data: {type: type, sendto: sendto, ...result},
            dataType: 'json',
            success: function(data) {
                layer.close(ii);
                if(data.code == 0){
                    invokeSettime("#sendcode");
                    layer.msg('验证码发送成功，请注意查收！', {icon: 1});
                } else {
                    layer.msg(data.msg, {icon: 2});
                    captchaObj.reset();
                }
            },
            error: function() {
                layer.close(ii);
                layer.msg('发送失败，请稍后重试', {icon: 2});
                captchaObj.reset();
            }
        });
    }).onError(function(){
        layer.msg('验证码加载失败，请刷新页面重试', {icon: 2});
    });
    
    window.captchaObjInstance = captchaObj;
};

function sendCodeDirect(){
    var type = $("select[name='type']").val();
    var sendto = $("input[name='account']").val();
    
    if(type == 'phone'){
        if(sendto == ''){
            layer.msg('手机号码不能为空！', {icon: 2});
            return false;
        }
        if(sendto.length != 11 || !/^1[3-9]\d{9}$/.test(sendto)){
            layer.msg('手机号码格式不正确！', {icon: 2});
            return false;
        }
    } else {
        if(sendto == ''){
            layer.msg('邮箱地址不能为空！', {icon: 2});
            return false;
        }
        var reg = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
        if(!reg.test(sendto)){
            layer.msg('邮箱格式不正确！', {icon: 2});
            return false;
        }
    }
    
    var ii = layer.load(2, {shade:[0.1,'#fff']});
    $.ajax({
        type: "POST",
        url: "ajax.php?act=sendcode2",
        data: {type: type, sendto: sendto},
        dataType: 'json',
        success: function(data) {
            layer.close(ii);
            if(data.code == 0){
                invokeSettime("#sendcode");
                layer.msg('验证码发送成功，请注意查收！', {icon: 1});
            } else {
                layer.msg(data.msg, {icon: 2});
            }
        },
        error: function() {
            layer.close(ii);
            layer.msg('发送失败，请稍后重试', {icon: 2});
        }
    });
}

$(document).ready(function(){
    // 发送验证码按钮点击事件
    $('#sendcode').click(function () {
        if ($(this).attr("data-lock") === "true") return;
        
        if(captcha_open == 0){
            sendCodeDirect();
            return;
        }
        
        // 显示验证码
        if(window.captchaObjInstance){
            if(typeof window.captchaObjInstance.showCaptcha === 'function'){
                window.captchaObjInstance.showCaptcha();
            } else {
                window.captchaObjInstance.verify();
            }
        }
    });
    
    // 初始化占位符
    updateInputPlaceholder();
    
    // 监听验证方式变化
    $("select[name='type']").change(function(){
        updateInputPlaceholder();
    });
    
    // 提交按钮点击事件
    $("#submit").click(function(){
        if ($(this).attr("data-lock") === "true") return;
        
        var type = $("select[name='type']").val();
        var account = $("input[name='account']").val();
        var code = $("input[name='code']").val();
        var pwd = $("input[name='pwd']").val();
        var pwd2 = $("input[name='pwd2']").val();
        
        // 表单验证
        if(account == '' || code == '' || pwd == '' || pwd2 == ''){
            layer.msg('请确保各项不能为空！', {icon: 2});
            return false;
        }
        
        if(pwd != pwd2){
            layer.msg('两次输入密码不一致！', {icon: 2});
            return false;
        }
        
        if(type == 'phone'){
            if(account.length != 11 || !/^1[3-9]\d{9}$/.test(account)){
                layer.msg('手机号码不正确！', {icon: 2});
                return false;
            }
        } else {
            var reg = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
            if(!reg.test(account)){
                layer.msg('邮箱格式不正确！', {icon: 2});
                return false;
            }
        }
        var csrf_token = $("input[name='csrf_token']").val();
        var ii = layer.load(2, {shade:[0.1,'#fff']});

        $(this).attr("data-lock", "true");
        $(this).prop("disabled", true);
        $(this).text("处理中...");

        $.ajax({
            type: "POST",
            url: "ajax.php?act=findpwd",
            data: {
                type: type,
                account: account,
                code: code,
                pwd: pwd,
                csrf_token: csrf_token
            },
            dataType: 'json',
            success: function(data) {
                $("#submit").attr("data-lock", "false");
                $("#submit").prop("disabled", false);
                $("#submit").text("确认提交");
                layer.close(ii);

                if(data.code == 1){
                    layer.msg(data.msg, {icon: 1}, function(){
                        window.location.href = "login.php";
                    });
                } else {
                    layer.msg(data.msg, {icon: 2});
                }
            },
            error: function() {
                $("#submit").attr("data-lock", "false");
                $("#submit").prop("disabled", false);
                $("#submit").text("确认提交");
                layer.close(ii);
                layer.msg('请求失败，请稍后重试', {icon: 2});
            }
        });
    });
    
    <?php if($conf['captcha_open_login']==1): ?>
    // 初始化验证码
    $.ajax({
        url: "ajax.php?act=captcha&type=login",
        type: "get",
        cache: false,
        dataType: "json",
        success: function (data) {
            if(data.enabled == 0) return;
            if(data.version == 1){
                initGeetest4({
                    captchaId: data.gt,
                    product: 'bind',
                    protocol: 'https://',
                    riskType: 'slide',
                    hideSuccess: true,
                }, handlerEmbed);
            } else {
                initGeetest({
                    width: '100%',
                    gt: data.gt,
                    challenge: data.challenge,
                    new_captcha: data.new_captcha,
                    product: "bind",
                    offline: !data.success
                }, handlerEmbed);
            }
        },
        error: function() {
            layer.msg('验证码加载失败，请刷新页面', {icon: 2});
        }
    });
    <?php endif; ?>
});
</script>
</body>
</html>