<?php
// 支付成功页面

if(!defined('IN_PLUGIN'))exit();
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="initial-scale=1, maximum-scale=1, user-scalable=no, width=device-width">
	<title>支付结果</title>
	<style>
	*{margin:0;padding:0;box-sizing:border-box}
	body{background:#f5f7fa;font-family:"Helvetica Neue",Helvetica,"PingFang SC","Microsoft YaHei",Arial,sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center}
	.container{width:100%;max-width:400px;padding:20px}
	.msg-box{background:#fff;border-radius:12px;box-shadow:0 2px 16px rgba(0,0,0,.08);text-align:center;padding:40px 20px}
	.icon-success{width:64px;height:64px;margin:0 auto 20px;border-radius:50%;background:#52c41a;display:flex;align-items:center;justify-content:center}
	.icon-success::after{content:'✓';color:#fff;font-size:32px;font-weight:bold}
	.msg-title{font-size:20px;color:#1f2937;margin-bottom:8px}
	.msg-desc{font-size:14px;color:#6b7280;margin-bottom:30px}
	.btn-area{display:flex;flex-direction:column;gap:12px}
	.btn-primary{display:block;width:100%;padding:12px;background:#1677ff;color:#fff;border:none;border-radius:8px;font-size:16px;cursor:pointer;text-decoration:none;text-align:center}
	.btn-primary:hover{background:#0958d9}
	.btn-default{display:block;width:100%;padding:12px;background:#f9fafb;color:#1f2937;border:1px solid #e5e7eb;border-radius:8px;font-size:16px;cursor:pointer;text-decoration:none;text-align:center}
	.btn-default:hover{background:#f3f4f6}
	</style>
</head>
<body>
	<div class="container">
		<div class="msg-box">
			<div class="icon-success"></div>
			<div class="msg-title">支付成功</div>
			<div class="msg-desc">支付成功，请回到网站查看订单</div>
			<div class="btn-area">
				<a href="javascript:;" class="btn-primary" id="Close">关闭</a>
			</div>
		</div>
	</div>
<script src="<?php echo $cdnpublic?>jquery/1.12.4/jquery.min.js"></script>
<script type="text/javascript">
	if(navigator.userAgent.indexOf("AlipayClient") > -1){
		function Alipayready(callback) {
			if (window.AlipayJSBridge) {
				callback && callback();
			} else {
				document.addEventListener('AlipayJSBridgeReady', callback, false);
			}
		}
		Alipayready(function(){
			$('#Close').click(function() {
				AlipayJSBridge.call('popWindow');
			});
		})
	}else if(navigator.userAgent.indexOf("MicroMessenger") > -1){
		if (typeof WeixinJSBridge == "undefined") {
			if (document.addEventListener) {
				document.addEventListener('WeixinJSBridgeReady', jsApiCall, false);
			} else if (document.attachEvent) {
				document.attachEvent('WeixinJSBridgeReady', jsApiCall);
				document.attachEvent('onWeixinJSBridgeReady', jsApiCall);
			}
		} else {
			jsApiCall();
		}
		function jsApiCall() {
			$('#Close').click(function() {
				WeixinJSBridge.call('closeWindow');
			});
		}
	}else{
		$('#Close').click(function() {
			window.opener=null;window.close();
		});
	}
</script>
	</body>
</html>
