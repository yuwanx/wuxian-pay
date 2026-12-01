<?php
// 微信扫码支付页面
if(!defined('IN_PLUGIN'))exit();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta name="viewport" content="initial-scale=1, maximum-scale=1, user-scalable=no, width=device-width">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<meta http-equiv="Content-Language" content="zh-cn">
<meta name="renderer" content="webkit">
<title>微信扫码支付</title>
<style>
    /* 重置基础样式，适配SaaS风格 */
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
    /* 页面头部 */
    .saas-pay-header {
        padding: 24px 30px;
        border-bottom: 1px solid #f0f2f5;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .saas-pay-header .ico-wechat {
        width: 24px;
        height: 24px;
        background-color: #07c160;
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
    /* 移动端提示 */
    .saas-mobile-tip {
        padding: 12px 16px;
        background-color: #fffbeb;
        border: 1px solid #feecc8;
        border-radius: 8px;
        color: #d4a72c;
        font-size: 13px;
        text-align: center;
        margin-bottom: 16px;
        display: none;
    }
    /* 二维码区域 - 修复核心：调整内部可用空间适配二维码 */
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
        /* 新增：隐藏超出容器的内容，防止二维码溢出 */
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    #qrcode img {
        /* 修复：将固定宽高改为最大宽高，适配容器内部空间，不溢出 */
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }
    /* 移动端复制按钮区域 */
    .saas-mobile-btn {
        display: none;
        margin-bottom: 24px;
    }
    .saas-mobile-btn .saas-copy-tip {
        padding: 14px 16px;
        background-color: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        color: #4b5563;
        font-size: 12px;
        line-height: 1.6;
        margin-bottom: 16px;
        text-align: left;
    }
    .saas-copy-btn {
        display: block;
        width: 100%;
        padding: 12px 0;
        background-color: #3b82f6;
        border: none;
        border-radius: 8px;
        color: #ffffff;
        font-size: 14px;
        font-weight: 500;
        text-align: center;
        text-decoration: none;
        cursor: pointer;
        transition: background-color 0.2s ease-in-out;
    }
    .saas-copy-btn:hover {
        background-color: #2563eb;
        color: #ffffff;
        text-decoration: none;
    }
    /* 订单详情 */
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
    .saas-pay-tip .ico-scan {
        margin-bottom: 8px;
        font-size: 24px;
        color: #9ca3af;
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
    <!-- 微信支付卡片 -->
    <div class="saas-pay-card">
        <div class="saas-pay-header">
            <div class="ico-wechat">✓</div>
            <div class="text">微信扫码支付</div>
        </div>
        <div class="saas-pay-body">
            <!-- 移动端风控提示 -->
            <div class="saas-mobile-tip" style="display: none;">提示：二维码会风控，请复制下方链接支付</div>
            
            <!-- 支付金额 -->
            <div class="saas-amount">¥<?php echo $order['realmoney']?></div>
            
            <!-- 二维码区域 -->
            <div class="saas-qr-container">
                <div id="qrcode"></div>
            </div>
            
            <!-- 移动端复制链接区域 -->
            <div class="saas-mobile-btn" style="display: none;">
                <div class="saas-copy-tip">操作流程：复制链接→打开微信搜索自己微信名→打开聊天对话框→粘贴链接→发送→点击发送出来的蓝色链接→进入付款页面→完成付款</div>
                <a class="saas-copy-btn" id="copy-btn" data-clipboard-text="<?php echo $code_url?>">点我复制链接</a>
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
                <p>请使用微信扫一扫</p>
                <p>扫描二维码完成支付</p>
            </div>
        </div>
        <div class="saas-pay-footer">
            <p>手机用户可保存上方二维码到手机中</p>
            <p>在微信扫一扫中选择“相册”即可</p>
        </div>
    </div>
</div>

<script src="<?php echo $cdnpublic?>jquery/1.12.4/jquery.min.js"></script>
<script src="<?php echo $cdnpublic?>layer/3.1.1/layer.js"></script>
<script src="<?php echo $cdnpublic?>jquery.qrcode/1.0/jquery.qrcode.min.js"></script>
<script src="<?php echo $cdnpublic?>clipboard.js/1.7.1/clipboard.min.js"></script>
<script>
    var clipboard = new Clipboard('#copy-btn');
    clipboard.on('success', function(e) {
        layer.msg('复制成功，请到微信里面粘贴');
    });
    clipboard.on('error', function(e) {
        layer.msg('复制失败');
    });
    var code_url = '<?php echo $code_url?>';
    var code_type = code_url.indexOf('data:image/')>-1?1:0;
    if(code_type == 0){
        $('#qrcode').qrcode({
            text: code_url,
            // 修复：二维码宽高改为容器内部可用空间（230 - 16*2 = 198），不超出padding范围
            width: 198,
            height: 198,
            foreground: "#000000",
            background: "#ffffff",
            typeNumber: -1
        });
    }else{
        $('#qrcode').html('<img src="'+code_url+'"/>');
    }
    // 订单详情折叠/展开（适配新样式选择器）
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
    // 轮询支付状态
    function loadmsg() {
        $.ajax({
            type: "GET",
            dataType: "json",
            url: "/getshop.php",
            data: {type: "wxpay", trade_no: "<?php echo $order['trade_no']?>"},
            success: function (data) {
                if (data.code == 1) {
                    layer.msg('支付成功，正在跳转中...', {icon: 16,shade: 0.1,time: 15000});
                    window.location.href=data.backurl;
                }else{
                    setTimeout("loadmsg()", 2000);
                }
            },
            error: function () {
                setTimeout("loadmsg()", 2000);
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
    // 页面加载完成初始化
    window.onload = function(){
        if(isMobile()){
            $('.saas-mobile-btn').show();
            $('.saas-mobile-tip').show();
        }
        setTimeout("loadmsg()", 2000);
    }
</script>
</body>
</html>