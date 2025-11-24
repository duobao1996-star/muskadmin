<?php

namespace app\api\logic;

use app\factory\RedisFactory;
use app\job\PayNotice;
use app\model\Config;
use app\model\Intercept;
use app\model\Mch;
use app\model\PayOrder;
use app\model\PayWay;
use app\model\TgGroup;
use app\tgbot\logic\Action;
use Exception;
use think\facade\Log;
use think\facade\Queue;

class PayOrderIntercept
{

    public static function intercept($orderData, $actualLimit = null)
    {
//        创建预警单
//        $id = \app\model\PayOrderIntercept::addLog($orderData);
        // 使用传入的实际预警阈值，如果没有则使用全局配置值
        $pay_intercept_amount = $actualLimit ?? Config::getValueByKey('pay_intercept_amount');
        $data = [];
        $data['intercept_at'] = date('Y-m-d H:i:');
        $data['intercept_token'] = uniqid();
        $data['pay_intercept_amount'] = $pay_intercept_amount;

        // 添加拦截调试日志
        Log::write("拦截调试 - 开始执行拦截, 订单ID: " . ($orderData['id'] ?? 'N/A') . 
                   ", 订单号: " . ($orderData['order_num'] ?? 'N/A') . 
                   ", 拦截token: {$data['intercept_token']}" .
                   ", 实际预警阈值: {$pay_intercept_amount}, 订单金额: {$orderData['order_fee']}", 'info');

//           发送预警信息
//            关联拦截ID
        $updateResult = PayOrder::where('id', $orderData['id'])->update($data);
        Log::write("拦截调试 - 数据库更新结果: 影响行数 {$updateResult}", 'info');
        $orderData = array_merge($orderData, $data);
//        // TODO 拦截测试
//        if (!empty($orderData['mch_id']) && $orderData['mch_id'] == 20000) {
//            self::sendMessageV2($orderData);
//        } else {
//            self::sendMessage($orderData);
//        }
        // 使用sendMessageV2方法 - 使用callback_data按钮和运营机器人
        Log::write("拦截调试 - 使用sendMessageV2方法发送TG预警消息", 'info');
        
        try {
            // 使用sendMessageV2方法，这个方法使用callback_data按钮和运营机器人
            self::sendMessageV2($orderData);
            Log::write("拦截调试 - TG预警消息发送完成", 'info');
            
        } catch (Exception $e) {
            Log::write("拦截调试 - TG预警消息发送失败: " . $e->getMessage(), 'error');
        }

    }

    /**
     * 手动重发拦截消息（用于处理已拦截但未发送消息的订单）
     * @param int $orderId 订单ID
     * @return array 返回结果
     */
    public static function resendInterceptMessage($orderId)
    {
        try {
            // 获取订单信息
            $order = PayOrder::where('id', $orderId)
                ->where('intercept_at', '<>', '')
                ->where('intercept_token', '<>', '')
                ->findOrEmpty();
                
            if ($order->isEmpty()) {
                return ['success' => false, 'message' => '订单不存在或未拦截'];
            }
            
            $orderData = $order->toArray();
            Log::write("手动重发拦截消息 - 订单ID: {$orderId}, 订单号: {$orderData['order_num']}", 'info');
            
            // 获取商户专属群组
            $chatIds = TgGroup::where('mch_id', $orderData['mch_id'])->column('chat_id');
            
            $sentCount = 0;
            $errors = [];
            
            if (empty($chatIds)) {
                // 如果商户没有专属群组，记录日志
                Log::write("手动重发拦截消息 - 商户 {$orderData['mch_id']} 无专属群组，跳过发送。订单ID: {$orderId}", 'warning');
                return ['success' => false, 'message' => '商户没有配置专属群组，无法发送'];
            } else {
                // 发送到商户群组
                foreach ($chatIds as $chatId) {
                    if ($chatId) {
                        try {
                            self::sendInterceptMessageDirectly($orderData, $chatId);
                            $sentCount++;
                        } catch (Exception $e) {
                            $errors[] = "群组 {$chatId} 发送失败: " . $e->getMessage();
                        }
                    }
                }
            }
            
            if ($sentCount > 0) {
                Log::write("手动重发拦截消息成功 - 订单ID: {$orderId}, 发送数量: {$sentCount}", 'info');
                return [
                    'success' => true, 
                    'message' => "成功发送到 {$sentCount} 个群组",
                    'sent_count' => $sentCount,
                    'errors' => $errors
                ];
            } else {
                Log::write("手动重发拦截消息失败 - 订单ID: {$orderId}, 错误: " . implode('; ', $errors), 'error');
                return [
                    'success' => false, 
                    'message' => '所有群组发送失败',
                    'errors' => $errors
                ];
            }
            
        } catch (Exception $e) {
            Log::write("手动重发拦截消息异常 - 订单ID: {$orderId}, 错误: " . $e->getMessage(), 'error');
            return ['success' => false, 'message' => '重发失败: ' . $e->getMessage()];
        }
    }

    /**
     * 直接发送拦截消息到指定群组
     * @param array $orderData 订单数据
     * @param string $chatId 群组ID
     */
    private static function sendInterceptMessageDirectly($orderData, $chatId)
    {
        try {
            // 构建消息内容
            $content = self::buildInterceptMessage($orderData);
            
            // 构建操作按钮 - 使用callback_data执行回调操作
            $keyboard = [
                'inline_keyboard' => [
                    [
                        [
                            'text' => '✅ 通过',
                            'callback_data' => PayOrder::ACTION_TYPE_AGREE . "_" . $orderData['id'] . "_" . $orderData['intercept_token']
                        ],
                        [
                            'text' => '❌ 驳回',
                            'callback_data' => PayOrder::ACTION_TYPE_REJECT . "_" . $orderData['id'] . "_" . $orderData['intercept_token']
                        ]
                    ]
                ]
            ];
            
            // 使用运营机器人发送消息
            $result = \app\service\TelegramRetryEngine::sendWithRetry($content, $chatId, [
                'type' => 'run_tip', // 使用运营机器人
                'reply_markup' => json_encode($keyboard),
                'priority' => 'high'
            ]);
            
            if ($result && isset($result['ok']) && $result['ok']) {
                $messageId = $result['result']['message_id'] ?? null;
                Log::write("拦截消息发送成功 - ChatID: {$chatId}, MessageID: " . ($messageId ?? 'N/A'), 'info');
                
                // 存储消息ID到数据库，用于后续按钮更新
                if ($messageId) {
                    PayOrder::where('id', $orderData['id'])->update([
                        'tg_message_id' => $messageId,
                        'tg_chat_id' => $chatId
                    ]);
                    Log::write("直接发送 - 成功存储TG消息ID: {$messageId} 和 ChatID: {$chatId} for OrderID: {$orderData['id']}", 'info');
                }
            } else {
                throw new Exception("Telegram API返回失败: " . json_encode($result));
            }
            
        } catch (Exception $e) {
            Log::write("直接发送拦截消息失败 - ChatID: {$chatId}, 错误: " . $e->getMessage(), 'error');
            throw $e;
        }
    }

    /**
     * 构建拦截消息内容
     * @param array $orderData 订单数据
     * @return string 消息内容
     */
    private static function buildInterceptMessage($orderData)
    {
        $mchInfo = Mch::getMchInfoById($orderData['mch_id']);
        $mchName = $mchInfo['name'] ?? '未知商户';
        
        // 格式化金额
        $formattedAmount = self::formatRMBAmount($orderData['order_fee']);
        
        // 获取银行名称
        $bankName = self::getBankName($orderData['bank_number'] ?? '');
        
        // 格式化时间
        $beijingTime = self::formatBeijingTime();
        
        // 构建操作URL - 使用正确的域名
        $appApiDomain = 'https://888.d86ar5k.my'; // 使用正确的域名
        $agreeUrl = $appApiDomain . "/api/intercept/action?type=agree&id=" . $orderData['id'] . '&token=' . $orderData['intercept_token'];
        $rejectUrl = $appApiDomain . "/api/intercept/action?type=reject&id=" . $orderData['id'] . '&token=' . $orderData['intercept_token'];
        
        return <<<DOC
🚨 大额代付拦截通知

💰 金额: {$formattedAmount}
🏪 商户: #{$orderData['mch_id']} ({$mchName})

👤 账户: {$orderData['account_no']} ({$bankName})
📋 商户单号: {$orderData['order_num']}
📋 平台单号: {$orderData['out_trade_no']}
⏰ 时间: {$beijingTime}

📋 拦截原因: 金额超过预警阈值

⏰ 10分钟内必须处理
⚠️  10分钟未处理，自动驳回并退款给商户
DOC;
    }

    private static function sendMessageV2($orderData)
    {
        $keyboard = [
            'inline_keyboard' => [
                [
                    [
                        'text' => '✅ 通过',
                        'callback_data' => PayOrder::ACTION_TYPE_AGREE . "_" . $orderData['id'] . "_" . $orderData['intercept_token'],
                    ],
                    [
                        'text' => '❌ 驳回',
                        'callback_data' => PayOrder::ACTION_TYPE_REJECT . "_" . $orderData['id'] . "_" . $orderData['intercept_token'],
                    ]
                ]
            ]
        ];
        $encodedKeyboard = json_encode($keyboard);
        
        // 获取商户信息
        $mchInfo = \app\model\Mch::getMchInfoById($orderData['mch_id']);
        $mchName = $mchInfo['name'] ?? '未知商户';
        
        // 格式化金额 - 人民币货币格式
        $formattedAmount = self::formatRMBAmount($orderData['order_fee']);
        
        // 获取银行名称
        $bankName = self::getBankName($orderData['bank_number'] ?? '');
        
        // 格式化时间 - 北京时区
        $beijingTime = self::formatBeijingTime();
        
        $sendMessage = <<<DOC
🚨 代付拦截通知

💰 金额: {$formattedAmount}
🏪 商户: #{$orderData['mch_id']} ({$mchName})
👤 账户: {$orderData['account_no']} ({$bankName})
⏰ 时间: {$beijingTime}

📋 拦截原因: 超过预警限额

⏰ 10分钟内必须处理
⚠️  10分钟未处理，自动驳回并退款给商户

📋 商户订单号: {$orderData['order_num']}
📋 平台订单号: {$orderData['out_trade_no']}

[✅ 通过] [❌ 驳回]
DOC;
        
        // 发送到商户专属群组
        $chatIds = TgGroup::where('mch_id', $orderData['mch_id'])->column('chat_id');
        
        if (empty($chatIds)) {
            // 如果商户没有专属群组，只记录日志，不发送消息
            Log::write("大额预警 - 商户 {$orderData['mch_id']} 无专属群组，跳过发送消息。订单ID: {$orderData['id']}, 金额: {$orderData['order_fee']}", 'warning');
        } else {
            // 发送到商户的所有专属群组
            foreach ($chatIds as $chatId) {
                if ($chatId) {
                    Log::write("大额预警 - 发送到商户群组: {$chatId}, 商户: {$orderData['mch_id']}, 金额: {$orderData['order_fee']}", 'info');
                    
                    $sendResult = self::sendMessageWithRetry($sendMessage, $chatId, $encodedKeyboard, '大额预警', [
                        'mch_id' => $orderData['mch_id'],
                        'order_id' => $orderData['id'],
                        'amount' => $orderData['order_fee']
                    ]);
                    
                    // 存储消息ID到Redis（用于后续更新按钮）
                    if ($sendResult['success'] && !empty($sendResult['message_id'])) {
                        $redisKey = "tg:intercept_message:{$orderData['id']}";
                        $messageData = json_encode([
                            'message_id' => $sendResult['message_id'],
                            'chat_id' => $sendResult['chat_id']
                        ]);
                        // 存储15分钟（订单会在10分钟后自动驳回，给15分钟缓冲）
                        $client = RedisFactory::getClient();
                        $client->setex($redisKey, 900, $messageData);
                        Log::write("大额预警 - 成功存储TG消息ID到Redis: {$sendResult['message_id']} 和 ChatID: {$sendResult['chat_id']} for OrderID: {$orderData['id']}", 'info');
                    } else {
                        Log::write("大额预警 - 发送失败或未获取到消息ID，无法存储 for OrderID: {$orderData['id']}", 'error');
                    }
                }
            }
        }
    }

    private static function sendMessage($orderData)
    {


        // 构建操作URL - 使用正确的域名
        $appApiDomain = 'https://apiidn.musk.shop'; // 使用正确的域名
        $agreeUrl = $appApiDomain . "/api/intercept/action?type=agree&id=" . $orderData['id'] . '&token=' . $orderData['intercept_token'];
        $reject = $appApiDomain . "/api/intercept/action?type=reject&id=" . $orderData['id'] . '&token=' . $orderData['intercept_token'];

        $sendMessage = <<<DOC
代付拦截通知(Payment Interception Notification)
-----------------------------------
平台单号(Sys Order): {$orderData['out_trade_no']}
商户单号(Mer Order): {$orderData['order_num']}
账号(Account Number):{$orderData['account_no']}
名称(Account): {$orderData['account_name']}
拦截描述(Interception Description): RiskWarning:Payout Amount great {$orderData['order_fee']}
请确认情况后执行对应命令（10分钟未操作自动驳回）(Please confirm the situation and execute the corresponding command (automatic rejection after 10 minutes of inaction)):
DOC;
//        找到商家所在的群
        $keyboard = [
            'inline_keyboard' => [
                [
                    [
                        'text' => '确认订单',
                        'url' => $agreeUrl  // 使用URL按钮
                    ],
                    [
                        'text' => '驳回订单',
                        'url' => $reject  // 使用URL按钮
                    ],
                ]
            ]
        ];

        $encodedKeyboard = json_encode($keyboard);

        $chatIds = TgGroup::where('mch_id', $orderData['mch_id'])->column('chat_id');
        foreach ($chatIds as $chatId) {
            if ($chatId) {
                $replyToMessageId = null;
                try {
                    Action::sendMessage($sendMessage, $chatId, $replyToMessageId, $encodedKeyboard, Action::ERROR_TIP);
                } catch (Exception $e) {
                    Log::write($e->getMessage() . $e->getFile() . $e->getCode(), 'error');
                }
            }
        }

    }

    /**
     * tg回调消息处理
     * @param $action
     * @param $id
     * @param $token
     * @param $actionUser
     * @return string|void
     */
    public static function tgMessageAction($action, $id, $token, $actionUser = '')
    {
        // 处理禁用按钮的点击
        if (strpos($action, 'disabled_') === 0) {
            $orderId = str_replace('disabled_', '', $action);
            $orderData = PayOrder::where('id', $orderId)->findOrEmpty();
            if (!$orderData->isEmpty()) {
                return "⚠️ 此订单已处理完成，请勿重复操作！\n订单号: " . $orderData['out_trade_no'];
            }
            return "⚠️ 此订单已处理完成，请勿重复操作！";
        }

        $orderData = PayOrder::where('id', $id)->where('intercept_token', $token)->findOrEmpty();
        
        // 确保获取完整的订单数据，包括TG消息信息
        if (!$orderData->isEmpty()) {
            $orderData = $orderData->toArray();
        }



        if (empty($orderData)) {
            return "未找到操作订单,请联系客服";
        } else {
            try {
                Intercept::addLog($id,$action,$actionUser);
            } catch (\Throwable $e) {
                Log::write("拦截日志记录失败: " . $e->getMessage() . $e->getFile() . $e->getCode(), 'error');
            }


            $payWayInfo = PayWay::where('id', $orderData['pay_way_id'])->findOrEmpty();
            if (empty($orderData) || $payWayInfo->isEmpty()) {
                return "参数错误,请联系客服";
            }

            // 查询当前订单状态
            $currentOrder = PayOrder::where('id', $id)->where('intercept_token', $token)->find();
            
            $status = isset($currentOrder) ? (int)$currentOrder->status : null;
            $intercept_at = isset($currentOrder) ? $currentOrder->intercept_at : null;
            $intercept_action_type = isset($currentOrder) ? $currentOrder->intercept_action_type : null;
            
            Log::write("拦截操作检查 - 订单ID: {$id}, 状态: {$status}, 拦截时间: {$intercept_at}, 已操作: {$intercept_action_type}", 'info');
            
            if ($status === PayOrder::STATUS_FAIL) {
                return "订单号: " . $orderData['out_trade_no'] . "状态:订单处理失败,无需任何操作";
            }

            if ($status === PayOrder::STATUS_PAYED) {
                return "订单号: " . $orderData['out_trade_no'] . "状态:订单支付完成,无需任何操作";
            }
            if ($status === PayOrder::STATUS_FINISH) {
                return "订单号: " . $orderData['out_trade_no'] . "状态:订单处理完成,无需任何操作";
            }

            if ($status === PayOrder::STATUS_PAYING) {
                if ($intercept_action_type == PayOrder::ACTION_TYPE_AGREE) {
                    return "订单号: " . $orderData['out_trade_no'] . ":已通过,无需任何操作";
                }
                if ($intercept_action_type == PayOrder::ACTION_TYPE_REJECT) {
                    return "订单号: " . $orderData['out_trade_no'] . ":已驳回,无需任何操作";
                }
            }


            // 对于多次确认的"通过"操作：需要统计次数，次数够了才执行
            // 对于"驳回"操作：直接执行，无需统计次数
            $shouldExecute = false;
            
            if ($action === PayOrder::ACTION_TYPE_AGREE) {
                // 多次确认：统计Intercept表次数，次数够了才执行
                $intercept_action_nameArray = Intercept::where('pay_order_id', $id)
                    ->where('intercept_action_type', PayOrder::ACTION_TYPE_AGREE)
                    ->column('intercept_action_name');
                $times = count(array_unique($intercept_action_nameArray));
                $daifu_queren_times = Mch::where('id', $orderData['mch_id'])->value('daifu_queren_times');
                
                if ($times >= $daifu_queren_times) {
                    // 次数够了，执行通过操作
                    $shouldExecute = true;
                    Log::write("多次确认通过 - 订单ID: {$id}, 当前次数: {$times}, 需要次数: {$daifu_queren_times}", 'info');
                } else {
                    // 次数不够，只记录到Intercept表，不更新PayOrder表的action_at和intercept_action_type
                    // 这样可以保持订单在10分钟超时自动驳回的逻辑中
                    $shouldExecute = false;
                    Log::write("多次确认待确认 - 订单ID: {$id}, 当前次数: {$times}, 需要次数: {$daifu_queren_times}", 'info');
                    Log::write("⚠️ 关键修复: 次数不够时，不更新action_at和intercept_action_type，保持whereNull()条件有效", 'info');
                    Log::write("✅ autoAction()将检查: action_at=NULL, intercept_action_type=NULL, intercept_at已在10分钟前", 'info');
                    
                    // 不更新PayOrder表，保持action_at和intercept_action_type为NULL
                    // 这样autoAction()的whereNull()条件还能查到这条订单
                    // 10分钟后会调用 PayOrder::ToFailWithMoney() 退款并通知商户
                    
                    return "订单号: " . $orderData['out_trade_no'] . ":当前确认次数：".$times.' 总次数:'.$daifu_queren_times;
                }
            } else if ($action === PayOrder::ACTION_TYPE_REJECT) {
                // 驳回：直接执行，无需多次确认
                $shouldExecute = true;
                Log::write("驳回操作 - 订单ID: {$id}, 立即执行", 'info');
            }
            
            // 执行对应操作
            if ($shouldExecute) {
                if ($action === PayOrder::ACTION_TYPE_AGREE) {
                    // 次数够了，创建updateData并更新PayOrder表的action_at和intercept_action_type
                    // 表示已经完成操作，不再需要10分钟自动驳回
                    $updateData = [];
                    $updateData['intercept_action_type'] = $action;
                    $updateData['action_at'] = date('Y-m-d H:i:s');
                    if (!empty($actionUser)) {
                        $updateData['intercept_action_name'] = $actionUser;
                    }
                    
                    // 不加whereNull()限制的原因：
                    // 1. 只有次数够了才会执行到这里（第5次点击，如果需要5人确认）
                    // 2. 即使并发，也只有第一次UPDATE会成功（SET intercept_action_type='agree'）
                    // 3. 后面的UPDATE会失败（因为WHERE条件status=PAYING已经变了）
                    $updateResult = PayOrder::where('id', $id)
                        ->where('intercept_token', $token)
                        ->where('status', PayOrder::STATUS_PAYING)
                        ->update($updateData);
                    Log::write("通过次数已够，更新action_at和intercept_action_type - 订单ID: {$id}, 更新结果: {$updateResult}", 'info');
                    
                    // 检查更新结果，防止并发重复执行
                    if ($updateResult > 0) {
                        // 代付拦截 确认记录
                        // 插入确认记录
                        if ($orderData['mch_id'] == 20444) {
                            $orderData['user_info_name'] = 'DEALS4U';
                            $orderData['user_info_no'] = '33237530000107';
                        }
                        $threeDaifu = new ThreeDaifu();
                        $threeDaifu->makeOrder($orderData, $payWayInfo);
                        return "订单号: " . $orderData['out_trade_no'] . ":执行通过";
                    } else {
                        Log::write("通过次数已够但UPDATE失败 - 订单ID: {$id}，可能被其他进程处理", 'warning');
                        return "订单号: " . $orderData['out_trade_no'] . ":已通过,无需任何操作";
                    }
                }
                
                if ($action === PayOrder::ACTION_TYPE_REJECT) {
                    try {
                        // 创建updateData并更新PayOrder表记录驳回操作
                        $updateData = [];
                        $updateData['intercept_action_type'] = $action;
                        $updateData['action_at'] = date('Y-m-d H:i:s');
                        if (!empty($actionUser)) {
                            $updateData['intercept_action_name'] = $actionUser;
                        }
                        
                        PayOrder::where('id', $id)
                            ->where('intercept_token', $token)
                            ->where('status', PayOrder::STATUS_PAYING)
                            ->update($updateData);
                        
                        // 记录驳回前订单状态
                        $beforeStatus = PayOrder::where('id', $id)->value('status');
                        Log::write("驳回操作开始 - 订单ID: {$id}, 驳回前状态: {$beforeStatus}", 'info');
                        
                        // 执行退款和状态更新
                        PayOrder::ToFailWithMoney($id);
                        
                        // 验证状态是否更新成功
                        $afterStatus = PayOrder::where('id', $id)->value('status');
                        Log::write("驳回操作完成 - 订单ID: {$id}, 更新后状态: {$afterStatus}", 'info');
                        
                        // 同步通知商户（失败订单需要立即通知）
                        try {
                            $noticeResult = PayOrder::doNotice($id);
                            Log::write("驳回同步通知完成 - 订单ID: {$id}, 通知结果: " . ($noticeResult ? 'success' : 'failed'), 'info');
                            if (!$noticeResult) {
                                // 通知失败，加入队列重试
                                Queue::later(1, PayNotice::class, ['id' => $id], 'PayNotice');
                                Log::write("同步通知失败，加入队列重试 - 订单ID: {$id}", 'warning');
                            }
                        } catch (\Exception $noticeException) {
                            // 通知异常，加入队列重试
                            Log::write("同步通知异常 - 订单ID: {$id}, 错误: " . $noticeException->getMessage(), 'error');
                            Queue::later(1, PayNotice::class, ['id' => $id], 'PayNotice');
                        }
                        
                        return "订单号: " . $orderData['out_trade_no'] . ":执行驳回";
                    } catch (\Exception $e) {
                        Log::write("驳回操作异常 - 订单ID: {$id}, 错误: " . $e->getMessage(), 'error');
                        return "订单号: " . $orderData['out_trade_no'] . ":驳回失败 " . $e->getMessage();
                    }
                }
            } else {
                // UPDATE失败 - 可能是重复操作或条件不满足
                // 对于驳回操作，即使UPDATE失败也要强制执行
                if ($action === PayOrder::ACTION_TYPE_REJECT && $status === PayOrder::STATUS_PAYING) {
                    Log::write("UPDATE失败但强制执行驳回 - 订单ID: {$id}", 'warning');
                    try {
                        PayOrder::ToFailWithMoney($id);
                        
                        // 同步通知商户
                        try {
                            $noticeResult = PayOrder::doNotice($id);
                            Log::write("强制驳回同步通知完成 - 订单ID: {$id}, 通知结果: " . ($noticeResult ? 'success' : 'failed'), 'info');
                            if (!$noticeResult) {
                                Queue::later(1, PayNotice::class, ['id' => $id], 'PayNotice');
                                Log::write("强制驳回通知失败，加入队列重试 - 订单ID: {$id}", 'warning');
                            }
                        } catch (\Exception $noticeException) {
                            Log::write("强制驳回通知异常 - 订单ID: {$id}, 错误: " . $noticeException->getMessage(), 'error');
                            Queue::later(1, PayNotice::class, ['id' => $id], 'PayNotice');
                        }
                        
                        return "订单号: " . $orderData['out_trade_no'] . ":执行驳回";
                    } catch (\Exception $e) {
                        Log::write("强制驳回异常 - 订单ID: {$id}, 错误: " . $e->getMessage(), 'error');
                    }
                }
                return "订单号: " . $orderData['out_trade_no'] . ":执行操作失败,请联系客服";
            }
        }
    }

//    同一账号 金额的风控
    public static function interceptWithAccount($orderData)
    {
        $pay_intercept_amount = Config::getValueByKey('pay_intercept_amount');
        $data = [];
        $data['intercept_at'] = date('Y-m-d H:i:');
        $data['intercept_token'] = uniqid();
        $data['pay_intercept_amount'] = $pay_intercept_amount;

//           发送预警信息
//            关联拦截ID
        PayOrder::where('id', $orderData['id'])->update($data);
        $orderData = array_merge($orderData, $data);
        self::sendMessageForAccount($orderData);
    }


    private static function sendMessageForAccount($orderData)
    {
        $keyboard = [
            'inline_keyboard' => [
                [
                    [
                        'text' => '通过(pass)',
                        'callback_data' => PayOrder::ACTION_TYPE_AGREE . "_" . $orderData['id'] . "_" . $orderData['intercept_token'],
                    ],
                    [
                        'text' => '驳回(reject)',
                        'callback_data' => PayOrder::ACTION_TYPE_REJECT . "_" . $orderData['id'] . "_" . $orderData['intercept_token'],
                    ]
                ]
            ]
        ];
        $encodedKeyboard = json_encode($keyboard);

        $daifu_account_limt_unit_time = Config::getCacheValueByKey('daifu_account_limt_unit_time');

        //                查询数据中的指定账号 单位时间内 代付的金额
        $tempMoney = PayOrder::where('mch_id', $orderData['mch_id'])
            ->where('account_no', $orderData['account_no'])
            ->where('created_at', '>', date('Y-m-d H:i:s', time() - $daifu_account_limt_unit_time))
            ->whereIn('status', [
                2,
                3
            ])->sum('order_fee');

        $tempCount = PayOrder::where('mch_id', $orderData['mch_id'])
            ->where('account_no', $orderData['account_no'])
            ->where('created_at', '>', date('Y-m-d H:i:s', time() - $daifu_account_limt_unit_time))
            ->whereIn('status', [
                2,
                3
            ])->count();

        $out_trade_noArray = PayOrder::where('mch_id', $orderData['mch_id'])
            ->where('account_no', $orderData['account_no'])
            ->where('created_at', '>', date('Y-m-d H:i:s', time() - $daifu_account_limt_unit_time))
            ->whereIn('status', [
                2,
                3
            ])->column('order_num');

        $tempString = join(PHP_EOL, $out_trade_noArray);
        $mchInfo = Mch::getMchInfoById($orderData['mch_id']);
        $mchName = $mchInfo['name'] ?? '未知商户';
        
        // 格式化金额
        $formattedAmount = self::formatRMBAmount($orderData['order_fee']);
        $formattedTotalAmount = self::formatRMBAmount($tempMoney);
        
        // 获取银行名称
        $bankName = self::getBankName($orderData['bank_number'] ?? '');
        
        // 格式化时间
        $beijingTime = self::formatBeijingTime();
        
        $sendMessage = <<<DOC
🚨 账户风控拦截通知

💰 当前金额: {$formattedAmount}
🏪 商户: #{$orderData['mch_id']} ({$mchName})
👤 账户: {$orderData['account_no']} ({$bankName})
⏰ 时间: {$beijingTime}

📊 风控统计:
💳 总提现次数: {$tempCount} 次
💰 总提现金额: {$formattedTotalAmount}

📋 拦截原因: 同账户频繁提现

⏰ 10分钟内必须处理
⚠️  10分钟未处理，自动驳回并退款给商户

📋 商户订单号: {$orderData['order_num']}
📋 历史订单: {$tempString}

[✅ 通过] [❌ 驳回]
DOC;
        // 发送到商户专属群组
        $chatIds = TgGroup::where('mch_id', $orderData['mch_id'])->column('chat_id');
        
        if (empty($chatIds)) {
            // 如果商户没有专属群组，只记录日志，不发送消息
            Log::write("同一账号风控 - 商户 {$orderData['mch_id']} 无专属群组，跳过发送消息。订单ID: {$orderData['id']}, 账号: {$orderData['account_no']}", 'warning');
        } else {
            // 发送到商户的所有专属群组
            foreach ($chatIds as $chatId) {
                if ($chatId) {
                    Log::write("同一账号风控 - 发送到商户群组: {$chatId}, 商户: {$orderData['mch_id']}, 账号: {$orderData['account_no']}", 'info');
                    
                    self::sendMessageWithRetry($sendMessage, $chatId, $encodedKeyboard, '同一账号风控', [
                        'mch_id' => $orderData['mch_id'],
                        'order_id' => $orderData['id'],
                        'account_no' => $orderData['account_no'],
                        'total_count' => $tempCount,
                        'total_amount' => $tempMoney
                    ]);
                }
            }
        }
    }
    
    /**
     * 格式化人民币金额显示
     * @param float $amount 金额（注意：传入时已经是"元"为单位）
     * @return string 格式化后的金额字符串
     */
    private static function formatRMBAmount($amount)
    {
        // 注意：传入的$amount已经是"元"为单位（在Daifu控制器中已经除以100）
        // 所以这里直接使用，不需要再除以100
        $idrAmount = $amount;
        
        // 格式化数字，添加千分位分隔符
        $formattedNumber = number_format($idrAmount, 0, '.', ',');
        
        // 转换为中文数字描述
        $chineseAmount = self::convertToChineseAmount($idrAmount);
        
        return "{$formattedNumber} RMB（{$chineseAmount}）";
    }
    
    /**
     * 转换数字为中文金额描述
     * @param float $amount 人民币金额
     * @return string 中文描述
     */
    private static function convertToChineseAmount($amount)
    {
        $units = ['', '十', '百', '千', '万', '十万', '百万', '千万', '亿'];
        $numbers = ['', '一', '二', '三', '四', '五', '六', '七', '八', '九'];
        
        if ($amount == 0) return '零元';
        if ($amount < 10) return $numbers[(int)$amount] . '元';
        if ($amount < 100) return $numbers[(int)($amount / 10)] . '十' . ($amount % 10 > 0 ? $numbers[$amount % 10] : '') . '元';
        if ($amount < 1000) return $numbers[(int)($amount / 100)] . '百' . ($amount % 100 > 0 ? self::convertToChineseAmount($amount % 100) : '元');
        if ($amount < 10000) return $numbers[(int)($amount / 1000)] . '千' . ($amount % 1000 > 0 ? self::convertToChineseAmount($amount % 1000) : '元');
        if ($amount < 100000) {
            $wan = (int)($amount / 10000);
            $remainder = $amount % 10000;
            return $numbers[$wan] . '万' . ($remainder > 0 ? self::convertToChineseAmount($remainder) : '元');
        }
        
        // 简化处理大数字
        if ($amount >= 10000) {
            $wan = (int)($amount / 10000);
            return $wan . '万元';
        }
        
        return (int)$amount . '元';
    }
    
    /**
     * 获取银行名称
     * @param string $bankNumber 银行代码
     * @return string 银行名称
     */
    private static function getBankName($bankNumber)
    {
        // 银行代码映射（可按需扩展）
        $bankMapping = [
            'VCB' => 'VCB银行',
            'TCB' => 'TCB银行', 
            'VTB' => 'VTB银行',
            'BIDV' => 'BIDV银行',
            'MB' => 'MB银行',
            'ACB' => 'ACB银行',
            'SHB' => 'SHB银行',
            'VPB' => 'VPB银行',
            'TPB' => 'TPB银行',
            'STB' => 'STB银行',
            'MOMO' => 'Momo钱包',
            'ZALOPAY' => 'ZaloPay钱包',
            'VIETTELPAY' => 'ViettelPay钱包',
            'VNPAY' => 'VNPay钱包'
        ];
        
        return $bankMapping[$bankNumber] ?? ($bankNumber ? $bankNumber . '银行' : '未知银行');
    }
    
    /**
     * 格式化北京时间
     * @return string 格式化的北京时间
     */
    private static function formatBeijingTime()
    {
        // 北京时区 UTC+8
        $beijingTimezone = new \DateTimeZone('Asia/Shanghai');
        $now = new \DateTime('now', $beijingTimezone);
        
        return $now->format('Y-m-d H:i:s') . ' 🇨🇳';
    }
    
    /**
     * 增强的重试发送机制
     * @param string $message 要发送的消息
     * @param string $chatId 群组ID
     * @param string $keyboard 键盘JSON
     * @param string $type 消息类型（用于日志）
     * @param array $context 上下文信息（用于日志）
     * @return bool 发送是否成功
     */
    private static function sendMessageWithRetry($message, $chatId, $keyboard, $type = '预警', $context = [])
    {
        $maxRetries = 3;
        $retryDelay = [1, 2, 3]; // 重试间隔：1秒、2秒、3秒
        
        // 记录发送开始时间（用于性能监控）
        $startTime = microtime(true);
        
        // 构建上下文字符串用于日志
        $contextStr = '';
        if (!empty($context)) {
            $contextParts = [];
            foreach ($context as $key => $value) {
                $contextParts[] = "{$key}: {$value}";
            }
            $contextStr = ' (' . implode(', ', $contextParts) . ')';
        }
        
        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                Log::write("{$type} - 发送尝试 {$attempt}/{$maxRetries}{$contextStr} -> ChatID: {$chatId}", 'info');
                
                // 根据群组选择机器人类型
                $robotType = self::getRobotTypeForChat($chatId);
                $result = Action::sendMessage($message, $chatId, null, $keyboard, $robotType);
                
                // 计算发送耗时
                $duration = round((microtime(true) - $startTime) * 1000, 2);
                
                // 检查发送结果
                if (!empty($result['ok']) && $result['ok'] === true) {
                    Log::write("{$type} - 发送成功 (尝试: {$attempt}, 耗时: {$duration}ms){$contextStr}", 'info');
                    
                    // 记录成功统计
                    self::recordSendingStats($type, true, $attempt, $duration, $context);
                    
                    // 返回消息ID和聊天ID
                    return [
                        'success' => true,
                        'message_id' => $result['result']['message_id'] ?? null,
                        'chat_id' => $chatId
                    ];
                } else {
                    $errorMsg = $result['description'] ?? '未知错误';
                    Log::write("{$type} - 发送失败 (尝试: {$attempt}) 错误: {$errorMsg}{$contextStr}", 'error');
                    
                    if ($attempt < $maxRetries) {
                        Log::write("{$type} - 等待 {$retryDelay[$attempt-1]} 秒后重试{$contextStr}", 'info');
                        sleep($retryDelay[$attempt-1]);
                    }
                }
                
            } catch (Exception $e) {
                $duration = round((microtime(true) - $startTime) * 1000, 2);
                Log::write("{$type} - 发送异常 (尝试: {$attempt}) 异常: {$e->getMessage()}{$contextStr}", 'error');
                
                if ($attempt < $maxRetries) {
                    Log::write("{$type} - 等待 {$retryDelay[$attempt-1]} 秒后重试{$contextStr}", 'info');
                    sleep($retryDelay[$attempt-1]);
                } else {
                    // 记录失败统计
                    self::recordSendingStats($type, false, $attempt, $duration, $context);
                }
            }
        }
        
        // 所有重试都失败了
        $totalDuration = round((microtime(true) - $startTime) * 1000, 2);
        Log::write("{$type} - 发送最终失败 (总尝试: {$maxRetries}, 总耗时: {$totalDuration}ms){$contextStr}", 'error');
        
        // 触发降级处理
        self::handleSendingFailure($type, $message, $chatId, $context);
        
        return ['success' => false];
    }
    
    /**
     * 根据群组ID选择机器人类型
     * @param string $chatId 群组ID
     * @return string 机器人类型
     */
    private static function getRobotTypeForChat($chatId)
    {
        // 所有群组都使用运营机器人（按用户要求）
        return \app\constant\AdminConfig::TYPE_RUN_TIP;
    }
    
    
    
    /**
     * 记录发送统计信息
     * @param string $type 消息类型
     * @param bool $success 是否成功
     * @param int $attempts 尝试次数
     * @param float $duration 耗时（毫秒）
     * @param array $context 上下文信息
     */
    private static function recordSendingStats($type, $success, $attempts, $duration, $context = [])
    {
        $status = $success ? '成功' : '失败';
        $logData = [
            'type' => $type,
            'status' => $status,
            'attempts' => $attempts,
            'duration_ms' => $duration,
            'context' => $context,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        Log::write("发送统计 - " . json_encode($logData, JSON_UNESCAPED_UNICODE), 'info');
        
        // 可以在这里添加更多统计逻辑，比如写入专门的统计表或缓存
    }
    
    /**
     * 处理发送失败的降级方案
     * @param string $type 消息类型
     * @param string $message 原始消息
     * @param string $chatId 群组ID
     * @param array $context 上下文信息
     */
    private static function handleSendingFailure($type, $message, $chatId, $context = [])
    {
        // 记录严重错误
        Log::write("严重错误 - {$type}消息发送完全失败，需要人工处理", 'error');
        
        // 可以在这里添加更多降级处理：
        // 1. 发送到备用群组
        // 2. 发送邮件通知
        // 3. 写入失败队列等待重新处理
        // 4. 触发报警机制
        
        try {
            // 尝试发送简化的错误通知到开发群组
            $errorMsg = "🚨 预警系统故障\n\n类型: {$type}\n时间: " . date('Y-m-d H:i:s') . "\n\n请立即检查系统状态！";
            
            // 发送到开发组群组（使用不同的机器人类型）
            Action::sendMessage($errorMsg, $chatId, null, null, \app\constant\AdminConfig::TYPE_CODER_TIP);
            
        } catch (Exception $e) {
            Log::write("降级处理也失败了: " . $e->getMessage(), 'error');
        }
    }
}
