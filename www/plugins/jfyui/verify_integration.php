<?php
/**
 * jfyui插件集成验证脚本
 * 用于验证插件是否正确集成到系统
 */

// 跳过授权验证（命令行脚本不需要授权验证）
define('SKIP_AUTH_CHECK', true);
// 定义常量
define('IN_CRONLITE', true);

// 加载系统核心文件
require dirname(__FILE__) . '/../includes/common.php';

echo "=========================================\n";
echo "jfyui插件集成验证\n";
echo "=========================================\n\n";

$checks = [];
$errors = [];
$warnings = [];

// 1. 检查插件文件是否存在
echo "1. 检查插件文件...\n";
$plugin_file = PLUGIN_ROOT . 'jfyui/jfyui_plugin.php';
$crons_file = PLUGIN_ROOT . 'jfyui/crons.php';

if (file_exists($plugin_file)) {
    $checks[] = "✓ 插件主文件存在: $plugin_file";
} else {
    $errors[] = "✗ 插件主文件不存在: $plugin_file";
}

if (file_exists($crons_file)) {
    $checks[] = "✓ 定时任务文件存在: $crons_file";
} else {
    $errors[] = "✗ 定时任务文件不存在: $crons_file";
}

// 2. 检查插件类是否可加载
echo "2. 检查插件类...\n";
$plugin_config = \lib\Plugin::getConfig('jfyui');

if ($plugin_config) {
    $checks[] = "✓ 插件配置可读取";
    $checks[] = "  - 名称: {$plugin_config['name']}";
    $checks[] = "  - 显示名: {$plugin_config['showname']}";
    $checks[] = "  - 作者: {$plugin_config['author']}";
    $checks[] = "  - 支付方式: " . implode(',', $plugin_config['types']);
} else {
    $errors[] = "✗ 插件配置无法读取";
}

// 3. 检查数据库注册状态
echo "3. 检查数据库注册...\n";
$plugin_db = \lib\Plugin::get('jfyui');

if ($plugin_db) {
    $checks[] = "✓ 插件已在数据库注册";
    $checks[] = "  - 状态: " . ($plugin_db['status'] == 1 ? '启用' : '禁用');
    if ($plugin_db['status'] != 1) {
        $warnings[] = "⚠ 插件当前为禁用状态,需要在后台启用";
    }
} else {
    $warnings[] = "⚠ 插件未在数据库注册,需要执行注册脚本";
}

// 4. 检查支付通道配置
echo "4. 检查支付通道...\n";
$channels = $DB->getAll("SELECT * FROM pre_channel WHERE plugin = 'jfyui'");

if (empty($channels)) {
    $warnings[] = "⚠ 暂无使用jfyui插件的支付通道";
} else {
    $checks[] = "✓ 已配置 {$channels} 个使用jfyui插件的支付通道";
    foreach ($channels as $channel) {
        $status_text = $channel['status'] == 1 ? '启用' : '禁用';
        $checks[] = "  - 通道ID {$channel['id']}: {$channel['name']} ({$status_text})";
    }
}

// 5. 检查定时任务配置
echo "5. 检查定时任务...\n";
if (file_exists('/etc/crontab')) {
    $crontab_content = file_get_contents('/etc/crontab');
    if (strpos($crontab_content, 'jfyui/crons.php') !== false) {
        $checks[] = "✓ 系统crontab已配置jfyui定时任务";
    } else {
        $warnings[] = "⚠ 系统crontab未配置jfyui定时任务";
    }
} else {
    $warnings[] = "⚠ 无法检查系统crontab配置";
}

// 6. 测试插件方法
echo "6. 测试插件方法...\n";
try {
    if (\lib\Plugin::exists('jfyui')) {
        $checks[] = "✓ 插件存在性检查通过";
    } else {
        $errors[] = "✗ 插件不存在";
    }
} catch (Exception $e) {
    $errors[] = "✗ 插件检查出错: " . $e->getMessage();
}

// 输出检查结果
echo "\n=========================================\n";
echo "验证结果\n";
echo "=========================================\n\n";

if (!empty($checks)) {
    echo "通过的检查项:\n";
    foreach ($checks as $check) {
        echo "$check\n";
    }
    echo "\n";
}

if (!empty($warnings)) {
    echo "警告项:\n";
    foreach ($warnings as $warning) {
        echo "$warning\n";
    }
    echo "\n";
}

if (!empty($errors)) {
    echo "错误项:\n";
    foreach ($errors as $error) {
        echo "$error\n";
    }
    echo "\n";
}

// 总结
echo "=========================================\n";
echo "集成状态总结\n";
echo "=========================================\n\n";

if (empty($errors)) {
    if (empty($warnings)) {
        echo "✓ jfyui插件已成功集成,所有检查项通过!\n";
        echo "插件可以正常使用。\n";
    } else {
        echo "⚠ jfyui插件基本集成成功,但有以下需要注意:\n";
        foreach ($warnings as $warning) {
            echo "- $warning\n";
        }
        echo "\n建议处理这些警告项以确保插件完全正常工作。\n";
    }
} else {
    echo "✗ jfyui插件集成存在问题,需要修复以下错误:\n";
    foreach ($errors as $error) {
        echo "- $error\n";
    }
    echo "\n请修复这些错误后重新验证。\n";
}

echo "\n=========================================\n";
echo "下一步操作建议\n";
echo "=========================================\n\n";

if (!$plugin_db) {
    echo "1. 执行插件注册:\n";
    echo "   php plugins/jfyui/register_plugin.php\n";
    echo "   或访问: http://你的域名/admin/pay_plugin.php?my=refresh\n\n";
}

if (empty($channels)) {
    echo "2. 配置支付通道:\n";
    echo "   进入后台 → 支付通道管理 → 添加通道\n";
    echo "   选择插件: jfyui\n";
    echo "   填写必要的配置参数\n\n";
}

if (strpos($crontab_content, 'jfyui/crons.php') === false) {
    echo "3. 配置定时任务:\n";
    echo "   执行: bash plugins/jfyui/setup_cron.sh\n";
    echo "   或在宝塔面板手动配置\n\n";
}

echo "如有问题请查看集成说明文档: plugins/jfyui/集成说明.md\n";
echo "技术支持: 微信 ibin0513\n";
echo "\n验证完成!\n";