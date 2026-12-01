<?php
$is_defend = true;
include("../includes/common.php");

if(isset($_GET['regok'])){
    exit("<script language='javascript'>alert('恭喜你，商户注册成功！');window.location.href='./login.php';</script>");
}

if($islogin2 == 1){
    // 已登录用户直接重定向到用户中心，不弹窗避免循环
    header('Location: ./index.php');
    exit;
}

if($conf['reg_open'] == 0) sysmsg('未开放商户申请');

if(isset($_GET['invite'])){
    $invite_code = trim($_GET['invite']);
    $uid = get_invite_uid($invite_code);
    if($uid && is_numeric($uid)){
        $_SESSION['invite_uid'] = intval($uid);
    }
}

$csrf_token = getCSRFToken();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8" />
    <title>申请商户 | <?php echo $conf['sitename']?></title>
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
        .reg-wrapper {
            display: flex;
            min-height: 100vh;
            width: 100%;
            overflow-x: hidden;
        }
        
        /* 左侧品牌区 */
        .reg-left {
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
        .reg-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .reg-title {
            font-size: 48px;
            font-weight: 700;
            line-height: 1.3;
            margin-bottom: 24px;
            color: var(--text-dark);
        }
        
        .reg-title span {
            color: var(--primary-blue);
        }
        
        .reg-subtitle {
            font-size: 18px;
            line-height: 1.6;
            color: var(--text-gray);
            margin-bottom: 48px;
            max-width: 400px;
        }
        
        .benefit-list {
            list-style: none;
        }
        
        .benefit-list li {
            display: flex;
            align-items: center;
            margin-bottom: 24px;
            font-size: 16px;
            color: var(--text-dark);
        }
        
        .benefit-icon {
            width: 40px;
            height: 40px;
            background: var(--bg-blue-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 16px;
            color: var(--primary-blue);
            font-size: 18px;
            flex-shrink: 0;
        }
        
        .benefit-text h4 {
            font-size: 17px;
            font-weight: 600;
            margin-bottom: 4px;
        }
        
        .benefit-text p {
            font-size: 14px;
            color: var(--text-gray);
            line-height: 1.5;
        }
        
        /* 右侧表单区 */
        .reg-right {
            width: 55%;
            background: var(--bg-white);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px;
            position: relative;
            border-left: 1px solid var(--border-light);
        }
        
        .reg-form-container {
            width: 100%;
            max-width: 480px;
        }
        
        .reg-form-header {
            margin-bottom: 40px;
            text-align: center;
        }
        
        .reg-form-title {
            font-size: 32px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 8px;
        }
        
        .reg-form-subtitle {
            font-size: 16px;
            color: var(--text-gray);
        }
        
        /* 价格提示 */
        .price-tip {
            background: var(--bg-blue-light);
            border-radius: var(--radius-md);
            padding: 16px;
            margin-bottom: 32px;
            text-align: center;
            border: 1px solid rgba(24, 144, 255, 0.2);
        }
        
        .price-tip .price {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-blue);
            margin: 8px 0;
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
        
        .el-input {
            width: 100%;
            height: 48px;
            border-radius: var(--radius-md);
            border: 1px solid var(--border-gray);
            font-size: 15px;
            padding: 0 16px;
            transition: all 0.3s ease;
        }
        
        .el-input:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 2px rgba(24, 144, 255, 0.1);
            outline: none;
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
        
        /* 复选框样式 */
        .checkbox-group {
            margin: 32px 0;
        }
        
        .el-checkbox {
            display: flex;
            align-items: flex-start;
        }
        
        .el-checkbox__input {
            margin-top: 2px;
        }
        
        .el-checkbox__label {
            font-size: 14px;
            color: var(--text-dark);
            line-height: 1.5;
        }
        
        .el-checkbox__label a {
            color: var(--primary-blue);
            text-decoration: none;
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
            margin-bottom: 16px;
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
            margin-top: 32px;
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
            .reg-left {
                padding: 40px;
            }
            
            .reg-right {
                padding: 40px;
            }
            
            .reg-title {
                font-size: 40px;
            }
        }
        
        @media (max-width: 768px) {
            body {
                background: var(--bg-white);
            }
            
            .reg-wrapper {
                flex-direction: column;
                min-height: 100vh;
            }
            
            .reg-left {
                width: 100%;
                padding: 40px 30px;
                border-bottom: 1px solid var(--border-light);
            }
            
            .logo-container {
                margin-bottom: 40px;
            }
            
            .reg-content {
                align-items: center;
                text-align: center;
            }
            
            .reg-title {
                font-size: 36px;
            }
            
            .reg-subtitle {
                font-size: 16px;
            }
            
            .benefit-list li {
                flex-direction: column;
                text-align: center;
            }
            
            .benefit-icon {
                margin-right: 0;
                margin-bottom: 12px;
            }
            
            .reg-right {
                width: 100%;
                padding: 40px 30px;
                border-left: none;
            }
            
            .reg-form-container {
                max-width: 100%;
            }
        }
        
        @media (max-width: 480px) {
            .reg-left, .reg-right {
                padding: 30px 20px;
            }
            
            .reg-form-title {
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
        
        /* 模态框样式 */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 20px;
        }
        
        .modal-content {
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            max-width: 600px;
            width: 100%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: var(--shadow-lg);
        }
        
        .modal-header {
            padding: 24px 32px;
            border-bottom: 1px solid var(--border-light);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .modal-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            color: var(--text-gray);
            cursor: pointer;
            padding: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        .modal-close:hover {
            background: var(--bg-gray);
            color: var(--text-dark);
        }
        
        .modal-body {
            padding: 32px;
            font-size: 15px;
            line-height: 1.6;
            color: var(--text-dark);
        }
        
        .modal-body h4 {
            margin: 20px 0 12px;
            font-size: 16px;
            font-weight: 600;
        }
        
        .modal-body ul {
            padding-left: 20px;
            margin-bottom: 20px;
        }
        
        .modal-body li {
            margin-bottom: 8px;
        }
        
        .modal-footer {
            padding: 20px 32px;
            border-top: 1px solid var(--border-light);
            display: flex;
            justify-content: flex-end;
        }
    </style>
</head>
<body>
<div class="reg-wrapper">
    <!-- 左侧品牌展示区 -->
    <div class="reg-left">
        <div class="logo-container">
            <div class="logo-text"><?php echo $conf['sitename']?></div>
        </div>
        
        <div class="reg-content">
            <h1 class="reg-title">商户<span>注册</span></h1>
            <p class="reg-subtitle">加入我们，开启安全便捷的支付服务之旅</p>
            
            <ul class="benefit-list">
                <li>
                    <div class="benefit-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="benefit-text">
                        <h4>安全保障</h4>
                        <p>银行级安全防护，保障您的资金和数据安全</p>
                    </div>
                </li>
                <li>
                    <div class="benefit-icon">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div class="benefit-text">
                        <h4>极速到账</h4>
                        <p>实时结算，资金快速到账，提升资金周转效率</p>
                    </div>
                </li>
                <li>
                    <div class="benefit-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <div class="benefit-text">
                        <h4>数据统计</h4>
                        <p>完善的数据分析工具，助力业务决策</p>
                    </div>
                </li>
                <li>
                    <div class="benefit-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <div class="benefit-text">
                        <h4>专业客服</h4>
                        <p>7×24小时专业客服团队，随时为您解答疑问</p>
                    </div>
                </li>
            </ul>
        </div>
    </div>
    
    <!-- 右侧注册表单区 -->
    <div class="reg-right">
        <div class="reg-form-container">
            <div class="reg-form-header">
                <h2 class="reg-form-title">商户注册</h2>
                <p class="reg-form-subtitle">请填写以下信息完成商户注册</p>
            </div>
            
            <?php if($conf['reg_pay']): ?>
            <div class="price-tip">
                <div>商户申请费用</div>
                <div class="price">¥ <?php echo $conf['reg_pay_price']?></div>
                <div>支付成功后即可开通商户功能</div>
            </div>
            <?php endif; ?>
            
            <form name="form" class="form-validation">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token?>">
                <input type="hidden" name="verifytype" value="<?php echo $conf['verifytype']?>">
                
                <?php if($conf['verifytype'] == 1): ?>
                <!-- 手机验证 -->
                <div class="form-group">
                    <label class="form-label">手机号码</label>
                    <input type="text" name="phone" placeholder="请输入手机号码（将作为登录账号）" class="el-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">短信验证码</label>
                    <div class="code-input-group">
                        <input type="text" name="code" placeholder="请输入短信验证码" class="el-input code-input" required>
                        <button type="button" class="code-btn" id="sendcode" data-lock="false">获取验证码</button>
                    </div>
                </div>
                <?php else: ?>
                <!-- 邮箱验证 -->
                <div class="form-group">
                    <label class="form-label">邮箱地址</label>
                    <input type="email" name="email" placeholder="请输入邮箱地址（将作为登录账号）" class="el-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">邮箱验证码</label>
                    <div class="code-input-group">
                        <input type="text" name="code" placeholder="请输入邮箱验证码" class="el-input code-input" required>
                        <button type="button" class="code-btn" id="sendcode" data-lock="false">获取验证码</button>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label class="form-label">登录密码</label>
                    <input type="password" name="pwd" placeholder="请输入登录密码" class="el-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">确认密码</label>
                    <input type="password" name="pwd2" placeholder="请再次输入密码" class="el-input" required>
                </div>
                
                <?php if($conf['reg_open'] == 2): ?>
                <div class="form-group">
                    <label class="form-label">邀请码</label>
                    <input type="text" name="invitecode" placeholder="请输入邀请码" class="el-input" required>
                </div>
                <?php endif; ?>
                
                <div class="checkbox-group">
                    <div class="el-checkbox">
                        <input type="checkbox" id="agree" class="el-checkbox__input" checked required>
                        <label for="agree" class="el-checkbox__label">
                            我已阅读并同意 <a href="../agreement.html" target="_blank">《服务协议》</a> 和 <a href="../privacy.html" target="_blank">《隐私政策》</a>
                        </label>
                    </div>
                </div>
                
                <button type="button" id="submit" class="el-button el-button--primary">立即注册</button>
                <a href="login.php" class="el-button el-button--default">返回登录</a>
                
                <div class="page-footer">
                    <p>© 2016~<?php echo date("Y")?> <a href="/"><?php echo $conf['sitename']?></a></p>
                    <p class="mt-2">安全支付，值得信赖</p>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if(!empty($conf['zhuce'])): ?>
<!-- 注册须知模态框 -->
<div class="modal-overlay" id="noticeModal" style="display: flex;">
    <div class="modal-content">
        <div class="modal-header">
            <div class="modal-title">注册须知</div>
            <button class="modal-close" onclick="closeModal()">×</button>
        </div>
        <div class="modal-body">
            <?php echo $conf['zhuce']?>
        </div>
        <div class="modal-footer">
            <button class="el-button el-button--default" onclick="closeModal()">关闭</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="<?php echo $cdnpublic?>jquery/3.4.1/jquery.min.js"></script>
<script src="<?php echo $cdnpublic?>jquery-cookie/1.4.1/jquery.cookie.min.js"></script>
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
var captcha_open = <?php echo $conf['captcha_open_reg']==1?'1':'0'; ?>;

// 关闭模态框
function closeModal() {
    $('#noticeModal').hide();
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
        
        var verifytype = $("input[name='verifytype']").val();
        var sendto;
        if(verifytype == '1'){
            sendto = $("input[name='phone']").val();
        } else {
            sendto = $("input[name='email']").val();
        }
        
        var ii = layer.load(2, {shade:[0.1,'#fff']});
        $.ajax({
            type: "POST",
            url: "ajax.php?act=sendcode",
            data: {sendto: sendto, ...result},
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
    var verifytype = $("input[name='verifytype']").val();
    var sendto;
    
    if(verifytype == '1'){
        sendto = $("input[name='phone']").val();
        if(sendto == ''){
            layer.msg('手机号码不能为空！', {icon: 2});
            return false;
        }
        if(sendto.length != 11 || !/^1[3-9]\d{9}$/.test(sendto)){
            layer.msg('手机号码格式不正确！', {icon: 2});
            return false;
        }
    } else {
        sendto = $("input[name='email']").val();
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
        url: "ajax.php?act=sendcode",
        data: {sendto: sendto},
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
    
    // 提交按钮点击事件
    $("#submit").click(function(){
        if ($(this).attr("data-lock") === "true") return;
        
        var email = $("input[name='email']").val();
        var phone = $("input[name='phone']").val();
        var code = $("input[name='code']").val();
        var pwd = $("input[name='pwd']").val();
        var pwd2 = $("input[name='pwd2']").val();
        var invitecode = $("input[name='invitecode']").val();
        var verifytype = $("input[name='verifytype']").val();
        
        // 表单验证
        if((verifytype == '1' && phone == '') || (verifytype != '1' && email == '') || code == '' || pwd == '' || pwd2 == ''){
            layer.msg('请确保各项不能为空！', {icon: 2});
            return false;
        }
        
        if($("input[name='invitecode']").length > 0 && invitecode == ''){
            layer.msg('邀请码不能为空！', {icon: 2});
            return false;
        }
        
        if(pwd != pwd2){
            layer.msg('两次输入密码不一致！', {icon: 2});
            return false;
        }
        
        if(verifytype == '1'){
            if(phone.length != 11 || !/^1[3-9]\d{9}$/.test(phone)){
                layer.msg('手机号码不正确！', {icon: 2});
                return false;
            }
        } else {
            var reg = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
            if(!reg.test(email)){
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
            url: "ajax.php?act=reg",
            data: {
                email: email,
                phone: phone,
                code: code,
                pwd: pwd,
                invitecode: invitecode,
                csrf_token: csrf_token
            },
            dataType: 'json',
            success: function(data) {
                $("#submit").attr("data-lock", "false");
                $("#submit").prop("disabled", false);
                $("#submit").text("立即注册");
                layer.close(ii);

                if(data.code == 1){
                    layer.msg('恭喜您，商户申请成功！', {icon: 1}, function(){
                        window.location.href = "./login.php";
                    });
                } else if(data.code == 2){
                    // 需要支付
                    var paymsg = '';
                    $.each(data.paytype, function(key, value) {
                        paymsg += '<button class="el-button el-button--default" onclick="window.location.href=\'../submit2.php?typeid='+key+'&trade_no='+data.trade_no+'\'" style="margin-top:10px; width:100%;"><img width="20" src="../assets/icon/'+value.name+'.ico" style="margin-right:8px; vertical-align:middle;">'+value.showname+'</button>';
                    });
                    
                    layer.alert('<div style="text-align:center;"><h3 style="color:var(--primary-blue); margin-bottom:16px;">支付确认</h3><div style="font-size:32px; color:var(--primary-blue); margin:20px 0;">¥ '+data.need+'</div><div style="margin:20px 0;">'+paymsg+'</div><div style="color:var(--text-gray); font-size:14px; margin-top:20px;">支付完成后即可直接登录商户中心</div></div>', {
                        title: '支付确认',
                        skin: 'layui-layer-admin',
                        closeBtn: 0,
                        anim: 2,
                        btn: []
                    });
                } else {
                    layer.msg(data.msg, {icon: 2});
                }
            },
            error: function() {
                $("#submit").attr("data-lock", "false");
                $("#submit").prop("disabled", false);
                $("#submit").text("立即注册");
                layer.close(ii);
                layer.msg('请求失败，请稍后重试', {icon: 2});
            }
        });
    });
    
    <?php if($conf['captcha_open_reg']==1): ?>
    // 初始化验证码
    $.ajax({
        url: "ajax.php?act=captcha&type=reg",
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
    
    // 注册须知模态框显示
    <?php if(!empty($conf['zhuce'])): ?>
    setTimeout(function() {
        $('#noticeModal').show();
    }, 500);
    <?php endif; ?>
});
</script>
</body>
</html>