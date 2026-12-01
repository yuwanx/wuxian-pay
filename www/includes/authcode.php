<?php
/**
 * 授权码配置文件
 * 支持多个授权码，用 | 分隔
 *
 * 全新安装留空，由离线激活脚本或后台配置写入。
 */
$authcode = '';
// 加载授权码辅助函数
include_once __DIR__ . '/authcode_functions.php';
