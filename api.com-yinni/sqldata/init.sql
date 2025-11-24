TRUNCATE TABLE freeze_money_log;
TRUNCATE TABLE login_log;
TRUNCATE TABLE mch;
TRUNCATE TABLE mch_action_log;
TRUNCATE TABLE mch_passageway;
TRUNCATE TABLE mchapp;
TRUNCATE TABLE mchbank;
TRUNCATE TABLE money_log;
TRUNCATE TABLE `order`;
TRUNCATE TABLE order_notice;
TRUNCATE TABLE order_product;
TRUNCATE TABLE passageway;
TRUNCATE TABLE passageway_dev;
TRUNCATE TABLE passageway_type;
TRUNCATE TABLE supplier;
TRUNCATE TABLE withdraw;
TRUNCATE TABLE admin_action_log;
TRUNCATE TABLE admin_login_log;

ALTER TABLE passageway_type AUTO_INCREMENT = 500;
ALTER TABLE mch AUTO_INCREMENT = 20000;



INSERT INTO `xiaodaopay`.`passageway_dev`(`id`, `created_at`, `updated_at`, `controller`, `add_url`, `query_url`, `backip`, `memberid`, `api_key`, `pub_key`, `private_key`, `way_code`, `passageway_id`, `remark`, `notify_url`, `callback_url`) VALUES (1, NULL, '2024-09-28 22:30:01', 'dilei', 'https://pay.agpayment.com/payment_pay_add.html', 'https://pay.agpayment.com/payment_pay_query.html', NULL, '10935', 'EgHSQHk2dfEchM3eX1CcbNZFWj493nwI', NULL, NULL, '906', 1, NULL, 'http://bx.oasis-sg.com/Jpay/notifyUrl', 'http://bx.oasis-sg.com/Jpay/returnUrl');


INSERT INTO `xiaodaopay`.`config`(`id`, `created_at`, `updated_at`, `key`, `value`, `remark`) VALUES (1, NULL, NULL, 'admin_login_google_verify', '0', '管理员登录验证谷歌验证码');
INSERT INTO `xiaodaopay`.`config`(`id`, `created_at`, `updated_at`, `key`, `value`, `remark`) VALUES (2, NULL, NULL, 'mch_login_google_verify', '0', '商户登录验证谷歌验证码');
INSERT INTO `xiaodaopay`.`config`(`id`, `created_at`, `updated_at`, `key`, `value`, `remark`) VALUES (3, NULL, NULL, 'mch_login_ip_verify', '0', '商户登录验证ip验证');
INSERT INTO `xiaodaopay`.`config`(`id`, `created_at`, `updated_at`, `key`, `value`, `remark`) VALUES (4, NULL, NULL, 'admin_action_google_verify', '0', '管理员操作是否开启验证');
INSERT INTO `xiaodaopay`.`config`(`id`, `created_at`, `updated_at`, `key`, `value`, `remark`) VALUES (5, NULL, NULL, 'app_domain', 'http://3w.pay.com', '应用域名');


-- #保留数据结构
TRUNCATE TABLE `order`;
TRUNCATE TABLE order_notice;
TRUNCATE TABLE pay_order;
TRUNCATE TABLE orderpay_notice;
TRUNCATE TABLE money_log;
TRUNCATE TABLE mch_req;
TRUNCATE TABLE admin_action_log;
TRUNCATE TABLE admin_login_log;
TRUNCATE TABLE freeze_money_log;
TRUNCATE TABLE login_log;
TRUNCATE TABLE supplier_notice;
TRUNCATE TABLE tg_bot_message;
TRUNCATE TABLE mch_action_log;
TRUNCATE TABLE download;
