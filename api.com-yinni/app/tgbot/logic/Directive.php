<?php

namespace app\tgbot\logic;

use app\factory\Tgchat;
use app\model\Config;
use app\model\Mch;
use app\model\MchQunhao;
use app\model\MoneyLog;
use app\model\Order;
use app\model\OrderHistory;
use app\model\OrderNotice;
use app\model\OrderpayNotice;
use app\model\PayOrder;
use app\model\PayOrderHistory;

class Directive
{
    /**
     * 获取Telegram本地化配置
     */
    private static function getLocaleConfig(): array
    {
        static $config = null;
        if ($config === null) {
            $config = config('tg_locale') ?? [];
        }
        return $config;
    }

    /**
     * 获取系统模式配置
     * @return string 1-只显示代收功能，2-只显示代付功能，3-正常显示所有功能
     */
    private static function getSystemMode()
    {
        return Config::getCacheValueByKey('system_mode') ?: '3';
    }

    public static function analyseDirective($messageText, $mchId, $messageObj = [])
    {
        $systemMode = self::getSystemMode();
        $sendMessage = null;
        if (strpos($messageText, '/count') === 0) {
            $sendMessage = self::dbCount();
        }
        if (strpos($messageText, '/help') === 0) {
            $sendMessage = self::getHelpMessage($mchId);
        }
        if (strpos($messageText, '/ye') === 0) {
            $sendMessage = self::getYeSendMessage($mchId);
        }
        if (strpos($messageText, '/tj') === 0) {
            // 临时回滚到原方法，确保功能正常
            $sendMessage = self::getTjSendMessage($mchId);
        }
        if (strpos($messageText, '/gz') === 0) {
            $sendMessage = self::getGuize();
        }
        if (strpos($messageText, '/usdt') === 0) {
            if ((int)$mchId > 0) {
                $sendMessage = "请联系客服处理";
            } else {
                $sendMessage = self::getApiHuilv();
            }
        }
        if (strpos($messageText, '/dd') === 0) {
            $sendMessage = '请稍等，正在为您查询';
        }
        if (strpos($messageText, '/status') === 0) {
            $sendMessage = self::getSystemStatus();
        }
        
        // 管理员命令：绑定群组
        if (strpos($messageText, '/bindgroup') === 0) {
            $sendMessage = self::handleBindGroupCommand($messageText, $mchId);
        }
        
        // 调试命令：查看绑定状态
        if (strpos($messageText, '/debug') === 0) {
            $sendMessage = self::handleDebugCommand($messageText, $mchId);
        }

        if (strpos($messageText, '/ds') === 0) {
            // 检查系统模式：mode 2 时禁用代收查询
            if ($systemMode === '2') {
                return "❌ 当前系统模式为代付专用，代收功能已禁用";
            }
            
            preg_match("/^\/ds\s+([\w|-]+)$/", $messageText, $m);
            if (!empty($m[1])) {
                $number = $m[1];
                $startTime = date("Y-m-d His", time() - 90*86400);
                $endTime = date("Y-m-d His");

                $needle = "1000";
                if (substr($number, 0, strlen($needle)) === $needle) {
//                    平台号
                    $orderInfo = Order::whereBetweenTime('created_at',$startTime, $endTime)
                        ->where('mch_id', $mchId)
                        ->where('out_trade_no', $number)
                        ->findOrEmpty();
                    if ($orderInfo->isEmpty()) {
                        $orderInfo = OrderHistory::whereBetweenTime('created_at',$startTime, $endTime)
                            ->where('mch_id', $mchId)
                            ->where('out_trade_no', $number)
                            ->findOrEmpty();
                    }
                } else {
//                    商户号
                    $orderInfo = Order::whereBetweenTime('created_at',$startTime, $endTime)
                        ->where('mch_id', $mchId)
                        ->where('order_num', $number)
                        ->findOrEmpty();
                    if ($orderInfo->isEmpty()) {
                        $orderInfo = OrderHistory::whereBetweenTime('created_at',$startTime, $endTime)
                            ->where('mch_id', $mchId)
                            ->where('order_num', $number)
                            ->findOrEmpty();
                    }
                }

                if ($orderInfo->isEmpty()) {
                    $sendMessage = self::getNotOrderSendMessage($m[1]);

                } else {
                    $statusChina = Order::getStatusName($orderInfo->status);
                    $statusEN = Order::getStatusName($orderInfo->status, 'en');
                    if ((int)$orderInfo->status === Order::STATUS_FINISH) {
                        $noticeChina = "成功";
                        $noticeEN = "Success";
                    } else {
                        // 直接使用订单表的 notice_res 字段判断通知状态
                        if (empty($orderInfo->notice_res)) {
                            $noticeChina = "未通知";
                            $noticeEN = "Not executed";
                        } elseif ($orderInfo->notice_res === OrderNotice::SUCCESS) {
                            $noticeChina = "成功";
                            $noticeEN = "Success";
                        } else {
                            $noticeChina = "失败";
                            $noticeEN = "Failed";
                        }
                    }


                    $sendMessage = <<<DOC
订单  ($orderInfo->out_trade_no)
============================================
查询结果(Order query result):

业务类型(Type): 代收(get for another)

商户单号(Mer order): $orderInfo->order_num

平台单号(Sys order): $orderInfo->out_trade_no

代收金额(Amount): $orderInfo->total_fee

代收状态(Order status): $statusChina($statusEN])

通知状态(Notify status):$noticeChina($noticeEN)

创建时间(Time): [$orderInfo->created_at]
DOC;

                }
            }
        }

        if (strpos($messageText, '/df') === 0) {
            // 检查系统模式：mode 1 时禁用代付查询
            if ($systemMode === '1') {
                return "❌ 当前系统模式为代收专用，代付功能已禁用";
            }
            
            preg_match("/^\/df\s+([\w|-]+)$/", $messageText, $m);
            if (!empty($m[1])) {
                $number = $m[1];
                $startTime = date("Y-m-d His", time() - 90*86400);
                $endTime = date("Y-m-d His");

                $needle = "2000";
                if (substr($number, 0, strlen($needle)) === $needle) {
//                    平台号
                    $orderInfo = PayOrder::whereBetweenTime('created_at',$startTime, $endTime)
                        ->where('mch_id', $mchId)
                        ->where('out_trade_no', $number)
                        ->findOrEmpty();
                    if ($orderInfo->isEmpty()) {
                        $orderInfo = PayOrderHistory::whereBetweenTime('created_at',$startTime, $endTime)
                            ->where('mch_id', $mchId)
                            ->where('out_trade_no', $number)
                            ->findOrEmpty();
                    }
                } else {
//                    商户号
                    $orderInfo = PayOrder::whereBetweenTime('created_at',$startTime, $endTime)
                        ->where('mch_id', $mchId)
                        ->where('order_num', $number)
                        ->findOrEmpty();
                    if ($orderInfo->isEmpty()) {
                        $orderInfo = PayOrderHistory::whereBetweenTime('created_at',$startTime, $endTime)
                            ->where('mch_id', $mchId)
                            ->where('order_num', $number)
                            ->findOrEmpty();
                    }
                }


                if ($orderInfo->isEmpty()) {
                    $sendMessage = self::getNotOrderSendMessage($m[1]);

                } else {
                    $statusChina = PayOrder::getStatusName($orderInfo->status);
                    $statusEN = PayOrder::getStatusName($orderInfo->status, 'en');
                    if ((int)$orderInfo->status === PayOrder::STATUS_FINISH) {
                        $noticeChina = "成功";
                        $noticeEN = "Success";
                    } else {
                        // 直接使用订单表的 notice_res 字段判断通知状态
                        if (empty($orderInfo->notice_res)) {
                            $noticeChina = "未通知";
                            $noticeEN = "Not executed";
                        } elseif ($orderInfo->notice_res === OrderpayNotice::SUCCESS) {
                            $noticeChina = "成功";
                            $noticeEN = "Success";
                        } else {
                            $noticeChina = "失败";
                            $noticeEN = "Failed";
                        }
                    }
                    $evidence = '';
                    $errorMsg = '';
                    if (in_array($orderInfo->status, [
                        PayOrder::STATUS_FINISH,
                        PayOrder::STATUS_PAYED
                    ])) {
                        $evidence = PayOrder::getEvidenceUrlById($orderInfo->id);
                    }
                    if (in_array($orderInfo->status, [
                        PayOrder::STATUS_FAIL,
                    ])) {
                        $errorMsg = PayOrder::getErrorMsgById($orderInfo->id);
                    }
                    $sendMessage = <<<DOC
订单 ($orderInfo->out_trade_no)
=============================
查询结果(Order query result):

业务类型(Type): 代付(get for another)

商户单号(Mer order): $orderInfo->order_num

平台单号(Sys order): $orderInfo->out_trade_no

代付金额(Amount): $orderInfo->order_fee

代付状态(Order status): $statusChina ($statusEN])

通知状态(Notify status):$noticeChina ($noticeEN)

创建时间(Time): [$orderInfo->created_at]
DOC;
                    if (!empty($evidence)) {
                        $sendMessage .= PHP_EOL . PHP_EOL . "支付凭证:" . PHP_EOL;
                        $sendMessage .= $evidence;
                    }
                    if (!empty($errorMsg)) {
                        $sendMessage .= PHP_EOL . PHP_EOL . "失败原因(failure reason):" . PHP_EOL;
                        $sendMessage .= $errorMsg;
                    }
                }
            }


        }
        if (strpos($messageText, '/qunhao') === 0) {
            if (array_key_exists('from', $messageObj)) {
                $fromUser = $messageObj['from'];
                if (!empty($fromUser['id'])) {
                    $tempInfo = MchQunhao::where('mch_id', $fromUser['id'])
                        ->where('tg_user_id', $fromUser['id'])
                        ->findOrEmpty();
                    if ($tempInfo->isEmpty()) {
                        $id = MchQunhao::addUse($mchId, $fromUser);
                        if ($id > 0) {
                            $sendMessage = "账号添加成功";
                        } else {
                            $sendMessage = "账号添加错误";
                        }
                    } else {
                        if ($tempInfo->status === MchQunhao::STATUS_DEFAULT) {
                            $sendMessage = "账号已添加未审核";
                        }
                        if ($tempInfo->status === MchQunhao::STATUS_DEFAULT) {
                            $sendMessage = "账号已审核";
                        }
                        if ($tempInfo->status === MchQunhao::STATUS_DEFAULT) {
                            $sendMessage = "账号审核失败";
                        }
                    }

                }


            }

            return $sendMessage;
        }
        return $sendMessage;
    }

    /**
     * @param $messageText
     * 分析文本指令
     */

    public static function dbCount()
    {
        $orderCount = (new Order())->count();
        $payOrderCount = (new PayOrder())->count();
        $moneyLogCount = (new MoneyLog())->count();

        $chatId = Tgchat::getWarnChatId(9, Tgchat::TYPE_YUJJIN);
        $string = <<<DOC
代收表总条数：{$orderCount}
代付表总条数：{$payOrderCount}
资金表总条数：{$moneyLogCount}
DOC;
        Action::sendMessage($string, $chatId);
        return $string;
    }

    private static function getHelpMessage($mchId)
    {
        $systemMode = self::getSystemMode();
        $helpText = "机器人查单指令\n============================\n查询余额:/ye;\n\n指令:/tj  商户跑量信息;\n\n";
        
        if ($systemMode === '1') {
            // 只显示代收功能
            $helpText .= "查代收:  /ds空格+单号;\n\n";
        } elseif ($systemMode === '2') {
            // 只显示代付功能
            $helpText .= "查代付: /df空格+单号;\n\n";
        } else {
            // 显示所有功能
            $helpText .= "查代收:  /ds空格+单号;\n\n查代付: /df空格+单号;\n\n";
        }
        
        $helpText .= "查单: /dd空格+订单号+截图;";
        
        return $helpText;
    }

    private static function getYeSendMessage($mchId)
    {
        $systemMode = self::getSystemMode();
        
        // 添加并发控制，防止重复查询
        $lockKey = "mch_balance_query:" . $mchId;
        $redis = \app\factory\RedisFactory::getClient();
        
        // 短时间锁定（3秒），防止重复点击
        if (!$redis->set($lockKey, 1, 'EX', 3, 'NX')) {
            return "⏳ 正在查询中，请稍后...";
        }
        
        try {
            // 确保资金数据实时性，不使用缓存
            // 根据系统模式决定是否查询代付中金额
            if ($systemMode === '1') {
                // 只显示代收功能，不查询代付中金额
                $result = \think\facade\Db::query("
                    SELECT 
                        m.id, m.money, m.freeze_money
                    FROM mch m 
                    WHERE m.id = ?
                ", [$mchId]);
                
                if (empty($result)) {
                    return "商户信息查询失败，请联系客服";
                }
                
                $data = $result[0];
                $mchMoney = $data['money'];
                $freezeMoney = $data['freeze_money'];
                $payIngMoney = 0;
            } else {
                // 正常查询，包括代付中金额
                $result = \think\facade\Db::query("
                    SELECT 
                        m.id, m.money, m.freeze_money,
                        COALESCE(SUM(p.order_fee), 0) as paying_amount
                    FROM mch m 
                    LEFT JOIN pay_order p ON m.id = p.mch_id AND p.status = ?
                    WHERE m.id = ?
                    GROUP BY m.id, m.money, m.freeze_money
                ", [PayOrder::STATUS_PAYING, $mchId]);
                
                if (empty($result)) {
                    return "商户信息查询失败，请联系客服";
                }
                
                $data = $result[0];
                $mchMoney = $data['money'];
                $freezeMoney = $data['freeze_money'];
                $payIngMoney = $data['paying_amount'];
            }
            
        } catch (\Exception $e) {
            \think\facade\Log::write("余额查询异常 MchID[$mchId]: " . $e->getMessage(), 'error');
            return "查询超时，请稍后重试";
        } finally {
            // 确保锁被释放
            $redis->del($lockKey);
        }

        $content = '';
        if ($mchMoney < 10000) {  
        }
        if ($mchMoney >= 10000) {
            $content = '';
        }

        // 格式化金额显示
        $formattedMoney = self::formatIdrAmount($mchMoney);
        $formattedFreezeMoney = self::formatIdrAmount($freezeMoney);
        
        $string = <<<DOC
💰 商户余额查询
==========================
💵 可用余额: {$formattedMoney}
🔒 冻结金额: {$formattedFreezeMoney}
DOC;
        
        // 根据系统模式决定是否显示代付中金额
        if ($systemMode !== '1') {
            $formattedPayingMoney = self::formatIdrAmount($payIngMoney);
            $string .= PHP_EOL . "⏳ 代付中金额: {$formattedPayingMoney}";
        }
        
        $string .= PHP_EOL . "==========================";
        
        if ($content) {
            $string .= PHP_EOL . PHP_EOL . $content;
        }
        
        // 添加实时查询标识
        $string .= PHP_EOL . PHP_EOL . "🔄 实时数据 - " . date('Y-m-d H:i:s');
        
        return $string;
    }

    /**
     * 统计信息返回
     * @param $mchId
     */
    private static function getTjSendMessage($mchId)
    {
        $systemMode = self::getSystemMode();
        $locale = self::getLocaleConfig();
        $currencyCode = $locale['currency_code'] ?? 'CNY';
        
        // 添加并发控制，防止重复统计查询
        $lockKey = "mch_statistics_query:" . $mchId;
        $redis = \app\factory\RedisFactory::getClient();
        
        if (!$redis->set($lockKey, 1, 'EX', 30, 'NX')) {
            return "📊 正在统计中，请稍后...";
        }
        
        try {
            $currentTime = date('Y-m-d H:i:s');
            $times = 5; // 排除最近5分钟
            
            // 时间范围定义
            $todayStart = date('Y-m-d 00:00:00');
            $todayEnd = date('Y-m-d H:i:s', time() - $times * 60);
            $hourStart = date('Y-m-d H:i:s', time() - 3600); // 1小时前
            $hourEnd = date('Y-m-d H:i:s', time() - $times * 60);
            
            $orderData = [];
            $payData = [];
            
            // 根据系统模式决定查询哪些数据
            if ($systemMode !== '2') {
                // 查询代收统计数据（mode 1 或 3）
                $orderStats = \think\facade\Db::query("
                    SELECT 
                        -- 今日代收统计
                        COUNT(CASE WHEN created_at BETWEEN ? AND ? AND status IN (2,3) THEN 1 END) as today_success_count,
                        COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? AND status IN (2,3) THEN total_fee ELSE 0 END), 0) as today_success_money,
                        COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? AND status IN (2,3) THEN mch_cost ELSE 0 END), 0) as today_success_cost,
                        COUNT(CASE WHEN created_at BETWEEN ? AND ? THEN 1 END) as today_total_count,
                        
                        -- 1小时代收统计
                        COUNT(CASE WHEN created_at BETWEEN ? AND ? AND status IN (2,3) THEN 1 END) as hour_success_count,
                        COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? AND status IN (2,3) THEN total_fee ELSE 0 END), 0) as hour_success_money,
                        COUNT(CASE WHEN created_at BETWEEN ? AND ? THEN 1 END) as hour_total_count
                    FROM `order` 
                    WHERE mch_id = ?
                ", [
                    $todayStart, $todayEnd, $todayStart, $todayEnd, $todayStart, $todayEnd, $todayStart, $todayEnd,
                    $hourStart, $hourEnd, $hourStart, $hourEnd, $hourStart, $hourEnd, $mchId
                ]);
                $orderData = $orderStats[0] ?? [];
            }
            
            if ($systemMode !== '1') {
                // 查询代付统计数据（mode 2 或 3）
                $payStats = \think\facade\Db::query("
                    SELECT 
                        -- 今日代付统计
                        COUNT(CASE WHEN created_at BETWEEN ? AND ? AND status IN (2,3) THEN 1 END) as today_success_count,
                        COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? AND status IN (2,3) THEN order_fee ELSE 0 END), 0) as today_success_money,
                        COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? AND status IN (2,3) THEN mch_cost ELSE 0 END), 0) as today_success_cost,
                        COUNT(CASE WHEN created_at BETWEEN ? AND ? THEN 1 END) as today_total_count,
                        
                        -- 1小时代付统计
                        COUNT(CASE WHEN created_at BETWEEN ? AND ? AND status IN (2,3) THEN 1 END) as hour_success_count,
                        COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? AND status IN (2,3) THEN order_fee ELSE 0 END), 0) as hour_success_money,
                        COUNT(CASE WHEN created_at BETWEEN ? AND ? THEN 1 END) as hour_total_count
                    FROM pay_order 
                    WHERE mch_id = ?
                ", [
                    $todayStart, $todayEnd, $todayStart, $todayEnd, $todayStart, $todayEnd, $todayStart, $todayEnd,
                    $hourStart, $hourEnd, $hourStart, $hourEnd, $hourStart, $hourEnd, $mchId
                ]);
                $payData = $payStats[0] ?? [];
            }
            
            // 计算成功率
            $getChengGongLv = '0.00%';
            $getHourChengGongLv = '0.00%';
            if (!empty($orderData)) {
                $getChengGongLv = ($orderData['today_total_count'] ?? 0) > 0 
                    ? number_format(($orderData['today_success_count'] / $orderData['today_total_count']) * 100, 2) . '%'
                    : '0.00%';
                    
                $getHourChengGongLv = ($orderData['hour_total_count'] ?? 0) > 0 
                    ? number_format(($orderData['hour_success_count'] / $orderData['hour_total_count']) * 100, 2) . '%'
                    : '0.00%';
            }
            
            $payChengGongLv = '0.00%';
            $payHourChengGongLv = '0.00%';
            if (!empty($payData)) {
                $payChengGongLv = ($payData['today_total_count'] ?? 0) > 0 
                    ? number_format(($payData['today_success_count'] / $payData['today_total_count']) * 100, 2) . '%'
                    : '0.00%';
                    
                $payHourChengGongLv = ($payData['hour_total_count'] ?? 0) > 0 
                    ? number_format(($payData['hour_success_count'] / $payData['hour_total_count']) * 100, 2) . '%'
                    : '0.00%';
            }
            
            // 计算收付差（仅在 mode 3 时显示）
            $gap = ($orderData['today_success_money'] ?? 0) - ($payData['today_success_money'] ?? 0);
            
            // 获取商户IP信息
            $mchInfo = Mch::field('allow_ip,api_allow_ip')->find($mchId);
            $allowIp = $mchInfo['allow_ip'] ?? '未设置';
            $apiAllowIp = $mchInfo['api_allow_ip'] ?? '未设置';

            // 生成统计报告
            $report = "=====商户（{$mchId}）统计=====\n当地时间：$currentTime\n\n";
            
            // 根据系统模式显示收付差
            if ($systemMode === '3') {
                $report .= "今日收付差({$currencyCode}): $gap\n\n";
            }
            
            // 根据系统模式显示代收统计
            if ($systemMode !== '2') {
                $report .= "今日代收笔数:  " . ($orderData['today_success_count'] ?? 0) . "\n";
                $report .= "今日代收金额({$currencyCode}): " . ($orderData['today_success_money'] ?? 0) . "\n";
                $report .= "今日代收手续费({$currencyCode}): " . ($orderData['today_success_cost'] ?? 0) . "\n";
                $report .= "今日代收成功率: $getChengGongLv\n\n";
                $report .= "1小时代收笔数:  " . ($orderData['hour_success_count'] ?? 0) . "\n";
                $report .= "1小时代收金额({$currencyCode}): " . ($orderData['hour_success_money'] ?? 0) . "\n";
                $report .= "1小时代收成功率: $getHourChengGongLv\n\n";
            }
            
            // 根据系统模式显示代付统计
            if ($systemMode !== '1') {
                $report .= "今日代付笔数:  " . ($payData['today_success_count'] ?? 0) . "\n";
                $report .= "今日代付金额({$currencyCode}): " . ($payData['today_success_money'] ?? 0) . "\n";
                $report .= "今日代付手续费({$currencyCode}): " . ($payData['today_success_cost'] ?? 0) . "\n";
                $report .= "今日代付成功率: $payChengGongLv\n\n";
                $report .= "1小时代付笔数:  " . ($payData['hour_success_count'] ?? 0) . "\n";
                $report .= "1小时代付金额({$currencyCode}): " . ($payData['hour_success_money'] ?? 0) . "\n";
                $report .= "1小时代付成功率: $payHourChengGongLv\n";
            }
            
            $report .= "==========================\n后台登录Ip：$allowIp\n接口白名单Ip：$apiAllowIp";
            
            return $report;
            
        } catch (\Exception $e) {
            \think\facade\Log::write("统计查询异常 MchID[$mchId]: " . $e->getMessage(), 'error');
            return "统计查询超时，请稍后重试";
        } finally {
            // 确保锁被释放
            $redis->del($lockKey);
        }
    }

    public static function getGuize()
    {
        $systemMode = self::getSystemMode();
        $locale = self::getLocaleConfig();
        $rulesConfig = $locale['rules'] ?? [];
        
        $rules = ($rulesConfig['header'] ?? '') . "\n";
        
        if ($systemMode !== '2') {
            $rules .= ($rulesConfig['collect'] ?? '') . "\n";
        }
        if ($systemMode !== '1') {
            if ($systemMode === '3' && !empty($rulesConfig['collect']) && !empty($rulesConfig['payout'])) {
                $rules .= "----------------------------------- \n";
            }
            $rules .= ($rulesConfig['payout'] ?? '') . "\n";
        }
        
        $rules .= ($rulesConfig['footer'] ?? '') . "\n";
        
        if ($systemMode === '1') {
            $rules .= ($rulesConfig['frequency_collect'] ?? '') . "\n";
        } elseif ($systemMode === '2') {
            $rules .= ($rulesConfig['frequency_payout'] ?? '') . "\n";
        } else {
            $rules .= ($rulesConfig['frequency_all'] ?? '') . "\n";
        }
        
        $rules .= ($rulesConfig['tail'] ?? '');
        
        return $rules;
    }

    /**
     * 优化的统计信息查询（从14次查询优化为2次）
     */
    private static function getTjSendMessageOptimized($mchId)
    {
        $locale = self::getLocaleConfig();
        $currencyCode = $locale['currency_code'] ?? 'CNY';
        // 添加并发控制，防止重复统计查询
        $lockKey = "mch_statistics_query:" . $mchId;
        $redis = \app\factory\RedisFactory::getClient();
        
        if (!$redis->set($lockKey, 1, 'EX', 30, 'NX')) {
            return "📊 正在统计中，请稍后...";
        }
        
        try {
            $currentTime = date('Y-m-d H:i:s');
            $times = 5; // 排除最近5分钟
            
            // 时间范围定义
            $todayStart = date('Y-m-d 00:00:00');
            $todayEnd = date('Y-m-d H:i:s', time() - $times * 60);
            $hourStart = date('Y-m-d H:i:s', time() - 3600);
            
            // 优化查询1：代收数据（一次查询获取所有代收统计）
            $orderStats = \think\facade\Db::query("
                SELECT 
                    -- 今日代收统计
                    COUNT(CASE WHEN created_at BETWEEN ? AND ? AND status IN (2,3) THEN 1 END) as today_success_count,
                    COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? AND status IN (2,3) THEN total_fee ELSE 0 END), 0) as today_success_money,
                    COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? AND status IN (2,3) THEN mch_cost ELSE 0 END), 0) as today_success_cost,
                    COUNT(CASE WHEN created_at BETWEEN ? AND ? THEN 1 END) as today_total_count,
                    
                    -- 1小时代收统计
                    COUNT(CASE WHEN created_at >= ? AND status IN (2,3) THEN 1 END) as hour_success_count,
                    COALESCE(SUM(CASE WHEN created_at >= ? AND status IN (2,3) THEN total_fee ELSE 0 END), 0) as hour_success_money
                FROM `order` 
                WHERE mch_id = ?
            ", [
                $todayStart, $todayEnd, $todayStart, $todayEnd, $todayStart, $todayEnd, $todayStart, $todayEnd,
                $hourStart, $hourStart, $mchId
            ]);
            
            // 优化查询2：代付数据（一次查询获取所有代付统计）
            $payStats = \think\facade\Db::query("
                SELECT 
                    -- 今日代付统计
                    COUNT(CASE WHEN DATE(created_at) = CURDATE() AND status IN (2,3) THEN 1 END) as today_success_count,
                    COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() AND status IN (2,3) THEN order_fee ELSE 0 END), 0) as today_success_money,
                    COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() AND status IN (2,3) THEN mch_cost ELSE 0 END), 0) as today_success_cost,
                    COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today_total_count,
                    
                    -- 1小时代付统计
                    COUNT(CASE WHEN created_at >= ? AND status IN (2,3) THEN 1 END) as hour_success_count,
                    COALESCE(SUM(CASE WHEN created_at >= ? AND status IN (2,3) THEN order_fee ELSE 0 END), 0) as hour_success_money
                FROM pay_order 
                WHERE mch_id = ?
            ", [$hourStart, $hourStart, $mchId]);
            
            // 提取统计数据
            $orderData = $orderStats[0] ?? [];
            $payData = $payStats[0] ?? [];
            
            // 计算成功率
            $getChengGongLv = $orderData['today_total_count'] > 0 
                ? number_format(($orderData['today_success_count'] / $orderData['today_total_count']) * 100, 2) . '%'
                : '0.00%';
                
            $getHourChengGongLv = $orderData['hour_success_count'] > 0 
                ? number_format(($orderData['hour_success_count'] / $orderData['hour_success_count']) * 100, 2) . '%'
                : '0.00%';
                
            $payChengGongLv = $payData['today_total_count'] > 0 
                ? number_format(($payData['today_success_count'] / $payData['today_total_count']) * 100, 2) . '%'
                : '0.00%';
                
            $payHourChengGongLv = $payData['hour_success_count'] > 0 
                ? number_format(($payData['hour_success_count'] / $payData['hour_success_count']) * 100, 2) . '%'
                : '0.00%';
            
            // 计算收付差
            $gap = ($orderData['today_success_money'] ?? 0) - ($payData['today_success_money'] ?? 0);
            
            // 获取商户IP信息
            $mchInfo = Mch::field('allow_ip,api_allow_ip')->find($mchId);
            $allowIp = $mchInfo['allow_ip'] ?? '未设置';
            $apiAllowIp = $mchInfo['api_allow_ip'] ?? '未设置';
            
            // 生成统计报告
            return <<<DOC
=====商户（{$mchId}）统计=====
当地时间：$currentTime

今日收付差({$currencyCode}): $gap

今日代收笔数:  {$orderData['today_success_count']}
今日代收金额({$currencyCode}): {$orderData['today_success_money']}
今日代收手续费({$currencyCode}): {$orderData['today_success_cost']}
今日代收成功率: $getChengGongLv

1小时代收笔数:  {$orderData['hour_success_count']}
1小时代收金额({$currencyCode}): {$orderData['hour_success_money']}
1小时代收成功率: $getHourChengGongLv

今日代付笔数:  {$payData['today_success_count']}
今日代付金额({$currencyCode}): {$payData['today_success_money']}
今日代付手续费({$currencyCode}): {$payData['today_success_cost']}
今日代付成功率: $payChengGongLv

1小时代付笔数:  {$payData['hour_success_count']}
1小时代付金额({$currencyCode}): {$payData['hour_success_money']}
1小时代付成功率: $payHourChengGongLv
==========================
后台登录Ip：$allowIp
接口白名单Ip：$apiAllowIp
DOC;
            
        } catch (\Exception $e) {
            \think\facade\Log::write("统计查询异常 MchID[$mchId]: " . $e->getMessage(), 'error');
            return "统计查询超时，请稍后重试";
        } finally {
            // 确保锁被释放
            $redis->del($lockKey);
        }
    }

    /**
     * 格式化本地化货币金额显示（添加中文）
     */
    private static function formatIdrAmount($amount)
    {
        $locale = self::getLocaleConfig();
        $currencyCode = $locale['currency_code'] ?? 'CNY';
        if (empty($amount) || $amount == 0) {
            return "0 {$currencyCode}";
        }
        
        // 格式化数字，添加千分位分隔符
        $formattedNumber = number_format($amount, 2, '.', ',');
        
        // 转换为中文金额
        $chineseAmount = self::convertToChineseAmount($amount);
        
        return "{$formattedNumber} {$currencyCode} ({$chineseAmount})";
    }
    
    /**
     * 将数字转换为标准中文金额表示
     */
    private static function convertToChineseAmount($amount)
    {
        $locale = self::getLocaleConfig();
        $currencyUnit = $locale['currency_text_unit'] ?? '元';
        // 0 直接返回
        if (empty($amount) || $amount == 0) {
            return "零{$currencyUnit}";
        }

        // 仅取整数部分，避免小数在中文金额中产生歧义
        $amountInt = (int)floor((float)$amount);

        // 中文数字映射
        $digits = ['零', '一', '二', '三', '四', '五', '六', '七', '八', '九'];

        // 使用节（每4位一节）的方式，支持超大金额（万、亿、万亿、亿亿...）
        $units = ['', '万', '亿', '万亿', '亿亿'];
        $sections = [];

        while ($amountInt > 0) {
            $sections[] = $amountInt % 10000; // 低位4位
            $amountInt = (int)floor($amountInt / 10000);
        }

        $resultParts = [];
        $sectionCount = count($sections);
        for ($i = 0; $i < $sectionCount; $i++) {
            $section = $sections[$i];
            if ($section === 0) {
                // 仅在非末尾且已有结果时补零，避免连续多个零
                if (!empty($resultParts) && $resultParts[0] !== '零') {
                    array_unshift($resultParts, '零');
                }
                continue;
            }

            // 每节最多4位，安全传入 convertSection
            $sectionStr = self::convertSection($section, $digits);
            $unit = $units[$i] ?? (str_repeat('亿', $i - 1)); // 超过预设单位时，粗略以连续“亿”表示
            array_unshift($resultParts, $sectionStr . $unit);
        }

        $result = implode('', $resultParts);
        if ($result === '') {
            $result = '零';
        }

        return $result . $currencyUnit;
    }
    
    /**
     * 转换四位数以内的数字段
     */
    private static function convertSection($num, $digits)
    {
        if ($num == 0) return '';
        
        $result = '';
        $qian = floor($num / 1000);
        $bai = floor(($num % 1000) / 100);
        $shi = floor(($num % 100) / 10);
        $ge = $num % 10;
        
        // 千位
        if ($qian > 0) {
            $result .= $digits[$qian] . '千';
        }
        
        // 百位
        if ($bai > 0) {
            $result .= $digits[$bai] . '百';
        } elseif ($qian > 0 && ($shi > 0 || $ge > 0)) {
            $result .= '零';
        }
        
        // 十位
        if ($shi > 0) {
            if ($shi == 1 && $qian == 0 && $bai == 0) {
                $result .= '十'; // 一十简化为十
            } else {
                $result .= $digits[$shi] . '十';
            }
        } elseif (($qian > 0 || $bai > 0) && $ge > 0) {
            $result .= '零';
        }
        
        // 个位
        if ($ge > 0) {
            $result .= $digits[$ge];
        }
        
        return $result;
    }

    /**
     * 获取系统状态
     */
    private static function getSystemStatus()
    {
        $locale = self::getLocaleConfig();
        $systemName = $locale['system_name'] ?? 'Musk';
        $flag = $locale['system_status_flag'] ?? '🇨🇳';
        $statusMessage = $locale['system_status_message'] ?? '系统运行正常';
        try {
            // 检查数据库连接
            $dbStatus = "🟢 正常";
            try {
                \think\facade\Db::query("SELECT 1");
            } catch (\Exception $e) {
                $dbStatus = "🔴 异常";
            }
            
            // 检查Redis连接
            $redisStatus = "🟢 正常";
            try {
                \app\factory\RedisFactory::getClient()->ping();
            } catch (\Exception $e) {
                $redisStatus = "🔴 异常";
            }
            
            // 系统时间
            $systemTime = date('Y-m-d H:i:s');
            $timezone = date_default_timezone_get();
            
            // 服务器负载（简单版本）
            $loadAvg = "N/A";
            if (function_exists('sys_getloadavg')) {
                $load = sys_getloadavg();
                $loadAvg = round($load[0], 2);
            }
            
            return <<<DOC
🟢 {$systemName} 系统状态
==========================
📅 系统时间: $systemTime
🌏 时区: $timezone
💾 数据库: $dbStatus  
🗄️ Redis: $redisStatus
⚡ 服务器负载: $loadAvg
==========================
{$flag} {$statusMessage}
如有问题请联系技术支持
DOC;
            
        } catch (\Exception $e) {
            return "❌ 系统状态查询失败，请联系技术支持";
        }
    }

    /**
     * 获取实实的汇率
     */
    private static function getApiHuilv()
    {
        $info = Config::where('key', 'api_huilv')->find()->toArray();

        if ((time() - strtotime($info['updated_at'])) >= 60) {
            $string = '正在为您查询请稍后,如有疑问请联系客服处理';
            return $string;
        } else {
            $tempNum = Config::getValueByKey('api_huilv');
//            $num2 = '0.15';
            $num2 = Config::getValueByKey('fudong_huilv');
            $sum = bcadd($tempNum, $num2, 4);
            $string = 'USDT当前参考报价：' . $sum . '(请及时锁定，当前价格10分钟有效期)';
            return $string;
        }

    }

    private static function getNotOrderSendMessage(string $number)
    {
        return <<<DOC
未查询到订单  [$number]，请排查是否有以下情况 :
The order was not found. Please check whether the following situations exist
--------------------------------
1、订单号输入是否正确，请输入正确单号；
Is the order number entered correctly? Please enter the correct order number;

2、订单未进入我司系统，请确认订单是否为我司订单；
The order has not been entered into our system. Please confirm whether the order is from our company；

3、请查看余额是否充足；
Please check whether the balance is sufficient；

4、其他原因请联系值班客服！
For other reasons, please contact the customer service on duty!
DOC;
    }
    
    /**
     * 处理绑定群组命令
     * @param string $messageText 消息文本
     * @param int $mchId 商户ID
     * @return string
     */
    private static function handleBindGroupCommand($messageText, $mchId)
    {
        // 检查是否为管理员
        if (!self::isAdmin($mchId)) {
            return "❌ 权限不足，只有管理员可以使用此命令";
        }
        
        // 解析命令参数：/bindgroup <商户ID> <群组ID>
        preg_match("/^\/bindgroup\s+(\d+)\s+([-\d]+)$/", $messageText, $matches);
        
        if (empty($matches[1]) || empty($matches[2])) {
            return "❌ 命令格式错误\n正确格式：/bindgroup <商户ID> <群组ID>\n示例：/bindgroup 20000 -1001234567890";
        }
        
        $targetMchId = (int)$matches[1];
        $chatId = $matches[2];
        
        try {
            // 验证商户是否存在
            $merchant = \app\model\Mch::where('id', $targetMchId)->findOrEmpty();
            if ($merchant->isEmpty()) {
                return "❌ 商户ID {$targetMchId} 不存在";
            }
            
            // 完成群组绑定
            $result = \app\service\AutoGroupCreator::completeGroupCreation($targetMchId, $chatId, $merchant->name);
            
            if ($result['success']) {
                return "✅ 群组绑定成功！\n商户ID: {$targetMchId}\n商户名称: {$merchant->name}\n群组ID: {$chatId}\n群组记录ID: {$result['group_id']}";
            } else {
                return "❌ 群组绑定失败：{$result['error']}";
            }
            
        } catch (\Exception $e) {
            \think\facade\Log::write("绑定群组命令执行失败: " . $e->getMessage(), 'error');
            return "❌ 绑定群组时发生错误：" . $e->getMessage();
        }
    }
    
    /**
     * 处理调试命令
     * @param string $messageText 消息文本
     * @param int $mchId 商户ID
     * @return string
     */
    private static function handleDebugCommand($messageText, $mchId)
    {
        // 检查是否为管理员
        if (!self::isAdmin($mchId)) {
            return "❌ 权限不足，只有管理员可以使用此命令";
        }
        
        // 解析命令参数：/debug <商户ID> [群组ID]
        preg_match("/^\/debug\s+(\d+)(?:\s+([-\d]+))?$/", $messageText, $matches);
        
        if (empty($matches[1])) {
            return "❌ 命令格式错误\n正确格式：/debug <商户ID> [群组ID]\n示例：/debug 20000\n示例：/debug 20000 -1001234567890";
        }
        
        $targetMchId = (int)$matches[1];
        $chatId = $matches[2] ?? '';
        
        try {
            // 验证商户是否存在
            $merchant = \app\model\Mch::where('id', $targetMchId)->findOrEmpty();
            if ($merchant->isEmpty()) {
                return "❌ 商户ID {$targetMchId} 不存在";
            }
            
            if ($chatId) {
                // 指定群组的调试
                $report = \app\service\BindingDebugger::getBindingStatusReport($chatId, $targetMchId);
                return $report;
            } else {
                // 商户所有绑定的调试
                $bindings = \app\model\TgGroup::where('mch_id', $targetMchId)->select();
                
                $report = "🔍 商户 {$targetMchId} 绑定状态报告\n\n";
                $report .= "商户名称: {$merchant->name}\n";
                $report .= "绑定群组数量: " . count($bindings) . "\n\n";
                
                if ($bindings->isEmpty()) {
                    $report .= "❌ 该商户没有绑定任何群组";
                } else {
                    foreach ($bindings as $binding) {
                        $report .= "📱 群组ID: {$binding->chat_id}\n";
                        $report .= "   标题: {$binding->chat_title}\n";
                        $report .= "   状态: {$binding->status}\n";
                        $report .= "   绑定时间: {$binding->updated_at}\n\n";
                    }
                }
                
                return $report;
            }
            
        } catch (\Exception $e) {
            \think\facade\Log::write("调试命令执行失败: " . $e->getMessage(), 'error');
            return "❌ 调试命令执行失败：" . $e->getMessage();
        }
    }
    
    /**
     * 检查是否为管理员
     * @param int $mchId 商户ID
     * @return bool
     */
    private static function isAdmin($mchId)
    {
        // 这里可以根据实际的管理员ID列表进行判断
        $adminIds = [5, 9, 77]; // 从Tgchat类中获取的管理员ID
        return in_array($mchId, $adminIds);
    }
}
