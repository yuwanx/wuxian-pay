<?php
// 支付宝扫码支付页面
if(!defined('IN_PLUGIN'))exit();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta name="viewport" content="initial-scale=1, maximum-scale=1, user-scalable=no, width=device-width">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<meta http-equiv="Content-Language" content="zh-cn">
<meta name="renderer" content="webkit">
<title>支付宝扫码支付 - <?php echo $sitename?></title>
<style>
    /* 重置基础样式，适配SaaS风格（与微信支付页面统一） */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: "Helvetica Neue", Helvetica, Microsoft YaHei, Arial, sans-serif;
    }
    body {
        background-color: #f5f7fa;
        padding: 30px 0;
        min-height: 100vh;
    }
    /* SaaS核心卡片容器 */
    .saas-pay-container {
        max-width: 480px;
        margin: 0 auto;
        padding: 0 20px;
    }
    .saas-pay-card {
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 2px 16px rgba(0, 0, 0, 0.08);
        overflow: hidden;
        border: none;
    }
    /* 页面头部（支付宝专属蓝色） */
    .saas-pay-header {
        padding: 24px 30px;
        border-bottom: 1px solid #f0f2f5;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .saas-pay-header .ico-alipay {
        width: 24px;
        height: 24px;
        background-color: #1677ff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 16px;
    }
    .saas-pay-header .text {
        font-size: 18px;
        font-weight: 600;
        color: #1f2937;
        margin: 0;
    }
    /* 卡片内容区 */
    .saas-pay-body {
        padding: 30px;
    }
    /* 引导图（微信内提示） */
    .saas-top-guide {
        max-width: 100%;
        margin: 0 auto 16px auto;
        display: none;
        border-radius: 8px;
        overflow: hidden;
    }
    .saas-guide {
        display: none;
        text-align: center;
        margin-bottom: 16px;
    }
    .saas-guide img {
        width: 96%;
        border-radius: 8px;
    }
    /* 支付金额 */
    .saas-amount {
        font-size: 28px;
        font-weight: 700;
        color: #1f2937;
        text-align: center;
        margin-bottom: 24px;
    }
    /* 二维码区域（解决溢出问题，与微信页面统一修复方案） */
    .saas-qr-container {
        display: flex;
        justify-content: center;
        margin-bottom: 24px;
    }
    #qrcode {
        width: 230px;
        height: 230px;
        padding: 16px;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background-color: #ffffff;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    #qrcode img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }
    /* 移动端打开支付宝按钮区域 */
    .saas-open-app {
        display: none;
        margin-bottom: 24px;
        text-align: center;
    }
    .saas-btn-open-app {
        display: block;
        width: 100%;
        padding: 12px 0;
        background-color: #1677ff;
        border: none;
        border-radius: 8px;
        color: #ffffff;
        font-size: 14px;
        font-weight: 500;
        text-align: center;
        text-decoration: none;
        cursor: pointer;
        transition: background-color 0.2s ease-in-out;
        margin-bottom: 16px;
    }
    .saas-btn-open-app:hover {
        background-color: #0958d9;
        color: #ffffff;
        text-decoration: none;
    }
    .saas-btn-check {
        display: block;
        width: 100%;
        padding: 12px 0;
        background-color: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        color: #1f2937;
        font-size: 14px;
        font-weight: 500;
        text-align: center;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.2s ease-in-out;
    }
    .saas-btn-check:hover {
        background-color: #f3f4f6;
        border-color: #b9c2d0;
        color: #1f2937;
        text-decoration: none;
    }
    /* 订单详情（与微信页面统一结构） */
    .saas-order-detail {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        overflow: hidden;
        margin-bottom: 24px;
    }
    .saas-detail-arrow {
        padding: 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background-color: #f9fafb;
        cursor: pointer;
        border-bottom: 1px solid #e5e7eb;
    }
    .saas-detail-arrow .text {
        font-size: 14px;
        font-weight: 500;
        color: #1f2937;
    }
    .saas-detail-arrow .ico-arrow {
        width: 16px;
        height: 16px;
        border-right: 2px solid #9ca3af;
        border-bottom: 2px solid #9ca3af;
        transform: rotate(45deg);
        transition: transform 0.3s ease-in-out;
    }
    .saas-detail-ct {
        padding: 0;
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.5s ease-in-out, padding 0.5s ease-in-out;
    }
    .saas-detail-open .saas-detail-ct {
        padding: 16px;
        max-height: 300px;
    }
    .saas-detail-open .ico-arrow {
        transform: rotate(-135deg) translateY(4px);
    }
    .saas-detail-ct dl {
        display: grid;
        grid-template-columns: 80px 1fr;
        gap: 12px 0;
    }
    .saas-detail-ct dt {
        font-size: 13px;
        color: #6b7280;
        padding: 4px 0;
    }
    .saas-detail-ct dd {
        font-size: 13px;
        color: #1f2937;
        padding: 4px 0;
        margin: 0;
        word-break: break-all;
    }
    /* 支付提示 */
    .saas-pay-tip {
        text-align: center;
        color: #6b7280;
        font-size: 13px;
        line-height: 1.6;
    }
    /* 卡片底部 */
    .saas-pay-footer {
        padding: 20px 30px;
        background-color: #f9fafb;
        border-top: 1px solid #f0f2f5;
        text-align: center;
        font-size: 12px;
        color: #9ca3af;
        line-height: 1.6;
    }
</style>
</head>
<body>
<div class="saas-pay-container">
    <!-- 支付宝支付卡片 -->
    <div class="saas-pay-card">
        <!-- 微信内引导图 -->
        <img src="/assets/img/guide1.png" alt="引导图" class="saas-top-guide">
        <div class="saas-guide"><img src="/assets/img/guide2.png" alt="引导图"></div>
        
        <div class="saas-pay-header">
            <div class="ico-alipay">✓</div>
            <div class="text">支付宝扫码支付</div>
        </div>
        
        <div class="saas-pay-body">
            <!-- 支付金额 -->
            <div class="saas-amount">¥<?php echo $order['realmoney']?></div>
            
            <!-- 二维码区域 -->
            <div class="saas-qr-container">
                <div id="qrcode"></div>
            </div>
            
            <!-- 移动端打开支付宝按钮区域 -->
            <div class="saas-open-app">
                <a class="saas-btn-open-app">打开支付宝APP继续付款</a>
                <a onclick="checkresult()" class="saas-btn-check">我已付款，返回查看订单</a>
            </div>
            
            <!-- 订单详情 -->
            <div class="saas-order-detail" id="orderDetail">
                <div class="saas-detail-arrow">
                    <span class="text">订单详情</span>
                    <i class="ico-arrow"></i>
                </div>
                <div class="saas-detail-ct">
                    <dl>
                        <dt>购买物品</dt>
                        <dd id="productName"><?php echo $order['name']?></dd>
                        <dt>商户订单号</dt>
                        <dd id="billId"><?php echo $order['trade_no']?></dd>
                        <dt>创建时间</dt>
                        <dd id="createTime"><?php echo $order['addtime']?></dd>
                    </dl>
                </div>
            </div>
            
            <!-- 支付提示 -->
            <div class="saas-pay-tip">
                <p>请使用支付宝扫一扫</p>
                <p>扫描二维码完成支付</p>
            </div>
        </div>
        
        <div class="saas-pay-footer">
            <p>手机用户可保存上方二维码到手机中</p>
            <p>在支付宝扫一扫中选择“相册”即可</p>
        </div>
    </div>
</div>

<script src="<?php echo $cdnpublic?>jquery/1.12.4/jquery.min.js"></script>
<script src="<?php echo $cdnpublic?>layer/3.1.1/layer.js"></script>
<script src="<?php echo $cdnpublic?>jquery.qrcode/1.0/jquery.qrcode.min.js"></script>
<script>
    var code_url = '<?php echo $code_url?>';
    var code_type = code_url.indexOf('data:image/')>-1?1:0;
    var url_scheme = ''; // 初始化支付宝scheme链接
    
    if(code_type == 0){
        url_scheme = 'alipays://platformapi/startapp?appId=20000067&url=' + encodeURIComponent(code_url);
        $('#qrcode').qrcode({
            text: code_url,
            // 适配容器内部空间，防止溢出（230 - 16*2 = 198）
            width: 198,
            height: 198,
            foreground: "#000000",
            background: "#ffffff",
            typeNumber: -1
        });
    }else{
        $('#qrcode').html('<img src="'+code_url+'"/>');
    }
    
    // 订单详情折叠/展开（适配新SaaS样式选择器）
    $('#orderDetail .saas-detail-arrow').click(function (event) {
        if ($('#orderDetail').hasClass('saas-detail-open')) {
            $('#orderDetail .saas-detail-ct').css({
                'max-height': 0,
                'padding': 0
            });
            $('#orderDetail').removeClass('saas-detail-open');
        } else {
            $('#orderDetail .saas-detail-ct').css({
                'max-height': 300,
                'padding': '16px'
            });
            $('#orderDetail').addClass('saas-detail-open');
        }
    });
    
    // 自动轮询支付状态
    function loadmsg() {
        $.ajax({
            type: "GET",
            dataType: "json",
            url: "/getshop.php",
            data: {type: "alipay", trade_no: "<?php echo $order['trade_no']?>"},
            success: function (data) {
                if (data.code == 1) {
                    layer.msg('支付成功，正在跳转中...', {icon: 16,shade: 0.1,time: 15000});
                    // 修复原有语法错误：setTimeout需要传入函数
                    setTimeout(function(){
                        window.location.href = data.backurl;
                    }, 1000);
                }else{
                    setTimeout("loadmsg()", 2000);
                }
            },
            error: function () {
                setTimeout("loadmsg()", 2000);
            }
        });
    }
    
    // 手动查询付款结果
    function checkresult() {
        $.ajax({
            type: "GET",
            dataType: "json",
            url: "/getshop.php",
            data: {type: "alipay", trade_no: "<?php echo $order['trade_no']?>"},
            success: function (data) {
                if (data.code == 1) {
                    layer.msg('支付成功，正在跳转中...', {icon: 16,shade: 0.1,time: 15000});
                    // 修复原有语法错误：setTimeout需要传入函数
                    setTimeout(function(){
                        window.location.href = data.backurl;
                    }, 1000);
                }else{
                    layer.msg('您还未完成付款，请继续付款', {shade: 0,time: 1500});
                }
            },
            error: function () {
                layer.msg('服务器错误');
            }
        });
    }
    
    // 移动端判断
    var isMobile = function (){
        var ua = navigator.userAgent;
        var ipad = ua.match(/(iPad).*OS\s([\d_]+)/),
        isIphone =!ipad && ua.match(/(iPhone\sOS)\s([\d_]+)/),
        isAndroid = ua.match(/(Android)\s+([\d.]+)/);
        return isIphone || isAndroid;
    }
    
    // 微信内打开提示
    function wx_open(){
        $(".saas-guide").show();
    }
    
    // 页面加载完成初始化
    window.onload = function(){
        if(isMobile()){
            window.onpopstate=function (e) {
                if(e.state=='forward' || confirm('是否取消支付并返回？')){
                    window.history.back();
                }else{
                    e.preventDefault();
                    window.history.pushState('forward', null, '');
                }
            };
            window.history.pushState('forward', null, '');
        }
        
        if(isMobile() && code_type==0){
            $('.saas-open-app').show();
            if(navigator.userAgent.indexOf('MicroMessenger/')>0){
                $(".saas-top-guide").show();
                $('.saas-btn-open-app').attr('href', 'javascript:wx_open()');
            }else{
                $('.saas-btn-open-app').attr('href', url_scheme);
                if(navigator.userAgent.indexOf('EdgA/')==-1 && $(window).height() > $(window).width()){
                    setTimeout(function(){
                        window.location.href = url_scheme;
                    }, 1000);
                }
            }
        }
        
        $("body").click(function(){
            if (!$(".saas-guide").is(":hidden")) {
                $(".saas-guide").hide();
            }
        });
        
        setTimeout("loadmsg()", 2000);
    }
</script>
</body>
</html>