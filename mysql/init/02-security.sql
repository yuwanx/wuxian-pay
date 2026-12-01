-- Strict callback identity and immutable collection binding (MySQL 5.7+).
CREATE TABLE IF NOT EXISTS `pay_mepay_order_binding` (
  `trade_no` char(19) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `scope_uid` int unsigned NOT NULL,
  `pay_type` varchar(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `pay_url_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `expires_at` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`trade_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `pay_mepay_event` (
  `scope_uid` int unsigned NOT NULL,
  `event_id` varchar(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `transaction_id` varchar(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `pay_type` varchar(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `trade_no` char(19) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `content_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `paid_at` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`scope_uid`,`event_id`),
  UNIQUE KEY `one_receipt` (`scope_uid`,`pay_type`,`transaction_id`),
  UNIQUE KEY `one_order` (`trade_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
