CREATE TABLE IF NOT EXISTS `pay_payment_completion` (
  `trade_no` varchar(19) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `api_trade_no` varchar(150) NOT NULL DEFAULT '',
  `channel_id` int unsigned NOT NULL,
  `completed_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`trade_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `pay_payment_outbox` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `trade_no` varchar(19) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `kind` varchar(40) NOT NULL,
  `payload` mediumtext NOT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'pending',
  `attempts` int unsigned NOT NULL DEFAULT 0,
  `available_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `locked_until` datetime DEFAULT NULL,
  `lock_token` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `last_error` varchar(160) DEFAULT NULL,
  `last_http_status` int DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `delivered_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `one_event` (`event_id`),
  KEY `ready_jobs` (`status`,`available_at`,`id`),
  KEY `expired_leases` (`status`,`locked_until`),
  KEY `order_events` (`trade_no`,`kind`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
