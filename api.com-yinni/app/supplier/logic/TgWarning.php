<?php

namespace app\supplier\logic;

use app\factory\RedisFactory;
use app\factory\SnowflakeFactory;
use app\factory\Tgchat;
use app\tgbot\logic\Action;
use app\job\TgGroupMessage;
use app\job\TgMessage;
use app\model\Config;
use app\model\Order;
use app\model\Passageway;
use app\model\PayOrder;
use app\model\PayWay;
use app\model\TgBotMessage;
use think\facade\Queue;

class TgWarning
{
    const TYPE_DAISHOU = 'daishou';
    const TYPE_DAIFU   = 'daifu';

    public static function sendWarning($id, $type)
    {
        \think\facade\Log::write("TgWarning::sendWarning 被调用 - ID: {$id}, 类型: {$type}", 'info');

        $temp = Config::getCacheValueByKey('error_tg_message');
        if (empty($temp)) {
            \think\facade\Log::write("TgWarning::sendWarning - error_tg_message配置关闭", 'info');
            //            关闭发送消息
            return false;
        }
        //    防止太频繁 - 按类型加5秒粒度，避免整小时被同一锁挡住
        $key = "TgWarning:sendWarning:" . $type . ":" . (floor(time() / 5) * 5);
        $res = RedisFactory::getLockKey($key, 5);
        if (empty($res)) {
            \think\facade\Log::write("TgWarning::sendWarning - Redis锁获取失败，key: {$key}", 'info');
            return false;
        }
        \think\facade\Log::write("TgWarning::sendWarning - Redis锁获取成功，key: {$key}", 'info');


        $orderInfo = null;
        $passName = '';
        $hourErrorNum = '';
        $hourAllNum = '';
        $typeName = '';
        if ($type === self::TYPE_DAISHOU) {
            $orderInfo = Order::where(['id' => $id])->field('id,passageway_id,out_trade_no,order_num,total_fee,mch_ip,mch_id,created_at,supplier_resp,supplier_resq,supplier_add_url,supplier_resp_at')->findOrEmpty();
            $passName = Passageway::where(['id' => $orderInfo['passageway_id']])->value('name');
            // 安全计算金额，避免空值或类型错误
            if (!empty($orderInfo['total_fee'])) {
                $money = (float)$orderInfo['total_fee']; // 直接显示元单位
            } else {
                $money = 0;
            }
            $hourAllNum = Order::where(['passageway_id' => $orderInfo['passageway_id']])
                ->whereTime('created_at', '-1 hours')
                ->count();
            $hourErrorNum = Order::where(['passageway_id' => $orderInfo['passageway_id']])
                ->where('supplier_resp_error', 2)
                ->whereTime('created_at', '-1 hours')
                ->count();
            $typeName = '代收';
        }
        if ($type === self::TYPE_DAIFU) {
            $orderInfo = PayOrder::where(['id' => $id])->field('id,pay_way_id,out_trade_no,order_num,order_fee,mch_ip,mch_id,created_at,supplier_resp,supplier_resq,supplier_add_url,supplier_resp_at')->findOrEmpty();
            // 安全计算金额，避免空值或类型错误
            if (!empty($orderInfo['order_fee'])) {
                $money = (float)$orderInfo['order_fee']; // 直接显示元单位
            } else {
                $money = 0;
            }
            $passName = PayWay::where(['id' => $orderInfo['pay_way_id']])->value('name');


            $hourAllNum = PayOrder::where(['pay_way_id' => $orderInfo['pay_way_id']])
                ->whereTime('created_at', '-1 hours')
                ->count();
            $hourErrorNum = PayOrder::where(['pay_way_id' => $orderInfo['pay_way_id']])
                ->where('supplier_resp_error', 2)
                ->whereTime('created_at', '-1 hours')
                ->count();
            $typeName = '代付';
        }
        if ($orderInfo && !$orderInfo->isEmpty()) {
            $messageText = <<<DOC
{$passName} {$typeName} 错误返回
**下单url**    {$orderInfo['supplier_add_url']}
**下单时间**    {$orderInfo['created_at']}
**下单IP**     {$orderInfo['mch_ip']}
**请求用户**    {$orderInfo['mch_id']}
**请求金额**    {$money}
**商户单号**    {$orderInfo['order_num']}
**平台单号**    {$orderInfo['out_trade_no']}
**小时总单数**   {$hourAllNum}
**小时错误单数** {$hourErrorNum}
====================================
*响应时间** {$orderInfo['supplier_resp_at']}
*请求信息** {$orderInfo['supplier_resq']}
====================================
*响应信息** {$orderInfo['supplier_resp']}
DOC;
            // 直接使用印尼上游报错群组ID
            // 原始群组ID: -4891359671 (已失效)
            // 超级群组ID: -1002933124215 (正确)
            $chatId = '-1002933124215';
            $insertData = [];
            $insertData['created_at'] = date('Y-m-d H:i:s');
            $insertData['chat_id'] = $chatId;
            $insertData['chat_title'] = "接口错误预警";
            $insertData['content'] = $messageText;
            $insertData['mch_id'] = $orderInfo['mch_id'];
            $insertData['admin_id'] = 0;
            $insertData['batch_number'] = SnowflakeFactory::getId(SnowflakeFactory::TYPE_TG_MESSAGE);
            $insertData['img'] = '';
            $insertData['status'] = TgBotMessage::STATUS_1;
            $messageId = TgBotMessage::insertGetId($insertData);
            
            \think\facade\Log::write("TgWarning::sendWarning - 消息记录已插入，MessageID: {$messageId}, ChatID: {$chatId}", 'info');

            // 优先直接发送，避免依赖队列在Redis不稳定时丢消息
            try {
                $sendRes = Action::sendMessage($messageText, $chatId, null, null, Action::ERROR_TIP);
                \think\facade\Log::write("TgWarning::sendWarning - 直接发送结果: " . json_encode($sendRes, JSON_UNESCAPED_UNICODE), 'info');
                if (!empty($sendRes['ok'])) {
                    TgBotMessage::where('id', $messageId)->update([
                        'status'     => 2,
                        'updated_at' => date('Y-m-d H:i:s'),
                        'res_data'   => json_encode($sendRes, JSON_UNESCAPED_UNICODE),
                    ]);
                    // 直接发送成功就不再入队，释放锁并返回
                    RedisFactory::delLock($key);
                    \think\facade\Log::write("TgWarning::sendWarning - 直接发送成功并结束，MessageID: {$messageId}", 'info');
                    return true;
                }
            } catch (\Throwable $e) {
                \think\facade\Log::write("TgWarning::sendWarning - 直接发送异常: " . $e->getMessage(), 'error');
            }

            // 直接发送失败，进入队列由worker重试发送
            try {
                $pushId = Queue::push(TgMessage::class, [
                    'chat_id'    => $chatId,
                    'content'    => $messageText,
                    'img'        => '',
                    'chat_title' => $insertData['chat_title'],
                    'message_id' => $messageId,
                    'created_at' => $insertData['created_at'],
                ], 'TgMessage');
                
                if (empty($pushId)) {
                    // 入队失败，立即标记失败，避免卡在发送中
                    \think\facade\Log::write("TgWarning::sendWarning - 队列推送返回空，标记失败，MessageID: {$messageId}", 'error');
                    TgBotMessage::where('id', $messageId)->update([
                        'status'     => 3,
                        'updated_at' => date('Y-m-d H:i:s'),
                        'res_data'   => json_encode(['ok' => false, 'error' => 'queue push failed'], JSON_UNESCAPED_UNICODE),
                    ]);
                } else {
                    \think\facade\Log::write("TgWarning::sendWarning - 队列任务已推送，PushID: {$pushId}, MessageID: {$messageId}", 'info');
                }
            } catch (\Throwable $e) {
                // 推送队列异常，标记失败
                \think\facade\Log::write("TgWarning::sendWarning - 推送队列异常: " . $e->getMessage() . ", MessageID: {$messageId}", 'error');
                TgBotMessage::where('id', $messageId)->update([
                    'status'     => 3,
                    'updated_at' => date('Y-m-d H:i:s'),
                    'res_data'   => json_encode(['ok' => false, 'error' => 'queue push exception: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE),
                ]);
            }
        } else {
            \think\facade\Log::write("TgWarning::sendWarning - 订单信息为空，ID: {$id}, Type: {$type}", 'warning');
        }
        RedisFactory::delLock($key);
        \think\facade\Log::write("TgWarning::sendWarning - 处理完成，ID: {$id}, Type: {$type}", 'info');
    }

    public static function sendApiWarning(string $string)
    {
        // 直接使用印尼上游报错群组ID
        // 原始群组ID: -4891359671 (已失效)
        // 超级群组ID: -1002933124215 (正确)
        $chatId = '-1002933124215';
        $mchId = 0;
        // 安全获取请求参数
        if (function_exists('request')) {
            $param = request()->param();
            if (!empty($param['mch_id'])) {
                $mchId = $param['mch_id'];
            }
        }
        $insertData = [];
        $insertData['created_at'] = date('Y-m-d H:i:s');
        $insertData['chat_id'] = $chatId;
        $insertData['chat_title'] = "接口错误预警";
        $insertData['content'] = $string;
        $insertData['mch_id'] = $mchId;
        $insertData['admin_id'] = 0;
        $insertData['batch_number'] = SnowflakeFactory::getId(SnowflakeFactory::TYPE_TG_MESSAGE);
        $insertData['img'] = '';
        $insertData['status'] = TgBotMessage::STATUS_1;
        $messageId = TgBotMessage::insertGetId($insertData);
        
        \think\facade\Log::write("TgWarning::sendApiWarning - 消息记录已插入，MessageID: {$messageId}", 'info');
        
        // 优先直接发送，避免只停留在"发送中"
        try {
            $sendRes = Action::sendMessage($string, $chatId, null, null, Action::ERROR_TIP);
            \think\facade\Log::write("TgWarning::sendApiWarning - 直接发送结果: " . json_encode($sendRes, JSON_UNESCAPED_UNICODE), 'info');
            if (!empty($sendRes['ok'])) {
                TgBotMessage::where('id', $messageId)->update([
                    'status'     => 2,
                    'updated_at' => date('Y-m-d H:i:s'),
                    'res_data'   => json_encode($sendRes, JSON_UNESCAPED_UNICODE),
                ]);
                \think\facade\Log::write("TgWarning::sendApiWarning - 直接发送成功，MessageID: {$messageId}", 'info');
                return true;
            }
        } catch (\Throwable $e) {
            \think\facade\Log::write("TgWarning::sendApiWarning - 直接发送异常: " . $e->getMessage(), 'error');
        }

        // 直接发送失败，判断是否入队；如果配置关闭则标记失败，避免长时间"发送中"
        $api_error_tg_push = Config::getCacheValueByKey('api_error_tg_push');
        if ($api_error_tg_push) {
            try {
                $pushId = Queue::push(TgMessage::class, [
                    'chat_id'    => $chatId,
                    'content'    => $string,
                    'img'        => '',
                    'chat_title' => $insertData['chat_title'],
                    'message_id' => $messageId,
                    'created_at' => $insertData['created_at'],
                ], 'TgMessage');
                
                if (empty($pushId)) {
                    \think\facade\Log::write("TgWarning::sendApiWarning - 队列推送返回空，标记失败，MessageID: {$messageId}", 'error');
                    TgBotMessage::where('id', $messageId)->update([
                        'status'     => 3,
                        'updated_at' => date('Y-m-d H:i:s'),
                        'res_data'   => json_encode(['ok' => false, 'error' => 'queue push failed'], JSON_UNESCAPED_UNICODE),
                    ]);
                } else {
                    \think\facade\Log::write("TgWarning::sendApiWarning - 队列任务已推送，PushID: {$pushId}, MessageID: {$messageId}", 'info');
                }
            } catch (\Throwable $e) {
                \think\facade\Log::write("TgWarning::sendApiWarning - 推送队列异常: " . $e->getMessage() . ", MessageID: {$messageId}", 'error');
                TgBotMessage::where('id', $messageId)->update([
                    'status'     => 3,
                    'updated_at' => date('Y-m-d H:i:s'),
                    'res_data'   => json_encode(['ok' => false, 'error' => 'queue push exception: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE),
                ]);
            }
        } else {
            // 如果配置关闭，标记失败
            \think\facade\Log::write("TgWarning::sendApiWarning - api_error_tg_push配置关闭，标记失败，MessageID: {$messageId}", 'info');
            TgBotMessage::where('id', $messageId)->update([
                'status'     => 3,
                'updated_at' => date('Y-m-d H:i:s'),
                'res_data'   => json_encode(['ok' => false, 'error' => 'api_error_tg_push disabled'], JSON_UNESCAPED_UNICODE),
            ]);
        }
    }
}
