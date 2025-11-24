<?php

namespace app\api\controller;

use app\api\logic\ThreeDaifu;
use app\factory\RedisFactory;
use app\job\PayNotice;
use app\model\PayOrder;
use app\model\PayWay;
use app\tgbot\logic\Action;
use think\facade\Log;
use think\facade\Queue;

class Intercept extends ApiBase
{
    public function autoAction()
    {
        // 使用Redis进程锁，防止并发调用
        $processLockKey = "Intercept:autoAction:process";
        $lockAcquired = RedisFactory::getLockKey($processLockKey, 30);
        
        if (!$lockAcquired) {
            Log::write("autoAction - 进程锁获取失败，可能有其他进程正在执行，跳过本次执行", 'warning');
            return json(makeSuccessData([], 'Another process is executing automatic rejection'));
        }
        
        try {
            // 计算10分钟前的时间
            $timeBefore10Minutes = date('Y-m-d H:i:s', time() - 600);
            
            Log::write("autoAction - 开始执行自动驳回检查，时间阈值: {$timeBefore10Minutes}", 'info');
            
            // 查询10分钟内未处理的拦截订单
            $list = PayOrder:: where('status', PayOrder::STATUS_PAYING)
                ->whereNotNull('intercept_at')
                ->whereNotNull('intercept_token')
                ->whereNull('action_at')
                ->whereNull('intercept_action_type')
                ->where('intercept_at', '<', $timeBefore10Minutes)
                ->column('id');
            
            Log::write("autoAction - 查询到 " . count($list) . " 个超时订单需要自动驳回", 'info');
            
            $successCount = 0;
            
            foreach ($list as $item) {
                // 为每个订单单独加锁，防止同一订单被重复处理
                $orderLockKey = "Intercept:autoAction:order:{$item}";
                $orderLockAcquired = RedisFactory::getLockKey($orderLockKey, 60);
                
                if (!$orderLockAcquired) {
                    Log::write("autoAction - 订单锁获取失败，订单ID: {$item} 可能正在被其他进程处理，跳过", 'warning');
                    continue;
                }
                
                try {
                    Log::write("autoAction - 开始自动驳回订单ID: {$item}", 'info');
                    
                    // 从Redis获取TG消息ID
                    $redisKey = "tg:intercept_message:{$item}";
                    $client = RedisFactory::getClient();
                    $messageData = $client->get($redisKey);
                    $tgMessageId = null;
                    $tgChatId = null;
                    
                    if ($messageData) {
                        $data = json_decode($messageData, true);
                        $tgMessageId = $data['message_id'] ?? null;
                        $tgChatId = $data['chat_id'] ?? null;
                        Log::write("autoAction - 从Redis获取TG消息ID: {$tgMessageId}, ChatID: {$tgChatId}", 'info');
                    }
                    
                    // 超时自动驳回
                    PayOrder::ToFailWithMoney($item);
                    
                    // 同步通知下游商户（失败订单需要立即通知）
                    try {
                        $noticeResult = PayOrder::doNotice($item);
                        Log::write("autoAction - 同步通知完成 - 订单ID: {$item}, 通知结果: " . ($noticeResult ? 'success' : 'failed'), 'info');
                        if (!$noticeResult) {
                            // 通知失败，加入队列重试
                            Queue::later(1, PayNotice::class, ['id' => $item], 'PayNotice');
                            Log::write("autoAction - 同步通知失败，加入队列重试 - 订单ID: {$item}", 'warning');
                        }
                    } catch (\Exception $noticeException) {
                        // 通知异常，加入队列重试
                        Log::write("autoAction - 同步通知异常 - 订单ID: {$item}, 错误: " . $noticeException->getMessage(), 'error');
                        Queue::later(1, PayNotice::class, ['id' => $item], 'PayNotice');
                    }
                    
                    // 更新Telegram消息按钮
                    if ($tgMessageId && $tgChatId) {
                        try {
                            $newKeyboard = [
                                'inline_keyboard' => [
                                    [
                                        [
                                            'text' => '⚠️ 10分钟未处理，已自动驳回并退款给商户',
                                            'callback_data' => 'disabled_auto_rejected'
                                        ]
                                    ]
                                ]
                            ];
                            
                            // 使用editMessageReplyMarkup只更新按钮，保留原消息文本
                            Action::editMessageReplyMarkup(
                                $tgChatId,
                                $tgMessageId,
                                json_encode($newKeyboard),
                                \app\constant\AdminConfig::TYPE_RUN_TIP
                            );
                            
                            Log::write("autoAction - 成功更新Telegram消息按钮 - 订单ID: {$item}, MessageID: {$tgMessageId}", 'info');
                        } catch (\Exception $telegramError) {
                            Log::write("autoAction - 更新Telegram消息失败 - 订单ID: {$item}, 错误: " . $telegramError->getMessage(), 'error');
                        }
                    } else {
                        Log::write("autoAction - 订单ID: {$item} 无TG消息ID，跳过更新", 'warning');
                    }
                    
                    $successCount++;
                    Log::write("autoAction - 订单ID: {$item} 自动驳回成功", 'info');
                } catch (\Exception $e) {
                    Log::write("autoAction - 订单ID: {$item} 自动驳回失败: " . $e->getMessage(), 'error');
                } finally {
                    // 释放订单锁
                    RedisFactory::delLock($orderLockKey);
                }
            }
            
            $message = $successCount > 0 ? "成功驳回 {$successCount} 个订单" : "无超时订单需要处理";
            return json(makeSuccessData($list, $message));
            
        } finally {
            // 释放进程锁
            RedisFactory::delLock($processLockKey);
            Log::write("autoAction - 进程锁已释放", 'info');
        }
    }


    public function action()
    {
        $param = request()->param();
        Log::write(request()->url(true), 'info');
        Log::write(get_class($this) . json_encode($param, JSON_UNESCAPED_UNICODE), 'info');

        $rule = [
            "type"  => 'require|in:' . PayOrder::ACTION_TYPE_AGREE . ',' . PayOrder::ACTION_TYPE_REJECT,
            "id"    => 'require',
            "token" => 'require',
        ];
        $message = [

        ];
//        基础数据验证
        $this->validate($param, $rule, $message);


        $orderData = PayOrder::where('id', $param['id'])->where('intercept_token', $param['token'])->findOrEmpty();

        if ($orderData->isEmpty()) {
            return "<h1>Parameter error#i01</h1>";
            return json(makeErrorData([], 'Parameter error#i01'));
        } else {
            $updateData = [];
            $updateData['intercept_action_type'] = $param['type'];
            $updateData['action_at'] = date('Y-m-d H:i:s');

            $payWayInfo = PayWay::where('id', $orderData['pay_way_id'])->findOrEmpty();
            if ($orderData->isEmpty() || $payWayInfo->isEmpty()) {
                return "<h1>Parameter error#i01</h1>";
                return json(makeErrorData([], 'Parameter error#i01'));
            }


            $status = PayOrder::where('id', $param['id'])
                ->where('intercept_token', $param['token'])
                ->value('status');
            $status = (int)$status;
            if ($status === PayOrder::STATUS_FAIL) {
                return "<h1>订单处理失败</h1>";
            }

            if ($status === PayOrder::STATUS_PAYED) {
                return "<h1>订单支付完成</h1>";
            }
            if ($status === PayOrder::STATUS_FINISH) {
                return "<h1>订单处理完成</h1>";
            }

            if ($status === PayOrder::STATUS_PAYING) {
                $intercept_action_type = PayOrder::where('id', $param['id'])
                    ->where('intercept_token', $param['token'])
                    ->value('intercept_action_type');
                if ($intercept_action_type == PayOrder::ACTION_TYPE_AGREE) {
                    return "<h1>订单已确认</h1>";
                }
                if ($intercept_action_type == PayOrder::ACTION_TYPE_REJECT) {
                    return "<h1>订单已驳回</h1>";
                }
            }


            $updateRes = PayOrder::where('id', $param['id'])
                ->where('intercept_token', $param['token'])
                ->where('status', PayOrder::STATUS_PAYING)
                ->whereNotNull('intercept_at')
                ->whereNull('intercept_action_type')
                ->update($updateData);
            if ($updateRes) {
//                向上游下单
                if ($param['type'] === PayOrder::ACTION_TYPE_AGREE) {

//                    再次判断商户余额  下单已经扣款 无需判断   这段代码  思路辅助 保留
//                    $mchRes = Mch::findOrEmpty($orderData['mch_id']);
//                    if ($mchRes->isEmpty()) {
//                        return json(makeErrorData([], '商户号错误#lj001'));
//                    }
//                    if (bccomp($mchRes->money, $orderData['total_fee']) < 0) {
//                        PayOrder::ToFailWithMoney($param['id']);
//                        Queue::push(PayNotice::class, ['id' => $param['id']], 'PayNotice');
//                        return json(makeErrorData([], '商户余额不足,退回#lj002'));
//                    }


                    $threeDaifu = new ThreeDaifu();
                    $threeDaifu->makeOrder($orderData, $payWayInfo);
                    return "<h1>确认成功</h1>";
                    return json(makeSuccessData([], 'Confirmation successful'));
                }
                if ($param['type'] === PayOrder::ACTION_TYPE_REJECT) {
                    PayOrder::ToFailWithMoney($param['id']);
                    Queue::push(PayNotice::class, ['id' => $param['id']], 'PayNotice');
                    return "<h1>驳回成功</h1>";
                    return json(makeSuccessData([], 'Rejection successful'));
                }
            } else {

                return "<h1>代付订单Id:" . $param['id'] . ",请联系客服处理</h1>";

            }

        }


    }

}
