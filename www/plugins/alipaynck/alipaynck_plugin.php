<?php

class alipaynck_plugin
{
	static public $info = [
		'name'        => 'alipaynck',
		'showname'    => '支付宝免CK支付',
		'author'      => '支付宝',
		'link'        => 'https://open.alipay.com',
		'types'       => ['alipay'],
		'inputs' => [
			'appid' => [
				'name' => '应用APPID',
				'type' => 'input',
				'note' => '支付宝开放平台创建应用获取',
			],
			'appmchid' => [
				'name' => '支付宝PID',
				'type' => 'input',
				'note' => '支付宝账号中心获取',
			],
			'appkey' => [
				'name' => '支付宝公钥',
				'type' => 'textarea',
				'note' => '支付宝开放平台获取',
			],
			'appsecret' => [
				'name' => '应用私钥',
				'type' => 'textarea',
				'note' => '使用密钥工具生成',
			],
			'appurl' => [
				'name' => '收款码链接',
				'type' => 'input',
				'note' => '支付宝个人收款码链接（必填）',
			],
		],
		'select' => null,
		'note' => '<p style="color:#1677ff;font-weight:bold;font-size:16px;">支付宝免CK支付 - 永不掉线</p>
<div style="background:#e6f4ff;border:1px solid #91caff;border-radius:6px;padding:12px;margin:10px 0;">
<p style="margin:0;color:#1677ff;font-weight:bold;">✨ 特点</p>
<p style="margin:5px 0 0 0;color:#1677ff;font-size:13px;">无需Cookie，通过支付宝开放平台API查询账单，永不掉线</p>
</div>

<div style="text-align:center;margin:15px 0;">
<button type="button" onclick="showConfigModal()" style="display:inline-block;padding:10px 25px;background:#1677ff;color:#fff;border:none;border-radius:4px;cursor:pointer;font-weight:500;">📋 查看配置教程</button>
<button type="button" onclick="showCronModal()" style="display:inline-block;padding:10px 25px;background:#52c41a;color:#fff;border:none;border-radius:4px;cursor:pointer;font-weight:500;margin-left:10px;">⏰ 定时任务配置</button>
</div>

<div id="configModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;">
<div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);background:#fff;border-radius:12px;padding:25px;max-width:600px;width:90%;max-height:80vh;overflow-y:auto;">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
<h3 style="margin:0;color:#1677ff;">📋 支付宝免CK配置教程</h3>
<button type="button" onclick="hideConfigModal()" style="background:none;border:none;font-size:24px;cursor:pointer;color:#999;">&times;</button>
</div>

<div style="background:#f6f8fa;border-radius:8px;padding:15px;margin-bottom:15px;">
<p style="margin:0 0 10px 0;font-weight:bold;color:#1677ff;">🚀 方式一：自动获取配置（推荐）</p>
<p style="margin:0 0 10px 0;font-size:13px;color:#666;">使用工具自动获取APPID、PID、公钥、私钥</p>
<a href="https://ck.rliyun.cn/alipayopen/login" target="_blank" style="display:inline-block;padding:10px 20px;background:#1677ff;color:#fff;text-decoration:none;border-radius:4px;">打开自动配置工具</a>
</div>

<div style="margin-bottom:15px;">
<p style="margin:0 0 10px 0;font-weight:bold;color:#333;">📝 方式二：手动配置</p>
<ol style="padding-left:20px;margin:0;">
<li style="margin-bottom:8px;color:#666;">打开 <a href="https://open.alipay.com" target="_blank" style="color:#1677ff;">支付宝开放平台</a> 用支付宝登录</li>
<li style="margin-bottom:8px;color:#666;">创建"手机网站"应用</li>
<li style="margin-bottom:8px;color:#666;">开发设置 → 接口加密方式 → 密钥</li>
<li style="margin-bottom:8px;color:#666;">下载"支付宝开放平台密钥工具"生成密钥</li>
<li style="margin-bottom:8px;color:#666;">上传应用公钥，获取支付宝公钥</li>
<li style="margin-bottom:8px;color:#666;">产品绑定 → 添加"账单数据查询及账单下载服务"</li>
<li style="margin-bottom:8px;color:#666;">提交审核，等待通过</li>
</ol>
</div>

<div style="background:#fff7e6;border:1px solid #ffd591;border-radius:6px;padding:12px;">
<p style="margin:0;color:#d48806;font-weight:bold;">⚠️ 重要提示</p>
<p style="margin:5px 0 0 0;color:#d48806;font-size:13px;">必须关闭余额宝自动转入功能，否则可能造成不跳转</p>
</div>
</div>
</div>

<div id="cronModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;">
<div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);background:#fff;border-radius:12px;padding:25px;max-width:600px;width:90%;max-height:80vh;overflow-y:auto;">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
<h3 style="margin:0;color:#52c41a;">⏰ 定时任务配置</h3>
<button type="button" onclick="hideCronModal()" style="background:none;border:none;font-size:24px;cursor:pointer;color:#999;">&times;</button>
</div>

<div style="background:#f6f8fa;border-radius:8px;padding:15px;margin-bottom:15px;">
<p style="margin:0 0 10px 0;font-weight:bold;color:#333;">定时任务URL</p>
<code style="display:block;background:#282c34;color:#61dafb;padding:10px;border-radius:4px;word-break:break-all;font-size:12px;" id="cronUrl"></code>
<button type="button" onclick="copyCronUrl()" style="margin-top:10px;padding:8px 15px;background:#52c41a;color:#fff;border:none;border-radius:4px;cursor:pointer;">复制URL</button>
</div>

<div style="margin-bottom:15px;">
<p style="margin:0 0 10px 0;font-weight:bold;color:#333;">配置步骤</p>
<ol style="padding-left:20px;margin:0;">
<li style="margin-bottom:8px;color:#666;">进入系统后台 → 计划任务管理</li>
<li style="margin-bottom:8px;color:#666;">添加新任务，类型选择"自定义"</li>
<li style="margin-bottom:8px;color:#666;">将上面的URL填入任务URL</li>
<li style="margin-bottom:8px;color:#666;">执行间隔设置为 <b>30秒</b> 或 <b>60秒</b></li>
<li style="margin-bottom:8px;color:#666;">保存并启用任务</li>
</ol>
</div>

<div style="background:#e6fffb;border:1px solid #87e8de;border-radius:6px;padding:12px;">
<p style="margin:0;color:#08979c;font-weight:bold;">💡 说明</p>
<p style="margin:5px 0 0 0;color:#08979c;font-size:13px;">定时任务会自动轮询支付宝账单，匹配订单金额完成支付确认</p>
</div>
</div>
</div>

<script>
function showConfigModal() {
    document.getElementById("configModal").style.display = "block";
}
function hideConfigModal() {
    document.getElementById("configModal").style.display = "none";
}
function showCronModal() {
    var host = window.location.host;
    var protocol = window.location.protocol;
    var cronUrl = protocol + "//" + host + "/cron.php?do=alipaynck&key=你的监控密钥";
    document.getElementById("cronUrl").textContent = cronUrl;
    document.getElementById("cronModal").style.display = "block";
}
function hideCronModal() {
    document.getElementById("cronModal").style.display = "none";
}
function copyCronUrl() {
    var text = document.getElementById("cronUrl").textContent;
    var textarea = document.createElement("textarea");
    textarea.value = text;
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand("copy");
    document.body.removeChild(textarea);
    alert("已复制到剪贴板！");
}
</script>',
		'bindwxmp' => false,
		'bindwxa' => false,
	];

	//提交支付
	static public function submit(){
		global $siteurl, $channel, $order, $ordername, $sitename, $submit2, $conf, $clientip;

		// 获取收款码链接
		$code_url = $channel['appurl'];
		if(empty($code_url)){
			return ['type'=>'error','msg'=>'请先配置收款码链接'];
		}

		// 跳转到二维码页面
		return ['type'=>'jump','url'=>'/pay/qrcode/'.TRADE_NO.'/'];
	}

	//移动端API
	static public function mapi(){
		global $channel;

		$code_url = $channel['appurl'];
		if(empty($code_url)){
			return ['type'=>'error','msg'=>'请先配置收款码链接'];
		}

		return ['type'=>'qrcode','url'=>$code_url];
	}

	//扫码支付
	static public function qrcode(){
		global $siteurl, $cdnpublic, $order, $channel, $conf, $sitename, $ordername;

		$code_url = $channel['appurl'];
		if(empty($code_url)){
			exit('<div style="text-align:center;padding:50px;"><h2 style="color:#e74c3c;">错误</h2><p>请先配置收款码链接</p></div>');
		}

		// 直接加载插件目录下的支付页面
		include PAY_ROOT . 'inc/pay.php';
		exit;
	}

	//支付成功页面
	static public function ok(){
		return ['type'=>'page','page'=>'ok'];
	}

	//异步回调（此插件不需要回调，通过定时任务轮询）
	static public function notify(){
		return ['type'=>'html','data'=>'success'];
	}

	//同步回调
	static public function return(){
		global $channel, $order;

		// 直接返回成功页面
		return ['type'=>'page','page'=>'ok'];
	}
}
