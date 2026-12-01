#!/bin/bash
# jfyui插件定时任务配置脚本
# 用于在宝塔面板或Linux系统中配置定时任务

echo "========================================="
echo "jfyui插件定时任务配置助手"
echo "========================================="
echo ""

# 获取当前脚本所在目录
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PLUGIN_DIR="$(dirname "$SCRIPT_DIR")"
ROOT_DIR="$(dirname "$PLUGIN_DIR")"

echo "检测到的路径信息:"
echo "- 插件目录: $PLUGIN_DIR"
echo "- 网站根目录: $ROOT_DIR"
echo ""

# 检测PHP版本
echo "请选择你的PHP版本:"
echo "1) PHP 7.4"
echo "2) PHP 8.0"
echo "3) PHP 8.1"
echo "4) PHP 8.2"
echo "5) 其他版本(手动输入)"
echo ""
read -p "请输入选项(1-5): " php_choice

case $php_choice in
    1)
        PHP_VERSION="74"
        ;;
    2)
        PHP_VERSION="80"
        ;;
    3)
        PHP_VERSION="81"
        ;;
    4)
        PHP_VERSION="82"
        ;;
    5)
        read -p "请输入PHP版本号(如74,80,81): " PHP_VERSION
        ;;
    *)
        echo "无效选项!"
        exit 1
        ;;
esac

# 宝塔面板PHP路径
BT_PHP_PATH="/www/server/php/${PHP_VERSION}/bin/php"

# 检查PHP是否存在
if [ ! -f "$BT_PHP_PATH" ]; then
    echo "警告: 未找到PHP路径 $BT_PHP_PATH"
    echo "请手动确认PHP路径"
    read -p "请输入完整的PHP路径: " BT_PHP_PATH
fi

echo ""
echo "配置信息:"
echo "- PHP路径: $BT_PHP_PATH"
echo "- 执行文件: $PLUGIN_DIR/crons.php"
echo ""

# 生成定时任务命令
CRON_CMD="$BT_PHP_PATH $PLUGIN_DIR/crons.php"

echo "生成的定时任务命令:"
echo "$CRON_CMD"
echo ""

# 配置定时任务周期
echo "请选择定时任务执行周期:"
echo "1) 每1分钟执行"
echo "2) 每5分钟执行"
echo "3) 每10分钟执行"
echo "4) 自定义周期"
echo ""
read -p "请输入选项(1-4): " cron_choice

case $cron_choice in
    1)
        CRON_CYCLE="*/1 * * * *"
        ;;
    2)
        CRON_CYCLE="*/5 * * * *"
        ;;
    3)
        CRON_CYCLE="*/10 * * * *"
        ;;
    4)
        read -p "请输入cron周期表达式(如 */1 * * * *): " CRON_CYCLE
        ;;
    *)
        echo "无效选项!"
        exit 1
        ;;
esac

echo ""
echo "========================================="
echo "定时任务配置方案"
echo "========================================="
echo ""

echo "方案一: 宝塔面板配置"
echo "-------------------"
echo "1. 打开宝塔面板 → 计划任务"
echo "2. 添加Shell脚本任务"
echo "3. 配置参数:"
echo "   - 任务类型: Shell脚本"
echo "   - 执行周期: $CRON_CYCLE (每${cron_choice}分钟)"
echo "   - 执行用户: www"
echo "   - 执行命令: $CRON_CMD"
echo ""

echo "方案二: Linux系统crontab配置"
echo "----------------------------"
echo "执行以下命令添加定时任务:"
echo ""
echo "# 编辑crontab"
echo "crontab -e"
echo ""
echo "# 添加以下行到文件末尾"
echo "$CRON_CYCLE $CRON_CMD"
echo ""
echo "# 保存并退出"
echo ""

echo "方案三: 直接添加到crontab(需要root权限)"
echo "--------------------------------------"
read -p "是否现在添加到系统crontab?(y/n): " add_now

if [ "$add_now" = "y" ] || [ "$add_now" = "Y" ]; then
    # 检查是否已有相同任务
    if crontab -l | grep -q "jfyui/crons.php"; then
        echo "警告: 系统中已存在jfyui定时任务!"
        echo "如需更新,请先删除旧任务:"
        echo "crontab -l | grep -v 'jfyui/crons.php' | crontab -"
    else
        # 添加定时任务
        (crontab -l 2>/dev/null; echo "$CRON_CYCLE $CRON_CMD") | crontab -
        echo "定时任务已成功添加!"
        echo ""
        echo "查看当前定时任务:"
        crontab -l
    fi
fi

echo ""
echo "========================================="
echo "测试定时任务"
echo "========================================="
echo ""
read -p "是否现在测试执行定时任务?(y/n): " test_now

if [ "$test_now" = "y" ] || [ "$test_now" = "Y" ]; then
    echo "执行定时任务..."
    $CRON_CMD
    echo ""
    echo "测试完成!"
fi

echo ""
echo "========================================="
echo "配置完成!"
echo "========================================="
echo ""
echo "注意事项:"
echo "1. 定时任务必须正常运行才能保证订单状态自动更新"
echo "2. 建议每1-5分钟执行一次"
echo "3. 可以在宝塔面板查看任务执行日志"
echo "4. 如有问题请检查PHP路径和文件权限"
echo ""