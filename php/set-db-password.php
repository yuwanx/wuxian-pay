<?php
/**
 * 把 .env 里的 MYSQL_PASSWORD 写进 www/config.php。
 * 由 install.sh 调用，避免用 sed 处理转义。
 *
 * 用法：php set-db-password.php <config.php 路径> <新口令>
 */

declare(strict_types=1);

$path = $argv[1] ?? null;
$pass = $argv[2] ?? null;

if ($path === null || $pass === null) {
    fwrite(STDERR, "用法: php set-db-password.php <config.php> <password>\n");
    exit(2);
}

if (!is_file($path)) {
    fwrite(STDERR, "找不到 $path\n");
    exit(1);
}

$src = file_get_contents($path);
if ($src === false) {
    fwrite(STDERR, "读取失败 $path\n");
    exit(1);
}

// 口令里可能出现单引号或反斜杠，按 PHP 单引号字符串规则转义
$escaped = str_replace(['\\', "'"], ['\\\\', "\\'"], $pass);

$count = 0;
$new = preg_replace(
    "/(['\"]pwd['\"]\s*=>\s*)'[^']*'/",
    '${1}\'' . $escaped . '\'',
    $src,
    1,
    $count
);

if ($new === null || $count === 0) {
    fwrite(STDERR, "没找到 'pwd' 配置项，未修改\n");
    exit(1);
}

if (file_put_contents($path, $new) === false) {
    fwrite(STDERR, "写入失败 $path\n");
    exit(1);
}

// 校验语法
$check = shell_exec('php -l ' . escapeshellarg($path) . ' 2>&1');
if ($check !== null && stripos($check, 'No syntax errors') === false) {
    fwrite(STDERR, "写入后语法错误：$check\n");
    exit(1);
}

fwrite(STDOUT, "已更新 config.php 的数据库口令\n");
