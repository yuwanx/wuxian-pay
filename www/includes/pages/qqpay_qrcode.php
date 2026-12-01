<?php
// QQ钱包扫码支付页面
if(!defined('IN_PLUGIN'))exit();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta name="viewport" content="initial-scale=1, maximum-scale=1, user-scalable=no, width=device-width">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<meta http-equiv="Content-Language" content="zh-cn">
<meta name="renderer" content="webkit">
<title>QQ钱包扫码支付 - <?php echo $sitename?></title>
<style>
    /* 重置基础样式，与之前页面保持统一SaaS风格 */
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
    /* 页面头部（QQ钱包专属蓝色#12B7F5，突出品牌辨识度） */
    .saas-pay-header {
        padding: 24px 30px;
        border-bottom: 1px solid #f0f2f5;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .saas-pay-header .ico-qq {
        width: 24px;
        height: 24px;
        background-color: #12B7F5;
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
    /* 支付金额 */
    .saas-amount {
        font-size: 28px;
        font-weight: 700;
        color: #1f2937;
        text-align: center;
        margin-bottom: 24px;
    }
    /* 二维码区域（沿用成熟修复方案，防止溢出） */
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
    /* 订单详情（与之前页面统一结构，折叠流畅） */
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
    /* 支付提示（QQ专属扫码说明） */
    .saas-pay-tip {
        text-align: center;
        color: #6b7280;
        font-size: 13px;
        line-height: 1.6;
    }
    /* 卡片底部（QQ钱包专属提示文字） */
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
    <!-- QQ钱包支付卡片 -->
    <div class="saas-pay-card">
        <div class="saas-pay-header">
            <div class="ico-qq">✓</div>
            <div class="text">QQ钱包扫码支付</div>
        </div>
        
        <div class="saas-pay-body">
            <!-- 支付金额 -->
            <div class="saas-amount">¥<?php echo $order['realmoney']?></div>
            
            <!-- 二维码区域 -->
            <div class="saas-qr-container">
                <div id="qrcode"></div>
            </div>
            
            <!-- 订单详情 -->
            <div class="saas-order-detail" id="orderDetail">
                <div class="saas-detail-arrow">
                    <span class="text">订单详情</span>
                    <i class="ico-arrow"></i>
                </div>
                <div class="saas-detail-ct">
                    <dl>
                        <dt>商家</dt>
                        <dd id="storeName"><?php echo $sitename?></dd>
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
                <p>请使用手机QQ扫一扫</p>
                <p>扫描二维码完成支付</p>
            </div>
        </div>
        
        <div class="saas-pay-footer">
            <p>手机用户可保存上方二维码到手机中</p>
            <p>在手机QQ扫一扫中选择“相册”即可</p>
        </div>
    </div>
</div>

<script src="<?php echo $cdnpublic?>jquery/1.12.4/jquery.min.js"></script>
<script src="<?php echo $cdnpublic?>layer/3.1.1/layer.js"></script>
<script src="<?php echo $cdnpublic?>jquery.qrcode/1.0/jquery.qrcode.min.js"></script>
<script>
    var code_url = '<?php echo $code_url?>';
    var code_type = code_url.indexOf('data:image/')>-1?1:0;
    
    if(code_type == 0){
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
    
    // 订单详情折叠/展开（适配新SaaS样式选择器，保持功能不变）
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
            data: {type: "qqpay", trade_no: "<?php echo $order['trade_no']?>"},
            success: function (data) {
                if (data.code == 1) {
                    layer.msg('支付成功，正在跳转中...', {icon: 16,shade: 0.1,time: 15000});
                    // 修复原有语法错误：setTimeout需传入函数，避免执行异常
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
    
    // 页面加载完成初始化（修复原有直接执行问题，与其他页面保持一致延迟执行）
    window.onload = function(){
        setTimeout("loadmsg()", 2000);
    }
</script>
</body>
</html>