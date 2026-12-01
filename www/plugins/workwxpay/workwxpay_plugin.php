<?php

class workwxpay_plugin
{
	static public $info = [
		'name'        => 'workwxpay',
		'showname'    => '企业微信CRM/收银工具',
		'author'      => '企业微信CRM/收银工具',
		'link'        => 'https://work.weixin.qq.com',
		'types'       => ['wxpay'],
		'inputs' => [
			'appid' => [
				'name' => '企业ID(CorpID)',
				'type' => 'input',
				'note' => '企业微信管理后台 → 我的企业 → 企业信息',
			],
			'appmchid' => [
				'name' => '应用AgentId',
				'type' => 'input',
				'note' => '自建应用的AgentId',
			],
			'appkey' => [
				'name' => '应用Secret',
				'type' => 'input',
				'note' => '自建应用的Secret',
			],
			'appurl' => [
				'name' => '收款码链接',
				'type' => 'input',
				'note' => '企业微信对外收款码链接（可选）',
			],
		],
		'select' => null,
		'note' => '<p style="color:#07c160;font-weight:bold;font-size:16px;">企业微信支付 - 对外收款</p>
<div style="background:#e8f5e9;border:1px solid #a5d6a7;border-radius:6px;padding:12px;margin:10px 0;">
<p style="margin:0;color:#07c160;font-weight:bold;">✨ 特点</p>
<p style="margin:5px 0 0 0;color:#07c160;font-size:13px;">通过企业微信对外收款API轮询收款记录，自动匹配订单</p>
</div>

<div style="text-align:center;margin:15px 0;">
<button type="button" onclick="showConfigModal()" style="display:inline-block;padding:10px 25px;background:#07c160;color:#fff;border:none;border-radius:4px;cursor:pointer;font-weight:500;">📋 查看配置教程</button>
<button type="button" onclick="showCronModal()" style="display:inline-block;padding:10px 25px;background:#1890ff;color:#fff;border:none;border-radius:4px;cursor:pointer;font-weight:500;margin-left:10px;">⏰ 定时任务配置</button>
</div>

<div id="configModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;">
<div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);background:#fff;border-radius:12px;padding:25px;max-width:650px;width:90%;max-height:80vh;overflow-y:auto;">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
<h3 style="margin:0;color:#07c160;">📋 企业微信支付配置教程</h3>
<button type="button" onclick="hideConfigModal()" style="background:none;border:none;font-size:24px;cursor:pointer;color:#999;">&times;</button>
</div>

<div style="margin-bottom:15px;">
<p style="margin:0 0 10px 0;font-weight:bold;color:#333;">前置条件</p>
<ol style="padding-left:20px;margin:0;">
<li style="margin-bottom:8px;color:#666;">企业微信已认证（需企业主体认证）</li>
<li style="margin-bottom:8px;color:#666;">已开通对外收款功能</li>
</ol>
</div>

<div style="margin-bottom:15px;">
<p style="margin:0 0 10px 0;font-weight:bold;color:#333;">配置步骤</p>
<ol style="padding-left:20px;margin:0;">
<li style="margin-bottom:8px;color:#666;">打开 <a href="https://work.weixin.qq.com/wework_admin/frame" target="_blank" style="color:#07c160;">企业微信管理后台</a></li>
<li style="margin-bottom:8px;color:#666;">我的企业 → 企业信息 → 复制<b>企业ID</b></li>
<li style="margin-bottom:8px;color:#666;">应用管理 → 自建应用 → 创建应用</li>
<li style="margin-bottom:8px;color:#666;">设置可信域名（你的支付域名）</li>
<li style="margin-bottom:8px;color:#666;">复制应用的 <b>AgentId</b> 和 <b>Secret</b></li>
<li style="margin-bottom:8px;color:#666;">应用管理 → 对外收款 → 授权该应用</li>
<li style="margin-bottom:8px;color:#666;">将获取的信息填入上方配置</li>
</ol>
</div>

<div style="background:#fff7e6;border:1px solid #ffd591;border-radius:6px;padding:12px;">
<p style="margin:0;color:#d48806;font-weight:bold;">⚠️ 重要提示</p>
<p style="margin:5px 0 0 0;color:#d48806;font-size:13px;">1. 必须授权自建应用的对外收款权限</p>
<p style="margin:5px 0 0 0;color:#d48806;font-size:13px;">2. 可信域名必须配置正确</p>
<p style="margin:5px 0 0 0;color:#d48806;font-size:13px;">3. 需要配置定时任务轮询收款记录</p>
</div>
</div>
</div>

<div id="cronModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;">
<div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);background:#fff;border-radius:12px;padding:25px;max-width:600px;width:90%;max-height:80vh;overflow-y:auto;">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
<h3 style="margin:0;color:#1890ff;">⏰ 定时任务配置</h3>
<button type="button" onclick="hideCronModal()" style="background:none;border:none;font-size:24px;cursor:pointer;color:#999;">&times;</button>
</div>

<div style="background:#f6f8fa;border-radius:8px;padding:15px;margin-bottom:15px;">
<p style="margin:0 0 10px 0;font-weight:bold;color:#333;">定时任务URL</p>
<code style="display:block;background:#282c34;color:#61dafb;padding:10px;border-radius:4px;word-break:break-all;font-size:12px;" id="cronUrl"></code>
<button type="button" onclick="copyCronUrl()" style="margin-top:10px;padding:8px 15px;background:#1890ff;color:#fff;border:none;border-radius:4px;cursor:pointer;">复制URL</button>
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

<div style="background:#e6f7ff;border:1px solid #91d5ff;border-radius:6px;padding:12px;">
<p style="margin:0;color:#1890ff;font-weight:bold;">💡 说明</p>
<p style="margin:5px 0 0 0;color:#1890ff;font-size:13px;">定时任务会自动轮询企业微信收款记录，匹配订单金额完成支付确认</p>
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
    var cronUrl = protocol + "//" + host + "/cron.php?do=workwxpay&key=你的监控密钥";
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

	//查询订单支付状态（供前端轮询）
	static public function query(){
		global $order;
		$status = $order ? intval($order['status']) : 0;
		return ['type'=>'json','data'=>['status'=>$status]];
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
