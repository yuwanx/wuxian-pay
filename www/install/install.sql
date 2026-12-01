-- 系统安装文件 - 仅包含默认配置数据

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `pay_addon`
--

DROP TABLE IF EXISTS `pay_addon`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_addon` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL COMMENT '插件标识',
  `title` varchar(100) NOT NULL COMMENT '插件名称',
  `description` text COMMENT '插件描述',
  `author` varchar(50) DEFAULT NULL COMMENT '作者',
  `version` varchar(20) DEFAULT '1.0.0' COMMENT '版本',
  `icon` varchar(255) DEFAULT NULL COMMENT '图标',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态 0禁用 1启用',
  `config` text COMMENT '配置JSON',
  `install_time` datetime DEFAULT NULL COMMENT '安装时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COMMENT='功能插件表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_addon`
--

LOCK TABLES `pay_addon` WRITE;
/*!40000 ALTER TABLE `pay_addon` DISABLE KEYS */;
INSERT INTO `pay_addon` VALUES (1,'gateway_lock','支付网关锁','支付通道安全保护，开启后锁定所有支付通道，禁止修改密钥、添加或删除通道。所有操作必须通过终端命令解锁后才能执行。','无限支付','1.0.0','https://auth.nvvs.cn/assets/uploads/20260425_69ece2c2ce459.png',1,'[]',NULL,NULL);
/*!40000 ALTER TABLE `pay_addon` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_admin_login_log`
--

DROP TABLE IF EXISTS `pay_admin_login_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_admin_login_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admin_user` varchar(50) DEFAULT NULL COMMENT '管理员用户名',
  `login_type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '登录类型:1=密码登录,2=安全口令验证',
  `login_status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '登录状态:0=失败,1=成功',
  `login_ip` varchar(50) NOT NULL COMMENT '登录IP',
  `login_location` varchar(100) DEFAULT NULL COMMENT '登录地点',
  `user_agent` varchar(500) DEFAULT NULL COMMENT '浏览器User-Agent',
  `device_info` varchar(255) DEFAULT NULL COMMENT '设备信息',
  `fail_reason` varchar(255) DEFAULT NULL COMMENT '失败原因',
  `session_id` varchar(64) DEFAULT NULL COMMENT '会话ID',
  `login_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '登录时间',
  `logout_time` datetime DEFAULT NULL COMMENT '登出时间',
  PRIMARY KEY (`id`),
  KEY `admin_user` (`admin_user`),
  KEY `login_ip` (`login_ip`),
  KEY `login_time` (`login_time`),
  KEY `login_status` (`login_status`),
  KEY `session_id` (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员登录日志表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_admin_login_log`
--

LOCK TABLES `pay_admin_login_log` WRITE;
/*!40000 ALTER TABLE `pay_admin_login_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_admin_login_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_admin_path_log`
--

DROP TABLE IF EXISTS `pay_admin_path_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_admin_path_log` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `admin_user` varchar(50) DEFAULT NULL,
  `old_path` varchar(100) DEFAULT NULL,
  `new_path` varchar(100) DEFAULT NULL,
  `operation_ip` varchar(50) NOT NULL,
  `operation_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `user_agent` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `operation_time` (`operation_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_admin_path_log`
--

LOCK TABLES `pay_admin_path_log` WRITE;
/*!40000 ALTER TABLE `pay_admin_path_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_admin_path_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_admin_security_config`
--

DROP TABLE IF EXISTS `pay_admin_security_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_admin_security_config` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `config_key` varchar(50) NOT NULL COMMENT '配置键',
  `config_value` text NOT NULL COMMENT '配置值',
  `config_desc` varchar(255) DEFAULT NULL COMMENT '配置描述',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_time` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `config_key` (`config_key`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COMMENT='管理员安全配置表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_admin_security_config`
--

LOCK TABLES `pay_admin_security_config` WRITE;
/*!40000 ALTER TABLE `pay_admin_security_config` DISABLE KEYS */;
INSERT INTO `pay_admin_security_config` VALUES (1,'security_token_enabled','1','是否启用安全口令功能:0=否,1=是','2026-06-13 14:50:53',NULL),(2,'default_token_type','1','默认口令类型:1=静态安全口令,2=谷歌验证码','2026-06-13 14:50:53',NULL),(3,'max_failed_attempts','5','最大失败尝试次数','2026-06-13 14:50:53',NULL),(4,'lock_duration','1800','账户锁定时长(秒)','2026-06-13 14:50:53',NULL),(5,'session_timeout','7200','会话超时时间(秒)','2026-06-13 14:50:53',NULL),(6,'token_length','6','安全口令长度','2026-06-13 14:50:53',NULL),(7,'google_issuer','支付管理系统','谷歌验证器发行者名称','2026-06-13 14:50:53',NULL),(8,'login_log_retention','90','登录日志保留天数','2026-06-13 14:50:53',NULL),(9,'ip_whitelist_enabled','0','是否启用IP白名单:0=否,1=是','2026-06-13 14:50:53',NULL),(10,'ip_whitelist','','IP白名单列表,多个IP用逗号分隔','2026-06-13 14:50:53',NULL),(11,'security_alert_enabled','0','是否启用安全告警:0=否,1=是','2026-06-13 14:50:53',NULL),(12,'alert_email','','安全告警邮箱','2026-06-13 14:50:53',NULL);
/*!40000 ALTER TABLE `pay_admin_security_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_admin_security_token`
--

DROP TABLE IF EXISTS `pay_admin_security_token`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_admin_security_token` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `admin_user` varchar(50) NOT NULL COMMENT '管理员用户名',
  `token_type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '口令类型:1=静态安全口令,2=谷歌验证码',
  `token_secret` varchar(255) NOT NULL COMMENT '口令密文(加密存储)',
  `token_salt` varchar(64) NOT NULL COMMENT '加密盐值',
  `google_secret` varchar(32) DEFAULT NULL COMMENT '谷歌验证器密钥',
  `is_enabled` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否启用:0=否,1=是',
  `failed_attempts` int(11) NOT NULL DEFAULT '0' COMMENT '失败尝试次数',
  `lock_until` datetime DEFAULT NULL COMMENT '锁定截止时间',
  `last_used_time` datetime DEFAULT NULL COMMENT '最后使用时间',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_time` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `admin_user` (`admin_user`),
  KEY `is_enabled` (`is_enabled`),
  KEY `lock_until` (`lock_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员安全口令表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_admin_security_token`
--

LOCK TABLES `pay_admin_security_token` WRITE;
/*!40000 ALTER TABLE `pay_admin_security_token` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_admin_security_token` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_admin_session`
--

DROP TABLE IF EXISTS `pay_admin_session`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_admin_session` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `session_id` varchar(64) NOT NULL COMMENT '会话ID',
  `admin_user` varchar(50) NOT NULL COMMENT '管理员用户名',
  `login_ip` varchar(50) NOT NULL COMMENT '登录IP',
  `user_agent` varchar(500) DEFAULT NULL COMMENT '浏览器User-Agent',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `last_active_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '最后活跃时间',
  `expire_time` datetime NOT NULL COMMENT '过期时间',
  `is_valid` tinyint(1) NOT NULL DEFAULT '1' COMMENT '是否有效:0=否,1=是',
  PRIMARY KEY (`id`),
  UNIQUE KEY `session_id` (`session_id`),
  KEY `admin_user` (`admin_user`),
  KEY `expire_time` (`expire_time`),
  KEY `is_valid` (`is_valid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员会话表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_admin_session`
--

LOCK TABLES `pay_admin_session` WRITE;
/*!40000 ALTER TABLE `pay_admin_session` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_admin_session` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_anounce`
--

DROP TABLE IF EXISTS `pay_anounce`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_anounce` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `content` text,
  `color` varchar(10) DEFAULT NULL,
  `sort` int(11) NOT NULL DEFAULT '1',
  `addtime` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_anounce`
--

LOCK TABLES `pay_anounce` WRITE;
/*!40000 ALTER TABLE `pay_anounce` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_anounce` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_applyments_channel`
--

DROP TABLE IF EXISTS `pay_applyments_channel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_applyments_channel` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL COMMENT '渠道名称',
  `code` varchar(30) NOT NULL COMMENT '渠道编码',
  `type` varchar(30) NOT NULL DEFAULT 'alipay' COMMENT '渠道类型：alipay/wechat/other',
  `plugin` varchar(30) NOT NULL COMMENT '所属支付插件',
  `config` text COMMENT '渠道配置JSON',
  `form_config` text COMMENT '表单配置JSON',
  `fixed_config` text COMMENT '固定配置JSON（用户不可修改）',
  `rate` decimal(5,2) NOT NULL DEFAULT '100.00' COMMENT '默认费率',
  `fee` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '进件费用',
  `gid_limit` varchar(255) DEFAULT NULL COMMENT '允许的用户组ID，逗号分隔',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '状态 0禁用 1启用',
  `sort` int(11) NOT NULL DEFAULT '0' COMMENT '排序',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `addtime` datetime DEFAULT NULL COMMENT '创建时间',
  `updatetime` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `type` (`type`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='进件渠道表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_applyments_channel`
--

LOCK TABLES `pay_applyments_channel` WRITE;
/*!40000 ALTER TABLE `pay_applyments_channel` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_applyments_channel` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_applyments_log`
--

DROP TABLE IF EXISTS `pay_applyments_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_applyments_log` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `merchant_id` int(11) unsigned NOT NULL COMMENT '商户ID',
  `uid` int(11) unsigned DEFAULT NULL COMMENT '操作用户ID',
  `type` varchar(20) NOT NULL COMMENT '操作类型',
  `content` text COMMENT '日志内容',
  `addtime` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `merchant_id` (`merchant_id`),
  KEY `uid` (`uid`),
  KEY `type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='进件日志表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_applyments_log`
--

LOCK TABLES `pay_applyments_log` WRITE;
/*!40000 ALTER TABLE `pay_applyments_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_applyments_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_applyments_merchant`
--

DROP TABLE IF EXISTS `pay_applyments_merchant`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_applyments_merchant` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `channel_id` int(11) unsigned NOT NULL COMMENT '进件渠道ID',
  `uid` int(11) unsigned DEFAULT NULL COMMENT '关联商户ID',
  `out_mchid` varchar(64) DEFAULT NULL COMMENT '外部商户ID/子商户号',
  `mch_name` varchar(100) NOT NULL COMMENT '商户名称',
  `mch_shortname` varchar(50) DEFAULT NULL COMMENT '商户简称',
  `contact_name` varchar(30) DEFAULT NULL COMMENT '联系人姓名',
  `contact_phone` varchar(20) DEFAULT NULL COMMENT '联系电话',
  `contact_email` varchar(50) DEFAULT NULL COMMENT '联系邮箱',
  `business_type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '商户类型 0个体 1企业',
  `business_license` varchar(30) DEFAULT NULL COMMENT '营业执照号',
  `legal_name` varchar(30) DEFAULT NULL COMMENT '法人姓名',
  `legal_idcard` varchar(20) DEFAULT NULL COMMENT '法人身份证',
  `bank_name` varchar(60) DEFAULT NULL COMMENT '开户银行',
  `bank_account` varchar(30) DEFAULT NULL COMMENT '银行账号',
  `bank_holder` varchar(30) DEFAULT NULL COMMENT '开户名',
  `province` varchar(20) DEFAULT NULL COMMENT '省份',
  `city` varchar(20) DEFAULT NULL COMMENT '城市',
  `district` varchar(20) DEFAULT NULL COMMENT '区县',
  `address` varchar(200) DEFAULT NULL COMMENT '详细地址',
  `category` varchar(30) DEFAULT NULL COMMENT '经营类目',
  `rate` decimal(5,2) DEFAULT NULL COMMENT '商户费率',
  `fee` decimal(10,2) DEFAULT '0.00' COMMENT '服务费(创建时价格)',
  `form_data` text COMMENT '表单数据JSON（完整表单数据）',
  `draft_data` text COMMENT '草稿数据JSON',
  `apply_data` text COMMENT '提交给渠道的数据JSON',
  `apply_result` text COMMENT '申请结果JSON',
  `applyment_id` varchar(64) DEFAULT NULL COMMENT '进件申请ID',
  `sign_url` varchar(255) DEFAULT NULL COMMENT '签约链接',
  `pay_status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '支付状态 0未支付 1已支付',
  `pay_time` datetime DEFAULT NULL COMMENT '支付时间',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '状态 0待提交 1审核中 2已通过 3已驳回 4已签约',
  `sub_status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '子商户支付开关 0关闭 1开启',
  `reject_reason` varchar(255) DEFAULT NULL COMMENT '驳回原因',
  `addtime` datetime DEFAULT NULL COMMENT '创建时间',
  `updatetime` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `channel_id` (`channel_id`),
  KEY `uid` (`uid`),
  KEY `out_mchid` (`out_mchid`),
  KEY `applyment_id` (`applyment_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='进件商户表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_applyments_merchant`
--

LOCK TABLES `pay_applyments_merchant` WRITE;
/*!40000 ALTER TABLE `pay_applyments_merchant` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_applyments_merchant` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_balance_log`
--

DROP TABLE IF EXISTS `pay_balance_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_balance_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uid` int(11) unsigned NOT NULL,
  `type` varchar(20) NOT NULL,
  `money` decimal(10,2) NOT NULL,
  `balance` decimal(10,2) NOT NULL,
  `trade_no` char(19) DEFAULT NULL,
  `remark` varchar(255) DEFAULT NULL,
  `addtime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`),
  KEY `type` (`type`),
  KEY `trade_no` (`trade_no`),
  KEY `addtime` (`addtime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_balance_log`
--

LOCK TABLES `pay_balance_log` WRITE;
/*!40000 ALTER TABLE `pay_balance_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_balance_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_batch`
--

DROP TABLE IF EXISTS `pay_batch`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_batch` (
  `batch` varchar(20) NOT NULL,
  `allmoney` decimal(10,2) NOT NULL,
  `count` int(11) NOT NULL DEFAULT '0',
  `time` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`batch`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_batch`
--

LOCK TABLES `pay_batch` WRITE;
/*!40000 ALTER TABLE `pay_batch` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_batch` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_blacklist`
--

DROP TABLE IF EXISTS `pay_blacklist`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_blacklist` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `type` tinyint(1) NOT NULL DEFAULT '0',
  `content` varchar(50) NOT NULL,
  `addtime` datetime NOT NULL,
  `endtime` datetime DEFAULT NULL,
  `remark` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `content` (`content`,`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_blacklist`
--

LOCK TABLES `pay_blacklist` WRITE;
/*!40000 ALTER TABLE `pay_blacklist` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_blacklist` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_cache`
--

DROP TABLE IF EXISTS `pay_cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_cache` (
  `k` varchar(64) NOT NULL,
  `v` longtext,
  `expire` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_cache`
--

LOCK TABLES `pay_cache` WRITE;
/*!40000 ALTER TABLE `pay_cache` DISABLE KEYS */;

/*!40000 ALTER TABLE `pay_cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_channel`
--

DROP TABLE IF EXISTS `pay_channel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_channel` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `mode` tinyint(1) DEFAULT '0',
  `type` int(11) unsigned NOT NULL,
  `plugin` varchar(30) NOT NULL,
  `name` varchar(30) NOT NULL,
  `rate` decimal(5,2) NOT NULL DEFAULT '100.00',
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `apptype` varchar(50) DEFAULT NULL,
  `daytop` int(10) DEFAULT '0',
  `daystatus` tinyint(1) DEFAULT '0',
  `paymin` varchar(10) DEFAULT NULL,
  `paymax` varchar(10) DEFAULT NULL,
  `appwxmp` int(11) DEFAULT NULL,
  `appwxa` int(11) DEFAULT NULL,
  `costrate` decimal(5,2) DEFAULT NULL,
  `config` text,
  `daymaxorder` int(10) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_channel`
--

LOCK TABLES `pay_channel` WRITE;
/*!40000 ALTER TABLE `pay_channel` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_channel` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_config`
--

DROP TABLE IF EXISTS `pay_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_config` (
  `k` varchar(64) NOT NULL,
  `v` text,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_config`
--

LOCK TABLES `pay_config` WRITE;
/*!40000 ALTER TABLE `pay_config` DISABLE KEYS */;
INSERT INTO `pay_config` VALUES ('admin_login_path',''),('admin_login_path_enabled','0'),('admin_paypwd',''),('admin_pwd',''),('admin_user','admin'),('alipay_aes_key',''),('alipay_getmobile','0'),('alipay_mini_login','0'),('alipay_paymode','0'),('alipay_qrcode_url',''),('alipay_qrpaylogin','0'),('alipay_settle_check','0'),('alipay_settle_notice','0'),('alipay_wappaylogin','0'),('alipay_web_login','0'),('alipay_web_login_all','0'),('apiurl',''),('appurl',''),('auto_check_channel','1'),('auto_check_notify','0'),('auto_check_payip','0'),('auto_check_payspeed','0'),('auto_check_sucrate','0'),('auto_settle_money',''),('black_payact','0'),('blockalert','温馨提醒该商品禁止出售，如有疑问请联系网站客服！'),('blockname',''),('build','2026-06-13'),('captcha_id',''),('captcha_key',''),('captcha_open','1'),('captcha_open_login','0'),('captcha_open_test','0'),('captcha_version','0'),('cdnpublic','0'),('cert_aliyunid',''),('cert_aliyunkey',''),('cert_aliyunsceneid',''),('cert_appcode',''),('cert_appcode2',''),('cert_channel','0'),('cert_corpopen','0'),('cert_force','0'),('cert_money',''),('cert_open','1'),('cert_qcloudid',''),('cert_qcloudkey',''),('check_channel_failcount',''),('check_channel_ids',''),('check_channel_notice','0'),('check_channel_second',''),('check_notify_count',''),('check_notify_notice','0'),('check_payip_count',''),('check_payip_second',''),('check_paymsg',''),('check_paymsg_notice','0'),('check_payspeed_count',''),('check_payspeed_days',''),('check_payspeed_second',''),('check_sucrate_count',''),('check_sucrate_notice','0'),('check_sucrate_second',''),('check_sucrate_value',''),('close_keylogin','0'),('cronkey',''),('cron_auto_monitor','1'),('cron_fail_notify','1'),('cron_max_fail_count','3'),('cron_monitor_interval','30'),('description','无限支付是专业的免签约支付产品，完美解决支付难题，一站式接入支付宝，微信，财付通，QQ钱包,微信wap，帮助开发者快速集成到自己相应产品，效率高，见效快，费率低！'),('direct_settle_time','0'),('email',''),('forceqq','0'),('group_buy','1'),('homepage','0'),('homepage_url',''),('invite_apply_rate',''),('invite_groupbuy_rate',''),('invite_mode','0'),('invite_open','0'),('invite_order_fee','0'),('invite_order_type','0'),('invite_rate','0.00'),('invite_sucrate','0'),('invite_transfer','0'),('invite_withdraw','0'),('jscode',''),('keywords','支付,免签约支付,支付宝支付,微信支付'),('kfqq',''),('lang','zh-cn'),('localdate','Y-m-d'),('localtime','H:i:s'),('localtimeoffset','8'),('localtimezone','Asia/Shanghai'),('localurl',''),('login_forbid','0'),('login_msg',''),('login_msg_expire','0'),('login_msg_notice','0'),('login_qq','0'),('login_weixin_mini','0'),('login_weixin_scan','0'),('logo',''),('lookpwd',''),('mail_host',''),('mail_port',''),('mail_pwd',''),('mail_type','1'),('mail_user',''),('modular','0'),('moneyname','余额'),('money_limit','0'),('money_limit_max','0'),('money_limit_min','0'),('newconfig','1'),('onecode','0'),('orderdate','Ymd'),('orderprefix',''),('ordersuffix',''),('orgname','无限支付'),('payadd','0'),('payadd_money','0.00'),('payadd_rate','0.00'),('payadd_type','0'),('payapi_balance_insufficient_bloc','1'),('payapi_balance_insufficient_block','1'),('payapi_default_mode','0'),('payapi_fee_deduct_balance','1'),('payapi_fee_show','1'),('payapi_official_open','1'),('payapi_user_open','0'),('payfee_lessthan',''),('payfee_mincost',''),('payguarantee','0'),('payguarantee_money','0.00'),('payguarantee_rate','0.00'),('payguarantee_type','0'),('paytransfer','0'),('paytransfer_money','0.00'),('paytransfer_rate','0.00'),('paytransfer_type','0'),('pay_domain_forbid','0'),('pay_domain_open','0'),('plugin_alipay_mini',''),('plugin_weixin_mini',''),('private_key',''),('public_key',''),('qqqun',''),('qq_aes_key',''),('qq_appid',''),('qq_appkey',''),('qq_h5paylogin','0'),('qq_open','0'),('qq_paymode','0'),('qq_settle_check','0'),('qq_settle_notice','0'),('qq_web_login','0'),('recharge','1'),('refund_fee_type','0'),('regcode','0'),('regcode_type','0'),('regtype','0'),('reg_input_settle','0'),('reg_open','0'),('reg_pay','0'),('reg_pay_price',''),('reg_pay_uid','1'),('risk','0'),('risk_pay','0'),('risk_pay_count','0'),('risk_pay_day','0'),('risk_pay_expire','0'),('risk_pay_msg',''),('risk_pay_notice','0'),('risk_pay_second','0'),('risk_pay_value','0'),('risk_url','0'),('risk_url_count','0'),('risk_url_day','0'),('risk_url_expire','0'),('risk_url_msg',''),('risk_url_notice','0'),('risk_url_second','0'),('risk_url_value','0'),('settle_alipay','1'),('settle_bank','0'),('settle_fee','0'),('settle_fee_max',''),('settle_fee_min',''),('settle_maxlimit',''),('settle_money','0'),('settle_open','3'),('settle_qq','0'),('settle_qqpay','0'),('settle_rate','0'),('settle_time','0'),('settle_transfer','0'),('settle_transfermax',''),('settle_type','0'),('settle_wxpay','0'),('sign_type','0'),('sitename','无限支付'),('sms_apikey',''),('sms_bao_pwd',''),('sms_bao_user',''),('sms_channel','0'),('sms_open','0'),('sms_sign',''),('sms_template',''),('sms_type','0'),('syskey',''),('template','Bc_danger'),('test_open','1'),('test_pay_uid','1'),('title','无限支付'),('tongji_cachetime','0'),('transfer_alipay','0'),('transfer_bank','0'),('transfer_fee','0'),('transfer_money','0'),('transfer_qq','0'),('transfer_rate','0'),('transfer_wxpay','0'),('update','2026-05-05'),('update_server','backup1'),('userdeposit','0'),('userdeposit_money','0'),('userdeposit_rate','0'),('userdeposit_type','0'),('usertransfer','0'),('usertransfer_money','0'),('usertransfer_rate','0'),('usertransfer_type','0'),('user_deposit','0'),('user_deposit_day',''),('user_deposit_min',''),('user_pay_msg',''),('user_profitsharing','0'),('user_refund','0'),('user_reg_msg',''),('user_review','0'),('user_settings_edit','0'),('user_style','0'),('user_transfer','0'),('user_transfer_money','0'),('user_transfer_rate','0'),('user_transfer_type','0'),('verifytype','0'),('version','1.0.0'),('voice_devid',''),('voice_order','0'),('voice_pay','0'),('voice_refund','0'),('voice_settle','0'),('voice_transfer','0'),('wechat_aes_key',''),('wechat_appid',''),('wechat_appkey',''),('wechat_h5paylogin','0'),('wechat_open','0'),('wechat_paymode','0'),('wechat_settle_check','0'),('wechat_settle_notice','0'),('wechat_web_login','0'),('wxpay_aes_key',''),('wxpay_appid',''),('wxpay_mchid',''),('wxpay_open','0'),('wx_mini_login','0'),('wx_qrlogin','0'),('wx_settle_check','0'),('wx_settle_notice','0');
/*!40000 ALTER TABLE `pay_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_cron_log`
--

DROP TABLE IF EXISTS `pay_cron_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_cron_log` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` int(11) unsigned NOT NULL COMMENT '任务ID',
  `task_type` varchar(30) NOT NULL COMMENT '任务类型',
  `start_time` datetime NOT NULL COMMENT '开始时间',
  `end_time` datetime DEFAULT NULL COMMENT '结束时间',
  `duration` int(11) DEFAULT NULL COMMENT '执行耗时(毫秒)',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '执行状态:0执行中,1成功,2失败',
  `result` text COMMENT '执行结果',
  `error_msg` text COMMENT '错误信息',
  `retry_count` int(11) NOT NULL DEFAULT '0' COMMENT '重试次数',
  `trigger_type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '触发方式:0自动,1手动,2重试',
  `trigger_ip` varchar(50) DEFAULT NULL COMMENT '触发IP',
  PRIMARY KEY (`id`),
  KEY `task_id` (`task_id`),
  KEY `task_type` (`task_type`),
  KEY `start_time` (`start_time`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='计划任务执行日志表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_cron_log`
--

LOCK TABLES `pay_cron_log` WRITE;
/*!40000 ALTER TABLE `pay_cron_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_cron_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_cron_task`
--

DROP TABLE IF EXISTS `pay_cron_task`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_cron_task` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL COMMENT '任务名称',
  `type` varchar(30) NOT NULL COMMENT '任务类型标识',
  `url` varchar(255) NOT NULL COMMENT '执行URL',
  `schedule_type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '调度类型:0每日一次,1间隔执行',
  `schedule_interval` int(11) DEFAULT NULL COMMENT '间隔时间(秒)',
  `schedule_time` time DEFAULT NULL COMMENT '每日执行时间',
  `last_time` datetime DEFAULT NULL COMMENT '上次执行时间',
  `last_status` tinyint(1) DEFAULT '0' COMMENT '上次执行状态:0未执行,1成功,2失败',
  `last_result` text COMMENT '上次执行结果',
  `next_time` datetime DEFAULT NULL COMMENT '下次预期执行时间',
  `fail_count` int(11) NOT NULL DEFAULT '0' COMMENT '连续失败次数',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '任务状态:0禁用,1启用',
  `auto_retry` tinyint(1) NOT NULL DEFAULT '1' COMMENT '失败自动重试',
  `max_retry` int(11) NOT NULL DEFAULT '3' COMMENT '最大重试次数',
  `notify_on_fail` tinyint(1) NOT NULL DEFAULT '1' COMMENT '失败时通知',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `type` (`type`),
  KEY `status` (`status`),
  KEY `next_time` (`next_time`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8 COMMENT='计划任务配置表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_cron_task`
--

LOCK TABLES `pay_cron_task` WRITE;
/*!40000 ALTER TABLE `pay_cron_task` DISABLE KEYS */;
INSERT INTO `pay_cron_task` VALUES (1,'订单统计任务','order','cron.php?do=order',0,NULL,'00:05:00',NULL,0,NULL,NULL,0,1,1,3,1,NULL,NULL),(2,'自动生成结算任务','settle','cron.php?do=settle',0,NULL,'00:10:00',NULL,0,NULL,NULL,0,1,1,3,1,NULL,NULL),(3,'订单异步通知重试任务','notify','cron.php?do=notify',1,60,NULL,NULL,0,NULL,NULL,0,1,1,5,0,NULL,NULL);
/*!40000 ALTER TABLE `pay_cron_task` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_domain`
--

DROP TABLE IF EXISTS `pay_domain`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_domain` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `uid` int(11) NOT NULL DEFAULT '0',
  `domain` varchar(128) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `addtime` datetime DEFAULT NULL,
  `endtime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `domain` (`domain`,`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_domain`
--

LOCK TABLES `pay_domain` WRITE;
/*!40000 ALTER TABLE `pay_domain` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_domain` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_fee_config`
--

DROP TABLE IF EXISTS `pay_fee_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_fee_config` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  `pay_type` int(11) NOT NULL DEFAULT '0',
  `pay_mode` tinyint(1) NOT NULL DEFAULT '2',
  `min_money` decimal(10,2) NOT NULL DEFAULT '0.00',
  `max_money` decimal(10,2) NOT NULL DEFAULT '0.00',
  `fee_type` tinyint(1) NOT NULL DEFAULT '0',
  `fee_value` decimal(10,2) NOT NULL DEFAULT '0.00',
  `fee_min` decimal(10,2) NOT NULL DEFAULT '0.00',
  `fee_max` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `addtime` datetime DEFAULT NULL,
  `updatetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pay_type` (`pay_type`),
  KEY `pay_mode` (`pay_mode`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_fee_config`
--

LOCK TABLES `pay_fee_config` WRITE;
/*!40000 ALTER TABLE `pay_fee_config` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_fee_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_group`
--

DROP TABLE IF EXISTS `pay_group`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_group` (
  `gid` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(30) NOT NULL,
  `info` varchar(1024) DEFAULT NULL,
  `isbuy` tinyint(1) NOT NULL DEFAULT '0',
  `price` decimal(10,2) DEFAULT NULL,
  `sort` int(10) NOT NULL DEFAULT '0',
  `expire` int(10) NOT NULL DEFAULT '0',
  `config` text,
  `settings` text,
  `visible` varchar(30) DEFAULT NULL,
  `index` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`gid`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_group`
--

LOCK TABLES `pay_group` WRITE;
/*!40000 ALTER TABLE `pay_group` DISABLE KEYS */;
INSERT INTO `pay_group` VALUES (1,'默认用户组','{\"1\":{\"type\":\"channel\",\"channel\":\"-1\",\"rate\":\"\"},\"2\":{\"type\":\"channel\",\"channel\":\"-1\",\"rate\":\"\"},\"3\":{\"type\":\"\",\"channel\":\"0\",\"rate\":\"\"},\"4\":{\"type\":\"\",\"channel\":\"0\",\"rate\":\"\"},\"5\":{\"type\":\"\",\"channel\":\"0\",\"rate\":\"\"},\"6\":{\"type\":\"\",\"channel\":\"0\",\"rate\":\"\"},\"7\":{\"type\":\"channel\",\"channel\":\"-4\",\"rate\":\"\"}}',0,NULL,0,0,'{\"transfer_alipay\":\"\",\"transfer_wxpay\":\"\",\"transfer_qqpay\":\"\",\"transfer_bank\":\"\",\"settle_open\":\"\",\"settle_type\":\"\",\"settle_transfer\":\"\",\"settle_rate\":\"\",\"recharge\":\"\",\"onecode\":\"\",\"user_transfer\":\"\",\"transfer_rate\":\"\",\"invite_open\":\"\",\"invite_rate\":\"\",\"user_deposit\":\"\",\"pay_domain_forbid\":\"\",\"direct_settle_time\":\"\",\"pay_payaddstart\":\"\",\"pay_payaddmin\":\"\",\"pay_payaddmax\":\"\",\"applyments_free\":\"0\"}','',NULL,0);
/*!40000 ALTER TABLE `pay_group` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_invitecode`
--

DROP TABLE IF EXISTS `pay_invitecode`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_invitecode` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `addtime` datetime NOT NULL,
  `usetime` datetime DEFAULT NULL,
  `uid` int(11) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_invitecode`
--

LOCK TABLES `pay_invitecode` WRITE;
/*!40000 ALTER TABLE `pay_invitecode` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_invitecode` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_log`
--

DROP TABLE IF EXISTS `pay_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` int(11) NOT NULL DEFAULT '0',
  `type` varchar(20) DEFAULT NULL,
  `date` datetime NOT NULL,
  `ip` varchar(50) DEFAULT NULL,
  `city` varchar(20) DEFAULT NULL,
  `data` text,
  PRIMARY KEY (`id`),
  KEY `logincheck` (`ip`,`date`,`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_log`
--

LOCK TABLES `pay_log` WRITE;
/*!40000 ALTER TABLE `pay_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_order`
--

DROP TABLE IF EXISTS `pay_order`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_order` (
  `trade_no` char(19) NOT NULL,
  `out_trade_no` varchar(150) NOT NULL,
  `api_trade_no` varchar(150) DEFAULT NULL,
  `uid` int(11) unsigned NOT NULL,
  `tid` tinyint(11) unsigned NOT NULL DEFAULT '0',
  `type` int(10) unsigned NOT NULL,
  `channel` int(10) unsigned NOT NULL,
  `name` varchar(64) NOT NULL,
  `money` decimal(10,2) NOT NULL,
  `realmoney` decimal(10,2) DEFAULT NULL,
  `usdtpro` decimal(16,6) DEFAULT NULL COMMENT 'USDT金额',
  `getmoney` decimal(10,2) DEFAULT NULL,
  `profitmoney` decimal(10,2) DEFAULT NULL,
  `refundmoney` decimal(10,2) DEFAULT NULL,
  `notify_url` varchar(255) DEFAULT NULL,
  `return_url` varchar(255) DEFAULT NULL,
  `param` varchar(255) DEFAULT NULL,
  `addtime` datetime NOT NULL,
  `endtime` datetime DEFAULT NULL,
  `date` date DEFAULT NULL,
  `domain` varchar(64) DEFAULT NULL,
  `domain2` varchar(64) DEFAULT NULL,
  `ip` varchar(50) DEFAULT NULL,
  `buyer` varchar(100) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `notify` int(5) NOT NULL DEFAULT '0',
  `notifytime` datetime DEFAULT NULL,
  `invite` int(11) unsigned NOT NULL DEFAULT '0',
  `invitemoney` decimal(10,2) DEFAULT NULL,
  `combine` tinyint(1) NOT NULL DEFAULT '0',
  `profits` int(11) NOT NULL DEFAULT '0',
  `profits2` int(11) NOT NULL DEFAULT '0',
  `settle` tinyint(1) NOT NULL DEFAULT '0',
  `subchannel` int(11) NOT NULL DEFAULT '0',
  `payurl` varchar(500) DEFAULT NULL,
  `ext` text,
  `version` tinyint(1) NOT NULL DEFAULT '0',
  `bill_trade_no` varchar(150) DEFAULT NULL,
  `bill_mch_trade_no` varchar(150) DEFAULT NULL,
  `mobile` varchar(100) DEFAULT NULL,
  `pay_mode` tinyint(1) NOT NULL DEFAULT '0' COMMENT '支付模式:0=官方代收,1=自有接口',
  `fee` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '平台手续费',
  `fee_mode` tinyint(1) NOT NULL DEFAULT '0' COMMENT '手续费模式:0=余额扣费,1=订单加费',
  `payapi_id` int(11) NOT NULL DEFAULT '0' COMMENT '用户自有接口ID,0=官方代收',
  PRIMARY KEY (`trade_no`),
  KEY `uid` (`uid`),
  KEY `out_trade_no` (`out_trade_no`,`uid`),
  KEY `api_trade_no` (`api_trade_no`),
  KEY `bill_trade_no` (`bill_trade_no`),
  KEY `bill_mch_trade_no` (`bill_mch_trade_no`),
  KEY `date` (`date`),
  KEY `idx_status_addtime` (`status`,`addtime`),
  KEY `idx_uid_status_addtime` (`uid`,`status`,`addtime`),
  KEY `idx_channel_status_addtime` (`channel`,`status`,`addtime`),
  KEY `idx_notify_notifytime` (`notify`,`notifytime`),
  KEY `idx_date_status` (`date`,`status`),
  KEY `idx_addtime` (`addtime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_order`
--

LOCK TABLES `pay_order` WRITE;
/*!40000 ALTER TABLE `pay_order` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_order` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_payapi_log`
--

DROP TABLE IF EXISTS `pay_payapi_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_payapi_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uid` int(11) unsigned NOT NULL,
  `payapi_id` int(11) NOT NULL DEFAULT '0',
  `trade_no` char(19) NOT NULL,
  `type` int(11) unsigned NOT NULL,
  `plugin` varchar(30) NOT NULL,
  `pay_mode` tinyint(1) NOT NULL DEFAULT '0',
  `money` decimal(10,2) NOT NULL,
  `fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `request_data` text,
  `response_data` text,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `ip` varchar(50) DEFAULT NULL,
  `addtime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `callback_time` datetime DEFAULT NULL,
  `callback_status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`),
  KEY `trade_no` (`trade_no`),
  KEY `pay_mode` (`pay_mode`),
  KEY `status` (`status`),
  KEY `addtime` (`addtime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_payapi_log`
--

LOCK TABLES `pay_payapi_log` WRITE;
/*!40000 ALTER TABLE `pay_payapi_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_payapi_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_plugin`
--

DROP TABLE IF EXISTS `pay_plugin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_plugin` (
  `name` varchar(30) NOT NULL,
  `showname` varchar(60) DEFAULT NULL,
  `author` varchar(60) DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `types` varchar(50) DEFAULT NULL,
  `transtypes` varchar(50) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态 0禁用 1启用',
  `config` text COMMENT '插件配置JSON',
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_plugin`
--

LOCK TABLES `pay_plugin` WRITE;
/*!40000 ALTER TABLE `pay_plugin` DISABLE KEYS */;
INSERT INTO `pay_plugin` VALUES ('adapay','AdaPay聚合支付','AdaPay','https://www.adapay.tech/','alipay,wxpay,bank',NULL,1,NULL),('alipay','支付宝官方支付','支付宝','https://b.alipay.com/signing/productSetV2.htm','alipay','alipay,bank',1,NULL),('alipaycode','支付宝免签约码支付','支付宝','https://open.alipay.com/','alipay',NULL,1,NULL),('alipayd','支付宝官方支付直付通版','支付宝','https://b.alipay.com/signing/productSetV2.htm','alipay',NULL,1,NULL),('alipayg','支付宝国际版','Antom','https://www.antom.com/','alipay',NULL,1,NULL),('alipayhk','AlipayHK','支付宝','https://global.alipay.com/','alipay',NULL,1,NULL),('alipaynck','支付宝免CK支付','支付宝','https://open.alipay.com','alipay',NULL,1,NULL),('alipayrp','支付宝现金红包','支付宝','https://b.alipay.com/signing/productSetV2.htm','alipay',NULL,1,NULL),('alipaysl','支付宝官方支付服务商版','支付宝','https://b.alipay.com/signing/productSetV2.htm','alipay',NULL,1,NULL),('allinpay','通联支付','通联','https://www.allinpay.com/','alipay,wxpay,qqpay,bank',NULL,1,NULL),('chinaums','银联商务','银联商务','https://open.chinaums.com/','alipay,wxpay,bank',NULL,1,NULL),('dinpay','智付','智付','https://www.dinpay.com/','alipay,wxpay,bank',NULL,1,NULL),('duolabao','哆啦宝支付','哆啦宝','http://www.duolabao.com/','alipay,wxpay,qqpay,bank,jdpay',NULL,1,NULL),('easypay','易生支付','易生','https://www.easypay.com.cn/','alipay,wxpay,bank',NULL,1,NULL),('epay','彩虹易支付','彩虹','','alipay,qqpay,wxpay,bank,jdpay',NULL,1,NULL),('epayn','彩虹易支付V2','彩虹','','alipay,qqpay,wxpay,bank,jdpay','alipay,wxpay,qqpay,bank',1,NULL),('fubei','付呗聚合支付','付呗','https://www.51fubei.com/','alipay,wxpay,bank',NULL,1,NULL),('fuiou2','富友支付(合作方)','富友','https://www.fuiou.com/','alipay,wxpay,bank',NULL,1,NULL),('haipay','海科聚合支付','海科融通','https://www.hkrt.cn/','alipay,wxpay,bank',NULL,1,NULL),('heepay','汇付宝','汇付宝','https://www.heepay.com/','alipay,wxpay,bank','alipay,wxpay,bank',1,NULL),('hlpay','汇联支付','汇联','https://www.huilianlink.com/','alipay,wxpay,bank','alipay,wxpay',1,NULL),('hnapay','新生支付','新生支付','https://www.hnapay.com/','alipay,wxpay,bank','bank',1,NULL),('huifu','汇付斗拱平台','汇付天下','https://paas.huifu.com/','alipay,wxpay,bank,ecny',NULL,1,NULL),('huolian','火脸支付','火脸','https://www.lianok.com/','alipay,wxpay,bank',NULL,1,NULL),('jdpay','京东支付','京东支付','https://www.jdpay.com/','jdpay',NULL,1,NULL),('jeepay','Jeepay聚合支付','Jeepay','http://www.xxpay.org/','alipay,wxpay,bank','alipay,wxpay,bank',1,NULL),('jlpay','嘉联支付','嘉联支付','https://www.jlpay.com/','alipay,wxpay,bank',NULL,1,NULL),('kuaiqian','快钱支付','快钱','https://www.99bill.com/','alipay,wxpay,bank','bank',1,NULL),('lakala','拉卡拉','拉卡拉','https://www.lakala.com/','alipay,wxpay,bank',NULL,1,NULL),('leshua','乐刷聚合支付','乐刷','http://www.leshuazf.com/','alipay,wxpay,bank',NULL,1,NULL),('ltzf','蓝兔支付','蓝兔支付','https://www.ltzf.cn/','alipay,wxpay',NULL,1,NULL),('mepay','码支付','无限支付','https://nvvs.cn/','alipay,wxpay,qqpay',NULL,1,NULL),('passpay','精秀支付','精秀','https://www.jxpays.com/','alipay,wxpay,qqpay,bank',NULL,1,NULL),('paypal','PayPal','PayPal','https://www.paypal.com/','paypal',NULL,1,NULL),('qqpay','QQ钱包官方支付','QQ钱包','https://mp.qpay.tenpay.com/','qqpay','qqpay',1,NULL),('sandpay','杉德支付','杉德','https://www.sandpay.com.cn/','alipay,wxpay,bank','bank',1,NULL),('shengpay','盛付通','盛付通','https://www.shengpay.com/','alipay,wxpay,bank',NULL,1,NULL),('stripe','Stripe','Stripe','https://stripe.com/','alipay,wxpay,bank,paypal',NULL,1,NULL),('suixingpay','随行付','随行付','https://www.suixingpay.com/','alipay,wxpay,bank',NULL,1,NULL),('swiftpass','威富通RSA','威富通','https://www.swiftpass.cn/','alipay,wxpay,qqpay,bank,jdpay',NULL,1,NULL),('swiftpass2','威富通MD5','威富通','https://www.swiftpass.cn/','alipay,wxpay,qqpay,bank,jdpay',NULL,1,NULL),('umfpay','联动优势','联动优势','https://xy.umfintech.com/','alipay,wxpay,bank',NULL,1,NULL),('unionpay','银联前置','银联','http://www.95516.com/','alipay,wxpay,qqpay,bank,jdpay',NULL,1,NULL),('usdtpro','USDTPRO V2','QQ1606621674','','usdt,qqpay',NULL,1,NULL),('vmq','V免签','V免签','https://github.com/szvone/vmqphp','alipay,qqpay,wxpay',NULL,1,NULL),('woaizf','我爱支付','我爱支付','https://www.52zhifu.com/','alipay,wxpay,qqpay,bank','alipay,wxpay',1,NULL),('workwxpay','企业微信CRM/收银工具','企业微信CRM/收银工具','https://work.weixin.qq.com','wxpay',NULL,1,NULL),('wxpay','微信官方支付','微信','https://pay.weixin.qq.com/','wxpay','wxpay,bank',1,NULL),('wxpayn','微信官方支付V3','微信','https://pay.weixin.qq.com/','wxpay','wxpay',1,NULL),('wxpayng','微信支付国际版V3','微信','https://pay.weixin.qq.com/','wxpay',NULL,1,NULL),('wxpaynp','微信官方支付V3服务商版','微信','https://pay.weixin.qq.com/partner/public/home','wxpay',NULL,1,NULL),('wxpaysl','微信官方支付服务商版','微信','https://pay.weixin.qq.com/partner/public/home','wxpay',NULL,1,NULL),('xorpay','XorPay','XorPay','https://xorpay.com/','alipay,wxpay',NULL,1,NULL),('xsy','新生易','新生易','https://www.hnapay.com/','wxpay,alipay,bank',NULL,1,NULL),('xunhupay','虎皮椒支付','虎皮椒','https://www.xunhupay.com/','alipay,wxpay',NULL,1,NULL),('yeepay','易宝支付','易宝支付','https://www.yeepay.com/','alipay,wxpay,bank',NULL,1,NULL),('yinyingtong','银盈通支付','银盈通','http://www.yinyingtong.com/','alipay,wxpay,bank',NULL,1,NULL),('ysepay','银盛支付','银盛支付','https://www.ysepay.com/','alipay,qqpay,wxpay,bank',NULL,1,NULL),('yseqt','银盛e企通','银盛','https://www.ysepay.com/','alipay,wxpay,bank','bank',1,NULL),('zhangyishou','掌易收聚合支付','掌易收','http://www.zhangyishou.com/','alipay,qqpay,wxpay,bank','alipay,bank',1,NULL),('zyu','知宇支付','知宇','','alipay,qqpay,wxpay,bank',NULL,1,NULL);
/*!40000 ALTER TABLE `pay_plugin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_plugin_miniprogram_order`
--

DROP TABLE IF EXISTS `pay_plugin_miniprogram_order`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_plugin_miniprogram_order` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `trade_no` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '系统订单号',
  `platform` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '支付平台:wx/alipay',
  `platform_trade_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '平台订单号',
  `prepay_id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '微信预支付ID',
  `mini_openid` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '小程序用户openid',
  `scene` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '场景值',
  `device_info` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '设备信息',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0待支付 1已支付 2已关闭',
  `notify_data` text COLLATE utf8mb4_unicode_ci COMMENT '异步通知原始数据',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `trade_no` (`trade_no`),
  KEY `platform_trade_no` (`platform_trade_no`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='小程序订单扩展表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_plugin_miniprogram_order`
--

LOCK TABLES `pay_plugin_miniprogram_order` WRITE;
/*!40000 ALTER TABLE `pay_plugin_miniprogram_order` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_plugin_miniprogram_order` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_plugin_miniprogram_user`
--

DROP TABLE IF EXISTS `pay_plugin_miniprogram_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_plugin_miniprogram_user` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `uid` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '系统用户ID',
  `openid` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '微信openid',
  `unionid` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '微信unionid',
  `alipay_user_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '支付宝用户ID',
  `nickname` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '昵称',
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '头像',
  `platform` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '平台:wx/alipay',
  `session_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '微信session_key',
  `access_token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '访问令牌',
  `token_expire` int(11) NOT NULL DEFAULT '0' COMMENT '令牌过期时间',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `openid_platform` (`openid`,`platform`),
  KEY `uid` (`uid`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='小程序用户关联表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_plugin_miniprogram_user`
--

LOCK TABLES `pay_plugin_miniprogram_user` WRITE;
/*!40000 ALTER TABLE `pay_plugin_miniprogram_user` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_plugin_miniprogram_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_psorder`
--

DROP TABLE IF EXISTS `pay_psorder`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_psorder` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `rid` int(11) NOT NULL,
  `trade_no` char(19) NOT NULL,
  `api_trade_no` varchar(150) NOT NULL,
  `sub_trade_no` varchar(25) DEFAULT NULL,
  `settle_no` varchar(150) DEFAULT NULL,
  `money` decimal(10,2) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `result` text,
  `addtime` datetime DEFAULT NULL,
  `delay` tinyint(1) NOT NULL DEFAULT '0',
  `rdata` text,
  PRIMARY KEY (`id`),
  KEY `trade_no` (`trade_no`),
  KEY `addtime` (`addtime`,`delay`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_psorder`
--

LOCK TABLES `pay_psorder` WRITE;
/*!40000 ALTER TABLE `pay_psorder` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_psorder` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_psreceiver`
--

DROP TABLE IF EXISTS `pay_psreceiver`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_psreceiver` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `channel` int(11) NOT NULL,
  `subchannel` int(11) DEFAULT NULL,
  `uid` int(11) DEFAULT NULL,
  `account` varchar(128) NOT NULL,
  `name` varchar(50) DEFAULT NULL,
  `rate` varchar(10) DEFAULT NULL,
  `minmoney` varchar(10) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `addtime` datetime DEFAULT NULL,
  `info` varchar(1024) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `channel` (`channel`,`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_psreceiver`
--

LOCK TABLES `pay_psreceiver` WRITE;
/*!40000 ALTER TABLE `pay_psreceiver` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_psreceiver` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_record`
--

DROP TABLE IF EXISTS `pay_record`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_record` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` int(11) NOT NULL,
  `action` tinyint(1) NOT NULL DEFAULT '0',
  `money` decimal(10,2) NOT NULL,
  `oldmoney` decimal(10,2) NOT NULL,
  `newmoney` decimal(10,2) NOT NULL,
  `type` varchar(20) DEFAULT NULL,
  `trade_no` varchar(64) DEFAULT NULL,
  `date` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`),
  KEY `trade_no` (`trade_no`),
  KEY `idx_uid_trade_no_date` (`uid`,`trade_no`,`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_record`
--

LOCK TABLES `pay_record` WRITE;
/*!40000 ALTER TABLE `pay_record` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_record` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_refundorder`
--

DROP TABLE IF EXISTS `pay_refundorder`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_refundorder` (
  `refund_no` char(19) NOT NULL,
  `out_refund_no` varchar(150) NOT NULL,
  `trade_no` char(19) NOT NULL,
  `uid` int(11) NOT NULL DEFAULT '0',
  `money` decimal(10,2) NOT NULL,
  `reducemoney` decimal(10,2) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `addtime` datetime DEFAULT NULL,
  `endtime` datetime DEFAULT NULL,
  PRIMARY KEY (`refund_no`),
  KEY `out_refund_no` (`out_refund_no`,`uid`),
  KEY `trade_no` (`trade_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_refundorder`
--

LOCK TABLES `pay_refundorder` WRITE;
/*!40000 ALTER TABLE `pay_refundorder` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_refundorder` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_regcode`
--

DROP TABLE IF EXISTS `pay_regcode`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_regcode` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` int(11) NOT NULL DEFAULT '0',
  `scene` varchar(20) NOT NULL DEFAULT '',
  `type` tinyint(1) NOT NULL DEFAULT '0',
  `code` varchar(32) NOT NULL,
  `to` varchar(32) DEFAULT NULL,
  `time` int(11) NOT NULL,
  `ip` varchar(50) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `errcount` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `code` (`to`,`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_regcode`
--

LOCK TABLES `pay_regcode` WRITE;
/*!40000 ALTER TABLE `pay_regcode` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_regcode` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_risk`
--

DROP TABLE IF EXISTS `pay_risk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_risk` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` int(11) NOT NULL DEFAULT '0',
  `type` tinyint(1) NOT NULL DEFAULT '0',
  `url` varchar(64) DEFAULT NULL,
  `content` varchar(64) DEFAULT NULL,
  `date` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_risk`
--

LOCK TABLES `pay_risk` WRITE;
/*!40000 ALTER TABLE `pay_risk` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_risk` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_roll`
--

DROP TABLE IF EXISTS `pay_roll`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_roll` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `type` int(11) unsigned NOT NULL,
  `name` varchar(30) NOT NULL,
  `kind` int(1) unsigned NOT NULL DEFAULT '0',
  `info` text,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `index` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_roll`
--

LOCK TABLES `pay_roll` WRITE;
/*!40000 ALTER TABLE `pay_roll` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_roll` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_service_messages`
--

DROP TABLE IF EXISTS `pay_service_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_service_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '自增ID',
  `user_uuid` varchar(64) NOT NULL COMMENT '关联用户唯一标识',
  `sender_type` varchar(16) NOT NULL COMMENT '发送方类型（user：用户，cs：客服）',
  `message_content` text NOT NULL COMMENT '消息内容',
  `send_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '发送时间',
  `is_read` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否已读（0：未读，1：已读）',
  PRIMARY KEY (`id`),
  KEY `user_uuid` (`user_uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='客服系统-对话消息表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_service_messages`
--

LOCK TABLES `pay_service_messages` WRITE;
/*!40000 ALTER TABLE `pay_service_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_service_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_service_settings`
--

DROP TABLE IF EXISTS `pay_service_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_service_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '自增ID',
  `setting_key` varchar(32) NOT NULL COMMENT '设置项键名',
  `setting_value` varchar(255) NOT NULL COMMENT '设置项值',
  `setting_note` varchar(128) NOT NULL COMMENT '设置项备注',
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COMMENT='客服系统-系统设置表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_service_settings`
--

LOCK TABLES `pay_service_settings` WRITE;
/*!40000 ALTER TABLE `pay_service_settings` DISABLE KEYS */;
INSERT INTO `pay_service_settings` VALUES (1,'refresh_seconds','2','自动刷新间隔（秒）'),(2,'user_tip_audio','../assets/files/send.mp3','前端用户收到消息提示音路径'),(3,'cs_tip_audio','../assets/files/send.mp3','后端客服收到消息提示音路径'),(5,'home_enabled','1',''),(6,'user_enabled','1','');
/*!40000 ALTER TABLE `pay_service_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_service_users`
--

DROP TABLE IF EXISTS `pay_service_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_service_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '自增ID',
  `user_uuid` varchar(64) NOT NULL COMMENT '用户唯一标识（前端生成）',
  `user_ip` varchar(32) NOT NULL COMMENT '用户IP地址',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `last_active` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '最后活跃时间',
  `user_name` varchar(100) DEFAULT '' COMMENT '用户名称',
  `user_avatar` varchar(255) DEFAULT '' COMMENT '用户头像',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_uuid` (`user_uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='客服系统-前端用户表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_service_users`
--

LOCK TABLES `pay_service_users` WRITE;
/*!40000 ALTER TABLE `pay_service_users` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_service_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_settle`
--

DROP TABLE IF EXISTS `pay_settle`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_settle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` int(11) NOT NULL,
  `batch` varchar(20) DEFAULT NULL,
  `auto` tinyint(1) NOT NULL DEFAULT '1',
  `type` tinyint(1) NOT NULL DEFAULT '1',
  `account` varchar(128) NOT NULL,
  `username` varchar(128) NOT NULL,
  `money` decimal(10,2) NOT NULL,
  `realmoney` decimal(10,2) NOT NULL,
  `addtime` datetime DEFAULT NULL,
  `endtime` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `transfer_no` varchar(64) DEFAULT NULL,
  `transfer_channel` int(10) unsigned DEFAULT NULL,
  `transfer_status` tinyint(1) NOT NULL DEFAULT '0',
  `transfer_result` varchar(64) DEFAULT NULL,
  `transfer_date` datetime DEFAULT NULL,
  `transfer_ext` text,
  `result` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`),
  KEY `batch` (`batch`),
  KEY `transfer_no` (`transfer_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_settle`
--

LOCK TABLES `pay_settle` WRITE;
/*!40000 ALTER TABLE `pay_settle` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_settle` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_subchannel`
--

DROP TABLE IF EXISTS `pay_subchannel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_subchannel` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `channel` int(11) NOT NULL,
  `uid` int(11) NOT NULL,
  `name` varchar(30) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `info` text,
  `addtime` datetime DEFAULT NULL,
  `usetime` datetime DEFAULT NULL,
  `apply_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `channel` (`channel`),
  KEY `uid` (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_subchannel`
--

LOCK TABLES `pay_subchannel` WRITE;
/*!40000 ALTER TABLE `pay_subchannel` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_subchannel` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_suborder`
--

DROP TABLE IF EXISTS `pay_suborder`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_suborder` (
  `sub_trade_no` varchar(25) NOT NULL,
  `trade_no` char(19) NOT NULL,
  `api_trade_no` varchar(150) DEFAULT NULL,
  `money` decimal(10,2) NOT NULL,
  `refundmoney` decimal(10,2) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `settle` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`sub_trade_no`),
  KEY `trade_no` (`trade_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_suborder`
--

LOCK TABLES `pay_suborder` WRITE;
/*!40000 ALTER TABLE `pay_suborder` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_suborder` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_transfer`
--

DROP TABLE IF EXISTS `pay_transfer`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_transfer` (
  `biz_no` char(19) NOT NULL,
  `out_biz_no` varchar(150) NOT NULL DEFAULT '',
  `pay_order_no` varchar(80) DEFAULT NULL,
  `uid` int(11) NOT NULL,
  `type` varchar(10) NOT NULL,
  `channel` int(10) unsigned NOT NULL,
  `account` varchar(128) NOT NULL,
  `username` varchar(128) DEFAULT NULL,
  `money` decimal(10,2) NOT NULL,
  `costmoney` decimal(10,2) DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `paytime` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `api` tinyint(1) NOT NULL DEFAULT '0',
  `desc` varchar(80) DEFAULT NULL,
  `result` varchar(80) DEFAULT NULL,
  `ext` text,
  PRIMARY KEY (`biz_no`),
  KEY `uid` (`uid`),
  KEY `out_biz_no` (`out_biz_no`,`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_transfer`
--

LOCK TABLES `pay_transfer` WRITE;
/*!40000 ALTER TABLE `pay_transfer` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_transfer` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_type`
--

DROP TABLE IF EXISTS `pay_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_type` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(30) NOT NULL,
  `device` int(1) unsigned NOT NULL DEFAULT '0',
  `showname` varchar(30) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `name` (`name`,`device`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_type`
--

LOCK TABLES `pay_type` WRITE;
/*!40000 ALTER TABLE `pay_type` DISABLE KEYS */;
INSERT INTO `pay_type` VALUES (1,'alipay',0,'支付宝',1),(2,'wxpay',0,'微信支付',1),(3,'qqpay',0,'QQ钱包',1),(4,'bank',0,'网银支付',1),(5,'jdpay',0,'京东支付',1),(6,'paypal',0,'PayPal',1),(7,'usdt',0,'USDT-TRC20',1);
/*!40000 ALTER TABLE `pay_type` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_user`
--

DROP TABLE IF EXISTS `pay_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_user` (
  `uid` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `gid` int(11) unsigned NOT NULL DEFAULT '0',
  `upid` int(11) unsigned NOT NULL DEFAULT '0',
  `key` varchar(32) NOT NULL,
  `pwd` varchar(32) DEFAULT NULL,
  `account` varchar(128) DEFAULT NULL,
  `username` varchar(128) DEFAULT NULL,
  `codename` varchar(32) DEFAULT NULL,
  `settle_id` tinyint(4) NOT NULL DEFAULT '1',
  `alipay_uid` varchar(32) DEFAULT NULL,
  `qq_uid` varchar(32) DEFAULT NULL,
  `wx_uid` varchar(32) DEFAULT NULL,
  `money` decimal(10,2) NOT NULL,
  `email` varchar(32) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `qq` varchar(20) DEFAULT NULL,
  `url` varchar(64) DEFAULT NULL,
  `cert` tinyint(4) NOT NULL DEFAULT '0',
  `certtype` tinyint(4) NOT NULL DEFAULT '0',
  `certmethod` tinyint(4) NOT NULL DEFAULT '0',
  `certno` varchar(18) DEFAULT NULL,
  `certname` varchar(32) DEFAULT NULL,
  `certtime` datetime DEFAULT NULL,
  `certtoken` varchar(64) DEFAULT NULL,
  `certcorpno` varchar(30) DEFAULT NULL,
  `certcorpname` varchar(80) DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `lasttime` datetime DEFAULT NULL,
  `endtime` datetime DEFAULT NULL,
  `level` tinyint(1) NOT NULL DEFAULT '1',
  `pay` tinyint(1) NOT NULL DEFAULT '1',
  `settle` tinyint(1) NOT NULL DEFAULT '1',
  `keylogin` tinyint(1) NOT NULL DEFAULT '1',
  `apply` tinyint(1) NOT NULL DEFAULT '0',
  `mode` tinyint(4) NOT NULL DEFAULT '0',
  `status` tinyint(4) NOT NULL DEFAULT '0',
  `refund` tinyint(1) NOT NULL DEFAULT '1',
  `transfer` tinyint(1) NOT NULL DEFAULT '0',
  `keytype` tinyint(1) NOT NULL DEFAULT '0',
  `publickey` varchar(500) DEFAULT NULL,
  `channelinfo` text,
  `ordername` varchar(255) DEFAULT NULL,
  `msgconfig` text,
  `msg_ids` text COMMENT '已读消息ID列表',
  `deleted_msg_ids` text COMMENT '已删除消息ID列表',
  `remain_money` varchar(20) DEFAULT NULL,
  `open_code` tinyint(1) NOT NULL DEFAULT '0',
  `deposit` decimal(10,2) DEFAULT NULL,
  `voice_devid` varchar(30) DEFAULT NULL,
  `voice_order` tinyint(1) NOT NULL DEFAULT '0',
  `pay_maxmoney` varchar(10) DEFAULT NULL,
  `pay_minmoney` varchar(10) DEFAULT NULL,
  `pay_mode` tinyint(1) NOT NULL DEFAULT '0' COMMENT '默认支付模式:0=官方代收,1=自有接口',
  PRIMARY KEY (`uid`),
  KEY `email` (`email`),
  KEY `phone` (`phone`),
  KEY `idx_settle_status_money` (`settle`,`status`,`money`),
  KEY `idx_gid_endtime_status` (`gid`,`endtime`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_user`
--

LOCK TABLES `pay_user` WRITE;
/*!40000 ALTER TABLE `pay_user` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_user_payapi`
--

DROP TABLE IF EXISTS `pay_user_payapi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_user_payapi` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `uid` int(11) unsigned NOT NULL,
  `name` varchar(60) NOT NULL,
  `type` int(11) unsigned NOT NULL,
  `plugin` varchar(30) NOT NULL,
  `config` text,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `lasttest` datetime DEFAULT NULL,
  `lasttestresult` tinyint(1) NOT NULL DEFAULT '0',
  `addtime` datetime DEFAULT NULL,
  `updatetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_user_payapi`
--

LOCK TABLES `pay_user_payapi` WRITE;
/*!40000 ALTER TABLE `pay_user_payapi` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_user_payapi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_watermark_config`
--

DROP TABLE IF EXISTS `pay_watermark_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_watermark_config` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `config_key` varchar(50) NOT NULL COMMENT '配置键',
  `config_value` text NOT NULL COMMENT '配置值',
  `config_desc` varchar(255) DEFAULT NULL COMMENT '配置描述',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_time` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `config_key` (`config_key`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COMMENT='水印配置表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_watermark_config`
--

LOCK TABLES `pay_watermark_config` WRITE;
/*!40000 ALTER TABLE `pay_watermark_config` DISABLE KEYS */;
INSERT INTO `pay_watermark_config` VALUES (1,'watermark_enabled','0','是否启用水印功能:0=否,1=是','2026-06-13 14:50:54',NULL),(2,'watermark_content_fields','username,uid,email,account','水印内容字段,逗号分隔','2026-06-13 14:50:54',NULL),(3,'watermark_font_size','10','字体大小(px)','2026-06-13 14:50:54',NULL),(4,'watermark_color','#d1d1d1','水印颜色','2026-06-13 14:50:54',NULL),(5,'watermark_opacity','65','水印透明度(0-100)','2026-06-13 14:50:54',NULL),(6,'watermark_rotate','0','水印旋转角度','2026-06-13 14:50:54',NULL),(7,'watermark_density_x','52','水印水平间距(px)','2026-06-13 14:50:54',NULL),(8,'watermark_density_y','82','水印垂直间距(px)','2026-06-13 14:50:54',NULL),(9,'watermark_z_index','9999','水印层级','2026-06-13 14:50:54',NULL),(10,'watermark_content_template','','水印内容模板,为空则使用字段拼接','2026-06-13 14:50:54',NULL);
/*!40000 ALTER TABLE `pay_watermark_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_weixin`
--

DROP TABLE IF EXISTS `pay_weixin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_weixin` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `type` tinyint(4) unsigned NOT NULL DEFAULT '0',
  `name` varchar(30) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `appid` varchar(150) DEFAULT NULL,
  `appsecret` varchar(250) DEFAULT NULL,
  `access_token` varchar(300) DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `updatetime` datetime DEFAULT NULL,
  `expiretime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_weixin`
--

LOCK TABLES `pay_weixin` WRITE;
/*!40000 ALTER TABLE `pay_weixin` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_weixin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_wework`
--

DROP TABLE IF EXISTS `pay_wework`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_wework` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(30) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `appid` varchar(150) DEFAULT NULL,
  `appsecret` varchar(250) DEFAULT NULL,
  `access_token` varchar(300) DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `updatetime` datetime DEFAULT NULL,
  `expiretime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_wework`
--

LOCK TABLES `pay_wework` WRITE;
/*!40000 ALTER TABLE `pay_wework` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_wework` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_wxkfaccount`
--

DROP TABLE IF EXISTS `pay_wxkfaccount`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_wxkfaccount` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `wid` int(11) unsigned NOT NULL,
  `openkfid` varchar(60) NOT NULL,
  `url` varchar(100) DEFAULT NULL,
  `cursor` varchar(30) DEFAULT NULL,
  `name` varchar(300) DEFAULT NULL,
  `addtime` datetime NOT NULL,
  `usetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `openkfid` (`openkfid`),
  KEY `wid` (`wid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_wxkfaccount`
--

LOCK TABLES `pay_wxkfaccount` WRITE;
/*!40000 ALTER TABLE `pay_wxkfaccount` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_wxkfaccount` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_wxkflog`
--

DROP TABLE IF EXISTS `pay_wxkflog`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pay_wxkflog` (
  `trade_no` char(19) NOT NULL,
  `aid` int(11) unsigned NOT NULL,
  `sid` char(32) NOT NULL,
  `payurl` varchar(500) NOT NULL,
  `addtime` datetime NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`trade_no`),
  KEY `sid` (`sid`),
  KEY `addtime` (`addtime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_wxkflog`
--

LOCK TABLES `pay_wxkflog` WRITE;
/*!40000 ALTER TABLE `pay_wxkflog` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_wxkflog` ENABLE KEYS */;
UNLOCK TABLES;


/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-06-25 21:57:12
