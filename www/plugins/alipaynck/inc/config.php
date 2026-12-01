<?php
$alipay_config = [
	//应用ID
	'app_id' => $channel['appid'],

	//支付宝公钥
	'alipay_public_key' => $channel['appkey'],

	//应用私钥
	'app_private_key' => $channel['appsecret'],

	//PID
	'pid' => $channel['appmchid'],

	//签名方式
	'sign_type' => "RSA2",

	//编码格式
	'charset' => "UTF-8",

	//支付宝网关
	'gateway_url' => "https://openapi.alipay.com/gateway.do",
];
return $alipay_config;
