



ALTER TABLE `v2_user`
CHANGE `enable` `enable` tinyint(1) NOT NULL DEFAULT '1' AFTER `transfer_enable`;

ALTER TABLE `v2_order`
ADD `type` int(11) NOT NULL COMMENT '1新购2续费3升级' AFTER `plan_id`;

ALTER TABLE `v2_user`
ADD `commission_rate` int(11) NULL AFTER `password`;

ALTER TABLE `v2_user`
ADD `balance` int(11) NOT NULL DEFAULT '0' AFTER `password`;

CREATE TABLE `v2_notice` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `created_at` int(11) NOT NULL,
  `updated_at` int(11) NOT NULL
);

ALTER TABLE `v2_notice`
ADD `img_url` varchar(255) COLLATE 'utf8_general_ci' NULL AFTER `content`;

CREATE TABLE `v2_ticket` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `level` tinyint(1) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` int(11) NOT NULL,
  `updated_at` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE `v2_ticket_message` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `ticket_id` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `created_at` int(11) NOT NULL,
  `updated_at` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

ALTER TABLE `v2_ticket`
ADD `last_reply_user_id` int(11) NOT NULL AFTER `user_id`;

ALTER TABLE `v2_user`
CHANGE `last_login_at` `last_login_at` int(11) NULL AFTER `is_admin`;

ALTER TABLE `v2_server_log`
CHANGE `node_id` `server_id` int(11) NOT NULL AFTER `user_id`,
CHANGE `u` `u` varchar(255) COLLATE 'utf8_general_ci' NOT NULL AFTER `server_id`,
CHANGE `d` `d` varchar(255) COLLATE 'utf8_general_ci' NOT NULL AFTER `u`,
CHANGE `rate` `rate` int(11) NOT NULL AFTER `d`;



ALTER TABLE `v2_plan`
CHANGE `month_price` `month_price` int(11) NULL DEFAULT '0' AFTER `content`,
CHANGE `quarter_price` `quarter_price` int(11) NULL DEFAULT '0' AFTER `month_price`,
CHANGE `half_year_price` `half_year_price` int(11) NULL DEFAULT '0' AFTER `quarter_price`,
CHANGE `year_price` `year_price` int(11) NULL DEFAULT '0' AFTER `half_year_price`;


CREATE TABLE `v2_mail_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `email` varchar(64) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `template_name` varchar(255) NOT NULL,
  `error` varchar(255) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `updated_at` int(11) NOT NULL
);

CREATE TABLE `v2_coupon` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `code` char(32) NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 NOT NULL,
  `type` tinyint(1) NOT NULL,
  `value` int(11) NOT NULL,
  `limit_use` int(11) DEFAULT NULL,
  `started_at` int(11) NOT NULL,
  `ended_at` int(11) NOT NULL,
  `created_at` int(11) NOT NULL,
  `updated_at` int(11) NOT NULL
);

ALTER TABLE `v2_order`
ADD `discount_amount` int(11) NULL AFTER `total_amount`;

ALTER TABLE `v2_server_log`
CHANGE `rate` `rate` decimal(10,2) NOT NULL AFTER `d`;

ALTER TABLE `v2_order`
DROP `method`;

ALTER TABLE `v2_invite_code`
ADD `pv` int(11) NOT NULL DEFAULT '0' AFTER `status`;

ALTER TABLE `v2_user`
ADD `password_algo` char(10) COLLATE 'utf8_general_ci' NULL AFTER `password`;



CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `v2_user`
ADD `discount` int(11) NULL AFTER `balance`;

ALTER TABLE `v2_order`
ADD `surplus_amount` int(11) NULL COMMENT '剩余价值' AFTER `discount_amount`;

ALTER TABLE `v2_order`
ADD `refund_amount` int(11) NULL COMMENT '退款金额' AFTER `surplus_amount`;

ALTER TABLE `v2_tutorial`
ADD `category_id` int(11) NOT NULL AFTER `id`;

ALTER TABLE `v2_tutorial`
DROP `description`;

ALTER TABLE `v2_plan`
CHANGE `month_price` `month_price` int(11) NULL AFTER `content`,
CHANGE `quarter_price` `quarter_price` int(11) NULL AFTER `month_price`,
CHANGE `half_year_price` `half_year_price` int(11) NULL AFTER `quarter_price`,
CHANGE `year_price` `year_price` int(11) NULL AFTER `half_year_price`,
ADD `onetime_price` int(11) NULL AFTER `year_price`;

ALTER TABLE `v2_user`
DROP `enable`,
ADD `banned` tinyint(1) NOT NULL DEFAULT '0' AFTER `transfer_enable`;

ALTER TABLE `v2_user`
CHANGE `expired_at` `expired_at` bigint(20) NULL DEFAULT '0' AFTER `token`;

ALTER TABLE `v2_tutorial`
DROP `icon`;



ALTER TABLE `v2_order`
ADD `balance_amount` int(11) NULL COMMENT '使用余额' AFTER `refund_amount`;


ALTER TABLE `v2_order`
ADD `surplus_order_ids` text NULL COMMENT '折抵订单' AFTER `balance_amount`;

ALTER TABLE `v2_order`
CHANGE `status` `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0待支付1开通中2已取消3已完成4已折抵' AFTER `surplus_order_ids`;


ALTER TABLE `v2_tutorial`
ADD `sort` int(11) NULL AFTER `show`;


ALTER TABLE `v2_plan`
ADD `sort` int(11) NULL AFTER `show`;

ALTER TABLE `v2_plan`
CHANGE `month_price` `month_price` int(11) NULL AFTER `content`,
CHANGE `quarter_price` `quarter_price` int(11) NULL AFTER `month_price`,
CHANGE `half_year_price` `half_year_price` int(11) NULL AFTER `quarter_price`,
CHANGE `year_price` `year_price` int(11) NULL AFTER `half_year_price`,
ADD `reset_price` int(11) NULL AFTER `onetime_price`;

ALTER TABLE `v2_server_log`
ADD `id` bigint NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST;

ALTER TABLE `v2_server_log`
ADD `log_at` int(11) NOT NULL AFTER `rate`;

ALTER TABLE `v2_mail_log`
CHANGE `error` `error` text COLLATE 'utf8_general_ci' NULL AFTER `template_name`;

ALTER TABLE `v2_plan`
CHANGE `month_price` `month_price` int(11) NULL AFTER `content`,
CHANGE `quarter_price` `quarter_price` int(11) NULL AFTER `month_price`,
CHANGE `half_year_price` `half_year_price` int(11) NULL AFTER `quarter_price`,
CHANGE `year_price` `year_price` int(11) NULL AFTER `half_year_price`;

ALTER TABLE `v2_server_log`
ADD INDEX log_at (`log_at`);

ALTER TABLE `v2_user`
ADD `telegram_id` bigint NULL AFTER `invite_user_id`;





ALTER TABLE `v2_user`
CHANGE `v2ray_uuid` `uuid` varchar(36) COLLATE 'utf8_general_ci' NOT NULL AFTER `last_login_ip`;
ALTER TABLE `v2_user` ADD COLUMN `reg_ip` VARCHAR(45) DEFAULT NULL AFTER `last_login_ip`;
ALTER TABLE `v2_user` MODIFY COLUMN `last_login_ip` VARCHAR(45) DEFAULT NULL;


ALTER TABLE `v2_server_log`
ADD `method` varchar(255) NOT NULL AFTER `rate`;

ALTER TABLE `v2_coupon`
ADD `limit_plan_ids` varchar(255) NULL AFTER `limit_use`;






ALTER TABLE `v2_plan`
ADD `two_year_price` int(11) NULL AFTER `year_price`,
ADD `three_year_price` int(11) NULL AFTER `two_year_price`;

ALTER TABLE `v2_user`
ADD `is_staff` tinyint(1) NOT NULL DEFAULT '0' AFTER `is_admin`;


ALTER TABLE `v2_coupon`
CHANGE `code` `code` varchar(255) COLLATE 'utf8_general_ci' NOT NULL AFTER `id`;

CREATE TABLE `v2_knowledge` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `language` char(5) NOT NULL COMMENT '語言',
  `category` varchar(255) NOT NULL COMMENT '分類名',
  `title` varchar(255) NOT NULL COMMENT '標題',
  `body` text NOT NULL COMMENT '內容',
  `sort` int(11) NULL COMMENT '排序',
  `show` tinyint(1) NOT NULL DEFAULT '0' COMMENT '顯示',
  `created_at` int(11) NOT NULL COMMENT '創建時間',
  `updated_at` int(11) NOT NULL COMMENT '更新時間'
) COMMENT='知識庫' COLLATE 'utf8mb4_general_ci';

ALTER TABLE `v2_order`
ADD `coupon_id` int(11) NULL AFTER `plan_id`;



ALTER TABLE `v2_user`
DROP `v2ray_alter_id`,
DROP `v2ray_level`;


CREATE TABLE `v2_stat_server` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `server_id` int(11) NOT NULL COMMENT '节点id',
  `server_type` char(11) NOT NULL COMMENT '节点类型',
  `u` varchar(255) NOT NULL,
  `d` varchar(255) NOT NULL,
  `record_type` char(1) NOT NULL COMMENT 'd day m month',
  `record_at` int(11) NOT NULL COMMENT '记录时间',
  `created_at` int(11) NOT NULL,
  `updated_at` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='节点数据统计';

ALTER TABLE `v2_stat_server`
ADD UNIQUE `server_id_server_type_record_at` (`server_id`, `server_type`, `record_at`);

ALTER TABLE `v2_stat_server`
ADD INDEX `record_at` (`record_at`),
ADD INDEX `server_id` (`server_id`);

ALTER TABLE `v2_user`
DROP `enable`;

ALTER TABLE `v2_user`
    ADD `remarks` text COLLATE 'utf8_general_ci' NULL AFTER `token`;

CREATE TABLE `v2_payment` (
                              `id` int NOT NULL AUTO_INCREMENT PRIMARY KEY,
                              `payment` varchar(16) NOT NULL,
                              `name` varchar(255) NOT NULL,
                              `config` text NOT NULL,
                              `enable` tinyint(1) NOT NULL DEFAULT '0',
                              `sort` int(11) DEFAULT NULL,
                              `created_at` int(11) NOT NULL,
                              `updated_at` int(11) NOT NULL
) COLLATE 'utf8mb4_general_ci';

ALTER TABLE `v2_order`
    ADD `payment_id` int(11) NULL AFTER `coupon_id`;

ALTER TABLE `v2_payment`
    ADD `uuid` char(32) NOT NULL AFTER `id`;

ALTER TABLE `v2_user`
    ADD UNIQUE `email_deleted_at` (`email`, `deleted_at`),
DROP INDEX `email`;

ALTER TABLE `v2_user`
DROP `deleted_at`;

ALTER TABLE `v2_user`
    ADD UNIQUE `email` (`email`),
DROP INDEX `email_deleted_at`;

ALTER TABLE `v2_user`
    ADD `commission_type` tinyint NOT NULL DEFAULT '0' COMMENT '0: system 1: cycle 2: onetime' AFTER `discount`;

ALTER TABLE `v2_order`
    ADD `paid_at` int(11) NULL AFTER `commission_balance`;

ALTER TABLE `v2_server_log`
    ADD INDEX `user_id` (`user_id`),
ADD INDEX `server_id` (`server_id`);

ALTER TABLE `v2_ticket_message`
    CHANGE `message` `message` text COLLATE 'utf8mb4_general_ci' NOT NULL AFTER `ticket_id`;

ALTER TABLE `v2_coupon`
    ADD `limit_use_with_user` int(11) NULL AFTER `limit_use`;

ALTER TABLE `v2_user`
    ADD `password_salt` char(10) COLLATE 'utf8_general_ci' NULL AFTER `password_algo`;

CREATE TABLE `v2_commission_log` (
                                     `id` int NOT NULL AUTO_INCREMENT PRIMARY KEY,
                                     `invite_user_id` int(11) NOT NULL,
                                     `user_id` int(11) NOT NULL,
                                     `trade_no` char(36) NOT NULL,
                                     `order_amount` int(11) NOT NULL,
                                     `get_amount` int(11) NOT NULL,
                                     `created_at` int(11) NOT NULL,
                                     `updated_at` int(11) NOT NULL
) COLLATE 'utf8mb4_general_ci';

ALTER TABLE `v2_plan`
    ADD `reset_traffic_method` tinyint(1) NULL AFTER `reset_price`;


ALTER TABLE `v2_payment`
    ADD `icon` varchar(255) COLLATE 'utf8mb4_general_ci' NULL AFTER `name`;

ALTER TABLE `v2_coupon`
    ADD `limit_period` varchar(255) COLLATE 'utf8_general_ci' NULL AFTER `limit_plan_ids`;

ALTER TABLE `v2_order`
    CHANGE `cycle` `period` varchar(255) COLLATE 'utf8_general_ci' NOT NULL AFTER `type`;


ALTER TABLE `v2_user`
    CHANGE `commission_type` `commission_type` tinyint(4) NOT NULL DEFAULT '0' COMMENT '0: system 1: period 2: onetime' AFTER `discount`;

ALTER TABLE `v2_coupon`
    ADD `show` tinyint(1) NOT NULL DEFAULT '0' AFTER `value`;

ALTER TABLE `v2_notice`
    ADD `show` tinyint(1) NOT NULL DEFAULT '0' AFTER `content`;

ALTER TABLE `v2_order`
    ADD `actual_commission_balance` int(11) NULL COMMENT '实际支付佣金' AFTER `commission_balance`;


CREATE TABLE `v2_stat_user` (
                                `id` int(11) NOT NULL AUTO_INCREMENT,
                                `user_id` int(11) NOT NULL,
                                `server_id` int(11) NOT NULL,
                                `server_type` char(11) NOT NULL,
                                `server_rate` decimal(10,2) NOT NULL,
                                `u` bigint(20) NOT NULL,
                                `d` bigint(20) NOT NULL,
                                `record_type` char(2) NOT NULL,
                                `record_at` int(11) NOT NULL,
                                `created_at` int(11) NOT NULL,
                                `updated_at` int(11) NOT NULL,
                                PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


ALTER TABLE `v2_payment`
    ADD `notify_domain` varchar(128) COLLATE 'utf8mb4_general_ci' NULL AFTER `config`;

ALTER TABLE `v2_stat_user`
    ADD INDEX `server_id` (`server_id`),
ADD INDEX `user_id` (`user_id`),
ADD INDEX `record_at` (`record_at`);

ALTER TABLE `v2_stat_server`
    CHANGE `u` `u` bigint NOT NULL AFTER `server_type`,
    CHANGE `d` `d` bigint NOT NULL AFTER `u`;

ALTER TABLE `v2_payment`
    ADD `handling_fee_fixed` int(11) NULL AFTER `notify_domain`,
ADD `handling_fee_percent` decimal(5,2) NULL AFTER `handling_fee_fixed`;

ALTER TABLE `v2_order`
    ADD `handling_amount` int(11) NULL AFTER `total_amount`;

DELIMITER $$

DROP PROCEDURE IF EXISTS `path-2022-03-29` $$
CREATE PROCEDURE `path-2022-03-29`()
BEGIN

    DECLARE IndexIsThere INTEGER;

SELECT COUNT(1) INTO IndexIsThere
FROM INFORMATION_SCHEMA.STATISTICS
WHERE table_name   = 'v2_stat_user'
  AND   index_name   = 'server_id';

IF IndexIsThere != 0 THEN
         TRUNCATE TABLE `v2_stat_user`;
END IF;

END $$

DELIMITER ;
CALL `path-2022-03-29`();
DROP PROCEDURE IF EXISTS `path-2022-03-29`;

ALTER TABLE `v2_stat_user`
    ADD UNIQUE `server_rate_user_id_record_at` (`server_rate`, `user_id`, `record_at`);
ALTER TABLE `v2_stat_user`
    ADD INDEX `server_rate` (`server_rate`);
ALTER TABLE `v2_stat_user`
DROP INDEX `server_id_user_id_record_at`;
ALTER TABLE `v2_stat_user`
DROP INDEX `server_id`;

ALTER TABLE `v2_stat_user`
DROP `server_id`;
ALTER TABLE `v2_stat_user`
DROP `server_type`;

ALTER TABLE `v2_notice`
    ADD `tags` varchar(255) COLLATE 'utf8_general_ci' NULL AFTER `img_url`;

ALTER TABLE `v2_ticket`
ADD `reply_status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '0:待回复 1:已回复' AFTER `status`;


ALTER TABLE `v2_ticket`
DROP `last_reply_user_id`;


ALTER TABLE `v2_plan`
    CHANGE `name` `name` varchar(255) COLLATE 'utf8mb4_general_ci' NOT NULL AFTER `transfer_enable`,
    CHANGE `content` `content` text COLLATE 'utf8mb4_general_ci' NULL AFTER `renew`;

ALTER TABLE `v2_mail_log`
    COLLATE 'utf8mb4_general_ci';

ALTER TABLE `v2_mail_log`
    CHANGE `email` `email` varchar(64) NOT NULL AFTER `id`,
    CHANGE `subject` `subject` varchar(255) NOT NULL AFTER `email`,
    CHANGE `template_name` `template_name` varchar(255) NOT NULL AFTER `subject`,
    CHANGE `error` `error` text NULL AFTER `template_name`;

ALTER TABLE `v2_user`
    ADD `speed_limit` int(11) NULL AFTER `plan_id`;

ALTER TABLE `v2_plan`
    ADD `speed_limit` int(11) NULL AFTER `transfer_enable`;







CREATE TABLE `v2_server_route` (
                                   `id` int(11) NOT NULL AUTO_INCREMENT,
                                   `remarks` varchar(255) NOT NULL,
                                   `match` varchar(255) NOT NULL,
                                   `action` varchar(11) NOT NULL,
                                   `action_value` varchar(255) DEFAULT NULL,
                                   `created_at` int(11) NOT NULL,
                                   `updated_at` int(11) NOT NULL,
                                   PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `v2_server_route`
    CHANGE `match` `match` text COLLATE 'utf8mb4_general_ci' NOT NULL AFTER `remarks`;

ALTER TABLE `v2_order`
    ADD UNIQUE `trade_no` (`trade_no`);

ALTER TABLE `v2_plan`
    CHANGE `content` `content` text COLLATE 'utf8mb4_general_ci' NULL AFTER `renew`;

ALTER TABLE `v2_plan`
    COLLATE 'utf8mb4_general_ci';




ALTER TABLE `v2_plan`
    ADD `capacity_limit` int(11) NULL AFTER `reset_traffic_method`;

ALTER TABLE `v2_stat_order`
    CHANGE `record_at` `record_at` int(11) NOT NULL AFTER `id`,
    CHANGE `record_type` `record_type` char(1) COLLATE 'utf8_general_ci' NOT NULL AFTER `record_at`,
    CHANGE `order_count` `paid_count` int(11) NOT NULL COMMENT '订单数量' AFTER `record_type`,
    CHANGE `order_amount` `paid_total` int(11) NOT NULL COMMENT '订单合计' AFTER `paid_count`,
    CHANGE `commission_count` `commission_count` int(11) NOT NULL AFTER `paid_total`,
    CHANGE `commission_amount` `commission_total` int(11) NOT NULL COMMENT '佣金合计' AFTER `commission_count`,
    ADD `order_count` int(11) NOT NULL AFTER `record_type`,
    ADD `order_total` int(11) NOT NULL AFTER `order_count`,
    ADD `register_count` int(11) NOT NULL AFTER `order_total`,
    ADD `invite_count` int(11) NOT NULL AFTER `register_count`,
    ADD `transfer_used_total` varchar(32) NOT NULL AFTER `invite_count`,
    RENAME TO `v2_stat`;

CREATE TABLE `v2_log` (
                          `id` int(11) NOT NULL AUTO_INCREMENT,
                          `title` varchar(255) NOT NULL,
                          `level` varchar(11) DEFAULT NULL,
                          `host` varchar(255) DEFAULT NULL,
                          `uri` varchar(255) NOT NULL,
                          `method` varchar(11) NOT NULL,
                          `data` text,
                          `ip` varchar(128) DEFAULT NULL,
                          `context` text,
                          `created_at` int(11) NOT NULL,
                          `updated_at` int(11) NOT NULL,
                          PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `v2_log`
    CHANGE `title` `title` text COLLATE 'utf8mb4_general_ci' NOT NULL AFTER `id`;






ALTER TABLE `v2_plan`
    ADD `device_limit` int(11) NULL AFTER `transfer_enable`;

ALTER TABLE `v2_user`
    ADD `device_limit` int(11) NULL AFTER `transfer_enable`;



CREATE TABLE `v2_giftcard` (
                             `id` int(11) NOT NULL AUTO_INCREMENT,
                             `code` varchar(255) NOT NULL,
                             `name` varchar(255) CHARACTER SET utf8mb4 NOT NULL,
                             `type` tinyint(1) NOT NULL,
                             `value` int(11) DEFAULT NULL,
                             `limit_use` int(11) DEFAULT NULL,
                             `used_user_ids` varchar(255) DEFAULT NULL,
                             `started_at` int(11) NOT NULL,
                             `ended_at` int(11) NOT NULL,
                             `created_at` int(11) NOT NULL,
                             `updated_at` int(11) NOT NULL,
                             PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

ALTER TABLE `v2_giftcard`
    ADD `plan_id` int(11) NULL AFTER `value`,
    CHANGE `used_user_ids` `used_user_ids` varchar(16384) NULL AFTER `limit_use`;

ALTER TABLE `v2_user`
ADD `auto_renewal` tinyint(4) NOT NULL DEFAULT '0' AFTER `speed_limit`;

ALTER TABLE `v2_ticket`
CHANGE `reply_status` `reply_status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0:待回复 1:已回复' AFTER `status`;



ALTER TABLE `v2_user`
ADD UNIQUE `token` (`token`);

ALTER TABLE `v2_order` 
ADD INDEX idx_user (`user_id`),
ADD INDEX idx_user_status (`user_id`, `status`);


CREATE TABLE `v2_server_v2node` (
                                    `id` int(11) NOT NULL AUTO_INCREMENT,
                                    `group_id` varchar(255) NOT NULL,
                                    `route_id` varchar(255) DEFAULT NULL,
                                    `name` varchar(255) NOT NULL,
                                    `parent_id` int(11) DEFAULT NULL,
                                    `host` varchar(255) NOT NULL,
                                    `listen_ip` varchar(255) NOT NULL DEFAULT '0.0.0.0',
                                    `port` varchar(11) NOT NULL,
                                    `server_port` int(11) NOT NULL,
                                    `tags` varchar(255) DEFAULT NULL,
                                    `rate` varchar(11) NOT NULL,
                                    `speed_limit` int(11) NOT NULL DEFAULT '0' COMMENT '节点限速(Mbps)',
                                    `show` tinyint(1) NOT NULL DEFAULT '0',
                                    `sort` int(11) DEFAULT NULL,
                                    `protocol` varchar(24) NOT NULL COMMENT '协议类型',
                                    `tls` tinyint(1) NOT NULL COMMENT 'tls类型',
                                    `tls_settings` text COMMENT 'tls配置',
                                    `flow` varchar(64) DEFAULT NULL COMMENT 'vless流控',
                                    `network` varchar(11) NOT NULL COMMENT '传输类型',
                                    `network_settings` text COMMENT '传输配置',
                                    `encryption` varchar(64) DEFAULT NULL COMMENT 'vless加密',
                                    `encryption_settings` text COMMENT 'vless加密配置',
                                    `disable_sni` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'tuic禁用sni',
                                    `udp_relay_mode` varchar(64) DEFAULT NULL COMMENT 'tuic udp中继模式',
                                    `zero_rtt_handshake` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'tuic 0rtt握手',
                                    `congestion_control` varchar(64) DEFAULT NULL COMMENT 'tuic拥塞控制',
                                    `cipher` varchar(64) DEFAULT NULL COMMENT 'shadowsocks加密方式',
                                    `up_mbps` int(11) NOT NULL COMMENT 'hysteria上行带宽',
                                    `down_mbps` int(11) NOT NULL COMMENT 'hysteria下行带宽',
                                    `obfs` varchar(64) DEFAULT NULL COMMENT 'hysteria1混淆密码/hysteria2混淆类型',
                                    `obfs_password` varchar(255) DEFAULT NULL COMMENT 'hysteria2混淆密码',
                                    `padding_scheme` text COMMENT 'anytls填充配置',
                                    `created_at` int(11) NOT NULL,
                                    `updated_at` int(11) NOT NULL,
                                    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `v2_server_route`
CHANGE `action_value` `action_value` text NULL AFTER `action`;

CREATE TABLE IF NOT EXISTS `v2_sub_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL DEFAULT '0',
  `ip` varchar(128) DEFAULT NULL,
  `user_agent` text,
  `dedupe_key` char(32) NOT NULL DEFAULT '',
  `ip_country` varchar(128) DEFAULT NULL,
  `ip_region` varchar(128) DEFAULT NULL,
  `ip_city` varchar(128) DEFAULT NULL,
  `ip_isp` varchar(128) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `updated_at` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_dedupe_key` (`dedupe_key`),
  KEY `idx_risk` (`user_id`, `created_at`, `ip_city`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `v2_sub_log`
ADD `ip_country` varchar(128) NULL DEFAULT NULL AFTER `ip`,
ADD `ip_region` varchar(128) NULL DEFAULT NULL AFTER `ip_country`,
ADD `ip_city` varchar(128) NULL DEFAULT NULL AFTER `ip_region`,
ADD `ip_isp` varchar(128) NULL DEFAULT NULL AFTER `ip_city`;

CREATE TABLE IF NOT EXISTS `v2_sub_rule` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `remark` varchar(255) NOT NULL,
  `sort` int(11) NOT NULL DEFAULT '0',
  `user_id` varchar(128) DEFAULT NULL COMMENT '匹配用户ID',
  `user_agent` varchar(255) DEFAULT NULL,
  `ip_country` varchar(128) DEFAULT NULL,
  `ip_region` varchar(128) DEFAULT NULL,
  `ip_city` varchar(128) DEFAULT NULL,
  `ip_isp` varchar(128) DEFAULT NULL,
  `original_host` varchar(255) DEFAULT NULL,
  `replace_host` varchar(255) NOT NULL,
  `replace_port` int(11) DEFAULT NULL,
  `enable` tinyint(1) NOT NULL DEFAULT '1',
  `type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0=替换, 1=白名单',
  `created_at` int(11) NOT NULL,
  `updated_at` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 风险筛查功能：覆盖索引，加速 GROUP BY user_id + COUNT(DISTINCT ip/ua)
-- user_agent 为 TEXT 类型无法全纳入索引，由索引过滤后仅回表读 user_agent 一列
ALTER TABLE `v2_sub_log` ADD INDEX `idx_risk` (`user_id`, `created_at`, `ip_city`);
ALTER TABLE `v2_sub_log` ADD INDEX `idx_user_id` (`user_id`);

-- 订阅日志去重：dedupe_key 唯一索引，配合 upsert 防止并发请求插入完全相同的记录
ALTER TABLE `v2_sub_log` ADD `dedupe_key` char(32) NOT NULL DEFAULT '' AFTER `user_agent`;

UPDATE `v2_sub_log`
SET `dedupe_key` = MD5(CONCAT(`user_id`, '|', IFNULL(`ip`, ''), '|', IFNULL(`user_agent`, '')))
WHERE `dedupe_key` = '';

DELETE t1 FROM `v2_sub_log` t1
JOIN `v2_sub_log` t2
  ON t1.`user_id` = t2.`user_id`
 AND t1.`dedupe_key` = t2.`dedupe_key`
 AND t1.`id` < t2.`id`;

ALTER TABLE `v2_sub_log` ADD UNIQUE KEY `uk_dedupe_key` (`dedupe_key`);

-- 节点限速：v2node 下发配置 speed_limit，单位 Mbps，0 表示不限速
ALTER TABLE `v2_server_v2node`
ADD `speed_limit` int(11) NOT NULL DEFAULT '0' COMMENT '节点限速(Mbps)' AFTER `rate`;

SET @has_old_alive = (
  SELECT COUNT(*) FROM information_schema.tables
  WHERE table_schema = DATABASE()
    AND table_name = 'alive_ip_history'
);

SET @has_new_alive = (
  SELECT COUNT(*) FROM information_schema.tables
  WHERE table_schema = DATABASE()
    AND table_name = 'v2_alive_ip_history'
);

SET @rename_alive_sql = IF(
  @has_old_alive = 1 AND @has_new_alive = 0,
  'RENAME TABLE `alive_ip_history` TO `v2_alive_ip_history`',
  'SELECT 1'
);

PREPARE rename_alive_stmt FROM @rename_alive_sql;
EXECUTE rename_alive_stmt;
DEALLOCATE PREPARE rename_alive_stmt;

CREATE TABLE IF NOT EXISTS `v2_alive_ip_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `ip` varchar(64) NOT NULL,
  `country` varchar(64) DEFAULT NULL,
  `province` varchar(64) DEFAULT NULL,
  `city` varchar(64) DEFAULT NULL,
  `isp` varchar(128) DEFAULT NULL,
  `provider` varchar(16) NOT NULL DEFAULT 'other',
  `last_seen_at` int(11) NOT NULL,
  `created_at` int(11) NOT NULL,
  `updated_at` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_ip` (`user_id`,`ip`),
  KEY `idx_province_provider` (`province`,`provider`,`user_id`),
  KEY `idx_last_seen` (`last_seen_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `v2_sub_log` ADD INDEX `idx_created_at` (`created_at`);

-- 订阅 UA 前缀匹配索引（风险筛查「前缀匹配」使用）
ALTER TABLE `v2_sub_log` ADD INDEX `idx_user_agent_prefix` (`user_agent`(191));

-- 风险通知待检查队列
CREATE TABLE IF NOT EXISTS `v2_risk_queue` (
  `user_id` int(11) NOT NULL,
  `created_at` int(11) NOT NULL,
  PRIMARY KEY (`user_id`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 用户风险筛查忽略标记
ALTER TABLE `v2_user` ADD COLUMN `risk_ignore` tinyint(1) NOT NULL DEFAULT '0';

-- 在线记录上报节点（只存节点 ID）
ALTER TABLE `v2_alive_ip_history` ADD COLUMN `node_id` int(11) DEFAULT NULL;

-- 清理旧版本添加的 node_name 字段
SET @has_alive_node_name = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'v2_alive_ip_history'
    AND column_name = 'node_name'
);
SET @drop_alive_node_name_sql = IF(
  @has_alive_node_name = 1,
  'ALTER TABLE `v2_alive_ip_history` DROP COLUMN `node_name`',
  'SELECT 1'
);
PREPARE drop_alive_node_name_stmt FROM @drop_alive_node_name_sql;
EXECUTE drop_alive_node_name_stmt;
DEALLOCATE PREPARE drop_alive_node_name_stmt;

-- 在线记录中节点 IP 所属节点
ALTER TABLE `v2_alive_ip_history` ADD COLUMN `alive_ip_node_id` int(11) DEFAULT NULL;

-- 节点真实地址标记
ALTER TABLE `v2_server_v2node` ADD COLUMN `realm_ip` tinyint(1) NOT NULL DEFAULT '0';

-- 链式代理：节点入口/出口标记
ALTER TABLE `v2_server_v2node`
  ADD COLUMN `dialer_proxy_in` tinyint(1) NOT NULL DEFAULT '0',
  ADD COLUMN `dialer_proxy_out` tinyint(1) NOT NULL DEFAULT '0';

-- 链式代理：用户规则
CREATE TABLE IF NOT EXISTS `v2_user_dialer_proxy` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `in_node_id` int(11) NOT NULL,
  `out_node_id` int(11) NOT NULL,
  `created_at` int(11) NOT NULL,
  `updated_at` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_pair` (`user_id`,`in_node_id`,`out_node_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_in_node` (`in_node_id`),
  KEY `idx_out_node` (`out_node_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 兼容旧索引：允许入口或出口单独重复
SET @has_old_dialer_index = (
  SELECT COUNT(*) FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'v2_user_dialer_proxy'
    AND index_name = 'uniq_user_out'
);
SET @drop_old_dialer_index_sql = IF(
  @has_old_dialer_index > 0,
  'ALTER TABLE `v2_user_dialer_proxy` DROP INDEX `uniq_user_out`',
  'SELECT 1'
);
PREPARE drop_old_dialer_index_stmt FROM @drop_old_dialer_index_sql;
EXECUTE drop_old_dialer_index_stmt;
DEALLOCATE PREPARE drop_old_dialer_index_stmt;

SET @has_new_dialer_index = (
  SELECT COUNT(*) FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'v2_user_dialer_proxy'
    AND index_name = 'uniq_user_pair'
);
SET @add_new_dialer_index_sql = IF(
  @has_new_dialer_index = 0,
  'ALTER TABLE `v2_user_dialer_proxy` ADD UNIQUE KEY `uniq_user_pair` (`user_id`,`in_node_id`,`out_node_id`)',
  'SELECT 1'
);
PREPARE add_new_dialer_index_stmt FROM @add_new_dialer_index_sql;
EXECUTE add_new_dialer_index_stmt;
DEALLOCATE PREPARE add_new_dialer_index_stmt;

-- 定制节点：按用户授权
SET @has_v2node_access_type = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'v2_server_v2node'
    AND column_name = 'access_type'
);
SET @add_v2node_access_type_sql = IF(
  @has_v2node_access_type = 0,
  'ALTER TABLE `v2_server_v2node` ADD COLUMN `access_type` tinyint(1) NOT NULL DEFAULT 0 COMMENT ''0=按用户组，1=指定用户'' AFTER `show`',
  'SELECT 1'
);
PREPARE add_v2node_access_type_stmt FROM @add_v2node_access_type_sql;
EXECUTE add_v2node_access_type_stmt;
DEALLOCATE PREPARE add_v2node_access_type_stmt;

CREATE TABLE IF NOT EXISTS `v2_server_v2node_user` (
  `node_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` int(11) NOT NULL,
  PRIMARY KEY (`node_id`,`user_id`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='定制节点授权用户';

-- 用户画像替换规则：直接匹配 IP / CIDR
SET @has_sub_rule_ip_cidr = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'v2_sub_rule'
    AND column_name = 'ip_cidr'
);
SET @add_sub_rule_ip_cidr_sql = IF(
  @has_sub_rule_ip_cidr = 0,
  'ALTER TABLE `v2_sub_rule` ADD COLUMN `ip_cidr` varchar(1024) DEFAULT NULL COMMENT ''匹配IP/CIDR，多个用逗号分隔'' AFTER `ip_isp`',
  'SELECT 1'
);
PREPARE add_sub_rule_ip_cidr_stmt FROM @add_sub_rule_ip_cidr_sql;
EXECUTE add_sub_rule_ip_cidr_stmt;
DEALLOCATE PREPARE add_sub_rule_ip_cidr_stmt;

-- 节点 BBR 配置（Hysteria2 / TUIC）
SET @has_v2node_bbr_profile = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'v2_server_v2node'
    AND column_name = 'bbr_profile'
);
SET @add_v2node_bbr_profile_sql = IF(
  @has_v2node_bbr_profile = 0,
  'ALTER TABLE `v2_server_v2node` ADD COLUMN `bbr_profile` varchar(32) NOT NULL DEFAULT ''standard'' COMMENT ''BBR配置'' AFTER `congestion_control`',
  'SELECT 1'
);
PREPARE add_v2node_bbr_profile_stmt FROM @add_v2node_bbr_profile_sql;
EXECUTE add_v2node_bbr_profile_stmt;
DEALLOCATE PREPARE add_v2node_bbr_profile_stmt;

-- 节点 Hysteria2 拥塞控制
SET @has_v2node_congestion = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'v2_server_v2node'
    AND column_name = 'congestion'
);
SET @add_v2node_congestion_sql = IF(
  @has_v2node_congestion = 0,
  'ALTER TABLE `v2_server_v2node` ADD COLUMN `congestion` varchar(32) NOT NULL DEFAULT ''bbr'' COMMENT ''hysteria2拥塞控制'' AFTER `bbr_profile`',
  'SELECT 1'
);
PREPARE add_v2node_congestion_stmt FROM @add_v2node_congestion_sql;
EXECUTE add_v2node_congestion_stmt;
DEALLOCATE PREPARE add_v2node_congestion_stmt;
UPDATE `v2_server_v2node`
SET `congestion` = IF((`up_mbps` > 0 OR `down_mbps` > 0), 'brutal', 'bbr')
WHERE `protocol` = 'hysteria2' AND @has_v2node_congestion = 0;

-- v2_server_v2node 协议配置合并为 JSON 字段（旧字段保留，不做读取回退）
SET @has_v2node_json_settings = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'v2_server_v2node'
    AND column_name = 'vless_settings'
);
SET @add_v2node_json_settings_sql = IF(
  @has_v2node_json_settings = 0,
  'ALTER TABLE `v2_server_v2node` ADD COLUMN `vless_settings` json DEFAULT NULL COMMENT ''VLESS协议配置JSON'', ADD COLUMN `tuic_settings` json DEFAULT NULL COMMENT ''TUIC协议配置JSON'', ADD COLUMN `hysteria2_settings` json DEFAULT NULL COMMENT ''Hysteria2协议配置JSON'', ADD COLUMN `anytls_settings` json DEFAULT NULL COMMENT ''AnyTLS协议配置JSON'', ADD COLUMN `shadowsocks_settings` json DEFAULT NULL COMMENT ''Shadowsocks协议配置JSON''',
  'SELECT 1'
);
PREPARE add_v2node_json_settings_stmt FROM @add_v2node_json_settings_sql;
EXECUTE add_v2node_json_settings_stmt;
DEALLOCATE PREPARE add_v2node_json_settings_stmt;

-- 旧协议字段保留但不再写入，允许新节点只写 JSON 字段
ALTER TABLE `v2_server_v2node`
  MODIFY COLUMN `network` varchar(11) NULL DEFAULT NULL COMMENT '传输类型(旧字段)',
  MODIFY COLUMN `up_mbps` int(11) NULL DEFAULT NULL COMMENT 'hysteria上行带宽(旧字段)',
  MODIFY COLUMN `down_mbps` int(11) NULL DEFAULT NULL COMMENT 'hysteria下行带宽(旧字段)';

UPDATE `v2_server_v2node`
SET `vless_settings` = JSON_OBJECT(
  'flow', `flow`,
  'network', COALESCE(`network`, 'tcp'),
  'network_settings', IF(`network_settings` IS NOT NULL AND JSON_VALID(`network_settings`), CAST(`network_settings` AS JSON), CAST('null' AS JSON)),
  'encryption', `encryption`,
  'encryption_settings', IF(`encryption_settings` IS NOT NULL AND JSON_VALID(`encryption_settings`), CAST(`encryption_settings` AS JSON), CAST('null' AS JSON))
)
WHERE `protocol` = 'vless' AND `vless_settings` IS NULL;

UPDATE `v2_server_v2node`
SET `tuic_settings` = JSON_OBJECT(
  'disable_sni', COALESCE(`disable_sni`, 0),
  'udp_relay_mode', COALESCE(`udp_relay_mode`, 'native'),
  'zero_rtt_handshake', COALESCE(`zero_rtt_handshake`, 0),
  'congestion_control', COALESCE(`congestion_control`, 'cubic'),
  'bbr_profile', COALESCE(`bbr_profile`, 'standard')
)
WHERE `protocol` = 'tuic' AND `tuic_settings` IS NULL;

UPDATE `v2_server_v2node`
SET `hysteria2_settings` = JSON_OBJECT(
  'up_mbps', COALESCE(`up_mbps`, 0),
  'down_mbps', COALESCE(`down_mbps`, 0),
  'obfs', `obfs`,
  'obfs_password', `obfs_password`,
  'congestion', COALESCE(`congestion`, 'bbr'),
  'bbr_profile', COALESCE(`bbr_profile`, 'standard')
)
WHERE `protocol` = 'hysteria2' AND `hysteria2_settings` IS NULL;

UPDATE `v2_server_v2node`
SET `anytls_settings` = JSON_OBJECT(
  'network', COALESCE(`network`, 'tcp'),
  'network_settings', IF(`network_settings` IS NOT NULL AND JSON_VALID(`network_settings`), CAST(`network_settings` AS JSON), CAST('null' AS JSON)),
  'padding_scheme', IF(`padding_scheme` IS NOT NULL AND JSON_VALID(`padding_scheme`), CAST(`padding_scheme` AS JSON), CAST('null' AS JSON))
)
WHERE `protocol` = 'anytls' AND `anytls_settings` IS NULL;

UPDATE `v2_server_v2node`
SET `shadowsocks_settings` = JSON_OBJECT(
  'cipher', COALESCE(`cipher`, 'aes-128-gcm'),
  'network', COALESCE(`network`, 'tcp'),
  'network_settings', IF(`network_settings` IS NOT NULL AND JSON_VALID(`network_settings`), CAST(`network_settings` AS JSON), CAST('null' AS JSON))
)
WHERE `protocol` = 'shadowsocks' AND `shadowsocks_settings` IS NULL;

-- v2_server_v2node 公共属性：接受 PROXY Protocol v2
SET @has_v2node_accept_proxy_protocol = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'v2_server_v2node'
    AND column_name = 'accept_proxy_protocol'
);
SET @add_v2node_accept_proxy_protocol_sql = IF(
  @has_v2node_accept_proxy_protocol = 0,
  'ALTER TABLE `v2_server_v2node` ADD COLUMN `accept_proxy_protocol` tinyint(1) NOT NULL DEFAULT ''0'' COMMENT ''接受PROXY Protocol v2'' AFTER `realm_ip`',
  'SELECT 1'
);
PREPARE add_v2node_accept_proxy_protocol_stmt FROM @add_v2node_accept_proxy_protocol_sql;
EXECUTE add_v2node_accept_proxy_protocol_stmt;
DEALLOCATE PREPARE add_v2node_accept_proxy_protocol_stmt;

UPDATE `v2_server_v2node`
SET `accept_proxy_protocol` = 1
WHERE @has_v2node_accept_proxy_protocol = 0
  AND (
    JSON_UNQUOTE(JSON_EXTRACT(`vless_settings`, '$.network_settings.acceptProxyProtocol')) = 'true'
    OR JSON_UNQUOTE(JSON_EXTRACT(`tuic_settings`, '$.network_settings.acceptProxyProtocol')) = 'true'
    OR JSON_UNQUOTE(JSON_EXTRACT(`hysteria2_settings`, '$.network_settings.acceptProxyProtocol')) = 'true'
    OR JSON_UNQUOTE(JSON_EXTRACT(`anytls_settings`, '$.network_settings.acceptProxyProtocol')) = 'true'
    OR JSON_UNQUOTE(JSON_EXTRACT(`shadowsocks_settings`, '$.network_settings.acceptProxyProtocol')) = 'true'
  );

UPDATE `v2_server_v2node`
SET `vless_settings` = IF(
  JSON_CONTAINS_PATH(`vless_settings`, 'one', '$.network_settings.acceptProxyProtocol') = 1,
  IF(
    JSON_LENGTH(JSON_EXTRACT(`vless_settings`, '$.network_settings')) <= 1,
    JSON_SET(`vless_settings`, '$.network_settings', CAST('null' AS JSON)),
    JSON_REMOVE(`vless_settings`, '$.network_settings.acceptProxyProtocol')
  ),
  `vless_settings`
)
WHERE JSON_CONTAINS_PATH(`vless_settings`, 'one', '$.network_settings.acceptProxyProtocol') = 1;

UPDATE `v2_server_v2node`
SET `tuic_settings` = IF(
  JSON_CONTAINS_PATH(`tuic_settings`, 'one', '$.network_settings.acceptProxyProtocol') = 1,
  IF(
    JSON_LENGTH(JSON_EXTRACT(`tuic_settings`, '$.network_settings')) <= 1,
    JSON_SET(`tuic_settings`, '$.network_settings', CAST('null' AS JSON)),
    JSON_REMOVE(`tuic_settings`, '$.network_settings.acceptProxyProtocol')
  ),
  `tuic_settings`
)
WHERE JSON_CONTAINS_PATH(`tuic_settings`, 'one', '$.network_settings.acceptProxyProtocol') = 1;

UPDATE `v2_server_v2node`
SET `hysteria2_settings` = IF(
  JSON_CONTAINS_PATH(`hysteria2_settings`, 'one', '$.network_settings.acceptProxyProtocol') = 1,
  IF(
    JSON_LENGTH(JSON_EXTRACT(`hysteria2_settings`, '$.network_settings')) <= 1,
    JSON_SET(`hysteria2_settings`, '$.network_settings', CAST('null' AS JSON)),
    JSON_REMOVE(`hysteria2_settings`, '$.network_settings.acceptProxyProtocol')
  ),
  `hysteria2_settings`
)
WHERE JSON_CONTAINS_PATH(`hysteria2_settings`, 'one', '$.network_settings.acceptProxyProtocol') = 1;

UPDATE `v2_server_v2node`
SET `anytls_settings` = IF(
  JSON_CONTAINS_PATH(`anytls_settings`, 'one', '$.network_settings.acceptProxyProtocol') = 1,
  IF(
    JSON_LENGTH(JSON_EXTRACT(`anytls_settings`, '$.network_settings')) <= 1,
    JSON_SET(`anytls_settings`, '$.network_settings', CAST('null' AS JSON)),
    JSON_REMOVE(`anytls_settings`, '$.network_settings.acceptProxyProtocol')
  ),
  `anytls_settings`
)
WHERE JSON_CONTAINS_PATH(`anytls_settings`, 'one', '$.network_settings.acceptProxyProtocol') = 1;

UPDATE `v2_server_v2node`
SET `shadowsocks_settings` = IF(
  JSON_CONTAINS_PATH(`shadowsocks_settings`, 'one', '$.network_settings.acceptProxyProtocol') = 1,
  IF(
    JSON_LENGTH(JSON_EXTRACT(`shadowsocks_settings`, '$.network_settings')) <= 1,
    JSON_SET(`shadowsocks_settings`, '$.network_settings', CAST('null' AS JSON)),
    JSON_REMOVE(`shadowsocks_settings`, '$.network_settings.acceptProxyProtocol')
  ),
  `shadowsocks_settings`
)
WHERE JSON_CONTAINS_PATH(`shadowsocks_settings`, 'one', '$.network_settings.acceptProxyProtocol') = 1;

-- 订阅记录节点 IP 标记：用于用户画像展示，并在风险计算中排除节点 IP
SET @has_sub_log_node_ip_id = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'v2_sub_log'
    AND column_name = 'node_ip_id'
);
SET @add_sub_log_node_ip_id_sql = IF(
  @has_sub_log_node_ip_id = 0,
  'ALTER TABLE `v2_sub_log` ADD COLUMN `node_ip_id` int(11) DEFAULT NULL COMMENT ''IP所属节点ID（节点IP标记）'' AFTER `ip_isp`',
  'SELECT 1'
);
PREPARE add_sub_log_node_ip_id_stmt FROM @add_sub_log_node_ip_id_sql;
EXECUTE add_sub_log_node_ip_id_stmt;
DEALLOCATE PREPARE add_sub_log_node_ip_id_stmt;
