-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- 主机： xiaodaopay.cpmummceglt1.sa-east-1.rds.amazonaws.com
-- 生成日期： 2025-03-02 13:10:17
-- 服务器版本： 8.0.39
-- PHP 版本： 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 数据库： `xiaodaopay`
--

-- --------------------------------------------------------

--
-- 表的结构 `admin`
--

CREATE TABLE `admin` (
  `id` int NOT NULL,
  `name` varchar(255) NOT NULL COMMENT '商户名称',
  `refereeid` int NOT NULL DEFAULT '0' COMMENT '上级代理商ID',
  `password` varchar(255) NOT NULL DEFAULT '' COMMENT '密码',
  `jwt_token` varchar(2048) NOT NULL DEFAULT '' COMMENT '登录token',
  `jwt_expire_at` datetime DEFAULT NULL COMMENT 'token过期时间',
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `phone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '手机号',
  `qq` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT 'qq',
  `weixin` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '微信',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `key` varchar(255) DEFAULT NULL COMMENT '秘钥key',
  `status` varchar(255) DEFAULT '1' COMMENT '1启用2禁用',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `channel_rate` decimal(10,2) DEFAULT NULL COMMENT '手续费汇率',
  `pay_password` varchar(255) NOT NULL DEFAULT '' COMMENT '支付密码',
  `money` decimal(12,2) DEFAULT '0.00' COMMENT '本金账户',
  `freeze_money` decimal(12,2) DEFAULT '0.00' COMMENT '冻结账户',
  `google_secret` varchar(255) DEFAULT NULL COMMENT '谷歌验证秘钥',
  `google_bind_at` timestamp NULL DEFAULT NULL COMMENT '谷歌验证绑定时间',
  `role` varchar(255) DEFAULT 'admin' COMMENT 'admin,kefu',
  `ip` varchar(500) DEFAULT NULL COMMENT 'ip'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `admin_action_log`
--

CREATE TABLE `admin_action_log` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(1000) DEFAULT NULL,
  `mch_id` int DEFAULT NULL COMMENT '商户ID',
  `data` varchar(5000) DEFAULT NULL,
  `admin_id` int NOT NULL COMMENT '管理Id'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商户操作日志表' ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `admin_login_log`
--

CREATE TABLE `admin_login_log` (
  `id` int NOT NULL COMMENT '自增ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `ip` varchar(255) NOT NULL COMMENT '商户下单IP',
  `address` varchar(255) DEFAULT NULL,
  `admin_id` int DEFAULT NULL,
  `res` varchar(255) DEFAULT NULL COMMENT 'success  error'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `config`
--

CREATE TABLE `config` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `key` varchar(255) DEFAULT NULL,
  `value` varchar(255) DEFAULT NULL,
  `remark` varchar(500) DEFAULT NULL COMMENT '备注说明'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `daili_yeji`
--

CREATE TABLE `daili_yeji` (
  `id` int NOT NULL COMMENT '自增ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `day` date DEFAULT NULL COMMENT '日期',
  `money` decimal(14,4) DEFAULT NULL COMMENT '金额',
  `type` varchar(255) NOT NULL DEFAULT '' COMMENT '业绩类型daishou,daifu',
  `daili_id` int NOT NULL DEFAULT '0' COMMENT '代理id',
  `year` varchar(255) DEFAULT NULL COMMENT '年',
  `month` varchar(255) DEFAULT NULL COMMENT '月',
  `daili_name` varchar(255) DEFAULT NULL COMMENT '代理名称',
  `mch_cost` decimal(14,4) DEFAULT NULL COMMENT '商户手续费',
  `channel_cost` decimal(14,4) DEFAULT NULL COMMENT '通道手续费',
  `profit` decimal(14,4) DEFAULT NULL COMMENT '平台利润'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='代理每日业绩表';

-- --------------------------------------------------------

--
-- 表的结构 `download`
--

CREATE TABLE `download` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` int DEFAULT '1' COMMENT '1正在2正在生成3完成4失败',
  `param` varchar(2000) DEFAULT NULL,
  `type` varchar(255) DEFAULT NULL,
  `path` varchar(500) DEFAULT NULL,
  `role` varchar(255) DEFAULT '',
  `mch_id` int NOT NULL DEFAULT '0',
  `down_times` int DEFAULT '0',
  `name` varchar(255) DEFAULT NULL,
  `remark` varchar(2000) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- 表的结构 `freeze_money_log`
--

CREATE TABLE `freeze_money_log` (
  `id` int NOT NULL COMMENT '自增ID',
  `mch_id` int NOT NULL COMMENT '商户ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(255) DEFAULT NULL COMMENT '后台的备注',
  `type` varchar(255) DEFAULT NULL COMMENT '业务类型0-100  增加的业务员101-200  减少的业务',
  `work_id` int DEFAULT NULL COMMENT '业务ID号',
  `before_money` decimal(12,4) DEFAULT NULL COMMENT '业务发生前金额',
  `action_money` decimal(12,4) DEFAULT NULL COMMENT '发生金额',
  `after_money` decimal(12,4) DEFAULT NULL COMMENT '业务发生后金额'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `fund_adjustment`
--

CREATE TABLE `fund_adjustment` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT '1' COMMENT '1审核中-1驳回2通过',
  `remark` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT '备注',
  `money` decimal(14,4) DEFAULT '0.0000' COMMENT '本金账户',
  `admin_id` int DEFAULT NULL COMMENT '管理员ID',
  `mch_id` int DEFAULT NULL COMMENT '商家Id'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 表的结构 `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL DEFAULT '',
  `payload` longtext NOT NULL,
  `attempts` bigint UNSIGNED NOT NULL,
  `reserved` bigint UNSIGNED DEFAULT NULL,
  `reserve_time` int UNSIGNED DEFAULT NULL,
  `available_time` int UNSIGNED NOT NULL,
  `create_time` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- 表的结构 `login_log`
--

CREATE TABLE `login_log` (
  `id` int NOT NULL COMMENT '自增ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `ip` varchar(255) NOT NULL COMMENT '商户下单IP',
  `address` varchar(255) DEFAULT NULL,
  `mch_id` int DEFAULT NULL,
  `res` varchar(255) DEFAULT NULL COMMENT 'success  error'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `mch`
--

CREATE TABLE `mch` (
  `id` int NOT NULL,
  `name` varchar(255) NOT NULL COMMENT '商户名称',
  `refereeid` int NOT NULL DEFAULT '0' COMMENT '上级代理商ID',
  `password` varchar(255) NOT NULL DEFAULT '' COMMENT '密码',
  `jwt_token` varchar(2048) NOT NULL DEFAULT '' COMMENT '登录token',
  `jwt_expire_at` datetime DEFAULT NULL COMMENT 'token过期时间',
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `phone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '手机号',
  `qq` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT 'qq',
  `weixin` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '微信',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `key` varchar(255) DEFAULT NULL COMMENT '秘钥key',
  `status` int NOT NULL DEFAULT '1' COMMENT '交易状态1启用2禁用',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `channel_rate` decimal(10,4) DEFAULT NULL COMMENT '商户汇率',
  `pay_password` varchar(255) NOT NULL DEFAULT '' COMMENT '支付密码',
  `money` decimal(14,4) NOT NULL DEFAULT '0.0000' COMMENT '本金账户',
  `freeze_money` decimal(14,4) NOT NULL DEFAULT '0.0000' COMMENT '冻结账户',
  `google_secret` varchar(255) DEFAULT NULL COMMENT '谷歌验证秘钥',
  `google_bind_at` timestamp NULL DEFAULT NULL COMMENT '谷歌验证绑定时间',
  `min_withdraw_number` int DEFAULT '1000' COMMENT '最小提现金额',
  `allow_ip` varchar(2000) DEFAULT NULL COMMENT 'ip白名单 换行表示',
  `money_status` int NOT NULL DEFAULT '1' COMMENT '本金控制状态1正常2冻结',
  `login_status` int NOT NULL DEFAULT '1' COMMENT '登录控制状态1正常2禁止登录',
  `daili_status` int DEFAULT '1' COMMENT '代理状态1正常2异常',
  `daili_id` int DEFAULT '0' COMMENT '上级代理id',
  `role` varchar(255) NOT NULL DEFAULT 'mch' COMMENT '角色mch,daili',
  `daili_daishou_rate` decimal(14,4) NOT NULL DEFAULT '0.0000' COMMENT '代理 代收费率',
  `daili_daifu_rate` decimal(14,4) NOT NULL DEFAULT '0.0000' COMMENT '代理 代付费率',
  `daili_mch_daishou_rate` decimal(14,4) DEFAULT NULL COMMENT '代理 商家代收费率',
  `daili_mch_daifu_rate` decimal(14,4) DEFAULT NULL COMMENT '代理 商家代付费率',
  `api_allow_ip` varchar(2000) DEFAULT NULL COMMENT '接口ip白名单 换行表示',
  `daishou_chenglv` decimal(14,4) DEFAULT NULL COMMENT '代收成功率',
  `daifu_chenglve` decimal(14,4) DEFAULT NULL COMMENT '代付成功率',
  `pay_intercept_amount` decimal(14,4) DEFAULT NULL COMMENT '商家自定义代付预警金额',
  `daifu_fengkong_number` int DEFAULT '20' COMMENT '一分钟笔数',
  `daifu_fengkong_money` int DEFAULT '30000' COMMENT '一分钟金额'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `mchapp`
--

CREATE TABLE `mchapp` (
  `id` int NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `default` int DEFAULT NULL COMMENT '是否默认应用',
  `mch_id` int DEFAULT NULL COMMENT '商户id'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商户应用表' ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `mchbank`
--

CREATE TABLE `mchbank` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` int NOT NULL DEFAULT '1' COMMENT '1启用2禁用',
  `bank_name` varchar(255) NOT NULL COMMENT '银行名称',
  `subbranch` varchar(255) NOT NULL COMMENT '支行名称',
  `user_name` varchar(255) DEFAULT NULL,
  `card_number` varchar(255) DEFAULT NULL,
  `remark` varchar(255) DEFAULT NULL,
  `province` varchar(255) DEFAULT NULL COMMENT '省份',
  `city` varchar(255) DEFAULT NULL COMMENT '城市',
  `mch_id` int DEFAULT NULL COMMENT '商户ID',
  `edit_times` int DEFAULT '0' COMMENT '修改次数'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `mch_action_log`
--

CREATE TABLE `mch_action_log` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(1000) DEFAULT NULL,
  `mch_id` int DEFAULT NULL COMMENT '商户ID',
  `data` varchar(5000) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商户操作日志表' ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `mch_daycout`
--

CREATE TABLE `mch_daycout` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `today_sum_num` decimal(14,4) NOT NULL DEFAULT '0.0000' COMMENT '下单总数',
  `today_sum_money` decimal(14,4) NOT NULL DEFAULT '0.0000' COMMENT '下单金额',
  `today_pending_num` decimal(14,4) DEFAULT NULL COMMENT '支付中数量',
  `today_pending_money` decimal(14,4) DEFAULT NULL COMMENT '支付中金额',
  `today_ok_num` decimal(14,4) NOT NULL DEFAULT '0.0000' COMMENT '成功数量',
  `today_ok_money` decimal(14,4) NOT NULL DEFAULT '0.0000' COMMENT '成功金额',
  `day_lv` decimal(14,4) DEFAULT NULL COMMENT '成功率',
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT 'daishou  daifu',
  `mch_id` int DEFAULT NULL COMMENT '商户ID'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 表的结构 `mch_passageway`
--

CREATE TABLE `mch_passageway` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `mch_id` int NOT NULL DEFAULT '0' COMMENT '商户id',
  `passageway_id` int NOT NULL DEFAULT '0' COMMENT '通道id',
  `mch_rate` varchar(255) DEFAULT NULL COMMENT '商户通道费率',
  `status` int NOT NULL DEFAULT '1' COMMENT '绑定状态1启用2禁用',
  `mch_rate_type` tinyint DEFAULT '1' COMMENT '商户收费方式1按金额2按笔数',
  `mch_money` decimal(16,4) DEFAULT NULL COMMENT '当使用按笔收费的时候使用'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `mch_payway`
--

CREATE TABLE `mch_payway` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `mch_id` int NOT NULL DEFAULT '0' COMMENT '商户id',
  `pay_way_id` int NOT NULL DEFAULT '0' COMMENT '通道id',
  `mch_rate` varchar(255) DEFAULT NULL COMMENT '商户通道费率',
  `status` int NOT NULL DEFAULT '1' COMMENT '绑定状态1启用2禁用',
  `mch_rate_type` tinyint DEFAULT '1' COMMENT '商户收费方式1按金额2按笔数',
  `mch_money` decimal(16,4) DEFAULT NULL COMMENT '当使用按笔收费的时候使用'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商戶与代付通道绑定' ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `mch_qunhao`
--

CREATE TABLE `mch_qunhao` (
  `id` int NOT NULL,
  `tg_name` varchar(255) NOT NULL COMMENT 'tg名称',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` int NOT NULL DEFAULT '-1' COMMENT '交易状态-1待审核1审核通过2审核失败',
  `tg_user_id` varchar(255) DEFAULT NULL,
  `remark` varchar(255) DEFAULT NULL,
  `mch_id` int DEFAULT NULL COMMENT '商户Id'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `mch_req`
--

CREATE TABLE `mch_req` (
  `id` bigint NOT NULL COMMENT '自增ID',
  `mch_id` int DEFAULT NULL COMMENT '商户ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `order_num` varchar(255) DEFAULT NULL COMMENT '平台订单号',
  `out_trade_no` varchar(255) DEFAULT NULL COMMENT '商户内部订单号',
  `mch_resq` text COMMENT '请求数据',
  `url` varchar(255) DEFAULT NULL COMMENT '请求地址',
  `mch_resp` text COMMENT '响应数据',
  `ip` varchar(255) DEFAULT NULL COMMENT 'ip',
  `mch_resq_header` varchar(3000) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `mch_transfer_member`
--

CREATE TABLE `mch_transfer_member` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `from_id` int DEFAULT NULL,
  `to_id` int DEFAULT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'default' COMMENT 'default 待确认confirmed确认cancel取消',
  `confirm_at` timestamp NULL DEFAULT NULL COMMENT '商户确认时间',
  `remark` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT '备注'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='商户转账人员表';

-- --------------------------------------------------------

--
-- 表的结构 `mch_yeji`
--

CREATE TABLE `mch_yeji` (
  `id` int NOT NULL COMMENT '自增ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `day` date DEFAULT NULL COMMENT '日期',
  `money` decimal(14,4) DEFAULT NULL COMMENT '金额',
  `type` varchar(255) NOT NULL DEFAULT '' COMMENT '业绩类型daishou,daifu',
  `mch_id` int NOT NULL DEFAULT '0' COMMENT '商户业绩id',
  `year` varchar(255) DEFAULT NULL COMMENT '年',
  `month` varchar(255) DEFAULT NULL COMMENT '月',
  `mch_name` varchar(255) DEFAULT NULL COMMENT '商户名称',
  `mch_cost` decimal(14,4) DEFAULT NULL COMMENT '商户手续费',
  `channel_cost` decimal(14,4) DEFAULT NULL COMMENT '通道手续费',
  `profit` decimal(14,4) DEFAULT NULL COMMENT '平台利润',
  `order_number` int DEFAULT NULL COMMENT '代收总量',
  `order_ok_number` int DEFAULT NULL COMMENT '代收成功总量'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商户每日业绩表';

-- --------------------------------------------------------

--
-- 表的结构 `money_log`
--

CREATE TABLE `money_log` (
  `id` int NOT NULL COMMENT '自增ID',
  `mch_id` int NOT NULL COMMENT '商户ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(255) DEFAULT NULL COMMENT '后台的备注',
  `type` varchar(255) DEFAULT NULL COMMENT '业务类型0-100  增加的业务员101-200  减少的业务',
  `work_id` int DEFAULT NULL COMMENT '业务ID号',
  `before_money` decimal(12,4) DEFAULT NULL COMMENT '业务发生前金额',
  `action_money` decimal(12,4) DEFAULT NULL COMMENT '发生金额',
  `after_money` decimal(12,4) DEFAULT NULL COMMENT '业务发生后金额',
  `order_num` varchar(255) NOT NULL DEFAULT '' COMMENT '平台订单号',
  `out_trade_no` varchar(255) NOT NULL DEFAULT '' COMMENT '商户内部订单号'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `money_log_history`
--

CREATE TABLE `money_log_history` (
  `id` int NOT NULL COMMENT '自增ID',
  `mch_id` int NOT NULL COMMENT '商户ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(255) DEFAULT NULL COMMENT '后台的备注',
  `type` varchar(255) DEFAULT NULL COMMENT '业务类型0-100  增加的业务员101-200  减少的业务',
  `work_id` int DEFAULT NULL COMMENT '业务ID号',
  `before_money` decimal(12,4) DEFAULT NULL COMMENT '业务发生前金额',
  `action_money` decimal(12,4) DEFAULT NULL COMMENT '发生金额',
  `after_money` decimal(12,4) DEFAULT NULL COMMENT '业务发生后金额',
  `order_num` varchar(255) NOT NULL DEFAULT '' COMMENT '平台订单号',
  `out_trade_no` varchar(255) NOT NULL DEFAULT '' COMMENT '商户内部订单号'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `order`
--

CREATE TABLE `order` (
  `id` int NOT NULL COMMENT '自增ID',
  `mch_id` int NOT NULL COMMENT '商户ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `order_num` varchar(255) NOT NULL COMMENT '平台订单号',
  `out_trade_no` varchar(255) NOT NULL COMMENT '商户内部订单号',
  `total_fee` decimal(12,4) NOT NULL COMMENT '下单金额整数最小单位分',
  `spbill_create_ip` varchar(255) NOT NULL DEFAULT '' COMMENT '终端ip',
  `mch_ip` varchar(255) NOT NULL COMMENT '商户下单IP',
  `notify_url` varchar(255) NOT NULL COMMENT '通知地址',
  `return_url` varchar(255) DEFAULT NULL,
  `attach` varchar(255) DEFAULT NULL COMMENT '扩展参数',
  `subject` varchar(255) NOT NULL COMMENT '订单名称',
  `detail` varchar(255) DEFAULT NULL COMMENT '订单详情',
  `notice_id` int DEFAULT NULL COMMENT '最后一次通知ID',
  `notice_at` datetime DEFAULT NULL COMMENT '最后一次通知时间',
  `notice_times` int DEFAULT '0' COMMENT '通知次数',
  `notice_res` varchar(255) DEFAULT NULL COMMENT '通知结果succes,error',
  `order_at` datetime NOT NULL COMMENT '商户下单时间',
  `passageway_id` int NOT NULL COMMENT '下单通道id',
  `currency` varchar(255) NOT NULL COMMENT '币种',
  `device` varchar(255) DEFAULT NULL COMMENT 'pc：pc浏览器 mobile：移动设备',
  `status` varchar(255) DEFAULT NULL COMMENT '支付状态,-2-订单过期,-1-支付失败,0-订单生成,1-支付中,2-支付成功,3-业务处理完成',
  `app_id` int NOT NULL DEFAULT '0' COMMENT '应用ID',
  `pay_at` datetime DEFAULT NULL COMMENT '支付时间',
  `use_remark` varchar(500) DEFAULT NULL COMMENT '备注给客户看的',
  `admin_remark` varchar(255) DEFAULT NULL COMMENT '备注给管理看的',
  `notice_type` varchar(255) DEFAULT NULL COMMENT '1程序通知2手动通知',
  `notice_hand_times` int DEFAULT '0' COMMENT '手动通知次数',
  `channel_rate` decimal(14,4) DEFAULT NULL COMMENT '通道手续费汇率',
  `channel_cost` decimal(14,4) DEFAULT NULL COMMENT '通道手续费',
  `mch_cost` decimal(14,4) DEFAULT NULL COMMENT '商户手续费',
  `mch_rate` decimal(14,4) DEFAULT NULL COMMENT '商户手续费汇率',
  `mch_income` decimal(14,4) DEFAULT NULL COMMENT '商户入账',
  `profit_rate` decimal(14,4) DEFAULT NULL COMMENT '利润率',
  `profit` decimal(14,4) DEFAULT NULL COMMENT '利润',
  `passageway_type_id` int DEFAULT NULL COMMENT '通道类型id',
  `supplier_resp` text COMMENT '上级响应数据',
  `supplier_resq` text COMMENT '上级请求数据',
  `supplier_add_url` varchar(255) DEFAULT NULL COMMENT '上级请求地址',
  `supplier_key` varchar(255) DEFAULT NULL COMMENT '上级ApiKey',
  `supplier_number` varchar(255) DEFAULT NULL COMMENT '上游订单号',
  `daili_income` decimal(14,4) DEFAULT NULL COMMENT '代理入账',
  `daili_rate` decimal(14,4) DEFAULT NULL COMMENT '代理费率',
  `daili_cost` decimal(14,4) DEFAULT NULL COMMENT '代理手续费',
  `daili_id` int DEFAULT NULL COMMENT '代理id',
  `pingtai_income` decimal(14,4) DEFAULT '0.0000' COMMENT '平台入账',
  `supplier_resp_at` datetime DEFAULT NULL COMMENT '上游请求时间',
  `supplier_resq_at` datetime DEFAULT NULL COMMENT '上游响应时间',
  `user_info_type` varchar(255) DEFAULT 'CPF' COMMENT '证件类型',
  `user_info_no` varchar(255) DEFAULT NULL COMMENT '证件号码',
  `user_info_name` varchar(255) DEFAULT NULL COMMENT '姓名',
  `user_info_email` varchar(255) DEFAULT NULL COMMENT '邮箱',
  `user_info_phone` varchar(255) DEFAULT NULL COMMENT '电话',
  `supplier_resp_error` tinyint(1) DEFAULT '1' COMMENT '1正常2错误',
  `dongjie_status` tinyint(1) DEFAULT '-1' COMMENT '-1未冻结1冻结2解冻',
  `dongjie_at` timestamp NULL DEFAULT NULL COMMENT '冻结时间',
  `jiedong_at` timestamp NULL DEFAULT NULL COMMENT '解冻时间',
  `dongjie_mark` varchar(500) DEFAULT NULL COMMENT '冻结备注',
  `jiedong_mark` varchar(255) DEFAULT NULL COMMENT '解冻备注',
  `process_start_at` timestamp(4) NULL DEFAULT NULL COMMENT '进程开始时间',
  `process_end_at` timestamp(4) NULL DEFAULT NULL COMMENT '进程结束时间',
  `pay_params` varchar(7000) DEFAULT NULL COMMENT '返回参数',
  `mch_resq` text COMMENT '商戶下单数据',
  `supplier_cost_type` tinyint(1) DEFAULT '1' COMMENT '通道收费方式1按金额2按笔数',
  `mch_cost_type` tinyint(1) DEFAULT '1' COMMENT '商户收费方式1按金额2按笔数'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商户订单表' ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `orderpay_notice`
--

CREATE TABLE `orderpay_notice` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `notice_res` varchar(255) DEFAULT NULL COMMENT '通知结果succes,error',
  `order_id` int DEFAULT NULL COMMENT '订单ID',
  `url` varchar(255) DEFAULT NULL COMMENT '请求地址',
  `resp` text COMMENT '请求结果',
  `resq` text COMMENT '请求参数'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `order_history`
--

CREATE TABLE `order_history` (
  `id` int NOT NULL COMMENT '自增ID',
  `mch_id` int NOT NULL COMMENT '商户ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `order_num` varchar(255) NOT NULL COMMENT '平台订单号',
  `out_trade_no` varchar(255) NOT NULL COMMENT '商户内部订单号',
  `total_fee` decimal(12,4) NOT NULL COMMENT '下单金额整数最小单位分',
  `spbill_create_ip` varchar(255) NOT NULL DEFAULT '' COMMENT '终端ip',
  `mch_ip` varchar(255) NOT NULL COMMENT '商户下单IP',
  `notify_url` varchar(255) NOT NULL COMMENT '通知地址',
  `return_url` varchar(255) DEFAULT NULL,
  `attach` varchar(255) DEFAULT NULL COMMENT '扩展参数',
  `subject` varchar(255) NOT NULL COMMENT '订单名称',
  `detail` varchar(255) DEFAULT NULL COMMENT '订单详情',
  `notice_id` int DEFAULT NULL COMMENT '最后一次通知ID',
  `notice_at` datetime DEFAULT NULL COMMENT '最后一次通知时间',
  `notice_times` int DEFAULT '0' COMMENT '通知次数',
  `notice_res` varchar(255) DEFAULT NULL COMMENT '通知结果succes,error',
  `order_at` datetime NOT NULL COMMENT '商户下单时间',
  `passageway_id` int NOT NULL COMMENT '下单通道id',
  `currency` varchar(255) NOT NULL COMMENT '币种',
  `device` varchar(255) DEFAULT NULL COMMENT 'pc：pc浏览器 mobile：移动设备',
  `status` varchar(255) DEFAULT NULL COMMENT '支付状态,-2-订单过期,-1-支付失败,0-订单生成,1-支付中,2-支付成功,3-业务处理完成',
  `app_id` int NOT NULL DEFAULT '0' COMMENT '应用ID',
  `pay_at` datetime DEFAULT NULL COMMENT '支付时间',
  `use_remark` varchar(500) DEFAULT NULL COMMENT '备注给客户看的',
  `admin_remark` varchar(255) DEFAULT NULL COMMENT '备注给管理看的',
  `notice_type` varchar(255) DEFAULT NULL COMMENT '1程序通知2手动通知',
  `notice_hand_times` int DEFAULT '0' COMMENT '手动通知次数',
  `channel_rate` decimal(14,4) DEFAULT NULL COMMENT '通道手续费汇率',
  `channel_cost` decimal(14,4) DEFAULT NULL COMMENT '通道手续费',
  `mch_cost` decimal(14,4) DEFAULT NULL COMMENT '商户手续费',
  `mch_rate` decimal(14,4) DEFAULT NULL COMMENT '商户手续费汇率',
  `mch_income` decimal(14,4) DEFAULT NULL COMMENT '商户入账',
  `profit_rate` decimal(14,4) DEFAULT NULL COMMENT '利润率',
  `profit` decimal(14,4) DEFAULT NULL COMMENT '利润',
  `passageway_type_id` int DEFAULT NULL COMMENT '通道类型id',
  `supplier_resp` text COMMENT '上级响应数据',
  `supplier_resq` text COMMENT '上级请求数据',
  `supplier_add_url` varchar(255) DEFAULT NULL COMMENT '上级请求地址',
  `supplier_key` varchar(255) DEFAULT NULL COMMENT '上级ApiKey',
  `supplier_number` varchar(255) DEFAULT NULL COMMENT '上游订单号',
  `daili_income` decimal(14,4) DEFAULT NULL COMMENT '代理入账',
  `daili_rate` decimal(14,4) DEFAULT NULL COMMENT '代理费率',
  `daili_cost` decimal(14,4) DEFAULT NULL COMMENT '代理手续费',
  `daili_id` int DEFAULT NULL COMMENT '代理id',
  `pingtai_income` decimal(14,4) DEFAULT '0.0000' COMMENT '平台入账',
  `supplier_resp_at` datetime DEFAULT NULL COMMENT '上游请求时间',
  `supplier_resq_at` datetime DEFAULT NULL COMMENT '上游响应时间',
  `user_info_type` varchar(255) DEFAULT 'CPF' COMMENT '证件类型',
  `user_info_no` varchar(255) DEFAULT NULL COMMENT '证件号码',
  `user_info_name` varchar(255) DEFAULT NULL COMMENT '姓名',
  `user_info_email` varchar(255) DEFAULT NULL COMMENT '邮箱',
  `user_info_phone` varchar(255) DEFAULT NULL COMMENT '电话',
  `supplier_resp_error` tinyint(1) DEFAULT '1' COMMENT '1正常2错误',
  `dongjie_status` tinyint(1) DEFAULT '-1' COMMENT '-1未冻结1冻结2解冻',
  `dongjie_at` timestamp NULL DEFAULT NULL COMMENT '冻结时间',
  `jiedong_at` timestamp NULL DEFAULT NULL COMMENT '解冻时间',
  `dongjie_mark` varchar(500) DEFAULT NULL COMMENT '冻结备注',
  `jiedong_mark` varchar(255) DEFAULT NULL COMMENT '解冻备注',
  `process_start_at` timestamp(4) NULL DEFAULT NULL COMMENT '进程开始时间',
  `process_end_at` timestamp(4) NULL DEFAULT NULL COMMENT '进程结束时间',
  `pay_params` varchar(7000) DEFAULT NULL COMMENT '返回参数',
  `mch_resq` text COMMENT '商戶下单数据',
  `supplier_cost_type` tinyint(1) DEFAULT '1' COMMENT '通道收费方式1按金额2按笔数',
  `mch_cost_type` tinyint(1) DEFAULT '1' COMMENT '商户收费方式1按金额2按笔数'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商户订单表' ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `order_notice`
--

CREATE TABLE `order_notice` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `notice_res` varchar(255) DEFAULT NULL COMMENT '通知结果succes,error',
  `order_id` int DEFAULT NULL COMMENT '订单ID',
  `url` varchar(255) DEFAULT NULL COMMENT '请求地址',
  `resp` text COMMENT '请求结果',
  `resq` text COMMENT '请求参数'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `order_product`
--

CREATE TABLE `order_product` (
  `id` int NOT NULL,
  `name` varchar(255) DEFAULT NULL COMMENT '通道名称',
  `code` varchar(255) DEFAULT NULL COMMENT '通道编码',
  `status` int DEFAULT '1' COMMENT '通道状态1开启2关闭',
  `channel_rate` decimal(10,4) DEFAULT NULL COMMENT '通道费率',
  `remark` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='支付产品表' ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `passageway`
--

CREATE TABLE `passageway` (
  `id` int NOT NULL COMMENT '自增ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `status` int DEFAULT '1' COMMENT '1开启2关闭',
  `name` varchar(255) NOT NULL COMMENT '通道名称',
  `type_id` int NOT NULL DEFAULT '1' COMMENT '通道类型',
  `weight` int NOT NULL DEFAULT '1' COMMENT '轮训权重',
  `money` decimal(16,4) NOT NULL DEFAULT '0.0000' COMMENT '余额',
  `income_type` int NOT NULL COMMENT '1固定金额 2区间范围',
  `income_value` varchar(500) DEFAULT NULL COMMENT '取值',
  `cost_rate` decimal(12,5) DEFAULT '0.00000' COMMENT '通道费率 使用小数表示，例如：0.003表示千3，0.035表示百3.5',
  `withdraw_cost_type` varchar(255) NOT NULL DEFAULT '1' COMMENT '提现手续费类型1按笔 2比率',
  `withdraw_cost_value` decimal(10,4) NOT NULL COMMENT '提现手续费数值',
  `supplier_id` int DEFAULT NULL COMMENT '服务商id',
  `admin_url` varchar(255) DEFAULT NULL COMMENT '后台地址',
  `doc_url` varchar(255) DEFAULT NULL COMMENT '文档地址',
  `show` tinyint(1) DEFAULT '1' COMMENT '是否显示',
  `cost_type` tinyint(1) DEFAULT '1' COMMENT '通道收费方式1按金额2按笔数',
  `cost_money` decimal(16,4) DEFAULT NULL COMMENT '单使用按计费时候使用'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='通道类型表' ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `passageway_dev`
--

CREATE TABLE `passageway_dev` (
  `id` int NOT NULL COMMENT '自增ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `controller` varchar(255) DEFAULT NULL COMMENT '控制器名称',
  `add_url` varchar(500) NOT NULL DEFAULT '' COMMENT '下单地址',
  `query_url` varchar(500) NOT NULL DEFAULT '' COMMENT '查询地址',
  `backip` varchar(255) DEFAULT NULL COMMENT '回调ip 多个请使用"I“分割',
  `memberid` varchar(255) NOT NULL DEFAULT '' COMMENT '商户id',
  `api_key` varchar(255) NOT NULL DEFAULT '' COMMENT 'apikey',
  `pub_key` varchar(1000) DEFAULT NULL COMMENT '应用公钥',
  `private_key` varchar(1000) DEFAULT NULL COMMENT '应用私钥',
  `way_code` varchar(255) NOT NULL DEFAULT '' COMMENT '通道编码',
  `passageway_id` int NOT NULL DEFAULT '0' COMMENT '通道id',
  `remark` varchar(255) DEFAULT NULL,
  `notify_url` varchar(255) DEFAULT NULL COMMENT '异步通知地址',
  `callback_url` varchar(255) DEFAULT NULL COMMENT '跳转地址'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `passageway_type`
--

CREATE TABLE `passageway_type` (
  `id` int NOT NULL COMMENT '自增ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `status` varchar(255) DEFAULT '1' COMMENT '1开启2关闭',
  `name` varchar(255) DEFAULT NULL,
  `remark` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='通道类型表' ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `pay_order`
--

CREATE TABLE `pay_order` (
  `id` int NOT NULL COMMENT '自增ID',
  `mch_id` int NOT NULL COMMENT '商户ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `order_num` varchar(255) NOT NULL COMMENT '平台订单号',
  `out_trade_no` varchar(255) NOT NULL COMMENT '商户内部订单号',
  `order_fee` decimal(12,4) DEFAULT NULL COMMENT '付款金额',
  `total_fee` decimal(12,4) NOT NULL COMMENT '含手续费总金额',
  `mch_ip` varchar(255) NOT NULL COMMENT '商户下单IP',
  `notify_url` varchar(255) NOT NULL COMMENT '通知地址',
  `attach` varchar(255) DEFAULT NULL COMMENT '扩展参数',
  `notice_id` int DEFAULT NULL COMMENT '最后一次通知ID',
  `notice_at` datetime DEFAULT NULL COMMENT '最后一次通知时间',
  `notice_times` int DEFAULT '0' COMMENT '通知次数',
  `notice_res` varchar(255) DEFAULT NULL COMMENT '通知结果succes,error',
  `order_at` datetime NOT NULL COMMENT '商户下单时间',
  `pay_way_id` int NOT NULL COMMENT '下单通道id',
  `currency` varchar(255) NOT NULL COMMENT '币种',
  `device` varchar(255) DEFAULT NULL COMMENT 'pc：pc浏览器 mobile：移动设备',
  `status` varchar(255) DEFAULT NULL COMMENT '支付状态,1-失败,0-待处理,1-支付中,2-处理成功',
  `app_id` int NOT NULL DEFAULT '0' COMMENT '应用ID',
  `pay_at` datetime DEFAULT NULL COMMENT '支付时间',
  `use_remark` varchar(500) DEFAULT NULL COMMENT '备注给客户看的',
  `admin_remark` varchar(255) DEFAULT NULL COMMENT '备注给管理看的',
  `notice_type` varchar(255) DEFAULT NULL COMMENT '1程序通知2手动通知',
  `notice_hand_times` int DEFAULT '0' COMMENT '手动通知次数',
  `channel_rate` decimal(14,4) DEFAULT NULL COMMENT '通道手续费汇率',
  `channel_cost` decimal(14,4) DEFAULT NULL COMMENT '通道手续费',
  `mch_cost` decimal(14,4) DEFAULT NULL COMMENT '商户手续费',
  `mch_rate` decimal(14,4) DEFAULT NULL COMMENT '商户手续费汇率',
  `mch_outcome` decimal(14,4) DEFAULT NULL COMMENT '商户扣款金额',
  `profit_rate` decimal(14,4) DEFAULT NULL COMMENT '利润率',
  `profit` decimal(14,4) DEFAULT NULL COMMENT '利润',
  `passageway_type_id` int DEFAULT NULL COMMENT '通道类型id',
  `account_name` varchar(255) DEFAULT NULL COMMENT '用户姓名',
  `account_no` varchar(255) DEFAULT NULL COMMENT '转账卡号',
  `bank_number` varchar(255) DEFAULT NULL COMMENT '银行编码银行列表获取',
  `supplier_resq` text COMMENT '上级请求数据',
  `supplier_add_url` varchar(255) DEFAULT NULL COMMENT '上级请求地址',
  `supplier_key` varchar(255) DEFAULT NULL COMMENT '上级ApiKey',
  `supplier_resp` text COMMENT '上级响应数据',
  `supplier_number` varchar(255) DEFAULT NULL COMMENT '上游订单号',
  `supplier_notice_status` varchar(255) DEFAULT '1' COMMENT '上游通知状态-1-失败,0-待处理,1-支付中,2-处理成功',
  `daili_income` decimal(14,4) DEFAULT NULL COMMENT '代理入账',
  `daili_rate` decimal(14,4) DEFAULT NULL COMMENT '代理费率',
  `daili_cost` decimal(14,4) DEFAULT NULL COMMENT '代理手续费',
  `daili_id` int DEFAULT NULL COMMENT '代理id',
  `query_resp` varchar(5000) DEFAULT NULL COMMENT '查询结果',
  `intercept_at` datetime DEFAULT NULL COMMENT '拦截',
  `action_at` datetime DEFAULT NULL COMMENT '确认动作时间',
  `intercept_status` tinyint(1) DEFAULT '0' COMMENT '状态1拦截2放行3驳回',
  `intercept_token` varchar(255) DEFAULT NULL COMMENT '重试口令',
  `pay_intercept_amount` decimal(12,4) DEFAULT NULL COMMENT '预警金额',
  `intercept_action_type` varchar(255) DEFAULT NULL COMMENT '确认动作agree,reject',
  `supplier_resp_at` datetime DEFAULT NULL COMMENT '上游请求时间',
  `supplier_resq_at` datetime DEFAULT NULL COMMENT '上游响应时间',
  `evidence` varchar(500) DEFAULT NULL COMMENT '支付凭证',
  `intercept_action_name` varchar(500) DEFAULT NULL COMMENT '拦截执行人',
  `process_start_at` timestamp(4) NULL DEFAULT NULL COMMENT '进程开始时间',
  `process_end_at` timestamp(4) NULL DEFAULT NULL COMMENT '进程结束时间',
  `pay_params` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT '返回参数',
  `mch_resq` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT '商戶下单数据',
  `supplier_resp_error` tinyint(1) DEFAULT '1' COMMENT '1正常2错误',
  `res_msg` varchar(1000) DEFAULT NULL COMMENT '错误原因'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商户订单表' ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `pay_order_history`
--

CREATE TABLE `pay_order_history` (
  `id` int NOT NULL COMMENT '自增ID',
  `mch_id` int NOT NULL COMMENT '商户ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `order_num` varchar(255) NOT NULL COMMENT '平台订单号',
  `out_trade_no` varchar(255) NOT NULL COMMENT '商户内部订单号',
  `order_fee` decimal(12,4) DEFAULT NULL COMMENT '付款金额',
  `total_fee` decimal(12,4) NOT NULL COMMENT '含手续费总金额',
  `mch_ip` varchar(255) NOT NULL COMMENT '商户下单IP',
  `notify_url` varchar(255) NOT NULL COMMENT '通知地址',
  `attach` varchar(255) DEFAULT NULL COMMENT '扩展参数',
  `notice_id` int DEFAULT NULL COMMENT '最后一次通知ID',
  `notice_at` datetime DEFAULT NULL COMMENT '最后一次通知时间',
  `notice_times` int DEFAULT '0' COMMENT '通知次数',
  `notice_res` varchar(255) DEFAULT NULL COMMENT '通知结果succes,error',
  `order_at` datetime NOT NULL COMMENT '商户下单时间',
  `pay_way_id` int NOT NULL COMMENT '下单通道id',
  `currency` varchar(255) NOT NULL COMMENT '币种',
  `device` varchar(255) DEFAULT NULL COMMENT 'pc：pc浏览器 mobile：移动设备',
  `status` varchar(255) DEFAULT NULL COMMENT '支付状态,1-失败,0-待处理,1-支付中,2-处理成功',
  `app_id` int NOT NULL DEFAULT '0' COMMENT '应用ID',
  `pay_at` datetime DEFAULT NULL COMMENT '支付时间',
  `use_remark` varchar(500) DEFAULT NULL COMMENT '备注给客户看的',
  `admin_remark` varchar(255) DEFAULT NULL COMMENT '备注给管理看的',
  `notice_type` varchar(255) DEFAULT NULL COMMENT '1程序通知2手动通知',
  `notice_hand_times` int DEFAULT '0' COMMENT '手动通知次数',
  `channel_rate` decimal(14,4) DEFAULT NULL COMMENT '通道手续费汇率',
  `channel_cost` decimal(14,4) DEFAULT NULL COMMENT '通道手续费',
  `mch_cost` decimal(14,4) DEFAULT NULL COMMENT '商户手续费',
  `mch_rate` decimal(14,4) DEFAULT NULL COMMENT '商户手续费汇率',
  `mch_outcome` decimal(14,4) DEFAULT NULL COMMENT '商户扣款金额',
  `profit_rate` decimal(14,4) DEFAULT NULL COMMENT '利润率',
  `profit` decimal(14,4) DEFAULT NULL COMMENT '利润',
  `passageway_type_id` int DEFAULT NULL COMMENT '通道类型id',
  `account_name` varchar(255) DEFAULT NULL COMMENT '用户姓名',
  `account_no` varchar(255) DEFAULT NULL COMMENT '转账卡号',
  `bank_number` varchar(255) DEFAULT NULL COMMENT '银行编码银行列表获取',
  `supplier_resq` text COMMENT '上级请求数据',
  `supplier_add_url` varchar(255) DEFAULT NULL COMMENT '上级请求地址',
  `supplier_key` varchar(255) DEFAULT NULL COMMENT '上级ApiKey',
  `supplier_resp` text COMMENT '上级响应数据',
  `supplier_number` varchar(255) DEFAULT NULL COMMENT '上游订单号',
  `supplier_notice_status` varchar(255) DEFAULT '1' COMMENT '上游通知状态-1-失败,0-待处理,1-支付中,2-处理成功',
  `daili_income` decimal(14,4) DEFAULT NULL COMMENT '代理入账',
  `daili_rate` decimal(14,4) DEFAULT NULL COMMENT '代理费率',
  `daili_cost` decimal(14,4) DEFAULT NULL COMMENT '代理手续费',
  `daili_id` int DEFAULT NULL COMMENT '代理id',
  `query_resp` varchar(5000) DEFAULT NULL COMMENT '查询结果',
  `intercept_at` datetime DEFAULT NULL COMMENT '拦截',
  `action_at` datetime DEFAULT NULL COMMENT '确认动作时间',
  `intercept_status` tinyint(1) DEFAULT '0' COMMENT '状态1拦截2放行3驳回',
  `intercept_token` varchar(255) DEFAULT NULL COMMENT '重试口令',
  `pay_intercept_amount` decimal(12,4) DEFAULT NULL COMMENT '预警金额',
  `intercept_action_type` varchar(255) DEFAULT NULL COMMENT '确认动作agree,reject',
  `supplier_resp_at` datetime DEFAULT NULL COMMENT '上游请求时间',
  `supplier_resq_at` datetime DEFAULT NULL COMMENT '上游响应时间',
  `evidence` varchar(500) DEFAULT NULL COMMENT '支付凭证',
  `intercept_action_name` varchar(500) DEFAULT NULL COMMENT '拦截执行人',
  `process_start_at` timestamp(4) NULL DEFAULT NULL COMMENT '进程开始时间',
  `process_end_at` timestamp(4) NULL DEFAULT NULL COMMENT '进程结束时间',
  `pay_params` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT '返回参数',
  `mch_resq` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT '商戶下单数据',
  `supplier_resp_error` tinyint(1) DEFAULT '1' COMMENT '1正常2错误',
  `res_msg` varchar(1000) DEFAULT NULL COMMENT '错误原因'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商户订单表' ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `pay_way`
--

CREATE TABLE `pay_way` (
  `id` int NOT NULL COMMENT '自增ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `status` int DEFAULT '1' COMMENT '1开启2关闭',
  `name` varchar(255) NOT NULL COMMENT '通道名称',
  `cost_rate` decimal(12,5) DEFAULT '0.00000' COMMENT '通道费率 使用小数表示，例如：0.003表示千3，0.035表示百3.5',
  `supplier_id` int DEFAULT NULL COMMENT '服务商id',
  `controller` varchar(255) DEFAULT NULL COMMENT '控制器',
  `show` tinyint(1) DEFAULT '1' COMMENT '是否显示',
  `weight` int DEFAULT '1' COMMENT '权重',
  `pay_way_type_id` int DEFAULT '1' COMMENT '代付类型',
  `income_type` int NOT NULL DEFAULT '2' COMMENT '1固定金额 2区间范围',
  `income_value` varchar(500) DEFAULT '1-10000 COMMENT取值'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='代付通道' ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `pay_way_type`
--

CREATE TABLE `pay_way_type` (
  `id` int NOT NULL COMMENT '自增ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `status` int DEFAULT '1' COMMENT '1开启2关闭',
  `name` varchar(255) NOT NULL COMMENT '通道名称'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='代付通道' ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `platform_yeji`
--

CREATE TABLE `platform_yeji` (
  `id` int NOT NULL COMMENT '自增ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `day` date DEFAULT NULL COMMENT '日期',
  `money` decimal(14,4) DEFAULT NULL COMMENT '金额',
  `type` varchar(255) NOT NULL DEFAULT '' COMMENT '业绩类型daishou,daifu',
  `year` varchar(255) DEFAULT NULL COMMENT '年',
  `month` varchar(255) DEFAULT NULL COMMENT '月',
  `mch_cost` decimal(14,4) DEFAULT NULL COMMENT '商户手续费',
  `channel_cost` decimal(14,4) DEFAULT NULL COMMENT '通道手续费',
  `profit` decimal(14,4) DEFAULT NULL COMMENT '平台利润',
  `order_number` int DEFAULT NULL COMMENT '代收总量',
  `order_ok_number` int DEFAULT NULL COMMENT '代收成功总量'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='平台每日业绩表';

-- --------------------------------------------------------

--
-- 表的结构 `supplier`
--

CREATE TABLE `supplier` (
  `id` int NOT NULL,
  `name` varchar(255) NOT NULL COMMENT '商户名称',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` varchar(255) DEFAULT '1' COMMENT '1启用2禁用',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `money` decimal(12,2) DEFAULT '0.00' COMMENT '本金账户',
  `freeze_money` decimal(12,2) DEFAULT '0.00' COMMENT '冻结账户',
  `controller` varchar(255) NOT NULL DEFAULT '' COMMENT '控制器'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='上游服务商表' ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `supplier_notice`
--

CREATE TABLE `supplier_notice` (
  `id` int NOT NULL COMMENT '自增ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `url` varchar(500) DEFAULT NULL,
  `controller` varchar(500) DEFAULT NULL,
  `out_trade_no` varchar(255) DEFAULT NULL,
  `resq` text COMMENT '通知数据',
  `type` varchar(255) DEFAULT NULL COMMENT '类型daifu daishou',
  `res_header` text,
  `notice_res` varchar(255) DEFAULT NULL COMMENT '通知结果',
  `ip` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `tg_bot_message`
--

CREATE TABLE `tg_bot_message` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `chat_id` varchar(255) DEFAULT NULL,
  `chat_title` varchar(5000) DEFAULT NULL,
  `mch_id` int DEFAULT NULL,
  `content` varchar(5000) DEFAULT NULL,
  `admin_id` int DEFAULT NULL,
  `status` tinyint DEFAULT '1' COMMENT '1发送中2成功3失败',
  `res_data` varchar(5000) DEFAULT NULL,
  `batch_number` varchar(255) DEFAULT NULL COMMENT '消息批次号',
  `img` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- 表的结构 `tg_group`
--

CREATE TABLE `tg_group` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` int NOT NULL DEFAULT '1' COMMENT '交易状态1启用2禁用',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `last_message` varchar(255) DEFAULT NULL COMMENT '最后一条消息',
  `chat_id` varchar(255) DEFAULT NULL,
  `chat_title` varchar(5000) DEFAULT NULL,
  `chat_type` varchar(255) DEFAULT NULL,
  `update_id` varchar(255) DEFAULT NULL,
  `show` tinyint(1) DEFAULT '1' COMMENT '是否显示1显示0不显示',
  `mch_id` int DEFAULT NULL COMMENT '商家ID'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- 表的结构 `transfer_log`
--

CREATE TABLE `transfer_log` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `from_id` int DEFAULT NULL,
  `to_id` int DEFAULT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'default' COMMENT 'default 待确认confirmed确认cancel取消payed出款完成',
  `confirm_at` timestamp NULL DEFAULT NULL COMMENT '商户确认时间',
  `remark` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT '备注',
  `before_money` decimal(12,4) DEFAULT NULL COMMENT '业务发生前金额',
  `action_money` decimal(12,4) DEFAULT NULL COMMENT '发生金额',
  `after_money` decimal(12,4) DEFAULT NULL COMMENT '业务发生后金额',
  `transfer_no` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT '转账单号',
  `pay_at` timestamp NULL DEFAULT NULL COMMENT '出款时间',
  `confirm_user` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT '确认用户'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- 表的结构 `upload_log`
--

CREATE TABLE `upload_log` (
  `id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `admin_id` int DEFAULT NULL,
  `path` varchar(255) DEFAULT NULL,
  `size` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- 表的结构 `withdraw`
--

CREATE TABLE `withdraw` (
  `id` int NOT NULL COMMENT '自增ID',
  `mch_id` int NOT NULL COMMENT '商户ID',
  `created_at` datetime DEFAULT NULL COMMENT '下单时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `status` int DEFAULT '1' COMMENT '1待审核  2审核通过  -1 驳回  3打款成功',
  `pay_at` datetime DEFAULT NULL COMMENT '支付时间',
  `money` decimal(14,4) DEFAULT NULL COMMENT '提现金额',
  `charge` decimal(14,4) DEFAULT NULL COMMENT '手续费',
  `income` decimal(14,4) DEFAULT NULL COMMENT '到金额',
  `verify_at` datetime DEFAULT NULL COMMENT '审核时间',
  `remark` varchar(255) DEFAULT NULL COMMENT '后台的备注',
  `verify_text` varchar(255) DEFAULT NULL COMMENT '审核意见',
  `pay_img` varchar(255) DEFAULT NULL COMMENT '付款截图',
  `bank_name` varchar(255) DEFAULT NULL COMMENT '银行名称',
  `subbranch` varchar(255) DEFAULT '' COMMENT '支行名称',
  `user_name` varchar(255) DEFAULT '',
  `card_number` varchar(255) DEFAULT '',
  `province` varchar(255) DEFAULT '' COMMENT '省份',
  `city` varchar(255) DEFAULT NULL COMMENT '城市',
  `pay_remark` varchar(2000) DEFAULT NULL COMMENT '打款备注',
  `exchange_rate` varchar(255) DEFAULT NULL COMMENT '汇率',
  `usdt` decimal(14,4) DEFAULT NULL COMMENT 'u值',
  `address` varchar(255) DEFAULT NULL COMMENT '钱包地址'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='提现申请表' ROW_FORMAT=DYNAMIC;

--
-- 转储表的索引
--

--
-- 表的索引 `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD UNIQUE KEY `name` (`name`) USING BTREE;

--
-- 表的索引 `admin_action_log`
--
ALTER TABLE `admin_action_log`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 表的索引 `admin_login_log`
--
ALTER TABLE `admin_login_log`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 表的索引 `config`
--
ALTER TABLE `config`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD UNIQUE KEY `key` (`key`) USING BTREE;

--
-- 表的索引 `daili_yeji`
--
ALTER TABLE `daili_yeji`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `day` (`day`,`type`,`daili_id`);

--
-- 表的索引 `download`
--
ALTER TABLE `download`
  ADD PRIMARY KEY (`id`);

--
-- 表的索引 `freeze_money_log`
--
ALTER TABLE `freeze_money_log`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 表的索引 `fund_adjustment`
--
ALTER TABLE `fund_adjustment`
  ADD PRIMARY KEY (`id`);

--
-- 表的索引 `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_often_payload` (`queue`,`reserved`,`reserve_time`);

--
-- 表的索引 `login_log`
--
ALTER TABLE `login_log`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 表的索引 `mch`
--
ALTER TABLE `mch`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD UNIQUE KEY `name` (`name`) USING BTREE;

--
-- 表的索引 `mchapp`
--
ALTER TABLE `mchapp`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 表的索引 `mchbank`
--
ALTER TABLE `mchbank`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 表的索引 `mch_action_log`
--
ALTER TABLE `mch_action_log`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 表的索引 `mch_daycout`
--
ALTER TABLE `mch_daycout`
  ADD PRIMARY KEY (`id`);

--
-- 表的索引 `mch_passageway`
--
ALTER TABLE `mch_passageway`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD UNIQUE KEY `mch_id` (`mch_id`,`passageway_id`) USING BTREE;

--
-- 表的索引 `mch_payway`
--
ALTER TABLE `mch_payway`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD UNIQUE KEY `mch_id` (`mch_id`,`pay_way_id`) USING BTREE;

--
-- 表的索引 `mch_qunhao`
--
ALTER TABLE `mch_qunhao`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD UNIQUE KEY `tg_user_id` (`tg_user_id`,`mch_id`) USING BTREE,
  ADD KEY `mch_id` (`mch_id`) USING BTREE;

--
-- 表的索引 `mch_req`
--
ALTER TABLE `mch_req`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `mch_id` (`mch_id`,`order_num`),
  ADD KEY `out_trade_no` (`out_trade_no`),
  ADD KEY `order_num` (`order_num`);

--
-- 表的索引 `mch_transfer_member`
--
ALTER TABLE `mch_transfer_member`
  ADD PRIMARY KEY (`id`),
  ADD KEY `from_id` (`from_id`),
  ADD KEY `status` (`status`);

--
-- 表的索引 `mch_yeji`
--
ALTER TABLE `mch_yeji`
  ADD PRIMARY KEY (`id`),
  ADD KEY `day` (`day`,`type`,`mch_id`);

--
-- 表的索引 `money_log`
--
ALTER TABLE `money_log`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `mch_id` (`mch_id`),
  ADD KEY `type` (`type`),
  ADD KEY `out_trade_no` (`out_trade_no`),
  ADD KEY `created_at` (`created_at`);

--
-- 表的索引 `money_log_history`
--
ALTER TABLE `money_log_history`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `mch_id` (`mch_id`),
  ADD KEY `type` (`type`),
  ADD KEY `out_trade_no` (`out_trade_no`),
  ADD KEY `created_at` (`created_at`);

--
-- 表的索引 `order`
--
ALTER TABLE `order`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD UNIQUE KEY `mch_id` (`mch_id`,`order_num`) USING BTREE,
  ADD UNIQUE KEY `out_trade_no` (`out_trade_no`),
  ADD KEY `status` (`status`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `passageway_id` (`passageway_id`),
  ADD KEY `supplier_resp_error` (`supplier_resp_error`),
  ADD KEY `order_num` (`order_num`),
  ADD KEY `mid` (`mch_id`) USING BTREE,
  ADD KEY `mt` (`mch_id`,`created_at`) USING BTREE,
  ADD KEY `time_status` (`created_at`,`status`) USING BTREE,
  ADD KEY `mcps` (`mch_id`,`created_at`,`passageway_id`,`status`) USING BTREE;

--
-- 表的索引 `orderpay_notice`
--
ALTER TABLE `orderpay_notice`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 表的索引 `order_history`
--
ALTER TABLE `order_history`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD UNIQUE KEY `mch_id` (`mch_id`,`order_num`) USING BTREE,
  ADD UNIQUE KEY `out_trade_no` (`out_trade_no`),
  ADD KEY `passageway_id` (`passageway_id`),
  ADD KEY `order_num` (`order_num`),
  ADD KEY `created_at` (`created_at`,`status`) USING BTREE;

--
-- 表的索引 `order_notice`
--
ALTER TABLE `order_notice`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 表的索引 `order_product`
--
ALTER TABLE `order_product`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD UNIQUE KEY `code` (`code`) USING BTREE;

--
-- 表的索引 `passageway`
--
ALTER TABLE `passageway`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 表的索引 `passageway_dev`
--
ALTER TABLE `passageway_dev`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `passageway_id` (`passageway_id`) USING BTREE;

--
-- 表的索引 `passageway_type`
--
ALTER TABLE `passageway_type`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 表的索引 `pay_order`
--
ALTER TABLE `pay_order`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD UNIQUE KEY `mch_id` (`mch_id`,`order_num`) USING BTREE,
  ADD UNIQUE KEY `out_trade_no` (`out_trade_no`),
  ADD KEY `status` (`status`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `pay_way_id` (`pay_way_id`),
  ADD KEY `supplier_resp_error` (`supplier_resp_error`),
  ADD KEY `order_num` (`order_num`) USING BTREE,
  ADD KEY `mch_id_account_no` (`mch_id`,`account_no`),
  ADD KEY `account` (`account_no`);

--
-- 表的索引 `pay_order_history`
--
ALTER TABLE `pay_order_history`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD UNIQUE KEY `mch_id` (`mch_id`,`order_num`) USING BTREE,
  ADD UNIQUE KEY `out_trade_no` (`out_trade_no`),
  ADD KEY `status` (`status`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `pay_way_id` (`pay_way_id`),
  ADD KEY `supplier_resp_error` (`supplier_resp_error`);

--
-- 表的索引 `pay_way`
--
ALTER TABLE `pay_way`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 表的索引 `pay_way_type`
--
ALTER TABLE `pay_way_type`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 表的索引 `platform_yeji`
--
ALTER TABLE `platform_yeji`
  ADD PRIMARY KEY (`id`),
  ADD KEY `day` (`day`,`type`);

--
-- 表的索引 `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 表的索引 `supplier_notice`
--
ALTER TABLE `supplier_notice`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `out_trade_no` (`out_trade_no`);

--
-- 表的索引 `tg_bot_message`
--
ALTER TABLE `tg_bot_message`
  ADD PRIMARY KEY (`id`);

--
-- 表的索引 `tg_group`
--
ALTER TABLE `tg_group`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD UNIQUE KEY `chat_id` (`chat_id`) USING BTREE;

--
-- 表的索引 `transfer_log`
--
ALTER TABLE `transfer_log`
  ADD PRIMARY KEY (`id`);

--
-- 表的索引 `upload_log`
--
ALTER TABLE `upload_log`
  ADD PRIMARY KEY (`id`);

--
-- 表的索引 `withdraw`
--
ALTER TABLE `withdraw`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 在导出的表使用AUTO_INCREMENT
--

--
-- 使用表AUTO_INCREMENT `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `admin_action_log`
--
ALTER TABLE `admin_action_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `admin_login_log`
--
ALTER TABLE `admin_login_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `config`
--
ALTER TABLE `config`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `daili_yeji`
--
ALTER TABLE `daili_yeji`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `download`
--
ALTER TABLE `download`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `freeze_money_log`
--
ALTER TABLE `freeze_money_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `fund_adjustment`
--
ALTER TABLE `fund_adjustment`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `login_log`
--
ALTER TABLE `login_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `mch`
--
ALTER TABLE `mch`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `mchapp`
--
ALTER TABLE `mchapp`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `mchbank`
--
ALTER TABLE `mchbank`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `mch_action_log`
--
ALTER TABLE `mch_action_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `mch_daycout`
--
ALTER TABLE `mch_daycout`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `mch_passageway`
--
ALTER TABLE `mch_passageway`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `mch_payway`
--
ALTER TABLE `mch_payway`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `mch_qunhao`
--
ALTER TABLE `mch_qunhao`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `mch_req`
--
ALTER TABLE `mch_req`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `mch_transfer_member`
--
ALTER TABLE `mch_transfer_member`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `mch_yeji`
--
ALTER TABLE `mch_yeji`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `money_log`
--
ALTER TABLE `money_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `money_log_history`
--
ALTER TABLE `money_log_history`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `order`
--
ALTER TABLE `order`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `orderpay_notice`
--
ALTER TABLE `orderpay_notice`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `order_history`
--
ALTER TABLE `order_history`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `order_notice`
--
ALTER TABLE `order_notice`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `order_product`
--
ALTER TABLE `order_product`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `passageway`
--
ALTER TABLE `passageway`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `passageway_dev`
--
ALTER TABLE `passageway_dev`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `passageway_type`
--
ALTER TABLE `passageway_type`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `pay_order`
--
ALTER TABLE `pay_order`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `pay_order_history`
--
ALTER TABLE `pay_order_history`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `pay_way`
--
ALTER TABLE `pay_way`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `pay_way_type`
--
ALTER TABLE `pay_way_type`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `platform_yeji`
--
ALTER TABLE `platform_yeji`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `supplier`
--
ALTER TABLE `supplier`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `supplier_notice`
--
ALTER TABLE `supplier_notice`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';

--
-- 使用表AUTO_INCREMENT `tg_bot_message`
--
ALTER TABLE `tg_bot_message`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `tg_group`
--
ALTER TABLE `tg_group`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `transfer_log`
--
ALTER TABLE `transfer_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `upload_log`
--
ALTER TABLE `upload_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `withdraw`
--
ALTER TABLE `withdraw`
  MODIFY `id` int NOT NULL AUTO_INCREMENT COMMENT '自增ID';
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
