<?php
/**
 * jfyui插件注册脚本
 * 用于将jfyui插件注册到系统数据库
 */

// 跳过授权验证（命令行脚本不需要授权验证）
define('SKIP_AUTH_CHECK', true);
// 定义常量
define('IN_CRONLITE', true);

// 加载系统核心文件
require dirname(__FILE__) . '/../includes/common.php';

echo "开始注册jfyui插件...\n";

try {
    // 调用插件更新方法
    $result = \lib\Plugin::updateAll();

    if ($result) {
        echo "插件列表刷新成功!\n";

        // 查询jfyui插件是否已注册
        $plugin = \lib\Plugin::get('jfyui');

        if ($plugin) {
            echo "jfyui插件已成功注册到数据库!\n";
            echo "插件信息:\n";
            echo "- 名称: {$plugin['name']}\n";
            echo "- 显示名: {$plugin['showname']}\n";
            echo "- 作者: {$plugin['author']}\n";
            echo "- 支付方式: {$plugin['types']}\n";
            echo "- 状态: " . ($plugin['status'] == 1 ? '启用' : '禁用') . "\n";
        } else {
            echo "警告: jfyui插件未在数据库中找到,请检查插件文件!\n";
        }
    } else {
        echo "错误: 插件列表刷新失败!\n";
    }

} catch (Exception $e) {
    echo "错误: " . $e->getMessage() . "\n";
}

echo "完成!\n";