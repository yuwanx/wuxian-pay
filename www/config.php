<?php
require_once __DIR__ . '/includes/security/bootstrap.php';
/**
 * 无限支付 —— 数据库配置
 *
 * 本文件由安装包预置，默认对接 docker-compose 里的 mysql 服务。
 * 若改用外部 MySQL，只改这里的 host / port / user / pwd。
 *
 * 注意：'pwd' 必须与 .env 里的 MYSQL_PASSWORD 一致。
 *       install.sh 首次安装时会自动把随机生成的口令写到这里，
 *       手工安装时请自行同步。
 *
 * dbqz 是表前缀，必须与 mysql/init/01-schema.sql 建的表前缀一致。
 */
$dbconfig = array(
    'host'   => getenv('MYSQL_HOST') ?: 'mysql',
    'port'   => (int) (getenv('MYSQL_PORT') ?: 3306),
    'user'   => getenv('MYSQL_USER') ?: 'zfxt',
    'pwd'    => getenv('MYSQL_PASSWORD') ?: '',
    'dbname' => getenv('MYSQL_DATABASE') ?: 'zfxt',
    'dbqz'   => 'pay'
);
if ($dbconfig['pwd'] === '') {
    throw new RuntimeException('database_password_not_configured');
}

